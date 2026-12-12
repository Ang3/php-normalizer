<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Options;

/**
 * Typed access to resolved options, and validators of common options.
 */
trait OptionsAccessorTrait
{
    /**
     * @param array<string, mixed> $options
     */
    protected static function boolOption(array $options, string $name): bool
    {
        \assert(\is_bool($options[$name] ?? null));

        return $options[$name];
    }

    /**
     * @param array<string, mixed> $options
     */
    protected static function stringOption(array $options, string $name): string
    {
        \assert(\is_string($options[$name] ?? null));

        return $options[$name];
    }

    /**
     * @param array<string, mixed> $options
     */
    protected static function nullableStringOption(array $options, string $name): ?string
    {
        $value = $options[$name] ?? null;
        \assert(null === $value || \is_string($value));

        return $value;
    }

    /**
     * @param array<string, mixed> $options
     */
    protected static function intOption(array $options, string $name): int
    {
        \assert(\is_int($options[$name] ?? null));

        return $options[$name];
    }

    /**
     * @param array<string, mixed> $options
     */
    protected static function nullableIntOption(array $options, string $name): ?int
    {
        $value = $options[$name] ?? null;
        \assert(null === $value || \is_int($value));

        return $value;
    }

    /**
     * @param array<string, mixed> $options
     */
    protected static function nullableNumberOption(array $options, string $name): int|float|null
    {
        $value = $options[$name] ?? null;
        \assert(null === $value || \is_int($value) || \is_float($value));

        return $value;
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return list<string>
     */
    protected static function stringListOption(array $options, string $name): array
    {
        $value = $options[$name] ?? [];
        \assert(\is_array($value));

        return array_values(array_map(static fn (mixed $item): string => \is_string($item) ? $item : '', $value));
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array<array-key, mixed>
     */
    protected static function mapOption(array $options, string $name): array
    {
        $value = $options[$name] ?? [];
        \assert(\is_array($value));

        return $value;
    }

    /**
     * Validator of a regular expression option.
     *
     * @return \Closure(mixed): (string|null)
     */
    protected static function regexValidator(): \Closure
    {
        return static fn (mixed $value): ?string => \is_string($value) && false === @preg_match($value, '')
            ? sprintf('The regular expression "%s" is invalid.', $value)
            : null;
    }

    /**
     * Validator of a timezone identifier option.
     *
     * @return \Closure(mixed): (string|null)
     */
    protected static function timezoneValidator(): \Closure
    {
        return static function (mixed $value): ?string {
            if (!\is_string($value)) {
                return null;
            }

            try {
                new \DateTimeZone($value);
            } catch (\Exception) {
                return sprintf('The timezone "%s" is invalid.', $value);
            }

            return null;
        };
    }
}
