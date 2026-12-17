<?php

declare(strict_types=1);

namespace AlFalaq\Laravel\Caching;

use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationParameters;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LibraryVersion;

/**
 * The single canonical key record for one monthly timetable request.
 *
 * Both the bridge's own cache and the optional core `CalculationCache` port
 * consume this record, so an input or version change can never be represented
 * differently by the two paths.
 */
final readonly class CacheKeyRecord
{
    /**
     * Build the version-complete record for one timetable request.
     *
     * @return array<string, mixed> Canonical input record.
     */
    public static function forTimetable(
        Coordinates $coordinates,
        int $year,
        int $month,
        CalculationParameters $parameters,
        ?string $discriminator,
        string $packageVersion,
    ): array {
        return [
            'coordinates' => $coordinates->toArray(),
            'year' => $year,
            'month' => $month,
            'parameters' => $parameters->toArray(),
            'library_version' => LibraryVersion::CURRENT,
            'method_source_version' => CalculationMethod::SOURCE_VERSION,
            'package_version' => $packageVersion,
            // Base64 keeps arbitrary discriminator bytes losslessly UTF-8-safe for JSON.
            'discriminator' => $discriminator === null ? null : base64_encode($discriminator),
        ];
    }

    /**
     * Encode one record deterministically for the bridge's hashed key.
     *
     * @param  array<mixed>  $record
     * @return string Canonical JSON text.
     */
    public static function canonical(array $record): string
    {
        return (string) json_encode(self::sortRecursive($record), JSON_THROW_ON_ERROR);
    }

    /**
     * @param  array<mixed>  $value
     * @return array<mixed>
     */
    private static function sortRecursive(array $value): array
    {
        ksort($value);

        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $value[$key] = self::sortRecursive($item);
            }
        }

        return $value;
    }
}
