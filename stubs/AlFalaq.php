<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq;

use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationParameters;
use AlFalaq\AlFalaq\Prayer\ValueObjects\PrayerCalculationOutcome;
use AlFalaq\AlFalaq\Prayer\ValueObjects\PrayerSchedule;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

/**
 * Static-analysis-only stand-in for the core 0.7 P1.5 facade.
 * Never autoloaded at runtime; removed once 0.7 is the minimum core.
 */
final class AlFalaq
{
    public static function default(): self {}

    public function prayerTimes(
        Coordinates $coordinates,
        CivilDate $date,
        CalculationParameters $parameters,
    ): PrayerSchedule {}

    public function prayerTimesWithMetadata(
        Coordinates $coordinates,
        CivilDate $date,
        CalculationParameters $parameters,
    ): PrayerCalculationOutcome {}
}
