<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Map;

/**
 * Result of a value missing from the map: an error, the value unchanged, the default value, or null.
 */
enum UnknownValue: string
{
    case Error = 'error';
    case Pass = 'pass';
    case Default = 'default';
    case Null = 'null';
}
