<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Generic;

use Ang3\Component\Normalizer\AbstractNormalizer;
use Ang3\Component\Normalizer\Options\OptionDefinition;
use Ang3\Component\Normalizer\Options\OptionsSchema;
use Ang3\Component\Normalizer\Options\OptionType;
use Ang3\Component\Normalizer\Text\StringHelper;

/**
 * Cleans and validates BICs (ISO 9362): 4 letters (institution), 2 letters (country), 2 characters (location) and
 * optionally 3 characters (branch).
 *
 * Dirty values are cleaned first: spaces, invisible characters, dashes, a "BIC" or "SWIFT" prefix, lower case.
 *
 * - "countries": accepted country codes (all by default);
 * - "length": "keep" (default), "8" (the "XXX" branch of the head office is removed) or "11" (completed with "XXX");
 * - "on_invalid": "error" (default), "null" or "pass" (the cleaned value is returned unchanged).
 *
 * Null and empty values are returned as null.
 */
final class BicNormalizer extends AbstractNormalizer
{
    public const NAME = 'bic';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('countries', OptionType::List, default: [], itemType: OptionType::String),
            new OptionDefinition('length', OptionType::String, default: 'keep', allowedValues: ['keep', '8', '11']),
            new OptionDefinition('on_invalid', OptionType::String, default: 'error', allowedValues: ['error', 'null', 'pass']),
        );
    }

    protected function process(mixed $value, array $options): mixed
    {
        if (null === $value) {
            return null;
        }

        $bic = strtoupper(StringHelper::normalizeSpaces($this->stringify($value)));
        $bic = preg_replace('/^\s*(BIC|SWIFT)\s*:?\s*/', '', $bic) ?? $bic;
        $bic = preg_replace('/[\s\-.]+/', '', $bic) ?? $bic;

        if ('' === $bic) {
            return null;
        }

        $countries = array_map('strtoupper', self::stringListOption($options, 'countries'));
        $reason = match (true) {
            1 !== preg_match('/^[A-Z]{4}[A-Z]{2}[A-Z0-9]{2}([A-Z0-9]{3})?$/', $bic) => 'structure',
            [] !== $countries && !\in_array(substr($bic, 4, 2), $countries, true) => 'country_not_accepted',
            default => null,
        };

        if (null !== $reason) {
            return match (self::stringOption($options, 'on_invalid')) {
                'null' => null,
                'pass' => $bic,
                default => throw $this->invalid($value, 'invalid_bic', sprintf('The value is not a valid BIC (%s).', $reason), ['expected' => 'a valid BIC', 'reason' => $reason]),
            };
        }

        return match (self::stringOption($options, 'length')) {
            '8' => 11 === \strlen($bic) && str_ends_with($bic, 'XXX') ? substr($bic, 0, 8) : $bic,
            '11' => 8 === \strlen($bic) ? $bic.'XXX' : $bic,
            default => $bic,
        };
    }
}
