<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Boolean;

/**
 * Result of an empty or an unknown boolean value: null, false, or an error.
 */
enum BooleanFallback: string
{
    case Null = 'null';
    case False = 'false';
    case Error = 'error';
}
