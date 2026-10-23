<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class ProgramacionService
{
    public function __construct(private HolidayCalendar $holidayCalendar) {}

    public function canScheduleOn(CarbonInterface $date): bool
    {
        return $this->holidayCalendar->isWorkingDay($date);
    }

    public function reasonIfBlocked(CarbonInterface $date): ?string
    {
        if ($date->isWeekend()) {
            return 'La fecha cae en fin de semana.';
        }

        if ($this->holidayCalendar->isActiveHoliday($date)) {
            return 'La fecha está registrada como feriado activo.';
        }

        return null;
    }

    /**
     * @return Collection<int, CarbonInterface>
     */
    public function schedulableDatesBetween(CarbonInterface $start, CarbonInterface $end): Collection
    {
        $dates = collect();
        $cursor = $start->copy()->startOfDay();
        $limit = $end->copy()->startOfDay();

        while ($cursor->lte($limit)) {
            if ($this->canScheduleOn($cursor)) {
                $dates->push($cursor->copy());
            }
            $cursor->addDay();
        }

        return $dates;
    }
}
