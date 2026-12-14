<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer\Date;

/**
 * Time set on the normalized dates.
 */
enum TimeOfDay: string
{
    /**
     * The time read in the value (midnight for a date without time).
     */
    case Keep = 'keep';

    /**
     * 00:00:00.
     */
    case StartOfDay = 'start_of_day';

    /**
     * 23:59:59.
     */
    case EndOfDay = 'end_of_day';

    /**
     * 12:00:00.
     */
    case Noon = 'noon';

    /**
     * The time given by the $fixedTime parameter ("HH:MM[:SS]").
     */
    case Fixed = 'fixed';
}
