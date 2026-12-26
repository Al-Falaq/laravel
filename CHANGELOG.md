# Changelog

All notable changes to `al-falaq/laravel` are recorded here. The project follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html): during `0.x`, a minor may contain breaking changes, and each is called out here (DESIGN §20).

## [Unreleased]

Planned minor `0.2.0` (Release C follow-up). First-party sibling packages track the latest `0.x` core line; this drops older core lines, which is a breaking change permitted during `0.x` (DESIGN §20). No `AlFalaqService` signature, clock seam or cache-discriminator contract changes.

### Added

- Supply-chain CI: `composer sbom` generates an SPDX 2.3 document from `composer.lock` (dev-time tool, no runtime dependency; `SOURCE_DATE_EPOCH` makes it reproducible), CI uploads it as an artifact, and a single tag-gated job publishes it with the `v0.2.*` release after all four CI legs pass. `composer audit` remains a blocking gate in `composer ci`.
- `tests/CacheTest.php` pins the version-complete canonical cache-key record: every input and every field of `CalculationParameters::toArray()` is part of the key, and changing any one yields a new key. No bridge signature, clock seam, cache-key contract or runtime dependency changed.
- Optional `CoreCacheAdapter` implementing the core `CalculationCache` port, hashing the same version-complete `CacheKeyRecord` the bridge's monthly cache uses. The bridge's own cache and its discriminator bypass remain the default.

### Changed

- **Breaking:** required core is now `al-falaq/al-falaq` `^0.8.0`; core `0.5`, `0.6` and `0.7` are no longer supported. `PrayerTimesService` calls the core `AlFalaq\AlFalaq\AlFalaq` facade directly. The bridge-owned `CorePrayerTimes` port, `CorePrayerTimesResolver`, `FacadePrayerTimes`, `DirectPrayerTimes`, version-conditional `class_exists` / `interface_exists` guards and PHPStan-only core stand-ins were removed.
- CI keeps a forward-compatibility matrix leg against core `dev-main`; the stable leg runs against the current `0.8.x` line with no guarded skips for core APIs.

## [0.1.1] - 2026-12-26

Patch release fixing the CI gates on the `0.1.0` line. No runtime code, public signature, facade, discovery alias or core dependency changed.

### Fixed

- `CoreCacheAdapterTest::test_key_is_derived_from_the_full_timetable_record` now uses a sentinel `library_version` that cannot collide with a tagged `LibraryVersion::CURRENT` (the hardcoded `'0.7.0'` collided once core `v0.7.0` was published, failing the `prefer-stable` matrix legs).
- Locked `league/commonmark` (dev dependency via `laravel/framework`) updated from `2.10.11` to `2.11.5` to clear security advisory `PKSA-pfdn-kcbw-n4m7` from `composer audit`.

## [0.1.0] - 2026-12-12

First release of the Laravel bridge for [al-falaq](https://github.com/al-falaq/al-falaq). The staged `AlFalaqService` contract ships all 16 §11.1 methods — five from M1, four from M2 and seven from M3 — through five facades and five focused services. **No core file was modified.** Signed off by the al-falaq core team on 2026-12-12; tagging follows a green `main` run.

### Added

- **M0 — Foundation:** auto-discovered service provider, publishable and cache-safe config, typed config reader, calculation-parameter and coordinate factories, edge clock seam, container bindings, and auto-discovery/architecture governance tests.
- **M1 — Prayer & Qibla:** `PrayerTimesService`, `QiblaService`, the aggregate `AlFalaqManager`, the `AlFalaq` / `PrayerTimes` / `Qibla` facades, direct-core parity, facade-mocking and boundary tests.
- **M2 — Time & caching:** monthly timetables, the opt-in version-aware `TimetableCache`, next-prayer resolution and Sunnah markers; revision tests for cache-key invalidation, custom-calculator bypass, cached-row validation, cache-failure degradation and fake-clock determinism.
- **M3 — Moon & Hijri:** the calendar registry, `MoonService`, `HijriService`, the `Crescent` / `Hijri` facades, all provenance siblings, calendar-key grammar, sunset-frame and core-exception propagation tests.
- **M4 — Release:** full API, caching and testing documentation, minimal controller/job/Blade examples, this changelog, a published supported-version statement, and a release checklist for maintainer sign-off.

### Behavioural contract

- All wrapper results are the original core value objects and envelopes; there are no wrapper DTOs. Provenance is opt-in through the six `*WithMetadata()` siblings and is never cached.
- Caching is disabled by default. When enabled, monthly timetables are keyed by the complete inputs plus `LibraryVersion::CURRENT`, `CalculationMethod::SOURCE_VERSION`, the package version and installed reference, and the caller's discriminator. An unkeyed custom `TimetableService` override bypasses caching.
- Core exceptions propagate unchanged; cache failures are logged best-effort and never replace a calculation. No clock read occurs during registration, construction or inside a core calculation.
- No `AlFalaq\AlFalaq\*` class, no `Astro\` import, no Carbon in a core signature, and no new facade or discovery alias.

### Tested against

This is the CI-verified matrix; the broader **supported** statement (including PHP 8.5) is in [README.md](README.md) and [DESIGN.md](DESIGN.md) §4.

| PHP | Laravel | Testbench | Preference |
|---|---|---|---|
| 8.2 | 12.x | 10.x | `prefer-lowest` |
| 8.3 | 13.x | 11.x | `prefer-stable` |
| 8.4 | 13.x | 11.x | `prefer-stable` |

Core constraint: `al-falaq/al-falaq` `^0.5.0 || ^0.6.0` (v0.6.0 pinned locally). Quality gates: Pint, PHPStan max + Larastan, Rector dry-run, PHPUnit, ≥95% line coverage and ≥95% MSI.

### Support

Supported versions are the current and previous Laravel majors only (DESIGN §§4, 20). Config keys are additive, core ranges widen additively, and removing support for a core minor is breaking. Bug reports should include Laravel, PHP, package and core versions, the method, coordinates, date and full `CalculationParameters::toArray()`.
