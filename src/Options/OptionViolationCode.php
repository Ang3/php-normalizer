<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Options;

/**
 * Stable codes of the option violations.
 */
enum OptionViolationCode: string
{
    case UnknownOption = 'unknown_option';
    case MissingOption = 'missing_option';
    case InvalidOptionType = 'invalid_option_type';
    case InvalidOptionValue = 'invalid_option_value';
}
