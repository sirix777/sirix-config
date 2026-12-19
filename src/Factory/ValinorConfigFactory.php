<?php

declare(strict_types=1);

namespace Sirix\Config\Factory;

use CuyZ\Valinor\Cache\FileSystemCache;
use CuyZ\Valinor\Cache\FileWatchingCache;
use CuyZ\Valinor\Mapper\Source\Source;
use CuyZ\Valinor\Mapper\TreeMapper;
use CuyZ\Valinor\MapperBuilder;
use Psr\Container\ContainerInterface;
use WeakMap;

class ValinorConfigFactory
{
    private const string DEFAULT_CACHE_DIR = 'data/cache/valinor';

    public static function __callStatic(string $name, array $arguments): mixed
    {
        /** @var ContainerInterface $container */
        /** @var string $serviceName */
        [$container, $serviceName] = $arguments;
        $mapper                    = self::getMapper($container);
        $options                   = $container->get($name);

        return $mapper->map($serviceName, Source::array($options)->camelCaseKeys());
    }

    private static function getMapper(ContainerInterface $container): TreeMapper
    {
        /** @var WeakMap<ContainerInterface, TreeMapper> $mappers */
        static $mappers = new WeakMap();

        return $mappers[$container] ??= self::createMapper($container);
    }

    private static function createMapper(ContainerInterface $container): TreeMapper
    {
        $config  = $container->has('config') ? $container->get('config') : [];
        $options = $config['sirix_config']['valinor'] ?? [];
        $builder = (new MapperBuilder())->allowSuperfluousKeys();

        if ($options['cache'] ?? false) {
            $cache = new FileSystemCache($options['cache_directory'] ?? self::DEFAULT_CACHE_DIR);
            if ($options['development_mode'] ?? false) {
                $cache = new FileWatchingCache($cache);
            }

            $builder = $builder->withCache($cache);
        }

        return $builder->mapper();
    }
}
