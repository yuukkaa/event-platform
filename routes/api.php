<?php

use App\Http\Controllers\Api\EventApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/events', [EventApiController::class, 'index']);
    Route::get('/organizers/{organizerSlug}/events/{eventSlug}', [EventApiController::class, 'show']);
});