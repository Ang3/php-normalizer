<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Map;

use Ang3\Component\Normalizer\AbstractNormalizer;
use Ang3\Component\Normalizer\Text\StringHelper;

/**
 * Maps source values to target values through a correspondence table.
 *
 * Keys are compared as strings, trimmed (inner spaces collapsed) and case-insensitively by default, and accents can be
 * ignored ($ignoreAccents). $unknown decides what happens to a value
 * missing from the table: "error", "pass" (unchanged), "default" (the $default parameter) or "null". Null is returned
 * unchanged.
 */
final class MapNormalizer extends AbstractNormalizer
{
    /**
     * @param array<array-key, mixed> $map
     */
    public function __construct(
        private readonly array $map,
        private readonly UnknownValue $unknown = UnknownValue::Error,
        private readonly mixed $default = null,
        private readonly bool $caseSensitive = false,
        private readonly bool $trim = true,
        private readonly bool $ignoreAccents = false,
    ) {
    }

    public function normalize(mixed $value): mixed
    {
        if (null === $value) {
            return null;
        }

        $caseSensitive = $this->caseSensitive;
        $trim = $this->trim;
        $ignoreAccents = $this->ignoreAccents;
        $key = $this->normalizeKey($this->stringify($value), $caseSensitive, $trim, $ignoreAccents);

        foreach ($this->map as $source => $target) {
            if ($this->normalizeKey((string) $source, $caseSensitive, $trim, $ignoreAccents) === $key) {
                return $target;
            }
        }

        return match ($this->unknown) {
            UnknownValue::Pass => $value,
            UnknownValue::Default => $this->default,
            UnknownValue::Null => null,
            default => throw $this->invalid($value, 'unmapped_value', sprintf('The value "%s" has no correspondence.', $key)),
        };
    }

    private function normalizeKey(string $key, bool $caseSensitive, bool $trim, bool $ignoreAccents): string
    {
        if ($trim) {
            $key = trim(preg_replace('/\s+/u', ' ', StringHelper::normalizeSpaces($key)) ?? $key);
        }

        if ($ignoreAccents) {
            $key = StringHelper::removeAccents($key);
        }

        return $caseSensitive ? $key : StringHelper::lower($key);
    }
}
