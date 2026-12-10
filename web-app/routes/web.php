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
Route::get('/control-room/timekeeper-logs', [ControlRoomController::class, 'timekeeperLogsPage'])->name('control-room.timekeeper-logs');
Route::get('/stand-portal', [ControlRoomController::class, 'standPortal'])->name('stand-portal.index');
Route::get('/api/stand-portal/logs', [ControlRoomController::class, 'listTimekeeperLogs']);
Route::post('/api/stand-portal/logs', [ControlRoomController::class, 'storeTimekeeperLog']);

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
    Route::post('/sltb-incident', [CommuterController::class, 'submitSltbIncident']);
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

Route::post('/api/spots/voice-report', [CommuterController::class, 'submitSltbIncident']);
Route::post('/api/spots/vision-scan', [CommuterController::class, 'visionScan']);
Route::post('/api/advisor/query', [CommuterController::class, 'askAdvisorQuery']);
Route::get('/api/buses', [CommuterController::class, 'listBuses']);
Route::post('/api/buses/reset-empty', [CommuterController::class, 'resetEmptyFleet']);
Route::post('/api/buses/restore-baseline', [CommuterController::class, 'restoreBaselineFleet']);
Route::get('/api/flow-balance/stop-intelligence', [CommuterController::class, 'stopIntelligence']);
Route::post('/api/flow-balance/left-behind-reports', [CommuterController::class, 'submitLeftBehind']);
Route::post('/api/flow-balance/voice-rescue', [CommuterController::class, 'askAdvisorQuery']);
Route::get('/api/flow-balance/map-overlays', [CommuterController::class, 'flowBalanceMapOverlays']);
Route::get('/api/community/impact', [CommuterController::class, 'communityImpactProfile']);
Route::get('/api/control-room/summary', [ControlRoomController::class, 'dashboardData']);
Route::post('/api/control-room/sltb-incidents/{incident}/status', [ControlRoomController::class, 'updateSltbIncidentStatus']);
Route::post('/api/control-room/left-behind/{demand}/status', [ControlRoomController::class, 'updateLeftBehindStatus']);
Route::get('/api/control-room/flow-balance', [ControlRoomController::class, 'flowBalanceData']);
Route::get('/api/control-room/dispatch-recommendations', [ControlRoomController::class, 'dispatchRecommendations']);
Route::post('/api/control-room/dispatch-simulate', [ControlRoomController::class, 'dispatchSimulate']);
Route::post('/api/control-room/dispatch-approve', [ControlRoomController::class, 'dispatchApprove']);