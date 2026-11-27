<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Network\NetworkDashboardController;
use App\Http\Controllers\Network\OltDeviceController;
use App\Http\Controllers\Network\PonPortController;
use App\Http\Controllers\Network\OnuController;
use App\Http\Controllers\Network\CustomerDiagnosticsController;
use App\Http\Controllers\Network\NetworkAlarmController;
use App\Http\Controllers\Network\ConfigJobController;

// 1. Dashboard
Route::get('/', [NetworkDashboardController::class, 'index'])->name('dashboard');

// 2. OLT Devices Management
Route::resource('olts', OltDeviceController::class);
Route::post('olts/{olt}/test', [OltDeviceController::class, 'testConnection'])->name('olts.test');
Route::post('olts/{olt}/sync', [OltDeviceController::class, 'syncDevice'])->name('olts.sync');

// 3. PON Ports
Route::get('pons', [PonPortController::class, 'index'])->name('pons.index');
Route::get('pons/{pon}', [PonPortController::class, 'show'])->name('pons.show');

// 4. ONU / ONT List & Optical Signal Check
Route::get('onus', [OnuController::class, 'index'])->name('onus.index');
Route::get('onus/pending', [OnuController::class, 'pending'])->name('onus.pending');
Route::post('onus/{onu}/signal-check', [OnuController::class, 'checkSignal'])->name('onus.signal-check');
Route::post('onus/{onu}/reboot', [OnuController::class, 'reboot'])->name('onus.reboot');
Route::get('onus/{onu}', [OnuController::class, 'show'])->name('onus.show');
Route::post('onus/register', [OnuController::class, 'register'])->name('onus.register');

// 5. Customer Diagnostics (Search by ID, Phone, PPPoE username)
Route::get('diagnostics', [CustomerDiagnosticsController::class, 'index'])->name('diagnostics');

// 6. Alarms & History
Route::get('alarms', [NetworkAlarmController::class, 'index'])->name('alarms');
Route::post('alarms/{alarm}/clear', [NetworkAlarmController::class, 'clear'])->name('alarms.clear');

// 7. Configuration & Audit Jobs
Route::get('jobs', [ConfigJobController::class, 'index'])->name('jobs');
