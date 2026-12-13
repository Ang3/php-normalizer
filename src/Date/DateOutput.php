<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Date;

/**
 * Form of the normalized date: a DateTimeImmutable, a string (see the output format) or a Unix timestamp.
 */
enum DateOutput: string
{
    case DateTime = 'datetime';
    case String = 'string';
    case Timestamp = 'timestamp';
}
