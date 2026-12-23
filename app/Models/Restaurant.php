<?php

namespace App\Models;

use Database\Factories\RestaurantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Translatable\HasTranslations;

class Restaurant extends Model
{
    /** @use HasFactory<RestaurantFactory> */
    use HasFactory, HasTranslations, SoftDeletes;

    /** @var array<int, string> */
    public array $translatable = ['description', 'opening_hours'];

    protected $fillable = [
        'user_id', 'name', 'slug', 'description', 'cuisine', 'logo_path', 'cover_path', 'address', 'city',
        'phone', 'email', 'opening_hours', 'currency', 'default_locale', 'show_prices', 'status', 'plan',
        'plan_ends_at', 'data_declaration_accepted_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'show_prices' => 'boolean',
            'plan_ends_at' => 'date',
            'data_declaration_accepted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Restaurant $restaurant) {
            $restaurant->slug ??= static::uniqueSlug($restaurant->name);
        });
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'restaurant';
        $slug = $base;
        for ($i = 2; static::withTrashed()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    /* ------------------------------------------------------------- state */

    public function planExpired(): bool
    {
        return $this->plan_ends_at !== null && $this->plan_ends_at->endOfDay()->isPast();
    }

    /** Whether customers can open the menu: active, not archived, plan valid, data declaration accepted. */
    public function isPublished(): bool
    {
        return $this->status === 'active'
            && ! $this->trashed()
            && ! $this->planExpired()
            && $this->data_declaration_accepted_at !== null;
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null;
    }

    /* ----------------------------------------------------- relationships */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function categories(): HasMany
    {
        return $this->hasMany(MenuCategory::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class);
    }

    public function qrCodes(): HasMany
    {
        return $this->hasMany(RestaurantQrCode::class);
    }

    public function scanEvents(): HasMany
    {
        return $this->hasMany(MenuScanEvent::class);
    }

    public function meals(): HasMany
    {
        return $this->hasMany(MealLog::class);
    }
}
