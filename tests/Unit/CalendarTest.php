<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Workshop\Calendar;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

final class CalendarTest extends TestCase
{
    public function test_window_skips_today_and_rolls_across_leap_day(): void
    {
        $days = Calendar::days(CarbonImmutable::parse('2028-02-28 23:59:59 UTC'));

        self::assertCount(7, $days);
        self::assertSame('2028-02-29', $days[0]);
        self::assertSame('2028-03-06', $days[6]);
    }
}
