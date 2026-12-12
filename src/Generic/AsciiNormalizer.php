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
 * Transliterates a text value to ASCII, e.g. for codes or for systems not supporting accents ("Élodie Œuvre" →
 * "Elodie OEuvre").
 *
 * Accents are removed (with ext-intl when loaded, else with a table of Latin characters) and typographic punctuation is
 * normalized; "remaining" decides what happens to the characters still not ASCII: "remove" (default), "replace" (by
 * "replacement") or "keep". Null is returned unchanged.
 */
final class AsciiNormalizer extends AbstractNormalizer
{
    public const NAME = 'ascii';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('remaining', OptionType::String, default: 'remove', allowedValues: ['remove', 'replace', 'keep']),
            new OptionDefinition('replacement', OptionType::String, default: '?'),
        );
    }

    protected function process(mixed $value, array $options): mixed
    {
        if (null === $value) {
            return null;
        }

        $string = StringHelper::removeAccents(StringHelper::normalizePunctuation(StringHelper::normalizeSpaces($this->stringify($value))));

        return match (self::stringOption($options, 'remaining')) {
            'keep' => $string,
            'replace' => preg_replace('/[^\x00-\x7F]/u', self::stringOption($options, 'replacement'), $string) ?? $string,
            default => preg_replace('/[^\x00-\x7F]/u', '', $string) ?? $string,
        };
    }
}
