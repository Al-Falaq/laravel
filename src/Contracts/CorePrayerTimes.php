<?php

declare(strict_types=1);

namespace AlFalaq\Laravel\Contracts;

use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationParameters;
use AlFalaq\AlFalaq\Prayer\ValueObjects\PrayerCalculationOutcome;
use AlFalaq\AlFalaq\Prayer\ValueObjects\PrayerSchedule;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

/**
 * Single-day core calculation seam selected once at wiring time.
 *
 * The bridge keeps its own input resolution and clock edge; only the final
 * calculation call crosses this port. Implementations may use the core facade
 * or the shipped calculator, so every installed core version is supported.
 */
interface CorePrayerTimes
{
    /** Resolve one day of prayer instants in UTC. */
    public function prayerTimes(
        Coordinates $coordinates,
        CivilDate $date,
        CalculationParameters $parameters,
    ): PrayerSchedule;

    /** Resolve one day of prayer instants with opt-in provenance. */
    public function prayerTimesWithMetadata(
        Coordinates $coordinates,
        CivilDate $date,
        CalculationParameters $parameters,
    ): PrayerCalculationOutcome;
}
