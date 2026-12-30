<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Workshop\Calendar;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $machines = json_decode((string) file_get_contents(database_path('workshop.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($machines): void {
            if (DB::table('machines')->exists()) {
                return;
            }

            foreach ($machines as $machine) {
                $blocks = $machine['hours'];
                unset($machine['hours']);
                DB::table('machines')->insert($machine);

                foreach (Calendar::days(CarbonImmutable::now('UTC')) as $offset => $day) {
                    foreach ($blocks as [$start, $length]) {
                        $booking = (string) Str::uuid();
                        foreach (range($start, $start + $length - 1) as $hour) {
                            DB::table('slots')->insert([
                                'machine' => $machine['code'],
                                'day' => $day,
                                'hour' => $offset % 2 ? Calendar::CLOSE - 1 - ($hour - Calendar::OPEN) : $hour,
                                'booking' => $booking,
                            ]);
                        }
                    }
                }
            }
        });
    }
}
