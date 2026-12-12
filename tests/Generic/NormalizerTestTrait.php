<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Tests\Generic;

use Ang3\Component\Normalizer\Exception\NormalizationException;
use Ang3\Component\Normalizer\NormalizerInterface;

trait NormalizerTestTrait
{
    abstract protected function makeNormalizer(): NormalizerInterface;

    /**
     * @param array<string, mixed> $options
     * @param array<string, mixed> $input
     * @param array<string, mixed> $output
     */
    private function normalize(mixed $value, array $options = [], array $input = [], array $output = []): mixed
    {
        $normalizer = $this->makeNormalizer();

        return $normalizer->normalize($value, $options);
    }

    /**
     * @param array<string, mixed> $options
     */
    private function normalizeError(mixed $value, array $options = []): NormalizationException
    {
        try {
            $this->normalize($value, $options);
        } catch (NormalizationException $exception) {
            return $exception;
        }

        self::fail('The normalization was expected to fail.');
    }
}
