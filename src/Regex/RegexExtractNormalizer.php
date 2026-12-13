<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Regex;

use Ang3\Component\Normalizer\AbstractNormalizer;
use Ang3\Component\Normalizer\OnInvalid;
use Ang3\Component\Normalizer\Text\StringHelper;

/**
 * Extracts a part of a text value with a regular expression (e.g. a zip code out of a "zip code + city" column).
 *
 * $group is the index or the name of the capturing group to return (0: the whole match). $onNoMatch decides what
 * happens when the pattern does not match: "error", "null" or "pass" (unchanged). Null is returned unchanged.
 */
final class RegexExtractNormalizer extends AbstractNormalizer
{
    public function __construct(
        private readonly string $pattern,
        private readonly int|string $group = 0,
        private readonly OnInvalid $onNoMatch = OnInvalid::Error,
        private readonly bool $trim = true,
        private readonly bool $emptyToNull = true,
    ) {
        self::assertRegex('pattern', $pattern);
        self::check(\is_string($group) ? '' !== $group : $group >= 0, 'group', 'The group must be a positive index or a name.');
    }

    public function normalize(mixed $value): mixed
    {
        if (null === $value) {
            return null;
        }

        $string = $this->stringify($value);
        $pattern = $this->pattern;
        $group = $this->group;

        if (1 !== preg_match($pattern, $string, $matches)) {
            return match ($this->onNoMatch) {
                OnInvalid::Null => null,
                OnInvalid::Pass => $value,
                default => throw $this->invalid($value, 'pattern_mismatch', 'The value does not match the expected pattern.', ['pattern' => $pattern]),
            };
        }

        $extracted = $matches[$group] ?? '';

        if ($this->trim) {
            $extracted = trim(StringHelper::normalizeSpaces($extracted));
        }

        return '' === $extracted && $this->emptyToNull ? null : $extracted;
    }
}
