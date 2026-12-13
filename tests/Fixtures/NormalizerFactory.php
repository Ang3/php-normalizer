<?php

declare(strict_types=1);

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Tests\Fixtures;

use Ang3\Component\Normalizer\Exception\InvalidParameterException;
use Ang3\Component\Normalizer\NormalizerInterface;

/**
 * Builds a normalizer from an array of snake_case options, the way a configuration does: the keys are the parameters of
 * the constructor, and the strings of the enum parameters are their backed values.
 *
 * The declaration of strict types makes the type errors of the parameters exceptions instead of silent conversions.
 */
final class NormalizerFactory
{
    /**
     * @template T of NormalizerInterface
     *
     * @param class-string<T>      $class
     * @param array<string, mixed> $options
     *
     * @return T
     *
     * @throws InvalidParameterException
     */
    public static function create(string $class, array $options = []): NormalizerInterface
    {
        $parameters = [];

        foreach ((new \ReflectionClass($class))->getConstructor()?->getParameters() ?? [] as $parameter) {
            $parameters[$parameter->getName()] = $parameter;
        }

        $arguments = [];

        foreach ($options as $option => $value) {
            $name = lcfirst(str_replace('_', '', ucwords($option, '_')));
            $parameter = $parameters[$name] ?? throw new InvalidParameterException($option, sprintf('The parameter "%s" does not exist.', $option));
            $type = $parameter->getType();
            $enum = $type instanceof \ReflectionNamedType && enum_exists($type->getName()) ? $type->getName() : null;

            if (null !== $enum && \is_string($value) && is_subclass_of($enum, \BackedEnum::class)) {
                $value = $enum::tryFrom($value) ?? throw new InvalidParameterException($option, sprintf('The value must be one of "%s".', implode('", "', array_map(static fn (\BackedEnum $case): string => (string) $case->value, $enum::cases()))));
            }

            $arguments[$name] = $value;
        }

        try {
            return new $class(...$arguments);
        } catch (InvalidParameterException $e) {
            $snake = static fn (string $name): string => strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $name));

            throw new InvalidParameterException($snake($e->parameter()), $e->getMessage(), $snake($e->path()), $e);
        } catch (\TypeError $e) {
            throw new InvalidParameterException('', $e->getMessage(), previous: $e);
        }
    }
}
