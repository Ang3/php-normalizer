<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Tests\Documentation;

use Ang3\Component\Normalizer\AbstractNormalizer;
use Ang3\Component\Normalizer\OnInvalid;
use Ang3\Component\Normalizer\Text\StringHelper;

/**
 * The example of docs/en/custom-normalizers.md.
 */
final class PostalCodeNormalizer extends AbstractNormalizer
{
    public function __construct(
        private readonly int $length = 5,
        private readonly OnInvalid $onInvalid = OnInvalid::Error,
    ) {
        self::check($length > 0, 'length', 'The length must be greater than 0.');
    }

    public function normalize(mixed $value): mixed
    {
        if (null === $value) {
            return null;
        }

        // Dirty values first: Unicode spaces, invisible characters
        $code = preg_replace('/\s+/', '', StringHelper::normalizeSpaces($this->stringify($value))) ?? '';

        if ('' === $code) {
            return null;
        }

        // A spreadsheet drops the leading zeros: "1000" is "01000"
        $code = ctype_digit($code) ? str_pad($code, $this->length, '0', \STR_PAD_LEFT) : $code;

        if (1 === preg_match(sprintf('/^\d{%d}$/', $this->length), $code)) {
            return $code;
        }

        return match ($this->onInvalid) {
            OnInvalid::Null => null,
            OnInvalid::Pass => $code,
            OnInvalid::Error => throw $this->invalid($value, 'invalid_postal_code', 'The value is not a valid postal code.', ['expected' => sprintf('%d digits', $this->length)]),
        };
    }
}
