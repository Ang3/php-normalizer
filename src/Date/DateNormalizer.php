<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Date;

use Ang3\Component\Normalizer\AbstractNormalizer;
use Ang3\Component\Normalizer\Exception\InvalidParameterException;
use Ang3\Component\Normalizer\Exception\NormalizationException;
use Ang3\Component\Normalizer\Text\StringHelper;

/**
 * Parses a date, a date-time or a time from the most common sources.
 *
 * Accepted values:
 * - strings, tried against each of the $formats in order (PHP date formats, with or without a time part, e.g.
 *   "d/m/Y", "d/m/Y H:i", "d/m/Y H:i:s", "Y-m-d\TH:i:sP", "Ymd", "d.m.y", "j F Y"...). The parts missing from a format
 *   are reset (no current time leaking in). $replacements is applied first, case-insensitively (e.g. localized month
 *   names: {"janvier": "January"}). $nativeFallback finally tries PHP's free-form parser (e.g. "next monday");
 * - integers and floats, read as strings (e.g. 20240115 with "Ymd"), or as spreadsheet serial numbers when
 *   $spreadsheetSerial is "1900" (Excel default) or "1904" (old Mac workbooks), the fraction being the time of day;
 * - DateTimeInterface instances, used as is.
 *
 * Values are cleaned first: invalid UTF-8 bytes, Unicode spaces and typographic dashes, repeated spaces, spaces around
 * the separators between digits ("15 / 01 / 2024").
 *
 * $timezone applies to the values without an explicit offset; $outputTimezone converts the result. $time then
 * forces the time (TimeOfDay): kept, start or end of the day, noon, or $fixedTime ("HH:MM[:SS]") with TimeOfDay::Fixed. With $strict (default), overflowing
 * dates such as 31/02 are rejected. $min / $max bound the result (any date understood by PHP, e.g. "1900-01-01" or
 * "+10 years"). $output: "datetime" (DateTimeImmutable), "string" (formatted with $outputFormat) or "timestamp".
 *
 * Null and empty values are returned as null.
 */
final class DateNormalizer extends AbstractNormalizer
{
    /**
     * @param list<string>             $formats
     * @param array<array-key, string> $replacements
     */
    public function __construct(
        private readonly array $formats = [],
        private readonly string $timezone = 'UTC',
        private readonly ?string $outputTimezone = null,
        private readonly TimeOfDay $time = TimeOfDay::Keep,
        private readonly ?string $fixedTime = null,
        private readonly bool $strict = true,
        private readonly array $replacements = [],
        private readonly bool $nativeFallback = false,
        private readonly ?SpreadsheetSystem $spreadsheetSerial = null,
        private readonly ?string $min = null,
        private readonly ?string $max = null,
        private readonly DateOutput $output = DateOutput::DateTime,
        private readonly string $outputFormat = \DateTimeInterface::ATOM,
    ) {
        self::assertStringList('formats', $formats);
        self::assertStringMap('replacements', $replacements);
        self::assertTimezone('timezone', $timezone);
        self::assertTimezone('outputTimezone', $outputTimezone);
        self::check((TimeOfDay::Fixed === $time) === (null !== $fixedTime), 'fixedTime', 'A fixed time is required with TimeOfDay::Fixed, and only with it.');
        self::check(null === $fixedTime || null !== self::parseFixedTime($fixedTime), 'fixedTime', 'The fixed time must be "HH:MM" or "HH:MM:SS".');
        self::assertNativeDate('min', $min);
        self::assertNativeDate('max', $max);
    }

    /**
     * @throws InvalidParameterException when the date is not understood
     */
    private static function assertNativeDate(string $parameter, ?string $date): void
    {
        if (null === $date) {
            return;
        }

        try {
            new \DateTimeImmutable($date);
        } catch (\Exception $e) {
            throw new InvalidParameterException($parameter, sprintf('The date "%s" is not understood.', $date), previous: $e);
        }
    }

    public function normalize(mixed $value): mixed
    {
        if (null === $value) {
            return null;
        }

        $timezone = new \DateTimeZone($this->timezone);
        $date = $this->parse($value, $timezone);

        if (null === $date) {
            return null;
        }

        $outputTimezone = $this->outputTimezone;

        if (null !== $outputTimezone) {
            $date = $date->setTimezone(new \DateTimeZone($outputTimezone));
        }

        $time = match ($this->time) {
            TimeOfDay::Keep => null,
            TimeOfDay::StartOfDay => [0, 0, 0],
            TimeOfDay::EndOfDay => [23, 59, 59],
            TimeOfDay::Noon => [12, 0, 0],
            TimeOfDay::Fixed => self::parseFixedTime((string) $this->fixedTime),
        };

        if (null !== $time) {
            $date = $date->setTime(...$time);
        }

        $this->checkBounds($value, $date, $timezone);

        return match ($this->output) {
            DateOutput::String => $date->format($this->outputFormat),
            DateOutput::Timestamp => $date->getTimestamp(),
            default => $date,
        };
    }

    private function parse(mixed $value, \DateTimeZone $timezone): ?\DateTimeImmutable
    {
        if ($value instanceof \DateTimeInterface) {
            return \DateTimeImmutable::createFromInterface($value);
        }

        $serialSystem = $this->spreadsheetSerial?->value;

        if (null !== $serialSystem && (\is_int($value) || \is_float($value))) {
            return $this->fromSerial($value, $value, $serialSystem, $timezone);
        }

        $string = $this->stringify($value);

        if (!StringHelper::isUtf8($string)) {
            $string = StringHelper::stripInvalidUtf8($string);
        }

        // Dirty values: Unicode spaces, typographic dashes, repeated spaces
        $string = trim(preg_replace('/\s+/', ' ', StringHelper::normalizePunctuation(StringHelper::normalizeSpaces($string))) ?? $string);
        // "15 / 01 / 2024" gives "15/01/2024"
        $string = preg_replace('/(?<=\d) ?([\/.\-]) ?(?=\d)/', '$1', $string) ?? $string;

        if ('' === $string) {
            return null;
        }

        $replacements = $this->replacements;

        if ([] !== $replacements) {
            // Case-insensitive in any alphabet ("FÉVRIER" as "février")
            foreach ($replacements as $search => $replacement) {
                $string = preg_replace('/'.preg_quote((string) $search, '/').'/iu', str_replace(['\\', '$'], ['\\\\', '\\$'], $replacement), $string) ?? $string;
            }
        }

        $formats = $this->formats;
        $strict = $this->strict;

        foreach ($formats as $format) {
            $date = \DateTimeImmutable::createFromFormat(str_starts_with($format, '!') ? $format : '!'.$format, $string, $timezone);

            if (false !== $date && (!$strict || !self::hasParsingWarnings())) {
                return $date;
            }
        }

        if (null !== $serialSystem && 1 === preg_match('/^\d+([.,]\d+)?$/', $string)) {
            return $this->fromSerial($value, (float) str_replace(',', '.', $string), $serialSystem, $timezone);
        }

        if ($this->nativeFallback) {
            try {
                return new \DateTimeImmutable($string, $timezone);
            } catch (\Exception) {
                // Reported below as an invalid date
            }
        }

        throw $this->invalid($value, 'invalid_date', sprintf('The value "%s" is not a valid date.', $string), ['expected' => implode(' | ', $formats)]);
    }

    private function fromSerial(mixed $value, int|float $serial, string $system, \DateTimeZone $timezone): \DateTimeImmutable
    {
        $days = (int) floor($serial);

        // In the 1900 system, the serial 60 is the 29th of February 1900, which never existed (Lotus 1-2-3 legacy)
        // A serial below 1 (below 0 in the 1904 system) is a time only, without date
        if ($serial < ('1904' === $system ? 0 : 1) || ('1900' === $system && 60 === $days)) {
            throw $this->invalid($value, 'invalid_date', 'The value is not a valid spreadsheet date.', ['expected' => 'spreadsheet serial ('.$system.')']);
        }

        $base = match (true) {
            '1904' === $system => '1904-01-01',
            $days < 60 => '1899-12-31',
            default => '1899-12-30',
        };
        $seconds = (int) round(($serial - $days) * 86400);

        // The fraction is the time displayed by the spreadsheet: set as a time of day, it ignores the daylight saving changes
        return (new \DateTimeImmutable($base, $timezone))
            ->modify(sprintf('+%d days', $days))
            ->setTime(intdiv($seconds, 3600) % 24, intdiv($seconds % 3600, 60), $seconds % 60)
            ->modify(86400 === $seconds ? '+1 day' : '+0 day');
    }

    private function checkBounds(mixed $value, \DateTimeImmutable $date, \DateTimeZone $timezone): void
    {
        $min = $this->min;
        $max = $this->max;

        if (null !== $min && $date < new \DateTimeImmutable($min, $timezone)) {
            throw $this->outOfBounds($value, sprintf('The date must not be before %s.', $min), ['min' => $min]);
        }

        if (null !== $max && $date > new \DateTimeImmutable($max, $timezone)) {
            throw $this->outOfBounds($value, sprintf('The date must not be after %s.', $max), ['max' => $max]);
        }
    }

    /**
     * @param array<string, scalar|null> $details
     */
    private function outOfBounds(mixed $value, string $message, array $details): NormalizationException
    {
        return $this->invalid($value, 'invalid_date', $message, $details);
    }

    /**
     * @return array{int, int, int}|null the hours, minutes and seconds, null when the time is invalid
     */
    private static function parseFixedTime(string $time): ?array
    {
        return 1 === preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $time, $matches)
            ? [(int) $matches[1], (int) $matches[2], (int) ($matches[3] ?? 0)]
            : null;
    }

    private static function hasParsingWarnings(): bool
    {
        $errors = \DateTimeImmutable::getLastErrors();

        return false !== $errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0);
    }
}
