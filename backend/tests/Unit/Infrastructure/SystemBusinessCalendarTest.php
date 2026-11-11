<?php

namespace Tests\Unit\Infrastructure;

use App\Infrastructure\Time\SystemBusinessCalendar;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

/**
 * "Today" is the calendar day in the business timezone, not in UTC.
 */
class SystemBusinessCalendarTest extends TestCase
{
    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_today_follows_the_business_timezone(): void
    {
        // 22:30 UTC on 15 June is 01:30 on 16 June in Cairo.
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-06-15 22:30:00', 'UTC'));

        $this->assertSame('2026-06-16', (new SystemBusinessCalendar('Africa/Cairo'))->today()->toDateString());
        $this->assertSame('2026-06-15', (new SystemBusinessCalendar('UTC'))->today()->toDateString());
    }

    public function test_today_starts_at_midnight(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-06-15 10:45:12', 'UTC'));

        $this->assertSame('00:00:00', (new SystemBusinessCalendar('Africa/Cairo'))->today()->format('H:i:s'));
    }

    public function test_now_is_the_current_instant(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-06-15 10:45:12', 'UTC'));

        $this->assertTrue(
            (new SystemBusinessCalendar('Africa/Cairo'))->now()->equalTo(CarbonImmutable::parse('2026-06-15 10:45:12', 'UTC'))
        );
    }
}
