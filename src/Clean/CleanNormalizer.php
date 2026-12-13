<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Clean;

use Ang3\Component\Normalizer\AbstractNormalizer;
use Ang3\Component\Normalizer\Text\StringHelper;

/**
 * Cleans a text value: invalid encoding, Unicode spaces and invisible characters, typographic punctuation, control
 * characters, line breaks, whitespace, spreadsheet text markers, null markers and empty values.
 *
 * Scalars and Stringable objects are converted to strings first; null is returned unchanged.
 */
final class CleanNormalizer extends AbstractNormalizer
{
    /**
     * @param list<string> $nullValues
     */
    public function __construct(
        private readonly InvalidUtf8 $invalidUtf8 = InvalidUtf8::Convert,
        private readonly string $sourceEncoding = 'Windows-1252',
        private readonly bool $trim = true,
        private readonly string $characters = " \t\n\r\0\x0B",
        private readonly bool $unicodeSpaces = true,
        private readonly bool $normalizePunctuation = false,
        private readonly bool $removeControlCharacters = false,
        private readonly bool $removeLineBreaks = false,
        private readonly bool $collapseWhitespace = false,
        private readonly bool $stripLeadingApostrophe = false,
        private readonly array $nullValues = [],
        private readonly bool $nullValuesCaseSensitive = false,
        private readonly bool $emptyToNull = true,
    ) {
        self::assertStringList('nullValues', $nullValues);
        self::check(\in_array(strtolower($sourceEncoding), array_map('strtolower', mb_list_encodings()), true), 'sourceEncoding', sprintf('The encoding "%s" is unknown.', $sourceEncoding));
    }

    public function normalize(mixed $value): mixed
    {
        if (null === $value) {
            return null;
        }

        $value = $this->fixEncoding($this->stringify($value));

        if ($this->unicodeSpaces) {
            $value = StringHelper::normalizeSpaces($value);
        }

        if ($this->normalizePunctuation) {
            $value = StringHelper::normalizePunctuation($value);
        }

        if ($this->removeControlCharacters) {
            // Keeps tabs and line breaks, handled by the dedicated parameters
            $value = preg_replace('/[^\P{Cc}\t\n\r]/u', '', $value) ?? preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value) ?? $value;
        }

        if ($this->removeLineBreaks) {
            $value = str_replace(["\r\n", "\r", "\n"], ' ', $value);
        }

        if ($this->collapseWhitespace) {
            $value = preg_replace('/\s+/u', ' ', $value) ?? preg_replace('/\s+/', ' ', $value) ?? $value;
        }

        if ($this->trim) {
            $value = trim($value, $this->characters);
        }

        // Spreadsheets prefix with an apostrophe the values to keep as text (e.g. "'0123")
        if ($this->stripLeadingApostrophe && str_starts_with($value, "'")) {
            $value = substr($value, 1);
        }

        if ($this->isNullMarker($value, $this->nullValues, $this->nullValuesCaseSensitive)) {
            return null;
        }

        return '' === $value && $this->emptyToNull ? null : $value;
    }

    /**
     * Fixes a value which is not valid UTF-8: converted from the source encoding, or stripped of its invalid bytes.
     */
    private function fixEncoding(string $value): string
    {
        $mode = $this->invalidUtf8->value;

        if ('keep' === $mode || StringHelper::isUtf8($value)) {
            return $value;
        }

        if ('convert' === $mode) {
            $converted = StringHelper::convertToUtf8($value, $this->sourceEncoding);

            if (null !== $converted) {
                return $converted;
            }
        }

        return StringHelper::stripInvalidUtf8($value);
    }

    /**
     * @param list<string> $markers
     */
    private function isNullMarker(string $value, array $markers, bool $caseSensitive): bool
    {
        if (!$caseSensitive) {
            $value = StringHelper::lower($value);
            $markers = array_map(StringHelper::lower(...), $markers);
        }

        return \in_array($value, $markers, true);
    }
}
