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
 * Cleans and validates UUIDs, written with or without dashes, braces or "urn:uuid:" prefix.
 *
 * - "case": "lower" (default) or "upper";
 * - "versions": accepted versions (all by default);
 * - "on_invalid": "error" (default), "null" or "pass" (the cleaned value is returned unchanged).
 *
 * The result is the canonical form "xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx". Null and empty values are returned as null.
 */
final class UuidNormalizer extends AbstractNormalizer
{
    public const NAME = 'uuid';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('case', OptionType::String, default: 'lower', allowedValues: ['lower', 'upper']),
            new OptionDefinition('versions', OptionType::List, default: [], itemType: OptionType::Int),
            new OptionDefinition('on_invalid', OptionType::String, default: 'error', allowedValues: ['error', 'null', 'pass']),
        );
    }

    protected function process(mixed $value, array $options): mixed
    {
        if (null === $value) {
            return null;
        }

        $raw = trim(StringHelper::normalizeSpaces($this->stringify($value)));

        if ('' === $raw) {
            return null;
        }

        $hex = strtolower(preg_replace('/^urn:uuid:/i', '', trim($raw, '{}()')) ?? $raw);
        $hex = str_replace('-', '', $hex);
        $versions = self::mapOption($options, 'versions');

        if (1 !== preg_match('/^[0-9a-f]{32}$/', $hex) || ([] !== $versions && !\in_array(hexdec($hex[12]), $versions, true))) {
            return match (self::stringOption($options, 'on_invalid')) {
                'null' => null,
                'pass' => $raw,
                default => throw $this->invalid($value, 'invalid_uuid', 'The value is not a valid UUID.', ['expected' => 'a valid UUID']),
            };
        }

        $uuid = sprintf('%s-%s-%s-%s-%s', substr($hex, 0, 8), substr($hex, 8, 4), substr($hex, 12, 4), substr($hex, 16, 4), substr($hex, 20));

        return 'upper' === self::stringOption($options, 'case') ? strtoupper($uuid) : $uuid;
    }
}
