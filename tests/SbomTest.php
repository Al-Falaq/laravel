<?php

declare(strict_types=1);

namespace AlFalaq\Laravel\Tests;

use PHPUnit\Framework\TestCase;

/** Supply-chain guard: the generated SBOM matches the lock and adds no runtime dependency. */
final class SbomTest extends TestCase
{
    /**
     * @return array<mixed> Decoded JSON document.
     */
    private static function decode(string $json): array
    {
        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($decoded)) {
            self::fail('Expected a JSON object.');
        }

        return $decoded;
    }

    public function test_sbom_describes_the_locked_dependency_set(): void
    {
        $script = dirname(__DIR__).'/tools/generate-sbom.php';
        $command = sprintf('%s %s --version=0.2.0', escapeshellarg(PHP_BINARY), escapeshellarg($script));
        exec($command, $lines, $status);

        self::assertSame(0, $status, implode("\n", $lines));

        $sbom = self::decode(implode("\n", $lines));
        $packages = $sbom['packages'] ?? null;
        $relationships = $sbom['relationships'] ?? null;

        if (! is_array($packages) || ! is_array($relationships)) {
            self::fail('SBOM has no packages/relationships array.');
        }

        $lock = self::decode((string) file_get_contents(dirname(__DIR__).'/composer.lock'));
        $locked = $lock['packages'] ?? null;
        $dev = $lock['packages-dev'] ?? null;

        if (! is_array($locked) || ! is_array($dev)) {
            self::fail('composer.lock has no package arrays.');
        }

        $root = $packages[0] ?? null;
        $firstRelationship = $relationships[0] ?? null;

        if (! is_array($root) || ! is_array($firstRelationship)) {
            self::fail('SBOM has no described root package.');
        }

        self::assertSame('SPDX-2.3', $sbom['spdxVersion']);
        self::assertSame('CC0-1.0', $sbom['dataLicense']);
        self::assertCount(1 + count($locked) + count($dev), $packages);
        self::assertSame('al-falaq/laravel', $root['name']);
        self::assertSame('0.2.0', $root['versionInfo']);
        self::assertSame('DESCRIBES', $firstRelationship['relationshipType']);
        self::assertSame($root['SPDXID'], $firstRelationship['relatedSpdxElement']);
    }

    public function test_document_namespace_is_distinct_per_document_version_and_reproducible(): void
    {
        $script = dirname(__DIR__).'/tools/generate-sbom.php';
        $generate = static function (int $epoch) use ($script): array {
            $command = sprintf(
                'SOURCE_DATE_EPOCH=%d %s %s --version=0.2.0',
                $epoch,
                escapeshellarg(PHP_BINARY),
                escapeshellarg($script)
            );
            exec($command, $lines, $status);
            self::assertSame(0, $status, implode("\n", $lines));

            return self::decode(implode("\n", $lines));
        };

        $first = $generate(1000);
        $repeat = $generate(1000);
        $later = $generate(2000);

        self::assertSame($first, $repeat, 'A fixed SOURCE_DATE_EPOCH must reproduce a byte-identical SBOM.');

        $firstCreation = $first['creationInfo'] ?? null;
        $laterCreation = $later['creationInfo'] ?? null;
        if (! is_array($firstCreation) || ! is_array($laterCreation)) {
            self::fail('SBOM has no creationInfo object.');
        }

        $firstCreated = $firstCreation['created'] ?? null;
        $laterCreated = $laterCreation['created'] ?? null;
        if (! is_string($firstCreated) || ! is_string($laterCreated)) {
            self::fail('SBOM has no creationInfo.created timestamps.');
        }
        self::assertNotSame($firstCreated, $laterCreated);

        $firstNamespace = $first['documentNamespace'] ?? null;
        $laterNamespace = $later['documentNamespace'] ?? null;
        if (! is_string($firstNamespace) || ! is_string($laterNamespace)) {
            self::fail('SBOM has no documentNamespace.');
        }
        self::assertNotSame(
            $firstNamespace,
            $laterNamespace,
            'A changed document version must carry a distinct documentNamespace.'
        );
    }

    public function test_runtime_requirements_stay_declaration_only(): void
    {
        $composer = self::decode((string) file_get_contents(dirname(__DIR__).'/composer.json'));
        $require = $composer['require'] ?? null;

        if (! is_array($require)) {
            self::fail('composer.json has no require object.');
        }

        self::assertSame([
            'php',
            'composer-runtime-api',
            'al-falaq/al-falaq',
            'illuminate/contracts',
            'illuminate/support',
            'psr/log',
        ], array_keys($require));
    }
}
