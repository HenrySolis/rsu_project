<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    protected $fillable = [
        'name',
        'start_time',
        'end_time',
        'description',
    ];

    /**
     * @return array<int, int>
     */
    public static function overlappingIds(int $shiftId): array
    {
        if ($shiftId <= 0) {
            return [];
        }

        $target = self::find($shiftId);
        if (! $target) {
            return [$shiftId];
        }

        return self::all()
            ->filter(fn (self $shift) => $shift->id === $target->id || $target->overlapsWith($shift))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    public function overlapsWith(self $other): bool
    {
        if ($this->id === $other->id) {
            return true;
        }

        foreach ($this->dailySegments() as [$aStart, $aEnd]) {
            foreach ($other->dailySegments() as [$bStart, $bEnd]) {
                if ($aStart < $bEnd && $bStart < $aEnd) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return array<int, array{0: int, 1: int}>
     */
    private function dailySegments(): array
    {
        $start = self::parseMinutes($this->start_time);
        $end = self::parseMinutes($this->end_time);

        if ($start === $end) {
            return [[0, 1440]];
        }

        if ($start < $end) {
            return [[$start, $end]];
        }

        return [[$start, 1440], [0, $end]];
    }

    private static function parseMinutes(?string $time): int
    {
        $parts = explode(':', trim((string) $time));

        return (((int) ($parts[0] ?? 0)) * 60) + (int) ($parts[1] ?? 0);
    }
}
