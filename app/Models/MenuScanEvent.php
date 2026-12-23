<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuScanEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['restaurant_id', 'qr_code_id', 'patient_id', 'channel', 'locale', 'ip_hash'];

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }
}
