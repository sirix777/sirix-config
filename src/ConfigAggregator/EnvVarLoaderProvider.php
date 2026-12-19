<?php

declare(strict_types=1);

namespace Sirix\Config\ConfigAggregator;

use function loadEnvVarsFromConfig;

readonly class EnvVarLoaderProvider
{
    public function __construct(private string $configPath, private ?array $allowedEnvVars = null) {}

    public function __invoke(): array
    {
        loadEnvVarsFromConfig($this->configPath, $this->allowedEnvVars);

        return [];
    }
}
