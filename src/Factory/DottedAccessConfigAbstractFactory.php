<?php

declare(strict_types=1);

namespace Sirix\Config\Factory;

use ArrayAccess;
use Laminas\ServiceManager\Exception\ServiceNotCreatedException;
use Laminas\ServiceManager\Factory\AbstractFactoryInterface;
use Psr\Container\ContainerInterface;
use Sirix\Config\Exception\InvalidArgumentException;

use function array_key_exists;
use function array_shift;
use function explode;
use function is_array;
use function sprintf;
use function str_contains;

class DottedAccessConfigAbstractFactory implements AbstractFactoryInterface
{
    /**
     * @param string $requestedName
     *
     * @todo Add native type when servicemanager 3 is no longer supported
     */
    public function __invoke(ContainerInterface $container, $requestedName, ?array $options = null): mixed
    {
        $parts       = explode('.', $requestedName);
        $serviceName = array_shift($parts);
        if (! $container->has($serviceName)) {
            throw new ServiceNotCreatedException(sprintf(
                'Defined service "%s" could not be found in container after resolving dotted expression "%s".',
                $serviceName,
                $requestedName,
            ));
        }

        $array = $container->get($serviceName);
        if (! is_array($array) && ! $array instanceof ArrayAccess) {
            throw new ServiceNotCreatedException(sprintf(
                'Defined service "%s" does not return an array or ArrayAccess after resolving dotted expression "%s".',
                $serviceName,
                $requestedName,
            ));
        }

        return $this->readKeysFromArray($parts, $array);
    }

    /**
     * @param string $requestedName
     *
     * @todo Add native type when servicemanager 3 is no longer supported
     */
    public function canCreate(ContainerInterface $container, $requestedName): bool
    {
        return str_contains($requestedName, '.');
    }

    /**
     * @param array|ArrayAccess<string, mixed> $array
     *
     * @throws InvalidArgumentException
     */
    private function readKeysFromArray(array $keys, array|ArrayAccess $array): mixed
    {
        $value = $array;
        foreach ($keys as $key) {
            // As soon as one of the provided keys is not found, throw an exception
            if ((! is_array($value) && ! $value instanceof ArrayAccess) || ! $this->keyExists($key, $value)) {
                throw new InvalidArgumentException(sprintf(
                    'The key "%s" provided in the dotted notation could not be found in the array service',
                    $key,
                ));
            }

            $value = $value[$key];
        }

        return $value;
    }

    /**
     * @param array|ArrayAccess<string, mixed> $array
     */
    private function keyExists(string $key, array|ArrayAccess $array): bool
    {
        return is_array($array) ? array_key_exists($key, $array) : $array->offsetExists($key);
    }
}
