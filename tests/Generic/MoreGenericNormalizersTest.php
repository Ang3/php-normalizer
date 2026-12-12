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
use Ang3\Component\Normalizer\Generic\AsciiNormalizer;
use Ang3\Component\Normalizer\Generic\BicNormalizer;
use Ang3\Component\Normalizer\Generic\EmailNormalizer;
use Ang3\Component\Normalizer\Generic\HashNormalizer;
use Ang3\Component\Normalizer\Generic\IbanNormalizer;
use Ang3\Component\Normalizer\Generic\JsonNormalizer;
use Ang3\Component\Normalizer\Generic\KeepCharactersNormalizer;
use Ang3\Component\Normalizer\Generic\PadNormalizer;
use Ang3\Component\Normalizer\Generic\ReplaceNormalizer;
use Ang3\Component\Normalizer\Generic\SplitNormalizer;
use Ang3\Component\Normalizer\Generic\TruncateNormalizer;
use Ang3\Component\Normalizer\Generic\UrlNormalizer;
use Ang3\Component\Normalizer\Generic\UuidNormalizer;
use Ang3\Component\Normalizer\NormalizerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MoreGenericNormalizersTest extends TestCase
{
    /**
     * @return iterable<string, array{NormalizerInterface, mixed, array<string, mixed>, mixed}>
     */
    public static function provideValues(): iterable
    {
        // email
        yield 'email lower-cased' => [new EmailNormalizer(), ' John.Doe@Example.COM ', [], 'john.doe@example.com'];
        yield 'email domain only lower-cased' => [new EmailNormalizer(), 'John.Doe@Example.COM', ['lowercase' => 'domain'], 'John.Doe@example.com'];
        yield 'email display name' => [new EmailNormalizer(), 'John Doe <john@example.com>', [], 'john@example.com'];
        yield 'email mailto and punctuation' => [new EmailNormalizer(), "mailto:john@example.com;\u{00A0}", [], 'john@example.com'];
        yield 'email first of several' => [new EmailNormalizer(), 'a@example.com; b@example.com', ['multiple' => 'first'], 'a@example.com'];
        yield 'email list' => [new EmailNormalizer(), 'a@example.com, b@example.com', ['multiple' => 'list'], ['a@example.com', 'b@example.com']];
        yield 'email unicode local part' => [new EmailNormalizer(), 'élodie@example.com', [], 'élodie@example.com'];
        yield 'email invalid to null' => [new EmailNormalizer(), 'not an email', ['on_invalid' => 'null', 'separators' => []], null];
        yield 'email blank' => [new EmailNormalizer(), "\u{200B} ", [], null];

        // iban
        yield 'iban compact' => [new IbanNormalizer(), 'fr76 3000 6000 0112 3456 7890 189', [], 'FR7630006000011234567890189'];
        yield 'iban print' => [new IbanNormalizer(), 'IBAN: FR76-3000-6000-0112-3456-7890-189', ['format' => 'print'], 'FR76 3000 6000 0112 3456 7890 189'];
        yield 'iban other country' => [new IbanNormalizer(), 'DE89 3704 0044 0532 0130 00', [], 'DE89370400440532013000'];
        yield 'iban invalid to null' => [new IbanNormalizer(), 'FR7630006000011234567890188', ['on_invalid' => 'null'], null];

        // bic
        yield 'bic' => [new BicNormalizer(), ' bnpa fr pp ', [], 'BNPAFRPP'];
        yield 'bic to 11' => [new BicNormalizer(), 'BIC: BNPAFRPP', ['length' => '11'], 'BNPAFRPPXXX'];
        yield 'bic to 8' => [new BicNormalizer(), 'BNPAFRPPXXX', ['length' => '8'], 'BNPAFRPP'];
        yield 'bic branch kept' => [new BicNormalizer(), 'BNPAFRPPPAR', ['length' => '8'], 'BNPAFRPPPAR'];

        // url
        yield 'url scheme added' => [new UrlNormalizer(), 'www.Example.COM/Path', [], 'https://www.example.com/Path'];
        yield 'url kept' => [new UrlNormalizer(), 'http://example.com/a?b=c', [], 'http://example.com/a?b=c'];
        yield 'url invalid to null' => [new UrlNormalizer(), 'ftp://example.com', ['on_invalid' => 'null'], null];

        // uuid
        yield 'uuid canonical' => [new UuidNormalizer(), '{9F4E1C2A-8B3D-4F6A-9C1E-2D3B4A5C6D7E}', [], '9f4e1c2a-8b3d-4f6a-9c1e-2d3b4a5c6d7e'];
        yield 'uuid without dashes' => [new UuidNormalizer(), 'urn:uuid:9f4e1c2a8b3d4f6a9c1e2d3b4a5c6d7e', ['case' => 'upper'], '9F4E1C2A-8B3D-4F6A-9C1E-2D3B4A5C6D7E'];
        yield 'uuid version' => [new UuidNormalizer(), '9f4e1c2a-8b3d-4f6a-9c1e-2d3b4a5c6d7e', ['versions' => [7], 'on_invalid' => 'null'], null];

        // split
        yield 'split list' => [new SplitNormalizer(), ' red ; green|| blue ', [], ['red', 'green', 'blue']];
        yield 'split index' => [new SplitNormalizer(), 'red;green;blue', ['index' => -1], 'blue'];
        yield 'split missing index' => [new SplitNormalizer(), 'red', ['index' => 3], null];
        yield 'split pattern' => [new SplitNormalizer(), 'a1b22c', ['pattern' => '/\d+/'], ['a', 'b', 'c']];

        // truncate
        yield 'truncate' => [new TruncateNormalizer(), 'Élodie Dupont', ['max_length' => 6], 'Élodie'];
        yield 'truncate ellipsis' => [new TruncateNormalizer(), 'A long label to shorten', ['max_length' => 10, 'ellipsis' => '…'], 'A long la…'];
        yield 'truncate word boundary' => [new TruncateNormalizer(), 'A long label to shorten', ['max_length' => 12, 'word_boundary' => true], 'A long label'];
        yield 'truncate short' => [new TruncateNormalizer(), 'Short', ['max_length' => 10], 'Short'];

        // pad
        yield 'pad lost leading zero' => [new PadNormalizer(), 1000, ['length' => 5], '01000'];
        yield 'pad right' => [new PadNormalizer(), 'AB', ['length' => 4, 'character' => '-', 'side' => 'right'], 'AB--'];
        yield 'pad never truncates' => [new PadNormalizer(), '123456', ['length' => 5], '123456'];

        // replace
        yield 'replace' => [new ReplaceNormalizer(), 'Av. de la Gare', ['replacements' => ['Av.' => 'Avenue']], 'Avenue de la Gare'];
        yield 'replace case-insensitive' => [new ReplaceNormalizer(), 'ST DENIS', ['replacements' => ['st ' => 'Saint '], 'case_sensitive' => false], 'Saint DENIS'];

        // ascii
        yield 'ascii' => [new AsciiNormalizer(), 'Élodie Œuvre – Łódź', [], 'Elodie OEuvre - Lodz'];
        yield 'ascii remaining replaced' => [new AsciiNormalizer(), 'Prix 10 € 日本', ['remaining' => 'replace'], 'Prix 10 ? ??'];

        // keep characters
        yield 'keep digits' => [new KeepCharactersNormalizer(), 'N° 12-345 B', ['keep' => 'digits'], '12345'];
        yield 'keep alphanumeric with extra' => [new KeepCharactersNormalizer(), 'Réf: AB-12/3', ['keep' => 'alphanumeric', 'extra' => '-'], 'RéfAB-123'];
        yield 'keep nothing' => [new KeepCharactersNormalizer(), '---', ['keep' => 'digits'], null];

        // json
        yield 'json decode' => [new JsonNormalizer(), '{"a":{"b":1}}', [], ['a' => ['b' => 1]]];
        yield 'json path' => [new JsonNormalizer(), '{"address":{"city":"Paris"}}', ['path' => 'address.city'], 'Paris'];
        yield 'json missing path' => [new JsonNormalizer(), '{"a":1}', ['path' => 'b.c'], null];
        yield 'json encode' => [new JsonNormalizer(), ['a' => 'é/1'], ['mode' => 'encode'], '{"a":"é/1"}'];
        yield 'json invalid to null' => [new JsonNormalizer(), '{broken', ['on_invalid' => 'null'], null];

        // hash
        yield 'hash' => [new HashNormalizer(), 'abc', [], hash('sha256', 'abc')];
        yield 'hmac' => [new HashNormalizer(), 'abc', ['algorithm' => 'sha1', 'key' => 'secret'], hash_hmac('sha1', 'abc', 'secret')];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideValues')]
    public function testValues(NormalizerInterface $normalizer, mixed $value, array $options, mixed $expected): void
    {
        self::assertSame($expected, $this->apply($normalizer, $value, $options));
    }

    /**
     * @return iterable<string, array{NormalizerInterface, mixed, array<string, mixed>, string}>
     */
    public static function provideErrors(): iterable
    {
        yield 'email invalid' => [new EmailNormalizer(), 'john@', [], 'invalid_email'];
        yield 'email several' => [new EmailNormalizer(), 'a@example.com b@example.com', [], 'invalid_email'];
        yield 'iban check digits' => [new IbanNormalizer(), 'FR7630006000011234567890188', [], 'invalid_iban'];
        yield 'iban country' => [new IbanNormalizer(), 'DE89370400440532013000', ['countries' => ['FR']], 'invalid_iban'];
        yield 'bic structure' => [new BicNormalizer(), 'BNP123', [], 'invalid_bic'];
        yield 'url invalid' => [new UrlNormalizer(), 'http://', [], 'invalid_url'];
        yield 'uuid invalid' => [new UuidNormalizer(), 'not-a-uuid', [], 'invalid_uuid'];
        yield 'json invalid' => [new JsonNormalizer(), '{broken', [], 'invalid_json'];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideErrors')]
    public function testErrors(NormalizerInterface $normalizer, mixed $value, array $options, string $code): void
    {
        try {
            $this->apply($normalizer, $value, $options);
            self::fail('The normalization was expected to fail.');
        } catch (NormalizationException $exception) {
            self::assertSame($code, $exception->errorCode());
            self::assertSame($normalizer->name(), $exception->normalizer());
        }
    }

    public function testIbanCheckDigits(): void
    {
        self::assertTrue(IbanNormalizer::hasValidCheckDigits('GB82WEST12345698765432'));
        self::assertFalse(IbanNormalizer::hasValidCheckDigits('GB82WEST12345698765433'));
    }

    public function testInvalidOptions(): void
    {
        foreach ([
            [new HashNormalizer(), ['algorithm' => 'unknown']],
            [new TruncateNormalizer(), ['max_length' => 0]],
            [new PadNormalizer(), ['length' => 3, 'character' => '']],
            [new SplitNormalizer(), ['pattern' => '/(']],
        ] as [$normalizer, $options]) {
            try {
                $normalizer->optionsSchema()->resolve($options);
                self::fail(sprintf('The options of "%s" were expected to be invalid.', $normalizer->name()));
            } catch (InvalidOptionsException) {
                $this->addToAssertionCount(1);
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
