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
 * Changes the case of a text value.
 *
 * Modes: "upper", "lower", "title" (first letter of each word, words being separated by the title delimiters),
 * "sentence" (lower-cased, then first letter upper-cased) and "capitalize" (first letter upper-cased, the rest unchanged).
 */
final class CaseNormalizer extends AbstractNormalizer
{
    public const NAME = 'case';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('mode', OptionType::String, required: true, allowedValues: ['upper', 'lower', 'title', 'sentence', 'capitalize']),
            new OptionDefinition('title_delimiters', OptionType::String, default: " \t-'’"),
        );
    }

    protected function process(mixed $value, array $options): mixed
    {
        if (null === $value) {
            return null;
        }

        $value = $this->stringify($value);

        return match (self::stringOption($options, 'mode')) {
            'upper' => StringHelper::upper($value),
            'lower' => StringHelper::lower($value),
            'title' => StringHelper::title($value, self::stringOption($options, 'title_delimiters')),
            'sentence' => StringHelper::capitalize(StringHelper::lower($value)),
            default => StringHelper::capitalize($value),
        };
    }
}
