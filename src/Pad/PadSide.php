<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Pad;

/**
 * Side where the padding is added.
 */
enum PadSide: string
{
    case Left = 'left';
    case Right = 'right';
}
