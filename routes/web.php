<?php

declare(strict_types=1);

use App\Http\ScheduleController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->file(public_path('ui/index.html')));
Route::get('/api/schedule', ScheduleController::class);
