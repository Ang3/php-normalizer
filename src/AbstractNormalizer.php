<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer;

use Ang3\Component\Normalizer\Exception\NormalizationException;
use Ang3\Component\Normalizer\Exception\UnsupportedValueException;
use Ang3\Component\Normalizer\Options\OptionsAccessorTrait;

/**
 * Base of the normalizers: the options are resolved once per set of options (bounded cache), then the value is
 * processed with the resolved options.
 */
abstract class AbstractNormalizer implements NormalizerInterface
{
    use OptionsAccessorTrait;

    /**
     * Beyond this number of sets of options, the cache of the resolved options is cleared: the memory stays constant.
     */
    private const MAX_RESOLVED_OPTIONS = 64;

    /**
     * @var array<string, array<string, mixed>>
     */
    private array $resolvedOptions = [];

    final public function normalize(mixed $value, array $options = []): mixed
    {
        return $this->process($value, $this->resolveOptions($options));
    }

    /**
     * Normalizes the value with resolved options.
     *
     * @param array<string, mixed> $options
     *
     * @throws NormalizationException
     */
    abstract protected function process(mixed $value, array $options): mixed;

    /**
     * @param array<array-key, mixed> $options
     *
     * @return array<string, mixed>
     */
    protected function resolveOptions(array $options): array
    {
        try {
            $key = serialize($options);
        } catch (\Throwable) {
            // Options which cannot be serialized (e.g. closures) are resolved on each call
            return $this->optionsSchema()->resolve($options);
        }

        if (!isset($this->resolvedOptions[$key]) && \count($this->resolvedOptions) >= self::MAX_RESOLVED_OPTIONS) {
            $this->resolvedOptions = [];
        }

        return $this->resolvedOptions[$key] ??= $this->optionsSchema()->resolve($options);
    }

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
            default => throw new UnsupportedValueException($value, 'a scalar value', $this->name()),
        };
    }

    /**
     * Builds the exception of an invalid value, carrying the name of the normalizer.
     *
     * @param array<string, scalar|null> $details
     */
    protected function invalid(mixed $value, string $code, string $message, array $details = []): NormalizationException
    {
        return new NormalizationException($message, $value, $code, $this->name(), $details);
    }
}
