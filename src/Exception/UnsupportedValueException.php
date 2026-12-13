<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Exception;

/**
 * A value of a type the normalizer cannot read (e.g. an array given to a text normalizer).
 */
final class UnsupportedValueException extends NormalizationException
{
    public const CODE = 'unsupported_value';

    /**
     * @param class-string|null $normalizer
     */
    public function __construct(mixed $value, string $expected, ?string $normalizer = null, ?\Throwable $previous = null)
    {
        parent::__construct(
            sprintf('Unsupported value of type "%s": expected %s.', get_debug_type($value), $expected),
            $value,
            self::CODE,
            $normalizer,
            ['expected' => $expected, 'type' => get_debug_type($value)],
            $previous,
        );
    }
}
