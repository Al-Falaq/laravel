<?php

declare(strict_types=1);

namespace AlFalaq\Laravel\Tests;

use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\Laravel\Contracts\CorePrayerTimes;
use AlFalaq\Laravel\Core\CorePrayerTimesResolver;
use AlFalaq\Laravel\Core\DirectPrayerTimes;
use AlFalaq\Laravel\Core\FacadePrayerTimes;
use AlFalaq\Laravel\Facades\AlFalaq;

/**
 * The bridge keeps its own input resolution but its final calculation must be
 * the same as core — through the facade when installed, otherwise through the
 * shipped calculator path.
 */
final class FacadeAdoptionParityTest extends TestCase
{
    private const CORE_FACADE = 'AlFalaq\\AlFalaq\\AlFalaq';

    public function test_bridge_matches_the_core_calculator_on_every_supported_core(): void
    {
        $coordinates = Coordinates::fromDegrees(3.1390, 101.6869);
        $date = CivilDate::fromYmd(2026, 12, 14);
        $parameters = CalculationMethod::JAKIM->defaultParameters();

        self::assertSame(
            PrayerTimesCalculator::defaultFor($parameters)->calculate($coordinates, $date, $parameters)->toArray(),
            AlFalaq::prayerTimes($coordinates, $date, $parameters)->toArray(),
        );
        self::assertSame(
            PrayerTimesCalculator::defaultFor($parameters)->calculateWithMetadata($coordinates, $date, $parameters)->toArray(),
            AlFalaq::prayerTimesWithMetadata($coordinates, $date, $parameters)->toArray(),
        );
    }

    public function test_bridge_matches_the_core_facade_when_installed(): void
    {
        $facadeClass = self::CORE_FACADE;

        if (! class_exists($facadeClass)) {
            $this->markTestSkipped('The core facade ships in al-falaq/al-falaq 0.7.0.');
        }

        /** @var CorePrayerTimes $core */
        $core = $facadeClass::default();
        $coordinates = Coordinates::fromDegrees(3.1390, 101.6869);
        $date = CivilDate::fromYmd(2026, 12, 14);
        $parameters = CalculationMethod::JAKIM->defaultParameters();

        self::assertSame(
            $core->prayerTimes($coordinates, $date, $parameters)->toArray(),
            AlFalaq::prayerTimes($coordinates, $date, $parameters)->toArray(),
        );
        self::assertSame(
            $core->prayerTimesWithMetadata($coordinates, $date, $parameters)->toArray(),
            AlFalaq::prayerTimesWithMetadata($coordinates, $date, $parameters)->toArray(),
        );
    }

    public function test_wiring_selects_one_calculation_path(): void
    {
        $resolved = $this->app->make(CorePrayerTimesResolver::class)->resolve();

        if (class_exists(self::CORE_FACADE)) {
            self::assertInstanceOf(FacadePrayerTimes::class, $resolved);
        } else {
            self::assertInstanceOf(DirectPrayerTimes::class, $resolved);
        }

        self::assertSame($resolved, $this->app->make(CorePrayerTimes::class));
    }

    public function test_explicit_calculation_parameters_are_used_verbatim(): void
    {
        $custom = CalculationMethod::JAKIM->defaultParameters()->withFajrAngle(19.5);
        $coordinates = Coordinates::fromDegrees(3.1390, 101.6869);
        $date = CivilDate::fromYmd(2026, 12, 14);

        self::assertSame(
            PrayerTimesCalculator::defaultFor($custom)->calculate($coordinates, $date, $custom)->toArray(),
            AlFalaq::prayerTimes($coordinates, $date, $custom)->toArray(),
        );
    }
}
