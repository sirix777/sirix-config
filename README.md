# Sirix config
[![Latest Stable Version](http://poser.pugx.org/sirix/sirix-config/v)](https://packagist.org/packages/sirix/sirix-config) [![Total Downloads](http://poser.pugx.org/sirix/sirix-config/downloads)](https://packagist.org/packages/sirix/sirix-config) [![Latest Unstable Version](http://poser.pugx.org/sirix/sirix-config/v/unstable)](https://packagist.org/packages/sirix/sirix-config) [![License](http://poser.pugx.org/sirix/sirix-config/license)](https://packagist.org/packages/sirix/sirix-config) [![PHP Version Require](http://poser.pugx.org/sirix/sirix-config/require/php)](https://packagist.org/packages/sirix/sirix-config)

Utils to load, parse and work with configuration on Mezzio projects.

This library is **based on** the [`shlinkio/shlink-config`](https://github.com/shlinkio/shlink-config) project, with some modifications and extensions for our specific requirements.

---

## Installation


```bash
composer require sirix/sirix-config
```

> This library is also a mezzio module which provides its own `ConfigProvider`. Add it to your configuration to get everything automatically set up.

## Included utils

### Global functions

All functions are available globally (no `use function` needed):

* `env(string $key, mixed $default = null, EnvType|string|null $type = null): mixed` — Read an environment variable with optional type casting.
* `parseEnvVar(string $value): string|int|float|bool|null` — Parse a raw env value (handles `true`, `false`, `null`, `empty`, numeric).
* `castEnvValue(string $value, EnvType|string $type): mixed` — Cast a raw env string to the specified type.
* `formatEnvVarValue(mixed $value): string` — Format a value for use as an env var string.
* `formatEnvVarValueOrNull(mixed $value): string|null` — Same as above, returns `null` for `null` and nested arrays.
* `loadConfigFromGlob(string $globPattern): array` — Load and merge all PHP config files matching a glob pattern.
* `loadEnvVarsFromConfig(string $configPath, ?array $allowedEnvVars = null): void` — Load config and set env vars from it. Numeric keys, objects and nested arrays are skipped.
* `putNotYetDefinedEnv(string $key, mixed $value): void` — Set an env var only if it is not already defined.

#### `env()` function

```php
use Sirix\Config\EnvType;

// Without type (auto-detect: bool, int, float, string, null)
env('DEBUG');              // true
env('PORT');               // 8080
env('RATE');               // 3.14
env('NAME', 'default');    // 'default' if NAME is not set

// With explicit type casting
env('PORT', 8080, EnvType::Int);               // (int) 8080
env('RATE', 3.14, EnvType::Float);             // (float) 3.14
env('NAME', 'foo', EnvType::String);           // 'foo'
env('DEBUG', true, EnvType::Bool);             // true
env('HOSTS', ['a', 'b', 'c'], EnvType::Array); // ['a', 'b', 'c']
env('HOSTS', [], EnvType::List);               // ['a', 'b', 'c'], also for HOSTS=" a, b,, c "
```

Supported types: `EnvType::Int`, `EnvType::Float`, `EnvType::String`, `EnvType::Bool`, `EnvType::Array` (comma-separated, items kept as is),
`EnvType::List` (comma-separated, items trimmed and empty ones dropped).
The default value is returned as is, without casting.

Casting notes:

* Without a type, only plain numbers (`8080`, `-5`, `3.14`) become `int` or `float`. Values such as `007`, `+371...` or `1e5`
  stay strings. Use `EnvType::String` for identifiers, versions and secrets, so that values like `1.10` are never changed.
* `EnvType::Int` and `EnvType::Float` follow PHP casts: an empty or non-numeric value becomes `0`, not the default.
* `EnvType::Bool` is `true` only for `true`, `(true)`, `1`, `yes` and `on` (case-insensitive). Anything else is `false`.

> **Deprecated:** passing the type as a string (`int`/`integer`, `float`/`double`, `string`, `bool`/`boolean`, `array`)
> still works, but is deprecated since 3.2.0 and will be removed in 4.0.0. Use `EnvType` instead.

### Config providers and factories

* `EnvVarLoaderProvider`: A config provider which loads the entries of the loaded config into env vars and always returns empty. Designed to be the first config provider in the pipeline.
* `DottedAccessConfigAbstractFactory`: An abstract factory that lets any config param to be fetched as a service by using the `config.foo.bar` notation. `has()` returns `true` for any name with a dot, even if the path does not exist; `get()` throws in that case.
* `ValinorConfigFactory`: A PSR-11 factory that lets you map arbitrary objects from arrays, using [cuyz/valinor](https://github.com/CuyZ/Valinor).

    In order to use it, you have to register the object to map as a service, and the ValinorConfigFactory with static access using the service that returns the raw array with the data as the static method name:

    ```php
    <?php

    declare(strict_types=1);

    return [
        MyCoolOptions::class => [ValinorConfigFactory::class, 'config.foo.options'],
    ];
    ```

    It is useful to combine this factory with the `DottedAccessConfigAbstractFactory`.

### Valinor cache configuration

`ValinorConfigFactory` supports an optional filesystem cache, configurable under the `sirix_config.valinor` key in your application config. Options:

- `cache` (bool): Enable/disable Valinor mapping cache. Default: `false`.
- `cache_directory` (string): Directory where cache files are stored. Default: `data/cache/valinor`.
- `development_mode` (bool): When `true`, enables file-watching cache to auto‑invalidate entries when source files change. Default: `false`.

Example config:

```php
<?php

declare(strict_types=1);

return [
    'sirix_config' => [
        'valinor' => [
            'cache' => true,
            'cache_directory' => 'data/cache/valinor',
            'development_mode' => true,
        ],
    ],
];
```
