<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function vacations(): HasMany
    {
        return $this->hasMany(Vacation::class);
    }

    /** Días de vacaciones disponibles en un año (total anual - días aprobados que caen en ese año). */
    public function vacationDaysAvailable(?int $year = null): int
    {
        $year = $year ?? now()->year;
        $taken = $this->vacations()
            ->where('status', Vacation::APPROVED)
            ->whereYear('start_date', $year)
            ->sum('days');

        return max(0, (int) config('rsu.vacations.days_per_year', 30) - (int) $taken);
    }

    /** Solo personal activo con contrato vigente Nombrado o Permanente puede solicitar vacaciones. */
    public function scopeCanRequestVacation(Builder $query): Builder
    {
        return $query->where('status', 'Activo')
            ->whereHas('contracts', fn ($q) => $q->where('is_active', true)
                ->whereIn('type', ['Nombrado', 'Permanente']));
    }

    /**
     * Personal disponible para programaciones de rutas en una fecha:
     * activo y sin vacaciones aprobadas que cubran esa fecha.
     */
    public function scopeAvailableOn(Builder $query, $date): Builder
    {
        $date = \Carbon\Carbon::parse($date)->toDateString();

        return $query->where('status', 'Activo')
            ->whereDoesntHave('vacations', fn ($q) => $q->where('status', Vacation::APPROVED)
                ->whereDate('start_date', '<=', $date)
                ->whereDate('end_date', '>=', $date));
    }

    /**
     * Contrato vigente en una fecha: ya iniciado y no vencido.
     * Un contrato sin fecha de fin (Nombrado/Permanente) solo vale mientras esté activo.
     */
    public function scopeWithContractOn(Builder $query, $date = null): Builder
    {
        $date = \Carbon\Carbon::parse($date ?? now())->toDateString();

        return $query->whereHas('contracts', fn ($q) => $q
            ->whereDate('start_date', '<=', $date)
            ->where(fn ($w) => $w
                ->where(fn ($a) => $a->where('is_active', true)->where(fn ($b) => $b->whereNull('end_date')->orWhereDate('end_date', '>=', $date)))
                ->orWhere(fn ($a) => $a->whereNotNull('end_date')->whereDate('end_date', '>=', $date))));
    }

    public function hasContractOn($date = null): bool
    {
        return static::whereKey($this->getKey())->withContractOn($date)->exists();
    }
}
