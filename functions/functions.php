<?php

declare(strict_types=1);

use Laminas\Stdlib\ArrayUtils;
use Laminas\Stdlib\Glob;
use Sirix\Config\EnvType;

if (! \function_exists('loadConfigFromGlob')) {
    function loadConfigFromGlob(string $globPattern): array
    {
        $config = [];
        $files  = Glob::glob($globPattern, Glob::GLOB_BRACE);

        foreach ($files as $file) {
            if (! str_ends_with($file, '.php') || ! file_exists($file)) {
                continue;
            }

            $config = ArrayUtils::merge($config, include $file);
        }

        return $config;
    }
}

if (! \function_exists('env')) {
    /**
     * @param EnvType|string|null $type passing a string is deprecated since 3.2.0 and will be removed in 4.0.0, use EnvType instead
     */
    function env(string $key, mixed $default = null, EnvType|string|null $type = null): mixed
    {
        $value = getenv($key);

        if ($value === false) {
            return $default;
        }

        if ($type !== null) {
            return castEnvValue($value, $type);
        }

        return parseEnvVar($value);
    }
}

if (! \function_exists('castEnvValue')) {
    /**
     * @param EnvType|string $type passing a string is deprecated since 3.2.0 and will be removed in 4.0.0, use EnvType instead
     */
    function castEnvValue(string $value, EnvType|string $type): mixed
    {
        $trimmedValue = trim($value);

        return match ($type instanceof EnvType ? $type->value : strtolower($type)) {
            'int', 'integer' => (int) $trimmedValue,
            'float', 'double' => (float) $trimmedValue,
            'string' => $trimmedValue,
            'bool', 'boolean' => match (strtolower($trimmedValue)) {
                'true', '(true)', '1', 'yes', 'on' => true,
                default => false,
            },
            'array' => $trimmedValue === '' ? [] : explode(',', $trimmedValue),
            'list' => array_values(array_filter(
                array_map(trim(...), explode(',', $trimmedValue)),
                static fn (string $item): bool => $item !== '',
            )),
            default => parseEnvVar($value),
        };
    }
}

if (! \function_exists('parseEnvVar')) {
    function parseEnvVar(string $value): string|int|float|bool|null
    {
        $trimmedValue = trim($value);
        // Only lossless plain notation is a number: "007", "+371", "1e5" and integers beyond PHP_INT_MAX stay strings
        $isNumber = is_numeric($trimmedValue)
            && preg_match('/^-?(?:0|[1-9]\d*)(\.\d+)?$/D', $trimmedValue, $matches) === 1
            && (isset($matches[1]) || is_int($trimmedValue + 0));

        return match (strtolower($trimmedValue)) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'empty', '(empty)' => '',
            'null', '(null)' => null,
            default => $isNumber ? $trimmedValue + 0 : $trimmedValue,
        };
    }
}

if (! \function_exists('formatEnvVarValueOrNull')) {
    function formatEnvVarValueOrNull(string|int|float|bool|array|null $value): string|null
    {
        if (is_array($value)) {
            foreach ($value as $item) {
                if ($item !== null && ! is_scalar($item)) {
                    return null;
                }
            }

            return implode(',', array_map(formatEnvVarValue(...), $value));
        }

        return match ($value) {
            null => null,
            true => 'true',
            false => 'false',
            default => (string) $value,
        };
    }
}

if (! \function_exists('formatEnvVarValue')) {
    function formatEnvVarValue(string|int|float|bool|array|null $value): string
    {
        return formatEnvVarValueOrNull($value) ?? '';
    }
}

if (! \function_exists('loadEnvVarsFromConfig')) {
    /**
     * Loads config from $configPath, then puts all its values as env vars if they are not yet defined.
     * Numeric keys and values which cannot be represented as a string (objects, nested arrays) are skipped.
     */
    function loadEnvVarsFromConfig(string $configPath, array|null $allowedEnvVars = null): void
    {
        $config = loadConfigFromGlob($configPath);
        foreach ($config as $envVar => $value) {
            if (! is_string($envVar) || ($allowedEnvVars !== null && ! in_array($envVar, $allowedEnvVars, true))) {
                continue;
            }

            putNotYetDefinedEnv($envVar, $value);
        }
    }
}

if (! \function_exists('putNotYetDefinedEnv')) {
    function putNotYetDefinedEnv(string $key, mixed $value): void
    {
        if (getenv($key) !== false || (! is_scalar($value) && ! is_array($value))) {
            return;
        }

        $formattedValue = formatEnvVarValueOrNull($value);
        if ($formattedValue === null) {
            return;
        }

        putenv(sprintf('%s=%s', $key, $formattedValue));
    }
}
