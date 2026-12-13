<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Bic;

use Ang3\Component\Normalizer\AbstractNormalizer;
use Ang3\Component\Normalizer\OnInvalid;
use Ang3\Component\Normalizer\Text\StringHelper;

/**
 * Cleans and validates BICs (ISO 9362): 4 letters (institution), 2 letters (country), 2 characters (location) and
 * optionally 3 characters (branch).
 *
 * Dirty values are cleaned first: spaces, invisible characters, dashes, a "BIC" or "SWIFT" prefix, lower case.
 *
 * - $countries: accepted country codes (all by default);
 * - $length: "keep" (default), "8" (the "XXX" branch of the head office is removed) or "11" (completed with "XXX");
 * - $onInvalid: "error" (default), "null" or "pass" (the cleaned value is returned unchanged).
 *
 * Null and empty values are returned as null.
 */
final class BicNormalizer extends AbstractNormalizer
{
    /**
     * @param list<string> $countries
     */
    public function __construct(
        private readonly array $countries = [],
        private readonly BicLength $length = BicLength::Keep,
        private readonly OnInvalid $onInvalid = OnInvalid::Error,
    ) {
        self::assertStringList('countries', $countries);
    }

    public function normalize(mixed $value): mixed
    {
        if (null === $value) {
            return null;
        }

        $bic = strtoupper(StringHelper::normalizeSpaces($this->stringify($value)));
        // A "BIC" or "SWIFT" label, followed by a separator: real BICs may start with these letters ("BICICIAB")
        $bic = preg_replace('/^\s*(BIC|SWIFT)(\s*:\s*|\s+)/', '', $bic) ?? $bic;
        $bic = preg_replace('/[\s\-.]+/', '', $bic) ?? $bic;

        if ('' === $bic) {
            return null;
        }

        $countries = array_map('strtoupper', $this->countries);
        $reason = match (true) {
            1 !== preg_match('/^[A-Z]{4}[A-Z]{2}[A-Z0-9]{2}([A-Z0-9]{3})?$/', $bic) => 'structure',
            [] !== $countries && !\in_array(substr($bic, 4, 2), $countries, true) => 'country_not_accepted',
            default => null,
        };

        if (null !== $reason) {
            return match ($this->onInvalid) {
                OnInvalid::Null => null,
                OnInvalid::Pass => $bic,
                default => throw $this->invalid($value, 'invalid_bic', sprintf('The value is not a valid BIC (%s).', $reason), ['expected' => 'a valid BIC', 'reason' => $reason]),
            };
        }

        return match ($this->length) {
            BicLength::Short => 11 === \strlen($bic) && str_ends_with($bic, 'XXX') ? substr($bic, 0, 8) : $bic,
            BicLength::Long => 8 === \strlen($bic) ? $bic.'XXX' : $bic,
            default => $bic,
        };
    }
}
