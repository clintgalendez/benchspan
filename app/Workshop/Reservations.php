<?php

declare(strict_types=1);

namespace App\Workshop;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class Reservations
{
    public function reserve(string $machine, string $day, int $start, int $hours, string $owner): ?string
    {
        $booking = (string) Str::uuid();
        $slots = [];
        foreach (range($start, $start + $hours - 1) as $hour) {
            $slots[] = compact('machine', 'day', 'hour', 'booking', 'owner');
        }

        // The primary key arbitrates competing inserts, including on an empty day.
        try {
            DB::transaction(fn () => DB::table('slots')->insert($slots), attempts: 3);
        } catch (UniqueConstraintViolationException) {
            return null;
        }

        return $booking;
    }

    public function release(string $booking, string $owner): bool
    {
        return DB::table('slots')->where(compact('booking', 'owner'))
            ->where('day', '>', now('UTC')->toDateString())->delete() > 0;
    }
}
