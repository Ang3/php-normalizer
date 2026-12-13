<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\KeepCharacters;

use Ang3\Component\Normalizer\AbstractNormalizer;
use Ang3\Component\Normalizer\Text\StringHelper;

/**
 * Keeps only some kinds of characters, e.g. the digits of a code or of a reference ("N° 12-345 B" → "12345").
 *
 * $keep: "digits", "letters" (any alphabet) or "alphanumeric"; $extra lists other characters to keep (e.g. "+" or
 * " "). $emptyToNull (default) returns null when nothing is kept. Null is returned unchanged.
 */
final class KeepCharactersNormalizer extends AbstractNormalizer
{
    public function __construct(
        private readonly CharacterSet $keep,
        private readonly string $extra = '',
        private readonly bool $emptyToNull = true,
    ) {
    }

    public function normalize(mixed $value): mixed
    {
        if (null === $value) {
            return null;
        }

        $class = match ($this->keep) {
            // The combining marks belong to the letters ("é" decomposed, Devanagari vowels); the digits are ASCII
            CharacterSet::Digits => '0-9',
            CharacterSet::Letters => '\p{L}\p{M}',
            CharacterSet::Alphanumeric => '\p{L}\p{M}0-9',
        };
        $extra = preg_quote($this->extra, '/');
        $string = StringHelper::normalizeSpaces($this->stringify($value));
        $string = preg_replace(sprintf('/[^%s%s]/u', $class, $extra), '', $string) ?? preg_replace(sprintf('/[^%s%s]/', str_replace(['\p{L}', '\p{M}'], ['a-zA-Z', ''], $class), $extra), '', $string) ?? '';

        return '' === $string && $this->emptyToNull ? null : $string;
    }
}
