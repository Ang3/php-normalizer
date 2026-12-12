<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Tests\Documentation;

use Ang3\Component\Normalizer\AbstractNormalizer;
use Ang3\Component\Normalizer\Options\OptionDefinition;
use Ang3\Component\Normalizer\Options\OptionsSchema;
use Ang3\Component\Normalizer\Options\OptionType;
use Ang3\Component\Normalizer\Text\StringHelper;

/**
 * The example of docs/en/custom-normalizers.md.
 */
final class PostalCodeNormalizer extends AbstractNormalizer
{
    public function name(): string
    {
        return 'postal_code';
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('length', OptionType::Int, default: 5, validator: static fn (mixed $value): ?string => \is_int($value) && $value > 0 ? null : 'The length must be positive.'),
            new OptionDefinition('on_invalid', OptionType::String, default: 'error', allowedValues: ['error', 'null', 'pass']),
        );
    }

    protected function process(mixed $value, array $options): mixed
    {
        if (null === $value) {
            return null;
        }

        // Dirty values first: Unicode spaces, invisible characters
        $code = preg_replace('/\s+/', '', StringHelper::normalizeSpaces($this->stringify($value))) ?? '';

        if ('' === $code) {
            return null;
        }

        $length = self::intOption($options, 'length');
        // A spreadsheet drops the leading zeros: "1000" is "01000"
        $code = ctype_digit($code) ? str_pad($code, $length, '0', \STR_PAD_LEFT) : $code;

        if (1 === preg_match(sprintf('/^\d{%d}$/', $length), $code)) {
            return $code;
        }

        return match (self::stringOption($options, 'on_invalid')) {
            'null' => null,
            'pass' => $code,
            default => throw $this->invalid($value, 'invalid_postal_code', 'The value is not a valid postal code.', ['expected' => sprintf('%d digits', $length)]),
        };
    }
}
