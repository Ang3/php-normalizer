<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Tests\Normalizers;

use Ang3\Component\Normalizer\Ascii\AsciiNormalizer;
use Ang3\Component\Normalizer\Bic\BicNormalizer;
use Ang3\Component\Normalizer\Clean\CleanNormalizer;
use Ang3\Component\Normalizer\Date\DateNormalizer;
use Ang3\Component\Normalizer\Date\DateOutput;
use Ang3\Component\Normalizer\Date\SpreadsheetSystem;
use Ang3\Component\Normalizer\Email\EmailNormalizer;
use Ang3\Component\Normalizer\Exception\InvalidParameterException;
use Ang3\Component\Normalizer\Exception\NormalizationException;
use Ang3\Component\Normalizer\Hash\HashNormalizer;
use Ang3\Component\Normalizer\Json\JsonNormalizer;
use Ang3\Component\Normalizer\KeepCharacters\CharacterSet;
use Ang3\Component\Normalizer\KeepCharacters\KeepCharactersNormalizer;
use Ang3\Component\Normalizer\Multiple;
use Ang3\Component\Normalizer\Number\NumberNormalizer;
use Ang3\Component\Normalizer\Number\NumberOutput;
use Ang3\Component\Normalizer\Number\Rounding;
use Ang3\Component\Normalizer\Text\StringHelper;
use Ang3\Component\Normalizer\Url\UrlNormalizer;
use PHPUnit\Framework\TestCase;

/**
 * Regressions found by the review of the normalizers.
 */
final class ReviewRegressionTest extends TestCase
{
    public function testMalformedUtf8IsStrippedWithoutLosingTheValue(): void
    {
        // A CESU-8 surrogate pair (an emoji stored by MySQL "utf8"), an overlong form and a code point beyond U+10FFFF
        $value = "Café \xED\xA0\xBD\xED\xB8\x80 \xE0\x80\xAF \xF4\x90\x80\x80Ok";

        self::assertTrue(StringHelper::isUtf8(StringHelper::stripInvalidUtf8($value)));
        self::assertSame('Cafe   Ok', (new AsciiNormalizer())->normalize($value));
    }

    public function testUrlHostIsLowerCasedInPlace(): void
    {
        $normalizer = new UrlNormalizer();

        self::assertSame('https://User@example.com/Path', $normalizer->normalize('https://User@Example.com/Path'));
        self::assertSame('https://user:Pass@example.com:8080/A?B=C#D', $normalizer->normalize('https://user:Pass@EXAMPLE.com:8080/A?B=C#D'));
        self::assertSame('https://www.example.com/Path', $normalizer->normalize('www.Example.COM/Path'));
    }

    public function testBicStartingWithTheLabelLetters(): void
    {
        $normalizer = new BicNormalizer();

        self::assertSame('BICICIAB', $normalizer->normalize('BICICIAB'));
        self::assertSame('BNPAFRPP', $normalizer->normalize('BIC: BNPAFRPP'));
        self::assertSame('BNPAFRPP', $normalizer->normalize('SWIFT BNPAFRPP'));
    }

    public function testEveryEmailAddressIsSeen(): void
    {
        self::assertSame(['a@x.com', 'b@y.com'], (new EmailNormalizer(multiple: Multiple::List))->normalize('a@x.com, John <b@y.com>'));
        self::assertSame(['a@x.com', 'b@y.com'], (new EmailNormalizer(multiple: Multiple::List))->normalize('"Doe, John" <a@x.com>; Jane Doe <b@y.com>'));
        self::assertSame(['dan@x.com', 'b@y.com'], (new EmailNormalizer(multiple: Multiple::List, separators: [' and ']))->normalize('dan@x.com and b@y.com'));

        $this->expectException(NormalizationException::class);
        (new EmailNormalizer())->normalize('a@x.com, John <b@y.com>');
    }

    public function testHugeExponentsAreRejected(): void
    {
        $this->expectException(NormalizationException::class);

        (new NumberNormalizer(allowExponent: true))->normalize('1E999999999');
    }

    public function testNoNegativeZero(): void
    {
        self::assertSame('0.00', (new NumberNormalizer(precision: 2, rounding: Rounding::HalfUp, output: NumberOutput::String))->normalize('-0.001'));
        self::assertSame(0.0, (new NumberNormalizer(precision: 2, rounding: Rounding::HalfUp, output: NumberOutput::Float))->normalize('-0.001'));
        self::assertSame(0, (new NumberNormalizer(rounding: Rounding::Down, output: NumberOutput::Int))->normalize('-0.5'));
        self::assertSame(-1, (new NumberNormalizer(rounding: Rounding::HalfUp, output: NumberOutput::Int))->normalize('-0.5'));
    }

    public function testDateReplacementsIgnoreTheCaseInAnyAlphabet(): void
    {
        $normalizer = new DateNormalizer(formats: ['j F Y'], replacements: ['février' => 'February'], output: DateOutput::String, outputFormat: 'Y-m-d');

        self::assertSame('2024-02-15', $normalizer->normalize('15 FÉVRIER 2024'));
    }

    public function testSpreadsheetTimesIgnoreTheDaylightSavingChanges(): void
    {
        $normalizer = new DateNormalizer(timezone: 'Europe/Paris', spreadsheetSerial: SpreadsheetSystem::Windows, output: DateOutput::String, outputFormat: 'Y-m-d H:i');

        // 31 March 2024 12:00, the day of the change to summer time
        self::assertSame('2024-03-31 12:00', $normalizer->normalize(45382.5));
        self::assertSame('2024-03-31 00:00', $normalizer->normalize(45382));
        self::assertSame('1904-01-01 00:00', (new DateNormalizer(spreadsheetSerial: SpreadsheetSystem::Mac, output: DateOutput::String, outputFormat: 'Y-m-d H:i'))->normalize(0));
    }

    public function testKeptLettersKeepTheirMarksAndDigitsAreAscii(): void
    {
        self::assertSame('हिन्दी', (new KeepCharactersNormalizer(keep: CharacterSet::Letters))->normalize('हिन्दी!'));
        self::assertSame("e\u{0301}", (new KeepCharactersNormalizer(keep: CharacterSet::Letters))->normalize("e\u{0301}."));
        self::assertSame('12', (new KeepCharactersNormalizer(keep: CharacterSet::Digits))->normalize('١٢٣ 12'));
    }

    public function testBlankJsonIsNull(): void
    {
        self::assertNull((new JsonNormalizer())->normalize("  \u{00A0}"));
    }

    public function testRemoveAccentsKeepsTheOtherScripts(): void
    {
        self::assertSame('Elodie Ore', StringHelper::removeAccents('Élodie Øre'));
        self::assertSame('が 한 שָׁלוֹם', StringHelper::removeAccents('が 한 שָׁלוֹם'));
    }

    public function testPlainHashesAcceptAnyAlgorithm(): void
    {
        self::assertSame(hash('xxh3', 'a'), (new HashNormalizer('xxh3'))->normalize('a'));

        $this->expectException(InvalidParameterException::class);
        new HashNormalizer('xxh3', key: 'secret');
    }

    public function testUnknownSourceEncodingsAreRejected(): void
    {
        $this->expectException(InvalidParameterException::class);

        new CleanNormalizer(sourceEncoding: 'Windows1252');
    }
}
