<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Boolean;

use Ang3\Component\Normalizer\AbstractNormalizer;
use Ang3\Component\Normalizer\Text\StringHelper;

/**
 * Converts a value to a boolean through configurable true and false values.
 *
 * $empty decides what an empty value (null, blank string) becomes: "null", "false" or "error". $unknown decides what
 * a value that is neither true nor false becomes: "error", "null" or "false". Booleans are returned unchanged.
 */
final class BooleanNormalizer extends AbstractNormalizer
{
    /**
     * @param list<string> $trueValues
     * @param list<string> $falseValues
     */
    public function __construct(
        private readonly array $trueValues = ['1', 'true', 'yes', 'y', 'on'],
        private readonly array $falseValues = ['0', 'false', 'no', 'n', 'off'],
        private readonly bool $caseSensitive = false,
        private readonly bool $ignoreAccents = false,
        private readonly BooleanFallback $empty = BooleanFallback::Null,
        private readonly BooleanFallback $unknown = BooleanFallback::Error,
    ) {
        self::assertStringList('trueValues', $trueValues);
        self::assertStringList('falseValues', $falseValues);
    }

    public function normalize(mixed $value): mixed
    {
        if (\is_bool($value)) {
            return $value;
        }

        $string = null === $value ? '' : trim(StringHelper::normalizeSpaces($this->stringify($value)));

        if ('' === $string) {
            return match ($this->empty) {
                BooleanFallback::Null => null,
                BooleanFallback::False => false,
                default => throw $this->invalid($value, 'invalid_boolean', 'A boolean value is required.'),
            };
        }

        $caseSensitive = $this->caseSensitive;
        $ignoreAccents = $this->ignoreAccents;
        $normalize = static function (string $item) use ($caseSensitive, $ignoreAccents): string {
            $item = trim(StringHelper::normalizeSpaces($item));
            $item = $ignoreAccents ? StringHelper::removeAccents($item) : $item;

            return $caseSensitive ? $item : StringHelper::lower($item);
        };
        $string = $normalize($string);
        $trueValues = array_map($normalize, $this->trueValues);
        $falseValues = array_map($normalize, $this->falseValues);

        if (\in_array($string, $trueValues, true)) {
            return true;
        }

        if (\in_array($string, $falseValues, true)) {
            return false;
        }

        return match ($this->unknown) {
            BooleanFallback::Null => null,
            BooleanFallback::False => false,
            default => throw $this->invalid($value, 'invalid_boolean', sprintf('The value "%s" is not a valid boolean.', $string), ['expected' => implode(', ', [...$this->trueValues, ...$this->falseValues])]),
        };
    }
}
