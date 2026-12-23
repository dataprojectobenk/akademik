<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Mendeteksi base path aplikasi secara otomatis untuk deployment root (/) maupun subfolder Apache (/akademik).
 */
class EnvironmentPathResolver
{
    /**
     * Tentukan base path aplikasi tanpa trailing slash (contoh: '' atau '/akademik').
     */
    public static function resolveBasePath(?Request $request = null): string
    {
        $configuredBasePath = config('app.subpath');
        if (is_string($configuredBasePath) && trim($configuredBasePath) !== '') {
            return self::normalizePath($configuredBasePath);
        }

        $assetUrl = config('app.asset_url');
        if (is_string($assetUrl) && trim($assetUrl) !== '') {
            $parsedAssetPath = self::extractPath($assetUrl);
            if ($parsedAssetPath !== '') {
                return $parsedAssetPath;
            }
        }

        if (app()->environment('production')) {
            $appUrlPath = self::extractPath((string) config('app.url'));
            if ($appUrlPath !== '') {
                return $appUrlPath;
            }
        }

        if ($request !== null) {
            $forwardedPrefix = $request->headers->get('X-Forwarded-Prefix');
            if (is_string($forwardedPrefix) && trim($forwardedPrefix) !== '') {
                return self::normalizePath($forwardedPrefix);
            }

            $scriptName = (string) $request->server->get('SCRIPT_NAME', '');
            if ($scriptName !== '' && preg_match('#^(.*?)(?:/public)?/index\.php$#i', $scriptName, $matches) === 1) {
                $normalized = self::normalizePath((string) ($matches[1] ?? ''));
                if ($normalized !== '') {
                    return $normalized;
                }
            }
        }

        return '';
    }

    /**
     * Tentukan apakah koneksi aktif menggunakan HTTPS (termasuk di balik reverse proxy Apache/Nginx).
     */
    public static function shouldForceHttps(?Request $request = null): bool
    {
        if ((bool) config('app.force_https', false)) {
            return true;
        }

        $appUrl = (string) config('app.url');
        if (app()->environment('production') && str_starts_with(strtolower($appUrl), 'https://')) {
            return true;
        }

        if ($request !== null) {
            if ($request->isSecure()) {
                return true;
            }

            $forwardedProto = strtolower((string) $request->headers->get('X-Forwarded-Proto', ''));
            if ($forwardedProto === 'https') {
                return true;
            }
        }

        return false;
    }

    private static function extractPath(string $urlOrPath): string
    {
        $trimmed = trim($urlOrPath);
        if ($trimmed === '' || $trimmed === '/') {
            return '';
        }

        if (str_contains($trimmed, '://')) {
            $parsed = parse_url($trimmed, PHP_URL_PATH);

            return self::normalizePath(is_string($parsed) ? $parsed : '');
        }

        return self::normalizePath($trimmed);
    }

    public static function normalizePath(string $path): string
    {
        $trimmed = trim($path, " \t\n\r\0\x0B/");

        return $trimmed === '' ? '' : '/'.$trimmed;
    }
}
