<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Truncate;

use Ang3\Component\Normalizer\AbstractNormalizer;

/**
 * Limits the length of a text value (e.g. to fit a database column), in characters.
 *
 * $ellipsis is appended to a truncated value and counted in the maximum length; with $wordBoundary, the value is cut
 * at the end of the last whole word. Null is returned unchanged.
 */
final class TruncateNormalizer extends AbstractNormalizer
{
    public function __construct(
        private readonly int $maxLength,
        private readonly string $ellipsis = '',
        private readonly bool $wordBoundary = false,
    ) {
        self::check($maxLength > 0, 'maxLength', 'The maximum length must be greater than 0.');
    }

    public function normalize(mixed $value): mixed
    {
        if (null === $value) {
            return null;
        }

        $string = $this->stringify($value);
        $maxLength = $this->maxLength;

        if (self::length($string) <= $maxLength) {
            return $string;
        }

        $ellipsis = $this->ellipsis;
        $keptLength = max(0, $maxLength - self::length($ellipsis));
        $kept = self::substring($string, $keptLength);
        $next = \function_exists('mb_substr') ? mb_substr($string, $keptLength, 1, 'UTF-8') : substr($string, $keptLength, 1);

        // The last word is removed only when it was cut
        if ($this->wordBoundary && 1 !== preg_match('/^\s$/u', $next)) {
            $boundary = preg_replace('/\s+\S*$/u', '', $kept);
            $kept = null === $boundary || '' === $boundary ? $kept : $boundary;
        }

        return self::substring(rtrim($kept).$ellipsis, $maxLength);
    }

    private static function length(string $value): int
    {
        return \function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : \strlen($value);
    }

    private static function substring(string $value, int $length): string
    {
        return \function_exists('mb_substr') ? mb_substr($value, 0, $length, 'UTF-8') : substr($value, 0, $length);
    }
}
