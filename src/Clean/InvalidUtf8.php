<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Clean;

/**
 * What to do with a value which is not valid UTF-8: convert it from the source encoding, strip the invalid bytes, or keep it.
 */
enum InvalidUtf8: string
{
    case Convert = 'convert';
    case Strip = 'strip';
    case Keep = 'keep';
}
