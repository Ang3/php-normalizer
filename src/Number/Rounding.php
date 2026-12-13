<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Number;

/**
 * What to do when digits must be dropped: an error, half away from zero, half to even, toward zero or away from zero.
 */
enum Rounding: string
{
    case Error = 'error';
    case HalfUp = 'half_up';
    case HalfEven = 'half_even';
    case Down = 'down';
    case Up = 'up';
}
