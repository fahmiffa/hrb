<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EmployeeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::get('server-time', function () {
    return response()->json([
        'server_time' => now()->toIso8601String(),
        'timestamp'   => now()->timestamp,
        'formatted'   => now()->translatedFormat('l, d F Y H:i:s'),
    ]);
});

Route::group([
    'middleware' => 'api',
    'prefix' => 'auth'
], function ($router) {
    Route::post('login', [AuthController::class, 'login']);
    Route::post('logout', [AuthController::class, 'logout']);
    Route::post('refresh', [AuthController::class, 'refresh']);
    Route::post('me', [AuthController::class, 'me']);
    Route::post('avatar', [AuthController::class, 'updateAvatar']);
    Route::post('register-device', [AuthController::class, 'registerDevice']);
});

Route::group([
    'middleware' => 'auth:api'
], function ($router) {
    Route::apiResource('employees', EmployeeController::class);
    Route::get('karyawan', [EmployeeController::class, 'index']);
    Route::get('presensi/history', [\App\Http\Controllers\Api\PresensiController::class, 'history']);
    Route::get('presensi/config', [\App\Http\Controllers\Api\PresensiController::class, 'getConfig']);
    Route::post('presensi/qr', [\App\Http\Controllers\Api\PresensiController::class, 'storeFromQr']);
    Route::post('presensi/selfie', [\App\Http\Controllers\Api\PresensiController::class, 'storeFromSelfie']);

    // Cuti / Izin API
    Route::get('izin', [\App\Http\Controllers\Api\IzinController::class, 'index']);
    Route::post('izin', [\App\Http\Controllers\Api\IzinController::class, 'store']);
    Route::get('izin/{id}', [\App\Http\Controllers\Api\IzinController::class, 'show']);
    Route::delete('izin/{id}', [\App\Http\Controllers\Api\IzinController::class, 'destroy']);

    // Lembur API
    Route::get('lembur', [\App\Http\Controllers\Api\LemburController::class, 'index']);
    Route::post('lembur', [\App\Http\Controllers\Api\LemburController::class, 'store']);
    Route::get('lembur/{id}', [\App\Http\Controllers\Api\LemburController::class, 'show']);
});

