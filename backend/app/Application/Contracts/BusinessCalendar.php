<?php

namespace App\Application\Contracts;

use Carbon\CarbonImmutable;

/**
 * Source of the current date and time as the business sees it.
 */
interface BusinessCalendar
{
    /**
     * The current calendar day in the business timezone, at midnight.
     */
    public function today(): CarbonImmutable;

    /**
     * The current instant, used to timestamp decisions.
     */
    public function now(): CarbonImmutable;
}
