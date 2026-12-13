<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer;

/**
 * What to do with an invalid value: throw an error (default), return null, or return the cleaned value unchanged.
 */
enum OnInvalid: string
{
    case Error = 'error';
    case Null = 'null';
    case Pass = 'pass';
}
