<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class MealLog extends Model
{
    use SoftDeletes;

    public const TYPES = ['breakfast', 'lunch', 'dinner', 'snack'];

    public const ZONES = ['green', 'yellow', 'red'];

    protected $fillable = [
        'patient_id', 'meal_type', 'logged_at', 'title', 'notes', 'photo_path', 'calories', 'protein_g',
        'carbs_g', 'fat_g', 'fiber_g', 'sodium_mg', 'micronutrients', 'items', 'source', 'restaurant_id', 'zone',
        'zone_reasons',
    ];

    protected $appends = ['photo_url'];

    /** Transient result of the zone engine, set when the meal is logged (not persisted). */
    public ?array $zoneDetail = null;

    protected function casts(): array
    {
        return [
            'logged_at' => 'datetime',
            'protein_g' => 'float',
            'carbs_g' => 'float',
            'fat_g' => 'float',
            'fiber_g' => 'float',
            'items' => 'array',
            'micronutrients' => 'array',
            'zone_reasons' => 'array',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class)->withTrashed();
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (! $this->photo_path) {
            return null;
        }

        return str_starts_with($this->photo_path, 'http') ? $this->photo_path : Storage::disk('public')->url($this->photo_path);
    }

    /** Multi-criteria filter shared by the web workspace and the mobile API. */
    public function scopeFilter(Builder $q, array $f): Builder
    {
        return $q
            ->when($f['from'] ?? null, fn ($q, $v) => $q->where('logged_at', '>=', Carbon::parse($v)->startOfDay()))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->where('logged_at', '<=', Carbon::parse($v)->endOfDay()))
            ->when($f['meal_type'] ?? null, fn ($q, $v) => $q->whereIn('meal_type', (array) $v))
            ->when($f['zone'] ?? null, fn ($q, $v) => $q->whereIn('zone', (array) $v))
            ->when(isset($f['min_calories']) && $f['min_calories'] !== '', fn ($q) => $q->where('calories', '>=', (int) $f['min_calories']))
            ->when(isset($f['max_calories']) && $f['max_calories'] !== '', fn ($q) => $q->where('calories', '<=', (int) $f['max_calories']))
            ->when($f['search'] ?? null, fn ($q, $v) => $q->where('title', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $v).'%'));
    }
}
