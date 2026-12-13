<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Iban;

use Ang3\Component\Normalizer\AbstractNormalizer;
use Ang3\Component\Normalizer\OnInvalid;
use Ang3\Component\Normalizer\Text\StringHelper;

/**
 * Cleans IBANs and validates them against the SWIFT IBAN registry maintained by globalcitizen/php-iban: the country, the
 * length and the format of each country, and the check digits (modulo 97).
 *
 * Dirty values are cleaned first: spaces (Unicode ones included), invisible characters, dashes, dots, an "IBAN" prefix,
 * lower case.
 *
 * - $countries: accepted country codes (all by default);
 * - $format: "compact" (default, e.g. "FR7630006000011234567890189") or "print" (groups of four characters);
 * - $onInvalid: "error" (default), "null" or "pass" (the cleaned value is returned unchanged).
 *
 * Null and empty values are returned as null.
 */
final class IbanNormalizer extends AbstractNormalizer
{
    /**
     * @var list<string>
     */
    private readonly array $acceptedCountries;

    /**
     * @param list<string> $countries
     */
    public function __construct(
        private readonly array $countries = [],
        private readonly IbanFormat $format = IbanFormat::Compact,
        private readonly OnInvalid $onInvalid = OnInvalid::Error,
    ) {
        self::assertStringList('countries', $countries);
        $this->acceptedCountries = array_map('strtoupper', $countries);
    }

    public function normalize(mixed $value): mixed
    {
        if (null === $value) {
            return null;
        }

        $iban = self::clean($this->stringify($value));

        if ('' === $iban) {
            return null;
        }

        $reason = $this->validate($iban);

        if (null !== $reason) {
            $details = ['expected' => 'a valid IBAN', 'reason' => $reason, 'country' => substr($iban, 0, 2)];

            // Mistyped characters which would give a valid IBAN, e.g. "O" for "0"
            if (\in_array($reason, ['registry', 'check_digits'], true)) {
                $suggestions = iban_mistranscription_suggestions($iban);
                $details['suggestions'] = \is_array($suggestions) && [] !== $suggestions ? implode(', ', array_filter($suggestions, 'is_string')) : null;
            }

            return match ($this->onInvalid) {
                OnInvalid::Null => null,
                OnInvalid::Pass => $iban,
                OnInvalid::Error => throw $this->invalid($value, 'invalid_iban', sprintf('The value is not a valid IBAN (%s).', $reason), $details),
            };
        }

        return IbanFormat::Print === $this->format ? iban_to_human_format($iban) : $iban;
    }

    private static function clean(string $value): string
    {
        $value = strtoupper(StringHelper::normalizeSpaces($value));
        $value = preg_replace('/^\s*IBAN\s*:?\s*/', '', $value) ?? $value;

        return preg_replace('/[\s\-.\/]+/', '', $value) ?? $value;
    }

    /**
     * @return string|null the reason why the IBAN is invalid ("structure", "unknown_country", "country_not_accepted",
     *                     "registry" for a length or a format not matching the country, or "check_digits"), null when it
     *                     is valid
     */
    private function validate(string $iban): ?string
    {
        if (1 !== preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{8,30}$/', $iban)) {
            return 'structure';
        }

        $country = iban_get_country_part($iban);

        $countries = iban_countries();

        if (!\is_array($countries) || !\in_array($country, $countries, true)) {
            return 'unknown_country';
        }

        if ([] !== $this->acceptedCountries && !\in_array($country, $this->acceptedCountries, true)) {
            return 'country_not_accepted';
        }

        $format = iban_country_get_iban_format_regex($country);

        if (!\is_string($format) || 1 !== preg_match('/'.$format.'/', $iban)) {
            return 'registry';
        }

        return iban_verify_checksum($iban) ? null : 'check_digits';
    }
}
