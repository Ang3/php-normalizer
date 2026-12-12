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

/**
 * Replaces substrings by others, without regular expression, e.g. {"St ": "Saint ", "Av.": "Avenue"}.
 *
 * The replacements are applied in their order. Use "regex_replace" for patterns, "map" for whole values. Null is
 * returned unchanged.
 */
final class ReplaceNormalizer extends AbstractNormalizer
{
    public const NAME = 'replace';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('replacements', OptionType::Map, required: true, itemType: OptionType::String),
            new OptionDefinition('case_sensitive', OptionType::Bool, default: true),
        );
    }

    protected function process(mixed $value, array $options): mixed
    {
        if (null === $value) {
            return null;
        }

        $string = $this->stringify($value);
        $caseSensitive = self::boolOption($options, 'case_sensitive');

        foreach (self::mapOption($options, 'replacements') as $search => $replacement) {
            $search = (string) $search;

            if ('' === $search || !\is_string($replacement)) {
                continue;
            }

            $string = $caseSensitive ? str_replace($search, $replacement, $string) : str_ireplace($search, $replacement, $string);
        }

        return $string;
    }
}
