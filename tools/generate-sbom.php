<?php

declare(strict_types=1);

/**
 * Generate a deterministic SPDX 2.3 JSON SBOM from composer.lock.
 *
 * Development/release tool only: it is never autoloaded and adds no runtime
 * dependency. It reads the lock file (never the network) so the published
 * document describes exactly the resolved dependency set. Supply-chain
 * ownership and the trust boundary are recorded in DESIGN.md §25.
 *
 * Usage: php tools/generate-sbom.php [--out=build/sbom.spdx.json] [--version=0.2.0]
 */
$out = null;
$version = 'dev';

foreach (array_slice($argv, 1) as $argument) {
    if (str_starts_with($argument, '--out=')) {
        $out = substr($argument, 6);
        if ($out === '') {
            fwrite(STDERR, "--out requires a path.\n");
            exit(1);
        }

        continue;
    }

    if (str_starts_with($argument, '--version=')) {
        $version = substr($argument, 10);
        if ($version === '') {
            fwrite(STDERR, "--version requires a value.\n");
            exit(1);
        }

        continue;
    }

    fwrite(STDERR, sprintf("Unknown argument: %s\n", $argument));
    exit(1);
}

$lockPath = dirname(__DIR__).'/composer.lock';
if (! is_file($lockPath)) {
    fwrite(STDERR, sprintf("Lock file not found: %s\n", $lockPath));
    exit(1);
}

/** @var array{packages?: list<array<string, mixed>>, packages-dev?: list<array<string, mixed>>} $lock */
$lock = json_decode((string) file_get_contents($lockPath), true, 512, JSON_THROW_ON_ERROR);

/** @var list<array<string, mixed>> $locked */
$locked = array_merge($lock['packages'] ?? [], $lock['packages-dev'] ?? []);
usort($locked, static fn (array $left, array $right): int => strcmp((string) $left['name'], (string) $right['name']));

/** @var list<array<string, mixed>> $entries */
$entries = array_merge([[
    'name' => 'al-falaq/laravel',
    'version' => $version,
    'type' => 'library',
    'license' => ['MIT'],
    'source' => ['url' => 'https://github.com/Al-Falaq/laravel.git'],
]], $locked);

/**
 * @param  array<string, mixed>  $entry
 * @return string SPDX licence expression.
 */
$licence = static function (array $entry): string {
    /** @var list<string> $values */
    $values = (array) ($entry['license'] ?? []);

    return $values === [] ? 'NOASSERTION' : implode(' OR ', $values);
};

/**
 * @param  array<string, mixed>  $entry
 * @return string Package download location from the lock, never a guess.
 */
$download = static function (array $entry): string {
    /** @var array<string, mixed> $dist */
    $dist = (array) ($entry['dist'] ?? []);
    $url = $dist['url'] ?? null;

    return is_string($url) && $url !== '' ? $url : 'NOASSERTION';
};

$packages = [];
$relationships = [];

foreach ($entries as $index => $entry) {
    $name = (string) $entry['name'];
    $spdxId = 'SPDXRef-Package-'.$index.'-'.preg_replace('/[^A-Za-z0-9.-]+/', '-', $name);
    $versionInfo = (string) ($entry['version'] ?? 'unknown');

    /** @var list<array<string, string>> $checksums */
    $checksums = [];
    /** @var array<string, mixed> $dist */
    $dist = (array) ($entry['dist'] ?? []);
    $shasum = $dist['shasum'] ?? null;
    if (is_string($shasum) && $shasum !== '') {
        $checksums[] = ['algorithm' => 'SHA1', 'checksumValue' => $shasum];
    }

    $packages[] = [
        'SPDXID' => $spdxId,
        'name' => $name,
        'versionInfo' => $versionInfo,
        'downloadLocation' => $download($entry),
        'filesAnalyzed' => false,
        'licenseConcluded' => $licence($entry),
        'licenseDeclared' => $licence($entry),
        'copyrightText' => 'NOASSERTION',
        'externalRefs' => [[
            'referenceCategory' => 'PACKAGE-MANAGER',
            'referenceType' => 'purl',
            'referenceLocator' => 'pkg:composer/'.$name.'@'.$versionInfo,
        ]],
        'checksums' => $checksums,
    ];

    $relationships[] = [
        'spdxElementId' => 'SPDXRef-DOCUMENT',
        'relationshipType' => $index === 0 ? 'DESCRIBES' : 'DEPENDS_ON',
        'relatedSpdxElement' => $spdxId,
    ];
}

// DEPENDS_ON must be relative to the described package, not the document.
foreach ($relationships as $index => $relationship) {
    if ($relationship['relationshipType'] === 'DEPENDS_ON') {
        $relationships[$index]['spdxElementId'] = $packages[0]['SPDXID'];
    }
}

$sbom = [
    'spdxVersion' => 'SPDX-2.3',
    'dataLicense' => 'CC0-1.0',
    'SPDXID' => 'SPDXRef-DOCUMENT',
    'name' => 'al-falaq/laravel@'.$version,
    'documentNamespace' => '',
    'creationInfo' => [
        'created' => gmdate('Y-m-d\TH:i:s\Z', (int) ($_SERVER['SOURCE_DATE_EPOCH'] ?? time())),
        'creators' => [
            'Organization: al-falaq core team',
            'Tool: al-falaq/laravel-sbom-1.0',
        ],
    ],
    'packages' => $packages,
    'relationships' => $relationships,
];

// SPDX expects a distinct documentNamespace per document version. Derive the
// suffix from the emitted document with documentNamespace removed: any change
// to the content (including creationInfo.created) yields a distinct namespace,
// while byte-identical output under a fixed SOURCE_DATE_EPOCH stays stable.
$identity = $sbom;
unset($identity['documentNamespace']);
$identityJson = json_encode($identity, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$sbom['documentNamespace'] = 'https://spdx.org/spdxdocs/al-falaq-laravel/'.$version.'/'.substr(hash('sha256', $identityJson), 0, 16);

$json = json_encode($sbom, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n";

if ($out === null) {
    echo $json;
    exit(0);
}

$directory = dirname($out);
if (! is_dir($directory) && ! mkdir($directory, 0777, true) && ! is_dir($directory)) {
    fwrite(STDERR, sprintf("Could not create directory: %s\n", $directory));
    exit(1);
}

if (file_put_contents($out, $json) === false) {
    fwrite(STDERR, sprintf("Could not write SBOM: %s\n", $out));
    exit(1);
}

printf("SBOM written to %s (%d packages)\n", $out, count($packages));
