<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Tests\Generic;

use Ang3\Component\Normalizer\Generic\MapNormalizer;
use Ang3\Component\Normalizer\NormalizerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MapNormalizerTest extends TestCase
{
    use NormalizerTestTrait;

    private const MAP = ['H' => 'header', 'Détail' => 'line', '0' => 'zero'];

    /**
     * @return iterable<string, array{mixed, array<string, mixed>, mixed}>
     */
    public static function provideValues(): iterable
    {
        yield 'exact' => ['H', [], 'header'];
        yield 'case insensitive and trimmed' => ['  détail ', [], 'line'];
        yield 'numeric key' => [0, [], 'zero'];
        yield 'unknown passes' => ['Other', ['unknown' => 'pass'], 'Other'];
        yield 'unknown defaults' => ['Other', ['unknown' => 'default', 'default' => 'line'], 'line'];
        yield 'unknown nulls' => ['Other', ['unknown' => 'null'], null];
        yield 'null' => [null, [], null];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideValues')]
    public function testValues(mixed $value, array $options, mixed $expected): void
    {
        self::assertSame($expected, $this->normalize($value, ['map' => self::MAP] + $options));
    }

    public function testCaseSensitiveComparison(): void
    {
        self::assertSame('Détail', $this->normalize('Détail', ['map' => ['détail' => 'line'], 'case_sensitive' => true, 'unknown' => 'pass']));
    }

    public function testUnknownValuesFailByDefault(): void
    {
        $exception = $this->normalizeError('Other', ['map' => self::MAP]);

        self::assertSame('unmapped_value', $exception->errorCode());
        self::assertSame('map', $exception->normalizer());
    }

    protected function makeNormalizer(): NormalizerInterface
    {
        return new MapNormalizer();
    }
}
