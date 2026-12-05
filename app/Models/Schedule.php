<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Schedule extends Model
{
    public const STATUS_PROGRAMADO = 'Programado';

    public const STATUS_REPROGRAMADO = 'Reprogramado';

    public const STATUS_FINALIZADO = 'Finalizado';

    public const STATUS_CANCELADO = 'Cancelado';

    public const OPERABLE_STATUSES = [
        self::STATUS_PROGRAMADO,
        self::STATUS_REPROGRAMADO,
    ];

    public const ACTIVE_STATUSES = [
        self::STATUS_PROGRAMADO,
        self::STATUS_REPROGRAMADO,
        self::STATUS_FINALIZADO,
    ];

    protected $fillable = [
        'batch_uuid',
        'schedule_date',
        'status',
        'staff_group_id',
        'shift_id',
        'zone_id',
        'vehicle_id',
        'driver_employee_id',
        'weekdays_snapshot',
        'observations',
    ];

    protected $casts = [
        'schedule_date' => 'date',
        'weekdays_snapshot' => 'array',
    ];

    public function staffGroup(): BelongsTo
    {
        return $this->belongsTo(StaffGroup::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'driver_employee_id');
    }

    public function helpers(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'schedule_helper')->withTimestamps();
    }

    public function changeLogs(): HasMany
    {
        return $this->hasMany(ScheduleChangeLog::class)->latest('created_at')->latest('id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function trip(): HasOne
    {
        return $this->hasOne(Trip::class);
    }
}
