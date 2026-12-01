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
    Route::get('/nearby-halts', [CommuterController::class, 'nearbyHalts']);
    Route::get('/snap-walk-point', [CommuterController::class, 'snapWalkPoint']);
    Route::get('/nearby-transit', [CommuterController::class, 'nearbyTransit']);
    Route::get('/island-bus-network', [CommuterController::class, 'islandBusNetwork']);
    Route::get('/bus-halts', [CommuterController::class, 'busHalts']);
    Route::get('/walk-route', [CommuterController::class, 'walkRoute']);
    Route::post('/report', [CommuterController::class, 'submitReport']);
    Route::post('/advice', [CommuterController::class, 'askAdvice']);
    Route::post('/fleet/reset-empty', [CommuterController::class, 'resetEmptyFleet']);
    Route::post('/fleet/restore-baseline', [CommuterController::class, 'restoreBaselineFleet']);
});

Route::get('/api/control-room/summary', [ControlRoomController::class, 'dashboardData']);
