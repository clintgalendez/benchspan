<?php

declare(strict_types=1);

namespace App\Http;

use App\Workshop\Calendar;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class ScheduleController
{
    public function __invoke(Request $request): JsonResponse
    {
        $days = Calendar::days(CarbonImmutable::now('UTC'));
        $input = $request->validate(['day' => ['sometimes', 'required', 'string', Rule::in($days)]]);
        $day = $input['day'] ?? $days[0];

        $slots = DB::table('slots')->where('day', $day)
            ->select(['machine', 'hour', 'owner', 'booking'])->orderBy('hour')->get()->groupBy('machine');

        $mine = $slots->flatten(1)->whereStrict('owner', SessionOwner::key($request))
            ->groupBy('booking')->map(fn ($group, $booking): array => [
                'machine' => $group->first()->machine,
                'booking' => $booking,
                'start' => $group->first()->hour,
                'hours' => $group->count(),
            ])->groupBy('machine');

        $machines = DB::table('machines')->orderBy('name')->get()->map(fn (object $machine): array => [
            'code' => $machine->code,
            'name' => $machine->name,
            'detail' => $machine->detail,
            'mine' => $mine->get($machine->code)?->values()->all() ?? [],
            'busy' => $slots->get($machine->code)?->pluck('hour')->all() ?? [],
        ]);

        return response()->json([
            'day' => $day,
            'csrf' => $request->session()->token(),
            'days' => $days,
            'open' => Calendar::OPEN,
            'close' => Calendar::CLOSE,
            'maxHours' => Calendar::MAX_HOURS,
            'machines' => $machines,
        ])->header('Cache-Control', 'private, no-store');
    }
}
