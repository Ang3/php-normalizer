<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Tests\Generic;

use Ang3\Component\Normalizer\Generic\CleanNormalizer;
use Ang3\Component\Normalizer\NormalizerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CleanNormalizerTest extends TestCase
{
    use NormalizerTestTrait;

    /**
     * @return iterable<string, array{mixed, array<string, mixed>, mixed}>
     */
    public static function provideValues(): iterable
    {
        yield 'trimmed by default' => ['  Paris  ', [], 'Paris'];
        yield 'unicode spaces' => ["\u{00A0}Paris\u{202F}", [], 'Paris'];
        yield 'byte order mark' => ["\u{FEFF}Paris", [], 'Paris'];
        yield 'unicode spaces kept' => ["\u{00A0}Paris", ['unicode_spaces' => false, 'trim' => false], "\u{00A0}Paris"];
        yield 'no trim' => [' a ', ['trim' => false, 'empty_to_null' => false], ' a '];
        yield 'custom trim characters' => ['--a--', ['characters' => '-'], 'a'];
        yield 'collapse whitespace' => ["a  \t b", ['collapse_whitespace' => true], 'a b'];
        yield 'line breaks' => ["a\r\nb\nc", ['remove_line_breaks' => true], 'a b c'];
        yield 'control characters' => ["a\x00b\x07c\td", ['remove_control_characters' => true], "abc\td"];
        yield 'empty becomes null' => ['   ', [], null];
        yield 'empty kept' => ['   ', ['empty_to_null' => false], ''];
        yield 'null markers' => ['N/A', ['null_values' => ['n/a', 'NULL']], null];
        yield 'case sensitive null markers' => ['N/A', ['null_values' => ['n/a'], 'null_values_case_sensitive' => true], 'N/A'];
        yield 'integer' => [42, [], '42'];
        yield 'float' => [1.5, [], '1.5'];
        yield 'boolean' => [true, [], '1'];
        yield 'null' => [null, [], null];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideValues')]
    public function testValues(mixed $value, array $options, mixed $expected): void
    {
        self::assertSame($expected, $this->normalize($value, $options));
    }

    public function testNonScalarValuesAreUnsupported(): void
    {
        self::assertSame('unsupported_value', $this->normalizeError(['a'])->errorCode());
    }

    protected function makeNormalizer(): NormalizerInterface
    {
        return new CleanNormalizer();
    }
}
