<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Number;

/**
 * Form of the normalized number: "auto" (an integer when there is no decimal, a float otherwise), an int, a float or an exact decimal string.
 */
enum NumberOutput: string
{
    case Auto = 'auto';
    case Int = 'int';
    case Float = 'float';
    case String = 'string';
}
