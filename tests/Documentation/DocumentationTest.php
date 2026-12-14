<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Tests\Documentation;

use Ang3\Component\Normalizer\Date\DateNormalizer;
use Ang3\Component\Normalizer\Email\EmailNormalizer;
use Ang3\Component\Normalizer\Exception\InvalidParameterException;
use Ang3\Component\Normalizer\Exception\NormalizationException;
use Ang3\Component\Normalizer\Iban\IbanNormalizer;
use Ang3\Component\Normalizer\Multiple;
use Ang3\Component\Normalizer\Number\DecimalSeparator;
use Ang3\Component\Normalizer\Number\NumberNormalizer;
use Ang3\Component\Normalizer\OnInvalid;
use PHPUnit\Framework\TestCase;

/**
 * The examples of the README and of the cookbook.
 */
final class DocumentationTest extends TestCase
{
    public function testReadme(): void
    {
        $number = new NumberNormalizer(decimalSeparator: DecimalSeparator::Comma);
        self::assertSame(1234.5, $number->normalize('1 234,50'));
        try {
            $number->normalize('(12,50)');
            self::fail('Parentheses were expected to be rejected by default.');
        } catch (NormalizationException) {
        }

        $accounting = new NumberNormalizer(decimalSeparator: DecimalSeparator::Comma, allowParentheses: true, allowTrailingMinus: true);
        self::assertSame(-12.5, $accounting->normalize('(12,50)'));
        self::assertSame(-12.5, $accounting->normalize('12,50-'));

        $percent = new NumberNormalizer(decimalSeparator: DecimalSeparator::Comma, stripCharacters: ['%']);
        self::assertSame(12.5, $percent->normalize('12,5 %'));

        $grams = new NumberNormalizer(minorUnits: 3);
        self::assertSame(1250, $grams->normalize('1.25'));

        $date = (new DateNormalizer(formats: ['d/m/Y']))->normalize('15/01/2024');
        self::assertInstanceOf(\DateTimeImmutable::class, $date);
        self::assertSame('2024-01-15', $date->format('Y-m-d'));

        try {
            $number->normalize('twelve');
            self::fail('An exception was expected.');
        } catch (NormalizationException $e) {
            self::assertSame('invalid_number', $e->errorCode());
            self::assertSame(['expected' => 'a number'], $e->details());
        }
    }

    public function testGettingStarted(): void
    {
        $email = new EmailNormalizer();
        self::assertSame('john.doe@example.com', $email->normalize(' John Doe <John.Doe@Example.COM> '));

        $emails = new EmailNormalizer(multiple: Multiple::List);
        self::assertSame(['a@example.com', 'b@example.com'], $emails->normalize('a@example.com; b@example.com'));

        self::assertSame('FR7630006000011234567890189', (new IbanNormalizer())->normalize('fr76 3000 6000 0112 3456 7890 189'));
        self::assertNull((new IbanNormalizer(onInvalid: OnInvalid::Null))->normalize('FR76 0000'));

        try {
            new DateNormalizer(formats: ['Y-m-d', 42]);
            self::fail('An exception was expected.');
        } catch (InvalidParameterException $e) {
            self::assertSame('formats[1]', $e->path());
        }
    }

    public function testCustomNormalizer(): void
    {
        $normalizer = new PostalCodeNormalizer();

        self::assertSame('01000', $normalizer->normalize(1000));
        self::assertSame('75001', $normalizer->normalize("75\u{00A0}001"));
        self::assertNull($normalizer->normalize("\u{200B}"));
        self::assertNull((new PostalCodeNormalizer(onInvalid: OnInvalid::Null))->normalize('ABC'));

        try {
            $normalizer->normalize('ABC');
            self::fail('An exception was expected.');
        } catch (NormalizationException $e) {
            self::assertSame('invalid_postal_code', $e->errorCode());
            self::assertSame(PostalCodeNormalizer::class, $e->normalizer());
        }
    }
}
