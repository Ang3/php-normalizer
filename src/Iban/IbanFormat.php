<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Iban;

/**
 * Format of the IBANs: compact ("FR7630006000011234567890189") or print (groups of four characters).
 */
enum IbanFormat: string
{
    case Compact = 'compact';
    case Print = 'print';
}
