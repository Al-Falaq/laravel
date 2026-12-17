<?php

declare(strict_types=1);

namespace AlFalaq\Laravel\Caching;

use AlFalaq\AlFalaq\SharedKernel\Contracts\CalculationCache;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CacheKey;
use Illuminate\Contracts\Cache\Repository;

/**
 * Optional adapter from the core cache port to Laravel's cache store.
 *
 * It is opt-in and lazily autoloaded: installations on cores before P2.5 never
 * load the interface. Callers derive keys from the same `CacheKeyRecord` the
 * bridge's timetable cache uses, so the full version-complete record is kept.
 */
final readonly class CoreCacheAdapter implements CalculationCache
{
    public function __construct(
        private Repository $store,
        private string $prefix = 'alfalaq:',
    ) {}

    /**
     * Derive a core key from a canonical record.
     *
     * @param  array<array-key, mixed>  $record
     * @return CacheKey Deterministic key.
     */
    public static function keyFor(array $record): CacheKey
    {
        return CacheKey::fromRecord($record);
    }

    /** Read a cached value; a miss returns null. */
    public function get(CacheKey $key): mixed
    {
        return $this->store->get($this->prefix.$key->hash);
    }

    /** Store a value under the deterministic key. */
    public function put(CacheKey $key, mixed $value): void
    {
        $this->store->forever($this->prefix.$key->hash, $value);
    }
}
