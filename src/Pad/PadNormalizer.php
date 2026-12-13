<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Pad;

use Ang3\Component\Normalizer\AbstractNormalizer;

/**
 * Pads a value to a minimum length, e.g. codes whose leading zeros were lost by a spreadsheet ("1000" → "01000").
 *
 * A longer value is never truncated. Null and empty values are returned unchanged.
 */
final class PadNormalizer extends AbstractNormalizer
{
    public function __construct(
        private readonly int $length,
        private readonly string $character = '0',
        private readonly PadSide $side = PadSide::Left,
    ) {
        self::check($length > 0, 'length', 'The length must be greater than 0.');
        self::check('' !== $character, 'character', 'The padding character cannot be empty.');
    }

    public function normalize(mixed $value): mixed
    {
        if (null === $value || '' === $value) {
            return $value;
        }

        $string = $this->stringify($value);
        $length = \function_exists('mb_strlen') ? mb_strlen($string, 'UTF-8') : \strlen($string);
        $missing = $this->length - $length;

        if ($missing <= 0) {
            return $string;
        }

        $padding = str_repeat($this->character, $missing);
        $padding = \function_exists('mb_substr') ? mb_substr($padding, 0, $missing, 'UTF-8') : substr($padding, 0, $missing);

        return PadSide::Left === $this->side ? $padding.$string : $string.$padding;
    }
}
