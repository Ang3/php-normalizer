<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Tests\Documentation;

use Ang3\Component\Normalizer\Exception\InvalidOptionsException;
use Ang3\Component\Normalizer\Exception\NormalizationException;
use Ang3\Component\Normalizer\Generic\DateNormalizer;
use Ang3\Component\Normalizer\Generic\EmailNormalizer;
use Ang3\Component\Normalizer\Generic\GenericNormalizers;
use Ang3\Component\Normalizer\Generic\NumberNormalizer;
use PHPUnit\Framework\TestCase;

/**
 * The examples of the README and of the cookbook.
 */
final class DocumentationTest extends TestCase
{
    public function testReadme(): void
    {
        $number = new NumberNormalizer();
        self::assertSame(1234.5, $number->normalize('1 234,50 €', ['decimal_separator' => ',']));
        self::assertSame(-1250, $number->normalize('(12.50)', ['minor_units' => 2]));

        $date = (new DateNormalizer())->normalize('15/01/2024', ['formats' => ['d/m/Y']]);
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
        self::assertSame(['a@example.com', 'b@example.com'], $email->normalize('a@example.com; b@example.com', ['multiple' => 'list']));

        $registry = GenericNormalizers::registry();
        $registry->add(new PostalCodeNormalizer());
        self::assertSame('FR7630006000011234567890189', $registry->normalize('iban', 'fr76 3000 6000 0112 3456 7890 189'));

        try {
            $registry->normalize('date', '2024-01-15', ['formats' => ['Y-m-d', 42], 'unknown' => true]);
            self::fail('An exception was expected.');
        } catch (InvalidOptionsException $e) {
            self::assertSame(['unknown', 'formats[1]'], array_map(static fn ($violation): string => $violation->path, $e->violations()));
        }
    }

    public function testCustomNormalizer(): void
    {
        $normalizer = new PostalCodeNormalizer();

        self::assertSame('01000', $normalizer->normalize(1000));
        self::assertSame('75001', $normalizer->normalize("75\u{00A0}001"));
        self::assertNull($normalizer->normalize("\u{200B}"));
        self::assertNull($normalizer->normalize('ABC', ['on_invalid' => 'null']));

        try {
            $normalizer->normalize('ABC');
            self::fail('An exception was expected.');
        } catch (NormalizationException $e) {
            self::assertSame('invalid_postal_code', $e->errorCode());
            self::assertSame('postal_code', $e->normalizer());
        }
    }
}
