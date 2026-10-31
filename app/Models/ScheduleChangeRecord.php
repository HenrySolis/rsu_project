<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleChangeRecord extends Model
{
    public const TYPE_SHIFT = 'Turno';

    public const TYPE_DRIVER = 'Conductor';

    public const TYPE_OCCUPANT = 'Ocupante';

    public const TYPE_VEHICLE = 'Vehículo';

    protected $fillable = [
        'change_type',
        'user_id',
        'change_reason_id',
        'reason_detail',
        'full_description',
        'applied_start_date',
        'applied_end_date',
        'zone_ids',
        'before_summary',
        'after_summary',
        'before_data',
        'after_data',
        'affected_schedule_ids',
        'affected_count',
    ];

    protected $casts = [
        'applied_start_date' => 'date',
        'applied_end_date' => 'date',
        'zone_ids' => 'array',
        'before_data' => 'array',
        'after_data' => 'array',
        'affected_schedule_ids' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function changeReason(): BelongsTo
    {
        return $this->belongsTo(ChangeReason::class);
    }
}
