<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Tests\Generic;

use Ang3\Component\Normalizer\Exception\InvalidOptionsException;
use Ang3\Component\Normalizer\Exception\NormalizationException;
use Ang3\Component\Normalizer\Generic\RegexExtractNormalizer;
use Ang3\Component\Normalizer\Generic\RegexReplaceNormalizer;
use Ang3\Component\Normalizer\NormalizerInterface;
use PHPUnit\Framework\TestCase;

final class RegexNormalizerTest extends TestCase
{
    public function testExtraction(): void
    {
        $extract = new RegexExtractNormalizer();

        self::assertSame('75001', $this->apply($extract, '75001 PARIS', ['pattern' => '/^\s*(\d{5})/', 'group' => 1]));
        self::assertSame('PARIS', $this->apply($extract, '75001  PARIS ', ['pattern' => '/^\d{5}(?<city>.*)$/', 'group' => 'city']));
        self::assertSame('75001 PARIS', $this->apply($extract, '75001 PARIS', ['pattern' => '/.+/']));
        self::assertNull($this->apply($extract, 'PARIS', ['pattern' => '/^(\d{5})?\s*PARIS/', 'group' => 1]));
        self::assertNull($this->apply($extract, 'PARIS', ['pattern' => '/\d{5}/', 'on_no_match' => 'null']));
        self::assertSame('PARIS', $this->apply($extract, 'PARIS', ['pattern' => '/\d{5}/', 'on_no_match' => 'pass']));
        self::assertNull($this->apply($extract, null, ['pattern' => '/\d{5}/']));
    }

    public function testExtractionFailsWithoutMatchByDefault(): void
    {
        try {
            $this->apply(new RegexExtractNormalizer(), 'PARIS', ['pattern' => '/\d{5}/']);
            self::fail('An exception was expected.');
        } catch (NormalizationException $exception) {
            self::assertSame('pattern_mismatch', $exception->errorCode());
            self::assertSame('/\d{5}/', $exception->details()['pattern']);
        }
    }

    public function testReplacement(): void
    {
        $replace = new RegexReplaceNormalizer();

        self::assertSame('0612345678', $this->apply($replace, '06 12 34 56 78', ['pattern' => '/\s+/']));
        self::assertSame('06-12 34', $this->apply($replace, '06 12 34', ['pattern' => '/\s/', 'replacement' => '-', 'limit' => 1]));
        self::assertSame('2024-01-15', $this->apply($replace, '15/01/2024', ['pattern' => '#(\d{2})/(\d{2})/(\d{4})#', 'replacement' => '$3-$2-$1']));
        self::assertNull($this->apply($replace, null, ['pattern' => '/a/']));
    }

    public function testInvalidPatternsAreConfigurationErrors(): void
    {
        foreach ([new RegexExtractNormalizer(), new RegexReplaceNormalizer()] as $normalizer) {
            try {
                $normalizer->optionsSchema()->resolve(['pattern' => '/(unclosed/']);
                self::fail('An exception was expected.');
            } catch (InvalidOptionsException $exception) {
                self::assertSame('pattern', $exception->violations()[0]->path);
            }
        }
    }

    /**
     * @param array<string, mixed> $options
     */
    private function apply(NormalizerInterface $normalizer, mixed $value, array $options): mixed
    {
        return $normalizer->normalize($value, $options);
    }
}
