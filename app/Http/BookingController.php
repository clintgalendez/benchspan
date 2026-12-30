<?php

declare(strict_types=1);

namespace App\Http;

use App\Workshop\Calendar;
use App\Workshop\Reservations;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final readonly class BookingController
{
    public function __construct(private Reservations $reservations) {}

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'machine' => ['bail', 'required', 'string', 'max:12', 'ascii', 'uppercase', 'exists:machines,code'],
            'day' => ['required', 'string', Rule::in(Calendar::days(CarbonImmutable::now('UTC')))],
            'start' => ['required', 'integer:strict', 'min:'.Calendar::OPEN, 'max:'.(Calendar::CLOSE - 1)],
            'hours' => ['required', 'integer:strict', 'between:1,'.Calendar::MAX_HOURS],
        ]);

        if ($data['start'] + $data['hours'] > Calendar::CLOSE) {
            throw ValidationException::withMessages(['hours' => 'Choose a block ending by 18:00 UTC.']);
        }

        $booking = $this->reservations->reserve(
            $data['machine'], $data['day'], $data['start'], $data['hours'], SessionOwner::key($request)
        );

        if ($booking === null) {
            Log::info('booking.conflict', $data);

            return response()->json(['message' => 'This time is already booked. Choose another opening.'], 409);
        }

        Log::info('booking.created', $data);

        return response()->json(['booking' => $booking], 201);
    }

    public function destroy(Request $request, string $booking): Response
    {
        abort_unless($this->reservations->release($booking, SessionOwner::key($request)), 404);
        Log::info('booking.released');

        return response()->noContent();
    }
}
