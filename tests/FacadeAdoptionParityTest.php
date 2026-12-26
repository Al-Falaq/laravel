<?php

declare(strict_types=1);

namespace AlFalaq\Laravel\Tests;

use AlFalaq\AlFalaq\AlFalaq;
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\Laravel\Facades\AlFalaq as AlFalaqFacade;

/**
 * The bridge keeps its own input resolution but its final calculation must be
 * the same as the core facade.
 */
final class FacadeAdoptionParityTest extends TestCase
{
    public function test_bridge_matches_the_core_facade(): void
    {
        $core = AlFalaq::default();
        $coordinates = Coordinates::fromDegrees(3.1390, 101.6869);
        $date = CivilDate::fromYmd(2026, 12, 14);
        $parameters = CalculationMethod::JAKIM->defaultParameters();

        self::assertSame(
            $core->prayerTimes($coordinates, $date, $parameters)->toArray(),
            AlFalaqFacade::prayerTimes($coordinates, $date, $parameters)->toArray(),
        );
        self::assertSame(
            $core->prayerTimesWithMetadata($coordinates, $date, $parameters)->toArray(),
            AlFalaqFacade::prayerTimesWithMetadata($coordinates, $date, $parameters)->toArray(),
        );
    }

    public function test_wiring_selects_the_core_facade(): void
    {
        $core = $this->app->make(AlFalaq::class);

        self::assertInstanceOf(AlFalaq::class, $core);
        self::assertSame($core, $this->app->make(AlFalaq::class));
    }

    public function test_explicit_calculation_parameters_are_used_verbatim(): void
    {
        $custom = CalculationMethod::JAKIM->defaultParameters()->withFajrAngle(19.5);
        $coordinates = Coordinates::fromDegrees(3.1390, 101.6869);
        $date = CivilDate::fromYmd(2026, 12, 14);

        self::assertSame(
            AlFalaq::default()->prayerTimes($coordinates, $date, $custom)->toArray(),
            AlFalaqFacade::prayerTimes($coordinates, $date, $custom)->toArray(),
        );
    }
}
