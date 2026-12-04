<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaintenanceSchedule extends Model
{
    protected $fillable = [
        'maintenance_id',
        'vehicle_id',
        'employee_id',
        'maintenance_type',
        'day_of_week',
        'start_time',
        'end_time',
    ];

    public const DAYS_MAP = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo',
    ];

    public const TYPES_MAP = [
        'PREVENTIVO' => 'Preventivo',
        'LIMPIEZA'   => 'Limpieza',
        'REPARACION' => 'Reparación',
    ];

    public function maintenance(): BelongsTo
    {
        return $this->belongsTo(Maintenance::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function days(): HasMany
    {
        return $this->hasMany(MaintenanceScheduleDay::class)->orderBy('scheduled_date');
    }

    public function getDayNameAttribute(): string
    {
        return self::DAYS_MAP[$this->day_of_week] ?? '';
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES_MAP[$this->maintenance_type] ?? $this->maintenance_type;
    }
}