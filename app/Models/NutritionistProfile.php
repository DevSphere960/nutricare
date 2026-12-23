<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NutritionistProfile extends Model
{
    protected $fillable = [
        'user_id', 'license_number', 'specialization', 'title', 'bio', 'qualifications',
        'specializations', 'consultation_hours', 'clinic_name', 'clinic_address',
    ];

    protected function casts(): array
    {
        return [
            'qualifications' => 'array',
            'specializations' => 'array',
            'consultation_hours' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
