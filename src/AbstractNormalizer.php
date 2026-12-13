<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer;

use Ang3\Component\Normalizer\Exception\InvalidParameterException;
use Ang3\Component\Normalizer\Exception\NormalizationException;
use Ang3\Component\Normalizer\Exception\UnsupportedValueException;

/**
 * Helpers for the normalizers: conversion of the values to strings, errors carrying the class of the normalizer, and
 * validation of the constructor parameters.
 */
abstract class AbstractNormalizer implements NormalizerInterface
{
    /**
     * Converts a scalar or Stringable value to a string, booleans becoming "1" or "0".
     *
     * @throws UnsupportedValueException
     */
    protected function stringify(mixed $value): string
    {
        return match (true) {
            \is_string($value) => $value,
            \is_int($value), \is_float($value) => (string) $value,
            \is_bool($value) => $value ? '1' : '0',
            $value instanceof \Stringable => (string) $value,
            default => throw new UnsupportedValueException($value, 'a scalar value', static::class),
        };
    }

    /**
     * Builds the exception of an invalid value, carrying the class of the normalizer.
     *
     * @param array<string, scalar|null> $details
     */
    protected function invalid(mixed $value, string $code, string $message, array $details = []): NormalizationException
    {
        return new NormalizationException($message, $value, $code, static::class, $details);
    }

    /**
     * @throws InvalidParameterException when the condition is false
     */
    protected static function check(bool $condition, string $parameter, string $message, ?string $path = null): void
    {
        if (!$condition) {
            throw new InvalidParameterException($parameter, $message, $path);
        }
    }

    /**
     * @param array<array-key, mixed>|null $list
     *
     * @phpstan-assert list<string>|null $list
     *
     * @throws InvalidParameterException
     */
    protected static function assertStringList(string $parameter, ?array $list): void
    {
        self::assertList($parameter, $list, 'string', static fn (mixed $item): bool => \is_string($item));
    }

    /**
     * @param array<array-key, mixed>|null $list
     *
     * @phpstan-assert list<int>|null $list
     *
     * @throws InvalidParameterException
     */
    protected static function assertIntList(string $parameter, ?array $list): void
    {
        self::assertList($parameter, $list, 'int', static fn (mixed $item): bool => \is_int($item));
    }

    /**
     * @param array<array-key, mixed> $map
     *
     * @phpstan-assert array<array-key, string> $map
     *
     * @throws InvalidParameterException
     */
    protected static function assertStringMap(string $parameter, array $map): void
    {
        foreach ($map as $key => $item) {
            self::check(\is_string($item), $parameter, sprintf('Expected a string, got "%s".', get_debug_type($item)), sprintf('%s.%s', $parameter, $key));
        }
    }

    /**
     * @throws InvalidParameterException when the regular expression is invalid
     */
    protected static function assertRegex(string $parameter, ?string $pattern): void
    {
        self::check(null === $pattern || false !== @preg_match($pattern, ''), $parameter, sprintf('The regular expression "%s" is invalid.', $pattern));
    }

    /**
     * @throws InvalidParameterException when the timezone is unknown
     */
    protected static function assertTimezone(string $parameter, ?string $timezone): void
    {
        if (null === $timezone) {
            return;
        }

        try {
            new \DateTimeZone($timezone);
        } catch (\Exception $e) {
            throw new InvalidParameterException($parameter, sprintf('The timezone "%s" is unknown.', $timezone), previous: $e);
        }
    }

    /**
     * @param array<array-key, mixed>|null $list
     * @param \Closure(mixed): bool        $accepts
     *
     * @throws InvalidParameterException
     */
    private static function assertList(string $parameter, ?array $list, string $type, \Closure $accepts): void
    {
        if (null === $list) {
            return;
        }

        self::check(array_is_list($list), $parameter, 'Expected a list.');

        foreach ($list as $index => $item) {
            self::check($accepts($item), $parameter, sprintf('Expected a value of type "%s", got "%s".', $type, get_debug_type($item)), sprintf('%s[%d]', $parameter, $index));
        }
    }
}
