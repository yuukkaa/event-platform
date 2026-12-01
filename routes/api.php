<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\EventApiController;
use App\Http\Controllers\Api\RegistrationApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/events', [EventApiController::class, 'index']);
    Route::get('/organizers/{organizerSlug}/events/{eventSlug}', [EventApiController::class, 'show']);

    Route::post('/login', [AuthApiController::class, 'login']);
    Route::post('/logout', [AuthApiController::class, 'logout']);

    Route::post('/organizers/{organizerSlug}/events/{eventSlug}/registration', [RegistrationApiController::class, 'store']);
    Route::get('/registrations', [RegistrationApiController::class, 'index']);
});