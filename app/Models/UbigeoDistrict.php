<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UbigeoDistrict extends Model
{
    protected $fillable = ['name', 'code', 'province_id', 'department_id'];

    public function province(): BelongsTo
    {
        return $this->belongsTo(UbigeoProvince::class, 'province_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(UbigeoDepartment::class, 'department_id');
    }
}
