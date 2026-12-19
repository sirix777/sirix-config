# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).


## [3.2.0] - 2026-12-19

### Added

- `Sirix\Config\EnvType` enum (`Int`, `Float`, `String`, `Bool`, `Array`, `List`), accepted as the `$type` argument
  of `env()` and `castEnvValue()`.
- `EnvType::List` casts a comma-separated value to a list with trimmed items and without empty ones.

### Changed

- Casting to bool treats `yes` and `on` (case-insensitive) as `true`; they used to be `false`. Check variables
  set to these values before upgrading.
- Development tooling files (`tools/`, `rector.php`, `phpstan.neon`, `.php-cs-fixer.dist.php`) are no longer shipped
  in the package archive.
- CI runs the dependency analyser; unused development dependencies were removed.

### Deprecated

- Passing `$type` as a string to `env()` and `castEnvValue()`. Strings still work as before, but support for them
  will be removed in 4.0.0; use `EnvType` instead. No runtime deprecation notice is triggered.

### Fixed

- `parseEnvVar()`, and therefore `env()` without a type, no longer truncates decimal numbers: `1.5` is now returned
  as `(float) 1.5` instead of `(int) 1`, and `8.0` as `(float) 8.0`. Use `EnvType::Int` where an integer is required.
- `parseEnvVar()` and `env()` without a type no longer corrupt strings that only look like numbers. Values with leading
  zeros (`007`), a plus sign (`+371...`) or an exponent (`1e5`), decimals without an integer or fraction part (`.5`, `1.`)
  and integers beyond `PHP_INT_MAX` are now returned as strings.
- `formatEnvVarValue()`, `formatEnvVarValueOrNull()`, `putNotYetDefinedEnv()` and `loadEnvVarsFromConfig()` accept
  floats instead of throwing a `TypeError`.
- `loadEnvVarsFromConfig()` and `EnvVarLoaderProvider` skip numeric keys, objects and nested arrays instead of throwing
  a `TypeError` or writing the string `Array`.
- `formatEnvVarValue()` and `formatEnvVarValueOrNull()` format booleans inside arrays as `true`/`false`
  (`[true, false]` was `1,`).
- `putNotYetDefinedEnv()` no longer overwrites a variable that is defined with the value `null`.
- `DottedAccessConfigAbstractFactory` throws when a path continues through a value that is not an array: `config.a.b`
  with `a` set to a string or `null` used to return the value of `a`.
- `ValinorConfigFactory` reads the cache settings of each container. The settings of the first container used to apply
  to the whole process.
- `psr/container` is declared as a direct dependency.

## [3.1.1] - 2026-12-12

### Changed
- Development tooling only, no runtime changes: dropped Rector's `SetList::EARLY_RETURN`
  from `rector.php` (removed in Rector 2.9; its rules now ship in `CODE_QUALITY`).

## [3.1.0] - 2026-11-21

### Changed

- Supported PHP window is now 8.3–8.6 (PHP 8.2 is no longer supported, PHP 8.6 added).
- CI runs the full check suite on PHP 8.3, 8.4, 8.5 and 8.6.
- Code style brought in line with the current PHP CS Fixer ruleset (no behavior changes).
- PHPUnit (dev) raised to `^12.5`.
- Rector level set raised to `UP_TO_PHP_83`; internal class constant now uses a typed declaration.

## [3.0.0] - 2026-05-10

### Changed

- **BREAKING**: All functions are now declared in the global namespace instead of `Sirix\Config`. Remove any `use function Sirix\Config\...` imports from your code.
- All functions are wrapped in `function_exists()` checks to allow overriding in consuming projects.
- `env()` now accepts an optional third parameter `$type` for explicit type casting (`int`, `float`, `string`, `bool`, `array`).

#### Migration

- Remove `use function Sirix\Config\env;` and similar imports — functions are now globally available.
- If you had your own `env()` function, wrap it in `function_exists()` or adjust accordingly.
- Existing `env()` calls without the `$type` parameter work exactly as before.

## [2.0.0] - 2025-11-22

### Changed
- BREAKING: Overhauled Valinor mapping cache system:
  - Caching is now opt-in and disabled by default.
  - Default cache directory is `data/cache/valinor`.
  - New `development_mode` enables file‑watching cache to auto‑invalidate when source files change.
  - Cache configuration is now under `sirix_config.valinor` in your application config (see README for details).

#### Migration
- If you relied on implicit caching, enable it explicitly in your config.
- Ensure the process can write to the configured `cache_directory`.
- Clear any previous cache directory or migrate as needed.
- Consider enabling `development_mode` during development to reduce manual cache clears.
