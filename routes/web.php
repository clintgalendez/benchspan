<?php

declare(strict_types=1);

use App\Http\BookingController;
use App\Http\ScheduleController;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->file(public_path('ui/index.html')));
Route::get('/api/schedule', ScheduleController::class);

Route::middleware('throttle:30,1')->group(function (): void {
    Route::post('/api/bookings', [BookingController::class, 'store']);
    Route::delete('/api/bookings/{booking}', [BookingController::class, 'destroy'])->whereUuid('booking');
});

Route::get('/ready', function () {
    DB::table('machines')->exists();
    Cache::get('readiness');

    return response('ready');
})->withoutMiddleware('web');
