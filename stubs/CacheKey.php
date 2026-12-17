<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\ValueObjects;

/**
 * Static-analysis-only stand-in for the core 0.7 key value object.
 * Never autoloaded at runtime; removed once 0.7 is the minimum core.
 */
final class CacheKey
{
    /** Lower-case SHA-256 hash of the canonical record. */
    public string $hash;

    /**
     * @param  array<array-key, mixed>  $record
     */
    public static function fromRecord(array $record): self {}
}
