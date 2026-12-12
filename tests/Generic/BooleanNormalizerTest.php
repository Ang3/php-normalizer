<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Tests\Generic;

use Ang3\Component\Normalizer\Generic\BooleanNormalizer;
use Ang3\Component\Normalizer\NormalizerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BooleanNormalizerTest extends TestCase
{
    use NormalizerTestTrait;

    /**
     * @return iterable<string, array{mixed, array<string, mixed>, mixed}>
     */
    public static function provideValues(): iterable
    {
        yield 'true string' => ['Yes', [], true];
        yield 'false string' => [' off ', [], false];
        yield 'integer one' => [1, [], true];
        yield 'integer zero' => [0, [], false];
        yield 'boolean' => [false, [], false];
        yield 'custom values' => ['Oui', ['true_values' => ['oui', 'o'], 'false_values' => ['non', 'n']], true];
        yield 'case sensitive' => ['OUI', ['true_values' => ['OUI'], 'case_sensitive' => true], true];
        yield 'empty is null' => ['', [], null];
        yield 'null is null' => [null, [], null];
        yield 'empty is false' => [' ', ['empty' => 'false'], false];
        yield 'unknown is null' => ['maybe', ['unknown' => 'null'], null];
        yield 'unknown is false' => ['maybe', ['unknown' => 'false'], false];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideValues')]
    public function testValues(mixed $value, array $options, mixed $expected): void
    {
        self::assertSame($expected, $this->normalize($value, $options));
    }

    public function testErrors(): void
    {
        self::assertSame('invalid_boolean', $this->normalizeError('maybe')->errorCode());
        self::assertSame('invalid_boolean', $this->normalizeError('', ['empty' => 'error'])->errorCode());
        self::assertSame('invalid_boolean', $this->normalizeError('OUI', ['true_values' => ['oui'], 'case_sensitive' => true])->errorCode());
    }

    protected function makeNormalizer(): NormalizerInterface
    {
        return new BooleanNormalizer();
    }
}
