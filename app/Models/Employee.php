<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Employee extends Model
{
    protected $fillable = [
        'employee_type_id',
        'dni',
        'license',
        'names',
        'last_names',
        'birth_date',
        'phone',
        'email',
        'password',
        'address',
        'status',
        'photo'
    ];

    protected $hidden = [
        'password',
    ];

    public function employeeType(): BelongsTo
    {
        return $this->belongsTo(EmployeeType::class);
    }
}