<?php

declare(strict_types=1);

namespace AlFalaq\Laravel\Core;

use AlFalaq\Laravel\Contracts\CorePrayerTimes;

/**
 * Chooses the single-day calculation path once, at container wiring time.
 *
 * No business method branches on installed versions: the facade is used when
 * its class exists, otherwise the shipped calculator path stays in place. The
 * class name is a string so static analysis against cores before P1.5 never
 * depends on a class they do not declare.
 */
final class CorePrayerTimesResolver
{
    private const CORE_FACADE = 'AlFalaq\\AlFalaq\\AlFalaq';

    private ?CorePrayerTimes $resolved = null;

    public function __construct(private readonly DirectPrayerTimes $direct) {}

    /** Resolve one immutable calculation path for this installation. */
    public function resolve(): CorePrayerTimes
    {
        return $this->resolved ??= $this->select();
    }

    private function select(): CorePrayerTimes
    {
        if (! class_exists(self::CORE_FACADE)) {
            return $this->direct;
        }

        return new FacadePrayerTimes(self::CORE_FACADE::default());
    }
}
