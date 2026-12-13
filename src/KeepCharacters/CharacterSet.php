<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\KeepCharacters;

/**
 * Characters to keep: digits, letters (Unicode included) or both.
 */
enum CharacterSet: string
{
    case Digits = 'digits';
    case Letters = 'letters';
    case Alphanumeric = 'alphanumeric';
}
