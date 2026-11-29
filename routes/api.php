<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CitizenAuthController;
use App\Http\Controllers\Api\V1\CitizenServiceController;
use App\Http\Controllers\Api\V1\ScheduleController;
use App\Http\Controllers\Api\V1\TripController;
use App\Http\Middleware\EnsureActiveEmployee;
use App\Http\Middleware\EnsureCitizen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:6,1');

    Route::prefix('citizen')->group(function () {
        Route::post('/auth/register', [CitizenAuthController::class, 'register'])
            ->middleware('throttle:6,1');
        Route::post('/auth/login', [CitizenAuthController::class, 'login'])
            ->middleware('throttle:6,1');
        Route::get('/zones', [CitizenServiceController::class, 'zones']);
        Route::get('/zones/locate', [CitizenServiceController::class, 'locateZone']);

        Route::middleware(['auth:sanctum', EnsureCitizen::class])->group(function () {
            Route::get('/auth/me', [CitizenAuthController::class, 'me']);
            Route::post('/auth/logout', [CitizenAuthController::class, 'logout']);
            Route::put('/zone', [CitizenServiceController::class, 'updateZone']);
            Route::get('/schedules', [CitizenServiceController::class, 'schedules']);
            Route::get('/schedules/{schedule}', [CitizenServiceController::class, 'schedule']);
            Route::get('/trips', [CitizenServiceController::class, 'trips']);
            Route::get('/trips/{trip}', [CitizenServiceController::class, 'trip']);
            Route::post('/trips/{trip}/rating', [CitizenServiceController::class, 'rateTrip']);
        });
    });

    Route::middleware(['auth:sanctum', EnsureActiveEmployee::class])->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::get('/schedules/today', [ScheduleController::class, 'today']);
        Route::get('/schedules', [ScheduleController::class, 'index']);
        Route::get('/schedules/{schedule}', [ScheduleController::class, 'show']);
        Route::post('/schedules/{schedule}/attendance', [ScheduleController::class, 'recordAttendance']);
        Route::post('/schedules/{schedule}/trips', [TripController::class, 'start']);

        Route::get('/trips/current', [TripController::class, 'current']);
        Route::get('/trips', [TripController::class, 'index']);
        Route::get('/trips/{trip}', [TripController::class, 'show']);
        Route::post('/trips/{trip}/locations', [TripController::class, 'storeLocation']);
        Route::post('/trips/{trip}/finish', [TripController::class, 'finish']);
    });
});
