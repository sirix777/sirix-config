<?php

declare(strict_types=1);

namespace SirixTest\Config\Factory;

use CuyZ\Valinor\Mapper\MappingError;
use FilesystemIterator;
use Laminas\ServiceManager\ServiceManager;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Sirix\Config\Factory\ValinorConfigFactory;
use SirixTest\Config\Model\FooModel;

use function bin2hex;
use function is_dir;
use function random_bytes;
use function rmdir;
use function sys_get_temp_dir;
use function unlink;

class ValinorConfigFactoryTest extends TestCase
{
    #[Test, DataProvider('provideConfigs')]
    public function mapsObjectAsExpected(array $config, string $configKey, callable $assert): void
    {
        $serviceManager = new ServiceManager([
            'services' => [
                $configKey => $config,
            ],
        ]);

        $result = ValinorConfigFactory::{$configKey}($serviceManager, FooModel::class);

        self::assertInstanceOf(FooModel::class, $result);
        $assert($result);
    }

    public static function provideConfigs(): iterable
    {
        yield 'ignored keys' => [
            [
                'foo'                  => 'the_value',
                'this_will_be_ignored' => 'bar',
            ],
            'config',
            function(FooModel $model): void {
                self::assertEquals('the_value', $model->foo);
                self::assertEquals(30, $model->withCamelCase);
                self::assertFalse($model->bar);
                self::assertEmpty($model->listOfStuff);
                self::assertEmpty($model->listOfNumbers);
            },
        ];

        yield 'lists' => [
            [
                'foo'           => 'bar',
                'listOfStuff'   => ['foo', 'bar'],
                'listOfNumbers' => [5.5, 8.3],
            ],
            'foo',
            function(FooModel $model): void {
                self::assertEquals('bar', $model->foo);
                self::assertEquals(['foo', 'bar'], $model->listOfStuff);
                self::assertEquals([5.5, 8.3], $model->listOfNumbers);
            },
        ];

        yield 'camelCase mapping' => [
            [
                'foo'             => 'bar',
                'with_camel_case' => 200,
                'list of stuff'   => ['foo', 'bar'],
                'list-of-numbers' => [5.5, 8.3],
            ],
            'foo',
            function(FooModel $model): void {
                self::assertEquals('bar', $model->foo);
                self::assertEquals(['foo', 'bar'], $model->listOfStuff);
                self::assertEquals([5.5, 8.3], $model->listOfNumbers);
            },
        ];
    }

    #[Test, DataProvider('provideInvalidConfig')]
    public function throwsExceptionWhenTryingToMapInvalidData(array $config): void
    {
        $serviceManager = new ServiceManager([
            'services' => [
                'config' => $config,
            ],
        ]);

        $this->expectException(MappingError::class);
        ValinorConfigFactory::config($serviceManager, FooModel::class);
    }

    public static function provideInvalidConfig(): iterable
    {
        yield 'missing required prop' => [[]];

        yield 'invalid type' => [[
            'foo'           => 'bar',
            'withCamelCase' => 'foo',
        ]];

        yield 'invalid list type' => [[
            'foo'         => 'bar',
            'listOfStuff' => 'foo',
        ]];

        yield 'invalid list inner type' => [[
            'foo'         => 'bar',
            'listOfStuff' => [true, false, 1],
        ]];
    }

    #[Test]
    public function cacheSettingsAreReadPerContainer(): void
    {
        $cacheDir = sys_get_temp_dir() . '/sirix-config-' . bin2hex(random_bytes(8));

        try {
            ValinorConfigFactory::foo($this->containerWithCache(false, $cacheDir), FooModel::class);
            self::assertDirectoryDoesNotExist($cacheDir);

            ValinorConfigFactory::foo($this->containerWithCache(true, $cacheDir), FooModel::class);
            self::assertDirectoryExists($cacheDir);
        } finally {
            $this->removeDirectory($cacheDir);
        }
    }

    private function containerWithCache(bool $cache, string $cacheDir): ServiceManager
    {
        return new ServiceManager([
            'services' => [
                'config' => [
                    'sirix_config' => [
                        'valinor' => [
                            'cache'           => $cache,
                            'cache_directory' => $cacheDir,
                        ],
                    ],
                ],
                'foo'    => [
                    'foo' => 'bar',
                ],
            ],
        ]);
    }

    private function removeDirectory(string $directory): void
    {
        if (! is_dir($directory)) {
            return;
        }

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }

        rmdir($directory);
    }
}
