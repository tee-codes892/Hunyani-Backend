<?php

namespace App\Support;

/**
 * Maps free-text leave_type values into analytics buckets.
 */
final class LeaveTypeCategory
{
    public const ANNUAL = 'annual';

    public const SICK = 'sick';

    public const COMPASSIONATE = 'compassionate';

    public const OTHER = 'other';

    /**
     * @return self::*
     */
    public static function of(?string $leaveType): string
    {
        $t = strtolower(trim((string) $leaveType));

        if ($t === '') {
            return self::OTHER;
        }

        if (str_contains($t, 'sick')) {
            return self::SICK;
        }

        if (str_contains($t, 'compass')) {
            return self::COMPASSIONATE;
        }

        if (str_contains($t, 'annual') || str_contains($t, 'vacation') || str_contains($t, 'recreation')) {
            return self::ANNUAL;
        }

        return self::OTHER;
    }

    /**
     * @return array{annual: float, sick: float, compassionate: float, other: float}
     */
    public static function emptyBuckets(): array
    {
        return [
            self::ANNUAL => 0.0,
            self::SICK => 0.0,
            self::COMPASSIONATE => 0.0,
            self::OTHER => 0.0,
        ];
    }

    /**
     * @param  iterable<object{leave_type?: string, number_of_days?: mixed}>  $rows  Only approved (or same-status) rows
     * @return array{annual: float, sick: float, compassionate: float, other: float}
     */
    public static function sumDaysByBucket(iterable $rows): array
    {
        $sums = self::emptyBuckets();

        foreach ($rows as $row) {
            $bucket = self::of($row->leave_type ?? '');
            $sums[$bucket] += (float) $row->number_of_days;
        }

        foreach ($sums as $k => $v) {
            $sums[$k] = round($v, 2);
        }

        return $sums;
    }
}
