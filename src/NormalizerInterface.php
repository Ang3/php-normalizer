<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer;

use Ang3\Component\Normalizer\Exception\InvalidOptionsException;
use Ang3\Component\Normalizer\Exception\NormalizationException;
use Ang3\Component\Normalizer\Options\OptionsSchema;

/**
 * Normalizes one value: cleaning, parsing, validation and formatting.
 */
interface NormalizerInterface
{
    /**
     * Unique name of the normalizer, e.g. "email".
     */
    public function name(): string;

    /**
     * Declares the options, so that they can be validated before use and described (e.g. by a user interface).
     */
    public function optionsSchema(): OptionsSchema;

    /**
     * Null and empty values are returned as null.
     *
     * @param array<array-key, mixed> $options options, resolved against self::optionsSchema()
     *
     * @throws InvalidOptionsException when the options are invalid
     * @throws NormalizationException  when the value cannot be normalized
     */
    public function normalize(mixed $value, array $options = []): mixed;
}
