<?php

use App\Http\Controllers\CommuterController;
use App\Http\Controllers\ControlRoomController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('landing'))->name('landing');

Route::get('/commuter', [CommuterController::class, 'index'])->name('commuter.index');
Route::get('/control-room/login', [ControlRoomController::class, 'showLogin'])->name('control-room.login');
Route::post('/control-room/login', [ControlRoomController::class, 'login'])->name('control-room.login.submit');
Route::post('/control-room/logout', [ControlRoomController::class, 'logout'])->name('control-room.logout');
Route::get('/control-room', [ControlRoomController::class, 'index'])->name('control-room.index');
Route::get('/control-room/fleet', [ControlRoomController::class, 'fleet'])->name('control-room.fleet');
Route::get('/control-room/reports', [ControlRoomController::class, 'reports'])->name('control-room.reports');
Route::get('/control-room/flow-balance', [ControlRoomController::class, 'flowBalancePage'])->name('control-room.flow-balance');
Route::get('/control-room/dispatch', [ControlRoomController::class, 'dispatchPage'])->name('control-room.dispatch');
Route::get('/stand-portal', [ControlRoomController::class, 'standPortal'])->name('stand-portal.index');

Route::prefix('api/transit')->group(function () {
    Route::get('/telemetry', [CommuterController::class, 'telemetry']);
    Route::get('/all-geometries', [CommuterController::class, 'allGeometries']);
    Route::get('/routes/{routeNumber}/geometry', [CommuterController::class, 'routeGeometry']);
    Route::get('/nearby-halts', [CommuterController::class, 'nearbyHalts']);
    Route::get('/snap-walk-point', [CommuterController::class, 'snapWalkPoint']);
    Route::get('/nearby-transit', [CommuterController::class, 'nearbyTransit']);
    Route::get('/island-bus-network', [CommuterController::class, 'islandBusNetwork']);
    Route::get('/bus-halts', [CommuterController::class, 'busHalts']);
    Route::get('/walk-route', [CommuterController::class, 'walkRoute']);
    Route::post('/report', [CommuterController::class, 'submitReport']);
    Route::post('/left-behind', [CommuterController::class, 'submitLeftBehind']);
    Route::get('/left-behind', [CommuterController::class, 'listLeftBehind']);
    Route::post('/queue-debt', [CommuterController::class, 'queueDebt']);
    Route::get('/capacity-exchange', [CommuterController::class, 'capacityExchange']);
    Route::get('/crowd-predictions', [CommuterController::class, 'crowdPredictions']);
    Route::get('/trust-summary', [CommuterController::class, 'trustSummary']);
    Route::post('/advice', [CommuterController::class, 'askAdvice']);
    Route::post('/fleet/reset-empty', [CommuterController::class, 'resetEmptyFleet']);
    Route::post('/fleet/restore-baseline', [CommuterController::class, 'restoreBaselineFleet']);
});

Route::get('/api/control-room/summary', [ControlRoomController::class, 'dashboardData']);
Route::get('/api/control-room/flow-balance', [ControlRoomController::class, 'flowBalanceData']);
Route::get('/api/control-room/dispatch-recommendations', [ControlRoomController::class, 'dispatchRecommendations']);
Route::post('/api/control-room/dispatch-simulate', [ControlRoomController::class, 'dispatchSimulate']);
Route::post('/api/control-room/dispatch-approve', [ControlRoomController::class, 'dispatchApprove']);