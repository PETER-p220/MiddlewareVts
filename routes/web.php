<?php

use App\Http\Controllers\DashboardController;
use App\Http\Middleware\DashboardAuth;
use Illuminate\Support\Facades\Route;

Route::middleware(DashboardAuth::class)->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/alerts', [DashboardController::class, 'alerts'])->name('alerts');
    Route::post('/alerts/acknowledge-all', [DashboardController::class, 'acknowledgeAll'])->name('alerts.ack-all');
    Route::post('/alerts/{alert}/acknowledge', [DashboardController::class, 'acknowledge'])->name('alerts.ack');

    Route::post('/devices', [DashboardController::class, 'store'])->name('devices.store');
    Route::get('/devices/{device}', [DashboardController::class, 'show'])->name('devices.show');
    Route::put('/devices/{device}', [DashboardController::class, 'update'])->name('devices.update');
    Route::delete('/devices/{device}', [DashboardController::class, 'destroy'])->name('devices.destroy');
    Route::post('/devices/{device}/baseline', [DashboardController::class, 'approveBaseline'])->name('devices.baseline');
});
