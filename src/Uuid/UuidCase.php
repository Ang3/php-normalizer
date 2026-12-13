<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Uuid;

/**
 * Case of the hexadecimal digits of a UUID.
 */
enum UuidCase: string
{
    case Lower = 'lower';
    case Upper = 'upper';
}
