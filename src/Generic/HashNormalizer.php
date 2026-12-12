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
 * Hashes a value, e.g. to build a deduplication key or to pseudonymize a personal value.
 *
 * "algorithm" is any algorithm of hash_algos() ("sha256" by default); "key" turns it into an HMAC (recommended for
 * pseudonymization, since a plain hash of a guessable value can be reversed by brute force). Null is returned unchanged.
 */
final class HashNormalizer extends AbstractNormalizer
{
    public const NAME = 'hash';

    public function name(): string
    {
        return self::NAME;
    }

    public function optionsSchema(): OptionsSchema
    {
        return new OptionsSchema(
            new OptionDefinition('algorithm', OptionType::String, default: 'sha256', validator: static fn (mixed $value): ?string => \is_string($value) && \in_array($value, hash_hmac_algos(), true)
                ? null
                : sprintf('The algorithm must be one of "%s".', implode('", "', hash_hmac_algos()))),
            new OptionDefinition('key', OptionType::String, nullable: true),
        );
    }

    protected function process(mixed $value, array $options): mixed
    {
        if (null === $value) {
            return null;
        }

        $string = $this->stringify($value);
        $algorithm = self::stringOption($options, 'algorithm');
        $key = self::nullableStringOption($options, 'key');

        return null === $key ? hash($algorithm, $string) : hash_hmac($algorithm, $string, $key);
    }
}
