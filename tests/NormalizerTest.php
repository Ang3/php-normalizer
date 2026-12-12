<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Tests;

use Ang3\Component\Normalizer\AbstractNormalizer;
use Ang3\Component\Normalizer\Exception\ExceptionInterface;
use Ang3\Component\Normalizer\Exception\InvalidOptionsException;
use Ang3\Component\Normalizer\Exception\NormalizationException;
use Ang3\Component\Normalizer\Exception\UnsupportedValueException;
use Ang3\Component\Normalizer\Generic\GenericNormalizers;
use Ang3\Component\Normalizer\NormalizerRegistry;
use Ang3\Component\Normalizer\Options\OptionDefinition;
use Ang3\Component\Normalizer\Options\OptionsSchema;
use Ang3\Component\Normalizer\Options\OptionType;
use Ang3\Component\Normalizer\Options\OptionViolationCode;
use PHPUnit\Framework\TestCase;

final class NormalizerTest extends TestCase
{
    public function testOptionsAreResolvedOncePerSetOfOptions(): void
    {
        $normalizer = new class extends AbstractNormalizer {
            public int $resolutions = 0;

            public function name(): string
            {
                return 'suffix';
            }

            public function optionsSchema(): OptionsSchema
            {
                ++$this->resolutions;

                return new OptionsSchema(new OptionDefinition('suffix', OptionType::String, default: '!'));
            }

            protected function process(mixed $value, array $options): mixed
            {
                return null === $value ? null : $this->stringify($value).self::stringOption($options, 'suffix');
            }
        };

        self::assertSame('a!', $normalizer->normalize('a'));
        self::assertSame('b!', $normalizer->normalize('b'));
        self::assertSame('c?', $normalizer->normalize('c', ['suffix' => '?']));
        self::assertSame('1?', $normalizer->normalize(1, ['suffix' => '?']));
        self::assertSame(2, $normalizer->resolutions, 'One resolution per set of options');

        // The cache is bounded: it is cleared beyond 64 sets of options
        for ($i = 0; $i < 100; ++$i) {
            $normalizer->normalize('x', ['suffix' => (string) $i]);
        }

        self::assertSame(102, $normalizer->resolutions);
        self::assertSame('x99', $normalizer->normalize('x', ['suffix' => '99']));
        self::assertSame(102, $normalizer->resolutions);
    }

    public function testInvalidOptionsCollectEveryViolation(): void
    {
        try {
            GenericNormalizers::registry()->normalize('number', '1', ['unknown' => true, 'rounding' => 'ceil']);
            self::fail('The options were expected to be invalid.');
        } catch (InvalidOptionsException $exception) {
            self::assertInstanceOf(ExceptionInterface::class, $exception);
            self::assertSame(
                [['unknown', OptionViolationCode::UnknownOption], ['rounding', OptionViolationCode::InvalidOptionValue]],
                array_map(static fn ($violation): array => [$violation->path, $violation->code], $exception->violations()),
            );
            self::assertStringContainsString('unknown: The option "unknown" does not exist.', $exception->getMessage());
        }
    }

    public function testUnsupportedValues(): void
    {
        try {
            GenericNormalizers::registry()->normalize('clean', ['an array']);
            self::fail('The value was expected to be unsupported.');
        } catch (UnsupportedValueException $exception) {
            self::assertInstanceOf(NormalizationException::class, $exception);
            self::assertSame('unsupported_value', $exception->errorCode());
            self::assertSame('clean', $exception->normalizer());
            self::assertSame(['an array'], $exception->value());
            self::assertSame(['expected' => 'a scalar value', 'type' => 'array'], $exception->details());
        }
    }

    public function testExceptionsExposeTheirReason(): void
    {
        try {
            GenericNormalizers::registry()->normalize('iban', 'FR7630006000011234567890188');
            self::fail('The value was expected to be invalid.');
        } catch (NormalizationException $exception) {
            self::assertSame('invalid_iban', $exception->errorCode());
            self::assertSame('iban', $exception->normalizer());
            self::assertSame('check_digits', $exception->reason());
        }
    }

    public function testRegistry(): void
    {
        $registry = GenericNormalizers::registry();

        self::assertTrue($registry->has('email'));
        self::assertFalse($registry->has('unknown'));
        self::assertSame('john@example.com', $registry->normalize('email', ' John@Example.com '));
        self::assertCount(\count(GenericNormalizers::all()), $registry->all(), 'Every generic normalizer has a unique name');

        $this->expectException(\OutOfBoundsException::class);
        $registry->get('unknown');
    }

    public function testRegistryReplacesANormalizerOfTheSameName(): void
    {
        $normalizer = GenericNormalizers::all()[0];
        $registry = new NormalizerRegistry([$normalizer]);
        $replacement = clone $normalizer;

        self::assertSame($replacement, $registry->add($replacement)->get($normalizer->name()));
    }
}
