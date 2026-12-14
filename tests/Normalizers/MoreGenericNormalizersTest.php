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
use Ang3\Component\Normalizer\Email\EmailNormalizer;
use Ang3\Component\Normalizer\Exception\InvalidParameterException;
use Ang3\Component\Normalizer\Exception\NormalizationException;
use Ang3\Component\Normalizer\Hash\HashNormalizer;
use Ang3\Component\Normalizer\Iban\IbanNormalizer;
use Ang3\Component\Normalizer\Json\JsonNormalizer;
use Ang3\Component\Normalizer\KeepCharacters\KeepCharactersNormalizer;
use Ang3\Component\Normalizer\NormalizerInterface;
use Ang3\Component\Normalizer\Pad\PadNormalizer;
use Ang3\Component\Normalizer\Replace\ReplaceNormalizer;
use Ang3\Component\Normalizer\Split\SplitNormalizer;
use Ang3\Component\Normalizer\Tests\Fixtures\NormalizerFactory;
use Ang3\Component\Normalizer\Truncate\TruncateNormalizer;
use Ang3\Component\Normalizer\Url\UrlNormalizer;
use Ang3\Component\Normalizer\Uuid\UuidNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MoreGenericNormalizersTest extends TestCase
{
    /**
     * @return iterable<string, array{class-string<NormalizerInterface>, mixed, array<string, mixed>, mixed}>
     */
    public static function provideValues(): iterable
    {
        // email
        yield 'email lower-cased' => [EmailNormalizer::class, ' John.Doe@Example.COM ', [], 'john.doe@example.com'];
        yield 'email domain only lower-cased' => [EmailNormalizer::class, 'John.Doe@Example.COM', ['lowercase' => 'domain'], 'John.Doe@example.com'];
        yield 'email display name' => [EmailNormalizer::class, 'John Doe <john@example.com>', [], 'john@example.com'];
        yield 'email mailto and punctuation' => [EmailNormalizer::class, "mailto:john@example.com;\u{00A0}", [], 'john@example.com'];
        yield 'email first of several' => [EmailNormalizer::class, 'a@example.com; b@example.com', ['multiple' => 'first'], 'a@example.com'];
        yield 'email list' => [EmailNormalizer::class, 'a@example.com, b@example.com', ['multiple' => 'list'], ['a@example.com', 'b@example.com']];
        yield 'email unicode local part' => [EmailNormalizer::class, 'élodie@example.com', [], 'élodie@example.com'];
        yield 'email invalid to null' => [EmailNormalizer::class, 'not an email', ['on_invalid' => 'null', 'separators' => []], null];
        yield 'email blank' => [EmailNormalizer::class, "\u{200B} ", [], null];

        // iban
        yield 'iban compact' => [IbanNormalizer::class, 'fr76 3000 6000 0112 3456 7890 189', [], 'FR7630006000011234567890189'];
        yield 'iban print' => [IbanNormalizer::class, 'IBAN: FR76-3000-6000-0112-3456-7890-189', ['format' => 'print'], 'FR76 3000 6000 0112 3456 7890 189'];
        yield 'iban other country' => [IbanNormalizer::class, 'DE89 3704 0044 0532 0130 00', [], 'DE89370400440532013000'];
        yield 'iban invalid to null' => [IbanNormalizer::class, 'FR7630006000011234567890188', ['on_invalid' => 'null'], null];

        // bic
        yield 'bic' => [BicNormalizer::class, ' bnpa fr pp ', [], 'BNPAFRPP'];
        yield 'bic to 11' => [BicNormalizer::class, 'BIC: BNPAFRPP', ['length' => '11'], 'BNPAFRPPXXX'];
        yield 'bic to 8' => [BicNormalizer::class, 'BNPAFRPPXXX', ['length' => '8'], 'BNPAFRPP'];
        yield 'bic branch kept' => [BicNormalizer::class, 'BNPAFRPPPAR', ['length' => '8'], 'BNPAFRPPPAR'];

        // url
        yield 'url scheme added' => [UrlNormalizer::class, 'www.Example.COM/Path', [], 'https://www.example.com/Path'];
        yield 'url kept' => [UrlNormalizer::class, 'http://example.com/a?b=c', [], 'http://example.com/a?b=c'];
        yield 'url invalid to null' => [UrlNormalizer::class, 'ftp://example.com', ['on_invalid' => 'null'], null];

        // uuid
        yield 'uuid canonical' => [UuidNormalizer::class, '{9F4E1C2A-8B3D-4F6A-9C1E-2D3B4A5C6D7E}', [], '9f4e1c2a-8b3d-4f6a-9c1e-2d3b4a5c6d7e'];
        yield 'uuid without dashes' => [UuidNormalizer::class, 'urn:uuid:9f4e1c2a8b3d4f6a9c1e2d3b4a5c6d7e', ['case' => 'upper'], '9F4E1C2A-8B3D-4F6A-9C1E-2D3B4A5C6D7E'];
        yield 'uuid version' => [UuidNormalizer::class, '9f4e1c2a-8b3d-4f6a-9c1e-2d3b4a5c6d7e', ['versions' => [7], 'on_invalid' => 'null'], null];

        // split
        yield 'split list' => [SplitNormalizer::class, ' red ; green|| blue ', [], ['red', 'green', 'blue']];
        yield 'split index' => [SplitNormalizer::class, 'red;green;blue', ['index' => -1], 'blue'];
        yield 'split missing index' => [SplitNormalizer::class, 'red', ['index' => 3], null];
        yield 'split pattern' => [SplitNormalizer::class, 'a1b22c', ['pattern' => '/\d+/'], ['a', 'b', 'c']];

        // truncate
        yield 'truncate' => [TruncateNormalizer::class, 'Élodie Dupont', ['max_length' => 6], 'Élodie'];
        yield 'truncate ellipsis' => [TruncateNormalizer::class, 'A long label to shorten', ['max_length' => 10, 'ellipsis' => '…'], 'A long la…'];
        yield 'truncate word boundary' => [TruncateNormalizer::class, 'A long label to shorten', ['max_length' => 12, 'word_boundary' => true], 'A long label'];
        yield 'truncate short' => [TruncateNormalizer::class, 'Short', ['max_length' => 10], 'Short'];

        // pad
        yield 'pad lost leading zero' => [PadNormalizer::class, 1000, ['length' => 5], '01000'];
        yield 'pad right' => [PadNormalizer::class, 'AB', ['length' => 4, 'character' => '-', 'side' => 'right'], 'AB--'];
        yield 'pad never truncates' => [PadNormalizer::class, '123456', ['length' => 5], '123456'];

        // replace
        yield 'replace' => [ReplaceNormalizer::class, 'Av. de la Gare', ['replacements' => ['Av.' => 'Avenue']], 'Avenue de la Gare'];
        yield 'replace case-insensitive' => [ReplaceNormalizer::class, 'ST DENIS', ['replacements' => ['st ' => 'Saint '], 'case_sensitive' => false], 'Saint DENIS'];

        // ascii
        yield 'ascii' => [AsciiNormalizer::class, 'Élodie Œuvre – Łódź', [], 'Elodie OEuvre - Lodz'];
        yield 'ascii remaining replaced by default' => [AsciiNormalizer::class, "Prix 10 € \u{E000}\u{10FFFD}", [], 'Prix 10 EUR ??'];
        yield 'ascii remaining removed' => [AsciiNormalizer::class, "Prix 10 € \u{E000}\u{10FFFD}", ['remaining' => 'remove'], 'Prix 10 EUR '];

        // keep characters
        yield 'keep digits' => [KeepCharactersNormalizer::class, 'N° 12-345 B', ['keep' => 'digits'], '12345'];
        yield 'keep alphanumeric with extra' => [KeepCharactersNormalizer::class, 'Réf: AB-12/3', ['keep' => 'alphanumeric', 'extra' => '-'], 'RéfAB-123'];
        yield 'keep nothing' => [KeepCharactersNormalizer::class, '---', ['keep' => 'digits'], null];

        // json
        yield 'json decode' => [JsonNormalizer::class, '{"a":{"b":1}}', [], ['a' => ['b' => 1]]];
        yield 'json path' => [JsonNormalizer::class, '{"address":{"city":"Paris"}}', ['path' => 'address.city'], 'Paris'];
        yield 'json missing path' => [JsonNormalizer::class, '{"a":1}', ['path' => 'b.c'], null];
        yield 'json encode' => [JsonNormalizer::class, ['a' => 'é/1'], ['mode' => 'encode'], '{"a":"é/1"}'];
        yield 'json invalid to null' => [JsonNormalizer::class, '{broken', ['on_invalid' => 'null'], null];

        // hash
        yield 'hash' => [HashNormalizer::class, 'abc', [], hash('sha256', 'abc')];
        yield 'hmac' => [HashNormalizer::class, 'abc', ['algorithm' => 'sha1', 'key' => 'secret'], hash_hmac('sha1', 'abc', 'secret')];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideValues')]
    public function testValues(string $normalizer, mixed $value, array $options, mixed $expected): void
    {
        self::assertSame($expected, $this->apply($normalizer, $value, $options));
    }

    /**
     * @return iterable<string, array{class-string<NormalizerInterface>, mixed, array<string, mixed>, string}>
     */
    public static function provideErrors(): iterable
    {
        yield 'email invalid' => [EmailNormalizer::class, 'john@', [], 'invalid_email'];
        yield 'email several' => [EmailNormalizer::class, 'a@example.com b@example.com', [], 'invalid_email'];
        yield 'iban check digits' => [IbanNormalizer::class, 'FR7630006000011234567890188', [], 'invalid_iban'];
        yield 'iban country' => [IbanNormalizer::class, 'DE89370400440532013000', ['countries' => ['FR']], 'invalid_iban'];
        yield 'bic structure' => [BicNormalizer::class, 'BNP123', [], 'invalid_bic'];
        yield 'url invalid' => [UrlNormalizer::class, 'http://', [], 'invalid_url'];
        yield 'uuid invalid' => [UuidNormalizer::class, 'not-a-uuid', [], 'invalid_uuid'];
        yield 'json invalid' => [JsonNormalizer::class, '{broken', [], 'invalid_json'];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideErrors')]
    public function testErrors(string $normalizer, mixed $value, array $options, string $code): void
    {
        try {
            $this->apply($normalizer, $value, $options);
            self::fail('The normalization was expected to fail.');
        } catch (NormalizationException $exception) {
            self::assertSame($code, $exception->errorCode());
            self::assertSame($normalizer, $exception->normalizer());
        }
    }

    public function testIbanRegistryAndSuggestions(): void
    {
        $normalizer = new IbanNormalizer();

        self::assertSame('GB82WEST12345698765432', $normalizer->normalize('gb82 west 1234 5698 7654 32'));

        foreach (['FR763000600001123456789018' => 'registry', 'XX7630006000011234567890189' => 'unknown_country', 'GB82WEST12345698765433' => 'check_digits', 'FR76 3000' => 'structure'] as $iban => $reason) {
            try {
                $normalizer->normalize($iban);
                self::fail(sprintf('"%s" was expected to be invalid.', $iban));
            } catch (NormalizationException $exception) {
                self::assertSame($reason, $exception->reason(), $iban);
            }
        }

        try {
            // A letter O typed for a zero
            $normalizer->normalize('FR763OOO6000011234567890189');
            self::fail('An exception was expected.');
        } catch (NormalizationException $exception) {
            self::assertSame('registry', $exception->reason());
            self::assertStringContainsString('FR7630006000011234567890189', (string) $exception->details()['suggestions']);
        }
    }

    public function testInvalidOptions(): void
    {
        foreach ([
            [HashNormalizer::class, ['algorithm' => 'unknown']],
            [TruncateNormalizer::class, ['max_length' => 0]],
            [PadNormalizer::class, ['length' => 3, 'character' => '']],
            [SplitNormalizer::class, ['pattern' => '/(']],
        ] as [$normalizer, $options]) {
            try {
                NormalizerFactory::create($normalizer, $options);
                self::fail(sprintf('The options of "%s" were expected to be invalid.', $normalizer));
            } catch (InvalidParameterException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    /**
     * @param array<string, mixed> $options
     */
    private function apply(string $normalizer, mixed $value, array $options): mixed
    {
        return NormalizerFactory::create($normalizer, $options)->normalize($value);
    }
}
