<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trip extends Model
{
    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'schedule_id',
        'status',
        'started_at',
        'finished_at',
        'start_latitude',
        'start_longitude',
        'finish_latitude',
        'finish_longitude',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'start_latitude' => 'decimal:7',
            'start_longitude' => 'decimal:7',
            'finish_latitude' => 'decimal:7',
            'finish_longitude' => 'decimal:7',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function locations(): HasMany
    {
        return $this->hasMany(TripLocation::class)->orderBy('recorded_at')->orderBy('id');
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(TripRating::class);
    }
}
