<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Options;

/**
 * A violation of an options schema, located by its path relative to the options (e.g. "formats[1]").
 */
final readonly class OptionViolation
{
    /**
     * @param array<string, scalar|null> $parameters
     */
    public function __construct(
        public string $path,
        public OptionViolationCode $code,
        public string $message,
        public array $parameters = [],
    ) {
    }
}
