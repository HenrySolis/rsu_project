<?php

namespace App\Services;

use App\Models\Holiday;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class HolidayCalendar
{
    public function __construct(private PeruHolidayCatalog $peruHolidayCatalog) {}
    public function isActiveHoliday(CarbonInterface $date): bool
    {
        return Holiday::query()
            ->whereDate('holiday_date', $date->toDateString())
            ->where('status', 'Activo')
            ->exists();
    }

    public function isWorkingDay(CarbonInterface $date): bool
    {
        if ($date->isWeekend()) {
            return false;
        }

        return ! $this->isActiveHoliday($date);
    }

    /**
     * @return Collection<int, Holiday>
     */
    public function activeHolidaysBetween(CarbonInterface $start, CarbonInterface $end): Collection
    {
        return Holiday::query()
            ->where('status', 'Activo')
            ->whereBetween('holiday_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('holiday_date')
            ->get();
    }

    public function workingDaysBetween(CarbonInterface $start, CarbonInterface $end): int
    {
        $cursor = Carbon::parse($start->toDateString())->startOfDay();
        $limit = Carbon::parse($end->toDateString())->startOfDay();
        $days = 0;

        while ($cursor->lte($limit)) {
            if ($this->isWorkingDay($cursor)) {
                $days++;
            }
            $cursor->addDay();
        }

        return $days;
    }

    /**
     * @return array{created:int, updated:int, year:int, origin:string, total:int}
     */
    public function importPeruHolidays(int $year): array
    {
        $catalog = $this->peruHolidayCatalog->forYear($year);
        $entries = $catalog['entries'];
        $source = $catalog['origin'] === 'api' ? 'peru_api' : 'peru_fallback';

        $created = 0;
        $updated = 0;

        foreach ($entries as $entry) {
            $date = Carbon::parse($entry['date'])->toDateString();
            $holiday = Holiday::query()->whereDate('holiday_date', $date)->first();

            if ($holiday) {
                $holiday->update([
                    'description' => $entry['description'],
                    'status' => 'Activo',
                    'source' => $source,
                ]);
                $updated++;
                continue;
            }

            Holiday::create([
                'holiday_date' => $date,
                'description' => $entry['description'],
                'status' => 'Activo',
                'source' => $source,
            ]);
            $created++;
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'year' => $year,
            'origin' => $catalog['origin'],
            'total' => count($entries),
        ];
    }
}
