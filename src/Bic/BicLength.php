<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Bic;

/**
 * Length of the BICs: kept as given, 8 characters (without the "XXX" branch code) or 11 characters.
 */
enum BicLength: string
{
    case Keep = 'keep';
    case Short = '8';
    case Long = '11';
}
