<?php

declare(strict_types=1);

namespace AlFalaq\Laravel\Tests;

use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LibraryVersion;
use AlFalaq\Laravel\Caching\CacheKeyRecord;
use AlFalaq\Laravel\Caching\DefaultTimetableMarker;
use AlFalaq\Laravel\Caching\TimetableCache;
use AlFalaq\Laravel\Tests\Doubles\RecordingCacheFactory;
use AlFalaq\Laravel\Tests\Doubles\RecordingCacheRepository;
use AlFalaq\Laravel\Tests\Doubles\RecordingLogger;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Supply-chain guard for the version-complete cache key (DESIGN §15.3, §25).
 *
 * Both the bridge's own hashed key and the optional core cache port consume the
 * one `CacheKeyRecord`. These tests pin the record's shape and prove that a
 * change to any input — including every field of `CalculationParameters::toArray()` —
 * yields a different key. Supply-chain changes (audit, SBOM) must never weaken it.
 */
final class CacheTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private static function record(): array
    {
        return CacheKeyRecord::forTimetable(
            Coordinates::fromDegrees(3.139, 101.6869),
            2025,
            3,
            CalculationMethod::MUSLIM_WORLD_LEAGUE->defaultParameters(),
            'custom-calculator',
            '0.2.0@abc123',
        );
    }

    /**
     * @param  array<string, mixed>  $record
     * @return string SHA-256 of the canonical JSON, i.e. the bridge key without its prefix.
     */
    private static function hash(array $record): string
    {
        return hash('sha256', CacheKeyRecord::canonical($record));
    }

    public function test_record_is_stable_for_identical_inputs(): void
    {
        self::assertSame(self::hash(self::record()), self::hash(self::record()));
    }

    public function test_record_is_version_complete(): void
    {
        $coordinates = Coordinates::fromDegrees(3.139, 101.6869);
        $parameters = CalculationMethod::MUSLIM_WORLD_LEAGUE->defaultParameters();
        $record = CacheKeyRecord::forTimetable($coordinates, 2025, 3, $parameters, 'custom-calculator', '0.2.0@abc123');

        self::assertSame([
            'coordinates', 'year', 'month', 'parameters', 'library_version',
            'method_source_version', 'package_version', 'discriminator',
        ], array_keys($record));
        self::assertSame($coordinates->toArray(), $record['coordinates']);
        self::assertSame(2025, $record['year']);
        self::assertSame(3, $record['month']);
        self::assertSame($parameters->toArray(), $record['parameters']);
        self::assertNotSame([], $record['parameters']);
        self::assertSame(LibraryVersion::CURRENT, $record['library_version']);
        self::assertNotSame('', $record['library_version']);
        self::assertSame(CalculationMethod::SOURCE_VERSION, $record['method_source_version']);
        self::assertNotSame('', $record['method_source_version']);
        self::assertSame('0.2.0@abc123', $record['package_version']);
        self::assertSame(base64_encode('custom-calculator'), $record['discriminator']);

        $unkeyed = CacheKeyRecord::forTimetable($coordinates, 2025, 3, $parameters, null, '0.2.0@abc123');
        self::assertNull($unkeyed['discriminator']);
    }

    /**
     * @return array<string, array{string, mixed}>
     */
    public static function changedFields(): array
    {
        return [
            'coordinates' => ['coordinates', Coordinates::fromDegrees(3.140, 101.6869)->toArray()],
            'year' => ['year', 2026],
            'month' => ['month', 4],
            'parameters' => ['parameters', CalculationMethod::EGYPTIAN->defaultParameters()->toArray()],
            'library_version' => ['library_version', LibraryVersion::CURRENT.'-changed'],
            'method_source_version' => ['method_source_version', CalculationMethod::SOURCE_VERSION.'-changed'],
            'package_version' => ['package_version', '0.2.0@different'],
            'discriminator' => ['discriminator', base64_encode('other-calculator')],
        ];
    }

    #[DataProvider('changedFields')]
    public function test_changing_any_record_field_changes_the_key(string $field, mixed $replacement): void
    {
        $record = self::record();
        $mutated = $record;
        $mutated[$field] = $replacement;

        self::assertNotSame(
            self::hash($record),
            self::hash($mutated),
            sprintf('Changing %s must produce a new key.', $field),
        );
    }

    public function test_every_calculation_parameter_field_is_part_of_the_key(): void
    {
        $record = self::record();
        /** @var array<string, mixed> $parameters */
        $parameters = $record['parameters'];
        self::assertNotSame([], $parameters);

        foreach (array_keys($parameters) as $field) {
            $mutated = $record;
            $mutated['parameters'] = [...$parameters, $field => 'changed-'.$field];

            self::assertNotSame(
                self::hash($record),
                self::hash($mutated),
                sprintf('Changing parameters.%s must produce a new key.', $field),
            );
        }
    }

    public function test_bridge_key_is_the_canonical_record_hash(): void
    {
        $cache = new TimetableCache(
            new RecordingCacheFactory(new RecordingCacheRepository),
            new DefaultTimetableMarker,
            new RecordingLogger,
            '0.2.0@abc123',
        );
        $coordinates = Coordinates::fromDegrees(3.139, 101.6869);
        $parameters = CalculationMethod::MUSLIM_WORLD_LEAGUE->defaultParameters();
        $record = CacheKeyRecord::forTimetable($coordinates, 2025, 3, $parameters, 'custom-calculator', '0.2.0@abc123');

        self::assertSame(
            'alfalaq:'.self::hash($record),
            $cache->key($coordinates, 2025, 3, $parameters, 'custom-calculator', 'alfalaq:'),
        );
    }
}
