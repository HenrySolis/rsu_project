<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Zone extends Model
{
    protected $fillable = [
        'name', 'department', 'province', 'district',
        'description', 'average_waste', 'status', 'coordinates',
    ];

    protected $casts = [
        'coordinates' => 'array',
        'average_waste' => 'decimal:2',
    ];
}
