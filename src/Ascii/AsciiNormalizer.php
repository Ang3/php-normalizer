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
 * The transliteration relies on symfony/string (with ext-intl, it covers the non-Latin scripts too) and typographic
 * punctuation is normalized; $remaining decides what happens to the characters still not ASCII: "replace" (default, by
 * $replacement, so that the loss stays visible), "remove" or "keep". Null is returned unchanged.
 */
final class AsciiNormalizer extends AbstractNormalizer
{
    public function __construct(
        private readonly RemainingCharacters $remaining = RemainingCharacters::Replace,
        private readonly string $replacement = '?',
    ) {
    }

    public function normalize(mixed $value): mixed
    {
        if (null === $value) {
            return null;
        }

        $string = StringHelper::normalizePunctuation(StringHelper::normalizeSpaces($this->stringify($value)));

        return StringHelper::toAscii($string, match ($this->remaining) {
            RemainingCharacters::Keep => static fn (string $character): string => $character,
            RemainingCharacters::Replace => fn (): string => $this->replacement,
            RemainingCharacters::Remove => null,
        });
    }
}
