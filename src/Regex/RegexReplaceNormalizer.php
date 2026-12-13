<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Regex;

use Ang3\Component\Normalizer\AbstractNormalizer;

/**
 * Replaces the parts of a text value matching a regular expression ($replacement may use $1, ${name}...).
 *
 * $limit caps the number of replacements (-1: no limit). Null is returned unchanged.
 */
final class RegexReplaceNormalizer extends AbstractNormalizer
{
    public function __construct(
        private readonly string $pattern,
        private readonly string $replacement = '',
        private readonly int $limit = -1,
    ) {
        self::assertRegex('pattern', $pattern);
        self::check($limit > 0 || -1 === $limit, 'limit', 'The limit must be a positive integer, or -1 for no limit.');
    }

    public function normalize(mixed $value): mixed
    {
        if (null === $value) {
            return null;
        }

        $pattern = $this->pattern;
        $result = preg_replace($pattern, $this->replacement, $this->stringify($value), $this->limit);

        if (null === $result) {
            throw $this->invalid($value, 'pattern_mismatch', sprintf('The value could not be processed by the pattern: %s.', preg_last_error_msg()), ['pattern' => $pattern]);
        }

        return $result;
    }
}
