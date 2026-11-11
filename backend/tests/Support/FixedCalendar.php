<?php

namespace Tests\Support;

use App\Application\Contracts\BusinessCalendar;
use Carbon\CarbonImmutable;

/**
 * Business calendar frozen at a chosen moment, for deterministic unit tests.
 */
final class FixedCalendar implements BusinessCalendar
{
    /**
     * @param  string  $now  The moment the calendar reports, e.g. "2026-06-15 10:00:00".
     */
    public function __construct(private readonly string $now = '2026-06-15 10:00:00') {}

    /**
     * {@inheritDoc}
     */
    public function today(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->now)->startOfDay();
    }

    /**
     * {@inheritDoc}
     */
    public function now(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->now);
    }
}
