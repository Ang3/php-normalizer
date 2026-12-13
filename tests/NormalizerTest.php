<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Tests;

use Ang3\Component\Normalizer\AbstractNormalizer;
use Ang3\Component\Normalizer\Clean\CleanNormalizer;
use Ang3\Component\Normalizer\Date\DateNormalizer;
use Ang3\Component\Normalizer\Exception\ExceptionInterface;
use Ang3\Component\Normalizer\Exception\InvalidParameterException;
use Ang3\Component\Normalizer\Exception\NormalizationException;
use Ang3\Component\Normalizer\Exception\UnsupportedValueException;
use Ang3\Component\Normalizer\Iban\IbanNormalizer;
use Ang3\Component\Normalizer\Number\NumberNormalizer;
use Ang3\Component\Normalizer\Number\Rounding;
use PHPUnit\Framework\TestCase;

final class NormalizerTest extends TestCase
{
    public function testParametersAreValidatedByTheConstructor(): void
    {
        try {
            new DateNormalizer(formats: ['Y-m-d', 42]);
            self::fail('The parameters were expected to be invalid.');
        } catch (InvalidParameterException $exception) {
            self::assertInstanceOf(ExceptionInterface::class, $exception);
            self::assertSame('formats', $exception->parameter());
            self::assertSame('formats[1]', $exception->path());
            self::assertSame('Invalid parameter "formats[1]": Expected a value of type "string", got "int".', $exception->getMessage());
        }

        try {
            new NumberNormalizer(min: 10, max: 1);
            self::fail('The parameters were expected to be invalid.');
        } catch (InvalidParameterException $exception) {
            self::assertSame('max', $exception->path());
        }
    }

    public function testAConfiguredNormalizerNormalizesAnyNumberOfValues(): void
    {
        $normalizer = new NumberNormalizer(precision: 2, rounding: Rounding::HalfUp);

        self::assertSame(1.24, $normalizer->normalize('1.235'));
        self::assertSame(2, $normalizer->normalize('2'));
        self::assertNull($normalizer->normalize(null));
    }

    public function testUnsupportedValues(): void
    {
        try {
            (new CleanNormalizer())->normalize(['an array']);
            self::fail('The value was expected to be unsupported.');
        } catch (UnsupportedValueException $exception) {
            self::assertInstanceOf(NormalizationException::class, $exception);
            self::assertSame('unsupported_value', $exception->errorCode());
            self::assertSame(CleanNormalizer::class, $exception->normalizer());
            self::assertSame(['an array'], $exception->value());
            self::assertSame(['expected' => 'a scalar value', 'type' => 'array'], $exception->details());
        }
    }

    public function testExceptionsExposeTheirReason(): void
    {
        try {
            (new IbanNormalizer())->normalize('FR7630006000011234567890188');
            self::fail('The value was expected to be invalid.');
        } catch (NormalizationException $exception) {
            self::assertSame('invalid_iban', $exception->errorCode());
            self::assertSame(IbanNormalizer::class, $exception->normalizer());
            self::assertSame('check_digits', $exception->reason());
            self::assertSame('FR', $exception->details()['country']);
        }
    }

    public function testHelpersOfTheAbstractNormalizer(): void
    {
        $normalizer = new class extends AbstractNormalizer {
            /**
             * @param list<string> $suffixes
             */
            public function __construct(private readonly array $suffixes = ['!'])
            {
                self::assertStringList('suffixes', $suffixes);
            }

            public function normalize(mixed $value): mixed
            {
                return null === $value ? null : $this->stringify($value).implode('', $this->suffixes);
            }
        };

        self::assertSame('1!', $normalizer->normalize(1));
        self::assertSame('1!', $normalizer->normalize(true));

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage('Invalid parameter "suffixes": Expected a list.');
        new $normalizer(['a' => '!']);
    }
}
