<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortalWaliApiAuthorized
{
    private const MAX_TIMESTAMP_DRIFT_SECONDS = 300;

    public function handle(Request $request, Closure $next): Response
    {
        // 1. Jalur Token Sanctum internal (staf aktif yang memiliki akses E-Rapor / Santri)
        $sanctumUser = Auth::guard('sanctum')->user();
        if ($sanctumUser && $sanctumUser->is_active && (
            in_array($sanctumUser->role, ['super_admin', 'mudir'], true)
            || $sanctumUser->hasAnyPermission(['rapor.cetak', 'santri.view'])
        )) {
            $request->setUserResolver(fn () => $sanctumUser);

            return $next($request);
        }

        // 2. Jalur Server-to-Server BFF (kasa_apps / gateway Portal Wali) via X-API-KEY + opsional HMAC
        $configuredKey = (string) config('services.portal_wali.api_key', '');
        $providedKey = (string) $request->header('X-API-KEY', '');

        if ($configuredKey === '' || $providedKey === '' || ! hash_equals($configuredKey, $providedKey)) {
            return response()->json([
                'message' => 'Akses API Portal Wali tidak terotorisasi.',
            ], 401);
        }

        $configuredSecret = (string) config('services.portal_wali.api_secret', '');
        if ($configuredSecret !== '') {
            $timestamp = (string) $request->header('X-TIMESTAMP', '');
            $signature = (string) $request->header('X-SIGNATURE', '');

            if ($timestamp === '' || ! ctype_digit($timestamp) || $signature === '') {
                return response()->json([
                    'message' => 'Header otorisasi HMAC (X-TIMESTAMP / X-SIGNATURE) wajib diisi.',
                ], 401);
            }

            if (abs(time() - (int) $timestamp) > self::MAX_TIMESTAMP_DRIFT_SECONDS) {
                return response()->json([
                    'message' => 'Timestamp permintaan API telah kedaluwarsa.',
                ], 401);
            }

            $payload = sprintf(
                '%s.%s.%s',
                $timestamp,
                strtoupper($request->getMethod()),
                '/'.ltrim($request->path(), '/'),
            );
            $expectedSignature = hash_hmac('sha256', $payload, $configuredSecret);

            if (! hash_equals($expectedSignature, strtolower($signature))) {
                return response()->json([
                    'message' => 'Signature HMAC permintaan API tidak valid.',
                ], 401);
            }
        }

        return $next($request);
    }
}
