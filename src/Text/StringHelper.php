<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Text;

use Symfony\Component\String\UnicodeString;

use function Symfony\Component\String\u;

/**
 * String operations for dirty data: Unicode spaces and invisible characters, typographic punctuation, accents,
 * transliteration, invalid encodings and case changes.
 *
 * The Unicode operations rely on symfony/string; the values which are not valid UTF-8 fall back on byte functions.
 */
final class StringHelper
{
    /**
     * Unicode spaces commonly found in exported files, besides the ASCII whitespace: replaced by regular spaces.
     */
    public const UNICODE_SPACES = [
        "\u{00A0}", // no-break space
        "\u{1680}",
        "\u{2000}", "\u{2001}", "\u{2002}", "\u{2003}", "\u{2004}", "\u{2005}", "\u{2006}",
        "\u{2007}", // figure space
        "\u{2008}",
        "\u{2009}", // thin space
        "\u{200A}",
        "\u{202F}", // narrow no-break space
        "\u{205F}",
        "\u{3000}",
    ];

    /**
     * Invisible characters (zero width, byte order mark, soft hyphen): removed, since they never separate words.
     */
    public const INVISIBLE_CHARACTERS = [
        "\u{00AD}", // soft hyphen
        "\u{200B}", // zero width space
        "\u{200C}", // zero width non-joiner
        "\u{200D}", // zero width joiner
        "\u{2060}", // word joiner
        "\u{FEFF}", // byte order mark / zero width no-break space
    ];

    /**
     * Typographic punctuation and its plain equivalent.
     */
    public const TYPOGRAPHIC_PUNCTUATION = [
        "\u{2018}" => "'", "\u{2019}" => "'", "\u{201A}" => "'", "\u{201B}" => "'", "\u{2032}" => "'",
        "\u{201C}" => '"', "\u{201D}" => '"', "\u{201E}" => '"', "\u{00AB}" => '"', "\u{00BB}" => '"', "\u{2033}" => '"',
        "\u{2010}" => '-', "\u{2011}" => '-', "\u{2012}" => '-', "\u{2013}" => '-', "\u{2014}" => '-', "\u{2212}" => '-',
        "\u{2026}" => '...',
    ];

    public static function upper(string $value): string
    {
        return self::isUtf8($value) ? u($value)->upper()->toString() : strtoupper($value);
    }

    public static function lower(string $value): string
    {
        return self::isUtf8($value) ? u($value)->lower()->toString() : strtolower($value);
    }

    /**
     * Upper-cases the first character, leaving the others unchanged.
     */
    public static function capitalize(string $value): string
    {
        return self::isUtf8($value) ? u($value)->title()->toString() : ucfirst($value);
    }

    /**
     * Lower-cases the value, then upper-cases the first character and every character following a delimiter.
     */
    public static function title(string $value, string $delimiters): string
    {
        if (!self::isUtf8($value) || !self::isUtf8($delimiters)) {
            return ucwords(strtolower($value), $delimiters);
        }

        $characters = u(self::lower($value))->chunk();
        $delimiterCharacters = array_map('strval', u($delimiters)->chunk());
        $capitalizeNext = true;
        $title = '';

        foreach ($characters as $character) {
            $character = $character->toString();
            $title .= $capitalizeNext ? self::upper($character) : $character;
            $capitalizeNext = \in_array($character, $delimiterCharacters, true);
        }

        return $title;
    }

    /**
     * Replaces the Unicode spaces by regular spaces and removes the invisible characters.
     */
    public static function normalizeSpaces(string $value): string
    {
        return str_replace(self::INVISIBLE_CHARACTERS, '', str_replace(self::UNICODE_SPACES, ' ', $value));
    }

    /**
     * Replaces typographic quotes, dashes, minus signs and ellipses by their plain equivalent.
     */
    public static function normalizePunctuation(string $value): string
    {
        return strtr($value, self::TYPOGRAPHIC_PUNCTUATION);
    }

    /**
     * Removes the accents of the Latin letters ("Élodie" gives "Elodie", "Øre" gives "Ore"), with symfony/string: the
     * diacritics following a Latin letter are removed from the canonical decomposition, and the Latin letters without
     * decomposition ("Ø", "Æ", "Ł"...) are transliterated. The other scripts are kept unchanged (in their composed form).
     */
    public static function removeAccents(string $value): string
    {
        if (!self::isUtf8($value) || 1 !== preg_match('/[^\x00-\x7F]/', $value)) {
            return $value;
        }

        $value = u($value)->normalize(UnicodeString::NFD)->toString();
        $value = (string) preg_replace('/(\p{Latin})\p{Mn}+/u', '$1', $value);
        $value = u($value)->normalize(UnicodeString::NFC)->toString();

        return (string) preg_replace_callback('/[\x{00C0}-\x{024F}\x{1E00}-\x{1EFF}]/u', static function (array $matches): string {
            $ascii = u($matches[0])->ascii()->toString();

            // A transliteration made of letters only: "?" or "*" (iconv on musl) means none
            return 1 === preg_match('/^[A-Za-z]+$/', $ascii) ? $ascii : $matches[0];
        }, $value);
    }

    /**
     * Transliterates to ASCII with symfony/string ("Œuvre" gives "OEuvre", "ß" gives "ss"); the characters without
     * transliteration are given to $remaining (removed by default). ext-intl extends the transliteration to the
     * non-Latin scripts.
     *
     * @param (\Closure(string): string)|null $remaining
     */
    public static function toAscii(string $value, ?\Closure $remaining = null): string
    {
        if (!self::isUtf8($value)) {
            $value = self::stripInvalidUtf8($value);
        }

        $ascii = preg_replace_callback('/[^\x00-\x7F]/u', static function (array $matches) use ($remaining): string {
            $ascii = u($matches[0])->ascii()->toString();

            // "?" or "*" (iconv on musl) means no transliteration
            if ('' !== $ascii && 1 !== preg_match('/[?*]/', $ascii)) {
                return $ascii;
            }

            return null === $remaining ? '' : $remaining($matches[0]);
        }, $value);

        // The value is well-formed UTF-8 at this point: a failure would be a bug, never a reason to lose the value
        return $ascii ?? throw new \LogicException(sprintf('The transliteration failed: %s.', preg_last_error_msg()));
    }

    public static function isUtf8(string $value): bool
    {
        return 1 === preg_match('//u', $value);
    }

    /**
     * Converts a string to UTF-8 from the given encoding (e.g. "Windows-1252").
     *
     * @return string|null null when the conversion fails
     */
    public static function convertToUtf8(string $value, string $encoding): ?string
    {
        try {
            $converted = mb_convert_encoding($value, 'UTF-8', $encoding);
        } catch (\ValueError) {
            return null;
        }

        return \is_string($converted) && self::isUtf8($converted) ? $converted : null;
    }

    /**
     * Removes the bytes which are not valid UTF-8.
     */
    public static function stripInvalidUtf8(string $value): string
    {
        if (self::isUtf8($value)) {
            return $value;
        }

        // Keeps the well-formed UTF-8 sequences only: no overlong forms, no surrogates, nothing beyond U+10FFFF
        preg_match_all('/[\x00-\x7F]|[\xC2-\xDF][\x80-\xBF]|\xE0[\xA0-\xBF][\x80-\xBF]|[\xE1-\xEC\xEE\xEF][\x80-\xBF]{2}|\xED[\x80-\x9F][\x80-\xBF]|\xF0[\x90-\xBF][\x80-\xBF]{2}|[\xF1-\xF3][\x80-\xBF]{3}|\xF4[\x80-\x8F][\x80-\xBF]{2}/', $value, $matches);

        return implode('', $matches[0]);
    }
}
