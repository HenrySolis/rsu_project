<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceScheduleDay extends Model
{
    protected $fillable = [
        'maintenance_schedule_id',
        'scheduled_date',
        'observation',
        'image_path',
        'status',
    ];

    protected $casts = [
        'scheduled_date' => 'date',
    ];

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(MaintenanceSchedule::class, 'maintenance_schedule_id');
    }
}