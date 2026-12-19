<?php

use App\Http\Controllers\Api\AuthTokenController;
use App\Http\Controllers\Api\PortalWaliRaportController;
use App\Http\Controllers\Api\PortalWaliTahfidzController;
use App\Support\EnvironmentPathResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:api')->group(function () {
    Route::get('/health', function (Request $request) {
        return response()->json([
            'status' => 'ok',
            'base_path' => EnvironmentPathResolver::resolveBasePath($request),
            'timestamp' => now()->toIso8601String(),
        ]);
    })->name('api.v1.health');

    Route::post('/auth/token', [AuthTokenController::class, 'store'])
        ->middleware('throttle:login')
        ->name('api.v1.auth.token');

    Route::middleware(['auth:sanctum', 'throttle:api-sensitive'])->group(function () {
        Route::get('/auth/me', [AuthTokenController::class, 'me'])->name('api.v1.auth.me');
        Route::post('/auth/logout', [AuthTokenController::class, 'destroy'])->name('api.v1.auth.logout');
    });

    // Endpoint Read-Only E-Rapor untuk Portal Wali / BFF kasa_apps (X-API-KEY + HMAC atau Bearer Sanctum)
    Route::prefix('portal-wali')
        ->middleware(['portal_wali.auth', 'throttle:api-sensitive'])
        ->group(function () {
            Route::get('/santri/{nis}/semesters', [PortalWaliRaportController::class, 'semesters'])
                ->name('api.v1.portal-wali.semesters');
            Route::get('/santri/{nis}/raport', [PortalWaliRaportController::class, 'raport'])
                ->name('api.v1.portal-wali.raport');
            Route::get('/santri/{nis}/tahfidz/semesters', [PortalWaliTahfidzController::class, 'semesters'])
                ->name('api.v1.portal-wali.tahfidz.semesters');
            Route::get('/santri/{nis}/raport-tahfidz', [PortalWaliTahfidzController::class, 'raport'])
                ->name('api.v1.portal-wali.raport-tahfidz');
        });
});
