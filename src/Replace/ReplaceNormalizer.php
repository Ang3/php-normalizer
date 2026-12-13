<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Replace;

use Ang3\Component\Normalizer\AbstractNormalizer;

/**
 * Replaces substrings by others, without regular expression, e.g. {"St ": "Saint ", "Av.": "Avenue"}.
 *
 * The replacements are applied in their order. Use "regex_replace" for patterns, "map" for whole values. Null is
 * returned unchanged.
 */
final class ReplaceNormalizer extends AbstractNormalizer
{
    /**
     * @param array<array-key, string> $replacements
     */
    public function __construct(
        private readonly array $replacements,
        private readonly bool $caseSensitive = true,
    ) {
        self::assertStringMap('replacements', $replacements);
    }

    public function normalize(mixed $value): mixed
    {
        if (null === $value) {
            return null;
        }

        $string = $this->stringify($value);
        $caseSensitive = $this->caseSensitive;

        foreach ($this->replacements as $search => $replacement) {
            $search = (string) $search;

            if ('' === $search || !\is_string($replacement)) {
                continue;
            }

            $string = $caseSensitive ? str_replace($search, $replacement, $string) : str_ireplace($search, $replacement, $string);
        }

        return $string;
    }
}
