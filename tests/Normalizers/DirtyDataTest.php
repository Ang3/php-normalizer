<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Tests\Normalizers;

use Ang3\Component\Normalizer\Boolean\BooleanNormalizer;
use Ang3\Component\Normalizer\Clean\CleanNormalizer;
use Ang3\Component\Normalizer\Date\DateNormalizer;
use Ang3\Component\Normalizer\Exception\NormalizationException;
use Ang3\Component\Normalizer\Map\MapNormalizer;
use Ang3\Component\Normalizer\Number\NumberNormalizer;
use Ang3\Component\Normalizer\Tests\Fixtures\NormalizerFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Real-life dirty values: broken encodings, invisible characters, typographic punctuation, decorations...
 */
final class DirtyDataTest extends TestCase
{
    /**
     * @return iterable<string, array{mixed, array<string, mixed>, mixed}>
     */
    public static function provideCleanValues(): iterable
    {
        yield 'Windows-1252 bytes converted' => ["\xC9lodie Caf\xE9", [], 'Élodie Café'];
        yield 'invalid bytes stripped' => ["Caf\xE9", ['invalid_utf8' => 'strip'], 'Caf'];
        yield 'invalid bytes kept' => ["Caf\xE9", ['invalid_utf8' => 'keep'], "Caf\xE9"];
        yield 'zero width characters removed, not spaced' => ["ab\u{200B}c\u{00AD}d", [], 'abcd'];
        yield 'byte order mark and no-break spaces' => ["\u{FEFF}\u{00A0}Paris\u{202F}", [], 'Paris'];
        yield 'typographic punctuation' => ["l\u{2019}\u{00AB}\u{00A0}offre\u{00A0}\u{00BB} \u{2013} fin\u{2026}", ['normalize_punctuation' => true, 'collapse_whitespace' => true], "l'\" offre \" - fin..."];
        yield 'spreadsheet text marker' => ["'0123", ['strip_leading_apostrophe' => true], '0123'];
        yield 'everything at once' => ["\u{FEFF} N/A \u{200B}", ['null_values' => ['n/a']], null];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideCleanValues')]
    public function testClean(mixed $value, array $options, mixed $expected): void
    {
        self::assertSame($expected, $this->apply(CleanNormalizer::class, $value, $options));
    }

    /**
     * @return iterable<string, array{mixed, array<string, mixed>, mixed}>
     */
    public static function provideNumbers(): iterable
    {
        yield 'typographic minus sign' => ["\u{2212}12,50", ['decimal_separator' => ','], -12.5];
        yield 'en dash and space' => ["\u{2013} 12", [], -12];
        yield 'stripped percent sign' => ['12,5 %', ['decimal_separator' => ',', 'strip_characters' => ['%']], 12.5];
        yield 'Windows-1252 no-break space' => ["1\xA0234,50", ['decimal_separator' => ','], 1234.5];
        yield 'typographic apostrophe as thousands separator' => ["1\u{2019}234.50", ['thousands_separators' => ["'"]], 1234.5];
        yield 'invisible characters' => ["\u{FEFF}1\u{200B}234", [], 1234];
        yield 'blank' => ["\u{00A0} ", [], null];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideNumbers')]
    public function testNumbers(mixed $value, array $options, mixed $expected): void
    {
        self::assertSame($expected, $this->apply(NumberNormalizer::class, $value, $options));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideDecorationOnlyNumbers(): iterable
    {
        yield 'currency code alone' => ['USD'];
        yield 'currency symbol alone' => ['€'];
        // An amount with its currency is the job of a money normalizer
        yield 'amount with a currency symbol' => ['12,50 €'];
        yield 'amount with a currency code' => ['EUR 12.50'];
        yield 'word containing a currency code' => ['EURO'];
    }

    #[DataProvider('provideDecorationOnlyNumbers')]
    public function testDecorationOnlyIsNotAnEmptyNumber(string $value): void
    {
        self::assertSame('invalid_number', $this->error(NumberNormalizer::class, $value)->errorCode());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideDates(): iterable
    {
        yield 'spaces around separators' => ['15 / 01 / 2024', 'd/m/Y'];
        yield 'repeated and no-break spaces' => ["15/01/2024\u{00A0}\u{00A0} 10:00", 'd/m/Y H:i'];
        yield 'typographic dashes' => ["15\u{2013}01\u{2013}2024", 'd-m-Y'];
        yield 'invisible characters' => ["\u{FEFF}15/01/2024\u{200B}", 'd/m/Y'];
        yield 'invalid bytes' => ["15/01/2024\xA0", 'd/m/Y'];
    }

    #[DataProvider('provideDates')]
    public function testDates(string $value, string $format): void
    {
        $date = $this->apply(DateNormalizer::class, $value, ['formats' => [$format]]);

        self::assertInstanceOf(\DateTimeImmutable::class, $date);
        self::assertSame('2024-01-15', $date->format('Y-m-d'));
    }

    public function testMapIgnoresAccentsAndInnerSpaces(): void
    {
        $options = ['map' => ['Détail ligne' => 'line'], 'ignore_accents' => true];

        self::assertSame('line', $this->apply(MapNormalizer::class, "  DETAIL\u{00A0}  LIGNE ", $options));
    }

    public function testBooleanIgnoresAccentsAndUnicodeSpaces(): void
    {
        $options = ['true_values' => ['vrai'], 'false_values' => ['faux'], 'ignore_accents' => true];

        self::assertTrue($this->apply(BooleanNormalizer::class, "\u{00A0}Vr\u{00E2}i\u{200B}", $options));
    }

    /**
     * @param array<string, mixed> $options
     */
    private function apply(string $normalizer, mixed $value, array $options = []): mixed
    {
        return NormalizerFactory::create($normalizer, $options)->normalize($value);
    }

    /**
     * @param array<string, mixed> $options
     */
    private function error(string $normalizer, mixed $value, array $options = []): NormalizationException
    {
        try {
            $this->apply($normalizer, $value, $options);
        } catch (NormalizationException $exception) {
            return $exception;
        }

        self::fail('The normalization was expected to fail.');
    }
}
