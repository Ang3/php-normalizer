<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Number;

/**
 * Decimal separator of the input: ".", "," or detected ("auto": both present, the last one is decimal; a single separator occurring several times is a thousands separator).
 */
enum DecimalSeparator: string
{
    case Dot = '.';
    case Comma = ',';
    case Auto = 'auto';
}
