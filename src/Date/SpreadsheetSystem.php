<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Date;

/**
 * Date system of spreadsheet serial numbers: 1900 (Windows) or 1904 (former Mac).
 */
enum SpreadsheetSystem: string
{
    case Windows = '1900';
    case Mac = '1904';
}
