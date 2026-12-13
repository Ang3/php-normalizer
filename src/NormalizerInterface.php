<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer;

use Ang3\Component\Normalizer\Exception\NormalizationException;

/**
 * Normalizes one value: cleaning, parsing, validation and formatting.
 *
 * A normalizer receives its parameters in its constructor (validated once, see InvalidParameterException), then
 * normalizes any number of values. Normalizers are immutable and keep no state growing with the data.
 */
interface NormalizerInterface
{
    /**
     * Null and empty values are returned as null.
     *
     * @throws NormalizationException when the value cannot be normalized
     */
    public function normalize(mixed $value): mixed;
}
