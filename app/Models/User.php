<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_NUTRITIONIST = 'nutritionist';

    public const ROLE_PATIENT = 'patient';

    public const ROLE_RESTAURANT = 'restaurant';

    protected $fillable = [
        'name', 'email', 'password', 'role', 'status', 'must_change_password',
        'phone', 'locale', 'avatar_path', 'last_login_at', 'password_changed_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $appends = ['avatar_url', 'initials'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'must_change_password' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /* ----------------------------------------------------------------- roles */

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isNutritionist(): bool
    {
        return $this->role === self::ROLE_NUTRITIONIST;
    }

    public function isPatient(): bool
    {
        return $this->role === self::ROLE_PATIENT;
    }

    public function isRestaurant(): bool
    {
        return $this->role === self::ROLE_RESTAURANT;
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && ! $this->trashed();
    }

    public function homeRoute(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'admin.dashboard',
            self::ROLE_RESTAURANT => 'restaurant.dashboard',
            self::ROLE_PATIENT => 'qr-menu.home',
            default => 'dashboard',
        };
    }

    public function scopeRole(Builder $query, string $role): Builder
    {
        return $query->where('role', $role);
    }

    public function scopePatientsOf(Builder $query, int $nutritionistId): Builder
    {
        return $query->where('role', self::ROLE_PATIENT)
            ->whereHas('patientProfile', fn ($q) => $q->where('nutritionist_id', $nutritionistId));
    }

    /* ------------------------------------------------------------- accessors */

    public function getAvatarUrlAttribute(): ?string
    {
        return $this->avatar_path ? Storage::disk('public')->url($this->avatar_path) : null;
    }

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $first = mb_substr($parts[0] ?? '', 0, 1);
        $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';

        return mb_strtoupper($first.$last);
    }

    /* --------------------------------------------------------- relationships */

    public function nutritionistProfile(): HasOne
    {
        return $this->hasOne(NutritionistProfile::class);
    }

    /** The restaurant run by this account (role = restaurant). */
    public function restaurant(): HasOne
    {
        return $this->hasOne(Restaurant::class);
    }

    public function patientProfile(): HasOne
    {
        return $this->hasOne(PatientProfile::class);
    }

    /** Patients assigned to this nutritionist (via patient_profiles.nutritionist_id). */
    public function assignedPatientProfiles(): HasMany
    {
        return $this->hasMany(PatientProfile::class, 'nutritionist_id');
    }

    public function goals(): HasMany
    {
        return $this->hasMany(PatientGoal::class, 'patient_id');
    }

    public function activeGoal(): HasOne
    {
        return $this->hasOne(PatientGoal::class, 'patient_id')->where('is_active', true)->latestOfMany('effective_from');
    }

    public function meals(): HasMany
    {
        return $this->hasMany(MealLog::class, 'patient_id');
    }

    public function waterLogs(): HasMany
    {
        return $this->hasMany(WaterLog::class, 'patient_id');
    }

    public function weightEntries(): HasMany
    {
        return $this->hasMany(WeightEntry::class, 'patient_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'patient_id');
    }

    public function achievements(): BelongsToMany
    {
        return $this->belongsToMany(Achievement::class, 'patient_achievements', 'patient_id')
            ->withPivot(['awarded_by', 'note', 'awarded_at'])
            ->withTimestamps();
    }

    public function pushNotifications(): HasMany
    {
        return $this->hasMany(PushNotification::class, 'patient_id');
    }

    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }
}
