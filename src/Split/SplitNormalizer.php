<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Split;

use Ang3\Component\Normalizer\AbstractNormalizer;
use Ang3\Component\Normalizer\Text\StringHelper;

/**
 * Splits a text value into parts, e.g. "a@x.com; b@y.com" or "Red|Green|Blue".
 *
 * - $separators: separator strings (default: ",", ";" and "|"), or $pattern: a regular expression;
 * - $trim and $removeEmpty clean the parts (both enabled by default);
 * - $index: returns only one part (0 for the first one, -1 for the last one), null when it does not exist; without
 *   index, the list of the parts is returned.
 *
 * Null and empty values are returned as null.
 */
final class SplitNormalizer extends AbstractNormalizer
{
    /**
     * @param list<string> $separators
     */
    public function __construct(
        private readonly array $separators = [',', ';', '|'],
        private readonly ?string $pattern = null,
        private readonly bool $trim = true,
        private readonly bool $removeEmpty = true,
        private readonly ?int $index = null,
    ) {
        self::assertStringList('separators', $separators);
        self::assertRegex('pattern', $pattern);
    }

    public function normalize(mixed $value): mixed
    {
        if (null === $value) {
            return null;
        }

        $string = $this->stringify($value);

        if ('' === trim(StringHelper::normalizeSpaces($string))) {
            return null;
        }

        $pattern = $this->pattern;

        if (null === $pattern) {
            $separators = array_values(array_filter($this->separators, static fn (string $separator): bool => '' !== $separator));
            $pattern = [] === $separators ? null : '/'.implode('|', array_map(static fn (string $separator): string => preg_quote($separator, '/'), $separators)).'/u';
        }

        $parts = null === $pattern ? [$string] : (preg_split($pattern, $string) ?: [$string]);

        if ($this->trim) {
            $parts = array_map(static fn (string $part): string => trim(StringHelper::normalizeSpaces($part)), $parts);
        }

        if ($this->removeEmpty) {
            $parts = array_filter($parts, static fn (string $part): bool => '' !== $part);
        }

        $parts = array_values($parts);
        $index = $this->index;

        if (null === $index) {
            return $parts;
        }

        return $parts[$index < 0 ? \count($parts) + $index : $index] ?? null;
    }
}
