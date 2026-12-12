<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Tests\Generic;

use Ang3\Component\Normalizer\Generic\CaseNormalizer;
use Ang3\Component\Normalizer\NormalizerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CaseNormalizerTest extends TestCase
{
    use NormalizerTestTrait;

    /**
     * @return iterable<string, array{mixed, array<string, mixed>, mixed}>
     */
    public static function provideValues(): iterable
    {
        yield 'upper' => ['élodie', ['mode' => 'upper'], 'ÉLODIE'];
        yield 'lower' => ['ÉLODIE', ['mode' => 'lower'], 'élodie'];
        yield 'title' => ["JEAN-PIERRE d'ORMESSON", ['mode' => 'title'], "Jean-Pierre D'Ormesson"];
        yield 'title with custom delimiters' => ['jean-pierre dupont', ['mode' => 'title', 'title_delimiters' => ' '], 'Jean-pierre Dupont'];
        yield 'sentence' => ['ÉTÉ CHAUD', ['mode' => 'sentence'], 'Été chaud'];
        yield 'capitalize' => ['élodie SMITH', ['mode' => 'capitalize'], 'Élodie SMITH'];
        yield 'null' => [null, ['mode' => 'upper'], null];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideValues')]
    public function testValues(mixed $value, array $options, mixed $expected): void
    {
        self::assertSame($expected, $this->normalize($value, $options));
    }

    protected function makeNormalizer(): NormalizerInterface
    {
        return new CaseNormalizer();
    }
}
