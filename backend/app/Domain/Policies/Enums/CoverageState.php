<?php

namespace App\Domain\Policies\Enums;

/**
 * Where today falls relative to a policy's coverage period.
 */
enum CoverageState: string
{
    /** Today is within the coverage dates. */
    case Active = 'active';

    /** The coverage period has ended. */
    case Expired = 'expired';

    /** The coverage period has not started yet. */
    case Upcoming = 'upcoming';
}
