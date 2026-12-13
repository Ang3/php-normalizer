<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Casing;

/**
 * Target case: "upper", "lower", "title" (each word), "sentence" (first letter of the text) or "capitalize" (first letter, the rest unchanged).
 */
enum CaseMode: string
{
    case Upper = 'upper';
    case Lower = 'lower';
    case Title = 'title';
    case Sentence = 'sentence';
    case Capitalize = 'capitalize';
}
