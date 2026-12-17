<?php

declare(strict_types=1);

namespace AlFalaq\Laravel\Core;

use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationParameters;
use AlFalaq\AlFalaq\Prayer\ValueObjects\PrayerCalculationOutcome;
use AlFalaq\AlFalaq\Prayer\ValueObjects\PrayerSchedule;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\Laravel\Contracts\CorePrayerTimes;

/** Calculation path for cores before the P1.5 facade; behavior is unchanged. */
final readonly class DirectPrayerTimes implements CorePrayerTimes
{
    public function prayerTimes(
        Coordinates $coordinates,
        CivilDate $date,
        CalculationParameters $parameters,
    ): PrayerSchedule {
        return PrayerTimesCalculator::defaultFor($parameters)->calculate($coordinates, $date, $parameters);
    }

    public function prayerTimesWithMetadata(
        Coordinates $coordinates,
        CivilDate $date,
        CalculationParameters $parameters,
    ): PrayerCalculationOutcome {
        return PrayerTimesCalculator::defaultFor($parameters)->calculateWithMetadata($coordinates, $date, $parameters);
    }
}
