<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChangeReason extends Model
{
    protected $fillable = [
        'name',
        'description',
    ];

    public function changeRecords(): HasMany
    {
        return $this->hasMany(ScheduleChangeRecord::class);
    }
}
