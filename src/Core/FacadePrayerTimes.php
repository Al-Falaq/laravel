<?php

declare(strict_types=1);

namespace AlFalaq\Laravel\Core;

use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationParameters;
use AlFalaq\AlFalaq\Prayer\ValueObjects\PrayerCalculationOutcome;
use AlFalaq\AlFalaq\Prayer\ValueObjects\PrayerSchedule;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\Laravel\Contracts\CorePrayerTimes;

/**
 * Adapter for the core P1.5 facade, reached by method name so older cores
 * never autoload a class they do not have.
 */
final readonly class FacadePrayerTimes implements CorePrayerTimes
{
    /** @param object $core Core facade instance exposing the two single-day operations. */
    public function __construct(private object $core) {}

    public function prayerTimes(
        Coordinates $coordinates,
        CivilDate $date,
        CalculationParameters $parameters,
    ): PrayerSchedule {
        /** @var PrayerSchedule $schedule */
        $schedule = (new \ReflectionMethod($this->core, 'prayerTimes'))
            ->invoke($this->core, $coordinates, $date, $parameters);

        return $schedule;
    }

    public function prayerTimesWithMetadata(
        Coordinates $coordinates,
        CivilDate $date,
        CalculationParameters $parameters,
    ): PrayerCalculationOutcome {
        /** @var PrayerCalculationOutcome $outcome */
        $outcome = (new \ReflectionMethod($this->core, 'prayerTimesWithMetadata'))
            ->invoke($this->core, $coordinates, $date, $parameters);

        return $outcome;
    }
}
