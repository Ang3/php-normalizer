<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Ascii;

use Ang3\Component\Normalizer\AbstractNormalizer;
use Ang3\Component\Normalizer\Text\StringHelper;

/**
 * Transliterates a text value to ASCII, e.g. for codes or for systems not supporting accents ("Élodie Œuvre" →
 * "Elodie OEuvre").
 *
 * Accents are removed (with ext-intl when loaded, else with a table of Latin characters) and typographic punctuation is
 * normalized; $remaining decides what happens to the characters still not ASCII: "remove" (default), "replace" (by
 * $replacement) or "keep". Null is returned unchanged.
 */
final class AsciiNormalizer extends AbstractNormalizer
{
    public function __construct(
        private readonly RemainingCharacters $remaining = RemainingCharacters::Remove,
        private readonly string $replacement = '?',
    ) {
    }

    public function normalize(mixed $value): mixed
    {
        if (null === $value) {
            return null;
        }

        $string = StringHelper::removeAccents(StringHelper::normalizePunctuation(StringHelper::normalizeSpaces($this->stringify($value))));

        return match ($this->remaining) {
            RemainingCharacters::Keep => $string,
            RemainingCharacters::Replace => preg_replace('/[^\x00-\x7F]/u', $this->replacement, $string) ?? $string,
            default => preg_replace('/[^\x00-\x7F]/u', '', $string) ?? $string,
        };
    }
}
