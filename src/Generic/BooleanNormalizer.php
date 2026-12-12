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
 * Converts a value to a boolean through configurable true and false values.
 *
 * "empty" decides what an empty value (null, blank string) becomes: "null", "false" or "error". "unknown" decides what
 * a value that is neither true nor false becomes: "error", "null" or "false". Booleans are returned unchanged.
 */
final class BooleanNormalizer extends AbstractNormalizer
{
    public const NAME = 'boolean';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('true_values', OptionType::List, default: ['1', 'true', 'yes', 'y', 'on'], itemType: OptionType::String),
            new OptionDefinition('false_values', OptionType::List, default: ['0', 'false', 'no', 'n', 'off'], itemType: OptionType::String),
            new OptionDefinition('case_sensitive', OptionType::Bool, default: false),
            new OptionDefinition('ignore_accents', OptionType::Bool, default: false),
            new OptionDefinition('empty', OptionType::String, default: 'null', allowedValues: ['null', 'false', 'error']),
            new OptionDefinition('unknown', OptionType::String, default: 'error', allowedValues: ['error', 'null', 'false']),
        );
    }

    protected function process(mixed $value, array $options): mixed
    {
        if (\is_bool($value)) {
            return $value;
        }

        $string = null === $value ? '' : trim(StringHelper::normalizeSpaces($this->stringify($value)));

        if ('' === $string) {
            return match (self::stringOption($options, 'empty')) {
                'null' => null,
                'false' => false,
                default => throw $this->invalid($value, 'invalid_boolean', 'A boolean value is required.'),
            };
        }

        $caseSensitive = self::boolOption($options, 'case_sensitive');
        $ignoreAccents = self::boolOption($options, 'ignore_accents');
        $normalize = static function (string $item) use ($caseSensitive, $ignoreAccents): string {
            $item = trim(StringHelper::normalizeSpaces($item));
            $item = $ignoreAccents ? StringHelper::removeAccents($item) : $item;

            return $caseSensitive ? $item : StringHelper::lower($item);
        };
        $string = $normalize($string);
        $trueValues = array_map($normalize, self::stringListOption($options, 'true_values'));
        $falseValues = array_map($normalize, self::stringListOption($options, 'false_values'));

        if (\in_array($string, $trueValues, true)) {
            return true;
        }

        if (\in_array($string, $falseValues, true)) {
            return false;
        }

        return match (self::stringOption($options, 'unknown')) {
            'null' => null,
            'false' => false,
            default => throw $this->invalid($value, 'invalid_boolean', sprintf('The value "%s" is not a valid boolean.', $string), ['expected' => implode(', ', [...self::stringListOption($options, 'true_values'), ...self::stringListOption($options, 'false_values')])]),
        };
    }
}
