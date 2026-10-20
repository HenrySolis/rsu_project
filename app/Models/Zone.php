<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Zone extends Model
{
    protected $fillable = [
        'name',
        'department',
        'province',
        'district',
        'ubigeo_district_id',
        'description',
        'average_waste',
        'status',
        'coordinates',
    ];

    protected $casts = [
        'average_waste' => 'decimal:2',
        'coordinates' => 'array',
    ];

    public function ubigeoDistrict(): BelongsTo
    {
        return $this->belongsTo(UbigeoDistrict::class, 'ubigeo_district_id');
    }
}
