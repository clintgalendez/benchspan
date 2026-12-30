<?php

declare(strict_types=1);

namespace App\Workshop;

use Carbon\CarbonImmutable;

final class Calendar
{
    public const int OPEN = 9;

    public const int CLOSE = 18;

    public const int MAX_HOURS = 3;

    /** @return non-empty-list<string> */
    public static function days(CarbonImmutable $today): array
    {
        return array_map(fn (int $offset): string => $today->addDays($offset)->toDateString(), range(1, 7));
    }
}
