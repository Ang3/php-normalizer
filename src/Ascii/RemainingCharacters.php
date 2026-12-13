<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Ascii;

/**
 * What to do with the characters which have no ASCII transliteration: remove them, replace them, or keep them.
 */
enum RemainingCharacters: string
{
    case Remove = 'remove';
    case Replace = 'replace';
    case Keep = 'keep';
}
