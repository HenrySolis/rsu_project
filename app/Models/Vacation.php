<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vacation extends Model
{
    public const PENDING = 'Pendiente';
    public const APPROVED = 'Aprobada';
    public const REJECTED = 'Rechazada';

    protected $fillable = ['employee_id', 'days', 'start_date', 'end_date', 'notes', 'status'];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'days' => 'integer',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
