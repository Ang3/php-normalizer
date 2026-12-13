<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer;

/**
 * What to do with several values in one value (e.g. "a@example.com; b@example.com"): throw an error, keep the first one, or return the list.
 */
enum Multiple: string
{
    case Error = 'error';
    case First = 'first';
    case List = 'list';
}
