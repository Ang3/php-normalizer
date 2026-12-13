<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Email;

/**
 * Part of the email addresses put in lower case: all, the domain only, or none.
 */
enum EmailLowercase: string
{
    case All = 'all';
    case Domain = 'domain';
    case None = 'none';
}
