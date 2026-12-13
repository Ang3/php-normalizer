<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Tests\Normalizers;

use Ang3\Component\Normalizer\Exception\NormalizationException;
use Ang3\Component\Normalizer\NormalizerInterface;
use Ang3\Component\Normalizer\Tests\Fixtures\NormalizerFactory;

trait NormalizerTestTrait
{
    /**
     * @return class-string<NormalizerInterface>
     */
    abstract protected function normalizerClass(): string;

    /**
     * @param array<string, mixed> $options the parameters of the normalizer, in snake case
     */
    private function normalize(mixed $value, array $options = []): mixed
    {
        return NormalizerFactory::create($this->normalizerClass(), $options)->normalize($value);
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
