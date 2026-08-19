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

Route::get('app-version', function () {
    $version = \App\Models\Config::where('key', 'app_version')->value('value') ?? '1.0.0';
    $minVersion = \App\Models\Config::where('key', 'app_min_version')->value('value') ?? '1.0.0';
    $updateUrl = \App\Models\Config::where('key', 'app_update_url')->value('value') ?? 'https://play.google.com/store/apps/details?id=com.murika.elmu';
    $updateMessage = \App\Models\Config::where('key', 'app_update_message')->value('value') ?? 'Versi baru aplikasi HRB telah tersedia. Silakan perbarui aplikasi Anda untuk melanjutkan.';
    $forceUpdate = (bool)(\App\Models\Config::where('key', 'app_force_update')->value('value') ?? true);

    return response()->json([
        'success' => true,
        'version' => $version,
        'min_version' => $minVersion,
        'update_url' => $updateUrl,
        'message' => $updateMessage,
        'force_update' => $forceUpdate,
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

