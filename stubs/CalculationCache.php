<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\Contracts;

use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CacheKey;

/**
 * Static-analysis-only stand-in for the core 0.7 caller-owned cache port.
 * Never autoloaded at runtime; removed once 0.7 is the minimum core.
 */
interface CalculationCache
{
    public function get(CacheKey $key): mixed;

    public function put(CacheKey $key, mixed $value): void;
}
