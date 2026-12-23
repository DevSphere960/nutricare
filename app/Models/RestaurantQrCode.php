<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class RestaurantQrCode extends Model
{
    protected $fillable = ['restaurant_id', 'label', 'token', 'is_active', 'scans_count', 'last_scanned_at'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_scanned_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (RestaurantQrCode $code) {
            $code->token ??= static::newToken();
        });
    }

    /** Random, unguessable token carried by the printed QR code (26 lower-case chars). */
    public static function newToken(): string
    {
        return Str::lower((string) Str::ulid());
    }

    /** The URL that the printed QR code encodes. */
    public function url(): string
    {
        return route('qr-menu.show', $this->token);
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }
}
