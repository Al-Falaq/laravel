<?php

declare(strict_types=1);

namespace AlFalaq\Laravel\Tests;

use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CacheKey;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\Laravel\Caching\CacheKeyRecord;
use AlFalaq\Laravel\Caching\CoreCacheAdapter;
use AlFalaq\Laravel\Tests\Doubles\RecordingCacheRepository;

/** The optional core cache port reuses the bridge's full, version-complete key record. */
final class CoreCacheAdapterTest extends TestCase
{
    private const CACHE_PORT = 'AlFalaq\\AlFalaq\\SharedKernel\\Contracts\\CalculationCache';

    protected function setUp(): void
    {
        parent::setUp();

        if (! interface_exists(self::CACHE_PORT)) {
            $this->markTestSkipped('The core CalculationCache port ships in al-falaq/al-falaq 0.7.0.');
        }
    }

    public function test_key_is_derived_from_the_full_timetable_record(): void
    {
        $record = self::record();
        $key = CoreCacheAdapter::keyFor($record);

        self::assertSame([
            'coordinates', 'year', 'month', 'parameters', 'library_version',
            'method_source_version', 'package_version', 'discriminator',
        ], array_keys($record));
        self::assertInstanceOf(CacheKey::class, $key);
        self::assertMatchesRegularExpression('/\A[0-9a-f]{64}\z/', $key->hash);

        $differentVersion = $record;
        // A sentinel that can never collide with a tagged core LibraryVersion::CURRENT.
        $differentVersion['library_version'] = 'different-library-version';
        self::assertNotSame($key->hash, CoreCacheAdapter::keyFor($differentVersion)->hash);

        $differentParameters = $record;
        $differentParameters['parameters'] = CalculationMethod::EGYPTIAN->defaultParameters()->toArray();
        self::assertNotSame($key->hash, CoreCacheAdapter::keyFor($differentParameters)->hash);

        $differentDiscriminator = $record;
        $differentDiscriminator['discriminator'] = base64_encode('other-calculator');
        self::assertNotSame($key->hash, CoreCacheAdapter::keyFor($differentDiscriminator)->hash);
    }

    public function test_reads_and_writes_use_the_prefixed_laravel_store(): void
    {
        $store = new RecordingCacheRepository;
        $adapter = new CoreCacheAdapter($store, 'alfalaq:test:');
        $key = CoreCacheAdapter::keyFor(self::record());

        self::assertNull($adapter->get($key));

        $adapter->put($key, ['schedule-row']);

        self::assertSame(['schedule-row'], $adapter->get($key));
        self::assertSame(['get', 'forever', 'get'], $store->calls);
        self::assertSame('alfalaq:test:'.$key->hash, $store->keys[0]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function record(): array
    {
        return CacheKeyRecord::forTimetable(
            Coordinates::fromDegrees(3.139, 101.6869),
            2026,
            12,
            CalculationMethod::JAKIM->defaultParameters(),
            'custom-calculator',
            '0.2.0@abc123',
        );
    }
}
