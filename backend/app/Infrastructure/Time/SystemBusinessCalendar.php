<?php

namespace App\Infrastructure\Time;

use App\Application\Contracts\BusinessCalendar;
use Carbon\CarbonImmutable;

/**
 * Business calendar driven by the system clock and the configured timezone.
 */
final class SystemBusinessCalendar implements BusinessCalendar
{
    /**
     * @param  string  $timezone  IANA timezone the operations team works in.
     */
    public function __construct(private readonly string $timezone) {}

    /**
     * {@inheritDoc}
     */
    public function today(): CarbonImmutable
    {
        return CarbonImmutable::now($this->timezone)->startOfDay();
    }

    /**
     * {@inheritDoc}
     */
    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now();
    }
}
