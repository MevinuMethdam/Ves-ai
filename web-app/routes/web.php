<?php

use App\Http\Controllers\CommuterController;
use App\Http\Controllers\ControlRoomController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/commuter'));

Route::get('/commuter', [CommuterController::class, 'index'])->name('commuter.index');
Route::get('/control-room', [ControlRoomController::class, 'index'])->name('control-room.index');

Route::prefix('api/transit')->group(function () {
    Route::get('/telemetry', [CommuterController::class, 'telemetry']);
    Route::get('/routes/{routeNumber}/geometry', [CommuterController::class, 'routeGeometry']);
    Route::post('/report', [CommuterController::class, 'submitReport']);
    Route::post('/advice', [CommuterController::class, 'askAdvice']);
});

Route::get('/api/control-room/summary', [ControlRoomController::class, 'dashboardData']);
