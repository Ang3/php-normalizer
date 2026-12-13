<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Json;

/**
 * Direction: decode a JSON string, or encode a value to JSON.
 */
enum JsonMode: string
{
    case Decode = 'decode';
    case Encode = 'encode';
}
