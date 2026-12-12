<?php

namespace App\Providers;

use App\Models\PersonalAccessToken;
use App\Support\EnvironmentPathResolver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDeploymentUrls();
        $this->configureRateLimiting();
        $this->configureSanctum();
    }

    protected function configureDeploymentUrls(): void
    {
        if (app()->runningInConsole()) {
            $basePath = EnvironmentPathResolver::resolveBasePath();
            if ($basePath !== '' && EnvironmentPathResolver::shouldForceHttps()) {
                URL::forceScheme('https');
            }

            return;
        }

        $request = request();
        if (EnvironmentPathResolver::shouldForceHttps($request)) {
            URL::forceScheme('https');
        }

        $basePath = EnvironmentPathResolver::resolveBasePath($request);
        if ($basePath !== '') {
            $scheme = EnvironmentPathResolver::shouldForceHttps($request) ? 'https' : $request->getScheme();
            $rootUrl = $scheme.'://'.$request->getHttpHost().$basePath;
            URL::forceRootUrl($rootUrl);
        }
    }

    protected function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $identifier = strtolower(trim((string) ($request->input('username') ?: $request->input('nis') ?: 'guest')));

            return Limit::perMinute(5)
                ->by($identifier.'|'.$request->ip())
                ->response(function (Request $request, array $headers) {
                    if ($request->expectsJson() || $request->is('api/*')) {
                        return response()->json([
                            'message' => 'Terlalu banyak percobaan login. Silakan coba lagi nanti.',
                        ], 429, $headers);
                    }

                    return back()->withErrors([
                        'username' => 'Terlalu banyak percobaan login. Silakan tunggu sebentar.',
                    ]);
                });
        });

        RateLimiter::for('api', function (Request $request) {
            $key = $request->user()?->id ? 'user:'.$request->user()->id : 'ip:'.$request->ip();

            return Limit::perMinute(60)
                ->by($key)
                ->response(fn (Request $req, array $headers) => response()->json([
                    'message' => 'Terlalu banyak permintaan API. Batas laju request terlampaui.',
                ], 429, $headers));
        });

        RateLimiter::for('api-sensitive', function (Request $request) {
            $key = $request->user()?->id ? 'sensitive-user:'.$request->user()->id : 'sensitive-ip:'.$request->ip();

            return Limit::perMinute(20)
                ->by($key)
                ->response(fn (Request $req, array $headers) => response()->json([
                    'message' => 'Terlalu banyak permintaan pada endpoint sensitif. Silakan coba lagi nanti.',
                ], 429, $headers));
        });
    }

    protected function configureSanctum(): void
    {
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        Sanctum::authenticateAccessTokensUsing(
            static fn (PersonalAccessToken $accessToken, bool $isValid): bool => $isValid && ! $accessToken->isInactiveForOneDay(),
        );
    }
}
