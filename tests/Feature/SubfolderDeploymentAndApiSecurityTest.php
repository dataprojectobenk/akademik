<?php

namespace Tests\Feature;

use App\Models\PersonalAccessToken;
use App\Models\User;
use App\Support\EnvironmentPathResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SubfolderDeploymentAndApiSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_environment_path_resolver_detects_apache_subfolder_automatically(): void
    {
        config(['app.subpath' => null, 'app.asset_url' => null, 'app.url' => 'http://localhost:8000']);
        $localRequest = Request::create('/login', 'GET', [], [], [], ['SCRIPT_NAME' => '/index.php']);
        $this->assertSame('', EnvironmentPathResolver::resolveBasePath($localRequest));

        $apachePublicRequest = Request::create('/akademik/login', 'GET', [], [], [], [
            'SCRIPT_NAME' => '/akademik/public/index.php',
        ]);
        $this->assertSame('/akademik', EnvironmentPathResolver::resolveBasePath($apachePublicRequest));

        $apacheAliasRequest = Request::create('/akademik/login', 'GET', [], [], [], [
            'SCRIPT_NAME' => '/akademik/index.php',
        ]);
        $this->assertSame('/akademik', EnvironmentPathResolver::resolveBasePath($apacheAliasRequest));

        $proxyRequest = Request::create('/login', 'GET');
        $proxyRequest->headers->set('X-Forwarded-Prefix', '/akademik/');
        $this->assertSame('/akademik', EnvironmentPathResolver::resolveBasePath($proxyRequest));

        $devToolsScriptRequest = Request::create('/.well-known/appspecific/com.chrome.devtools.json', 'GET', [], [], [], [
            'SCRIPT_NAME' => '/.well-known/appspecific/com.chrome.devtools.json',
        ]);
        $this->assertSame('', EnvironmentPathResolver::resolveBasePath($devToolsScriptRequest));

        config(['app.subpath' => '/akademik']);
        $this->assertSame('/akademik', EnvironmentPathResolver::resolveBasePath($localRequest));
    }

    public function test_inertia_shares_detected_base_path_on_apache_subfolder(): void
    {
        config(['app.subpath' => '/akademik']);

        $response = $this->get('/login');
        $response->assertOk();

        $page = $response->viewData('page');
        $this->assertSame('/akademik', $page['props']['basePath']);
    }

    public function test_unstripped_subpath_requests_from_reverse_proxy_route_correctly(): void
    {
        config([
            'app.subpath' => '/akademik',
            'app.url' => 'https://pesantren.mafatih.or.id/akademik',
            'app.force_https' => true,
        ]);

        // Simulasi request browser asli /akademik/login saat OpenResty/Nginx meneruskan path lengkap ke index.php
        $loginResponse = $this->get('https://pesantren.mafatih.or.id/akademik/login');
        $loginResponse->assertOk();
        $page = $loginResponse->viewData('page');
        $this->assertSame('Auth/Login', $page['component']);
        $this->assertStringStartsWith('/akademik/login', $page['url']);
        $this->assertSame('/akademik', $page['props']['basePath']);

        // Root subfolder /akademik tanpa trailing slash diarahkan ke /akademik/login
        $this->get('https://pesantren.mafatih.or.id/akademik')
            ->assertRedirect('https://pesantren.mafatih.or.id/akademik/login');

        // API route di bawah /akademik/api/v1/* juga terproses tanpa 404
        $this->getJson('https://pesantren.mafatih.or.id/akademik/api/v1/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('base_path', '/akademik');

        // Endpoint Portal Wali pada subpath /akademik menerima canonical HMAC path /api/v1/...
        config([
            'services.portal_wali.api_key' => 'subpath-test-key',
            'services.portal_wali.api_secret' => 'subpath-test-secret',
        ]);
        $ts = (string) time();
        $sig = hash_hmac('sha256', "{$ts}.GET./api/v1/portal-wali/santri/999999/semesters", 'subpath-test-secret');

        $this->withHeaders([
            'X-API-KEY' => 'subpath-test-key',
            'X-TIMESTAMP' => $ts,
            'X-SIGNATURE' => $sig,
        ])->getJson('https://pesantren.mafatih.or.id/akademik/api/v1/portal-wali/santri/999999/semesters')
            ->assertNotFound();
    }

    public function test_api_token_expires_in_one_day_and_unused_tokens_are_pruned(): void
    {
        $user = User::factory()->create([
            'username' => 'api_admin',
            'password' => Hash::make('secret123'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        $tokenResponse = $this->postJson('/api/v1/auth/token', [
            'username' => 'api_admin',
            'password' => 'secret123',
        ])->assertOk();

        $plainToken = $tokenResponse->json('token');
        $this->assertNotEmpty($plainToken);

        // Token aktif dapat mengakses endpoint terproteksi
        $this->withToken($plainToken)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.username', 'api_admin');

        // Reset cache RequestGuard antar request di dalam satu PHPUnit test
        $this->app['auth']->forgetGuards();

        // Token tidak dipakai selama > 1 hari ditolak meski expires_at belum lewat
        $unusedToken = $user->createToken('unused-client', ['*'], now()->addDays(2));
        $unusedModel = $unusedToken->accessToken;
        $unusedModel->forceFill(['created_at' => now()->subHours(25), 'last_used_at' => null])->save();

        $this->withToken($unusedToken->plainTextToken)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();

        $this->app['auth']->forgetGuards();

        // Token yang last_used_at > 1 hari juga ditolak & ikut ter-prune
        $staleToken = $user->createToken('stale-client', ['*'], now()->addDays(2));
        $staleToken->accessToken->forceFill(['last_used_at' => now()->subHours(25)])->save();

        $this->withToken($staleToken->plainTextToken)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();

        // Jalankan pruning otomatis
        Artisan::call('model:prune', [
            '--model' => [PersonalAccessToken::class],
        ]);

        $this->assertSame(1, PersonalAccessToken::count());
        $this->assertDatabaseHas('personal_access_tokens', ['name' => 'api-client']);
        $this->assertDatabaseMissing('personal_access_tokens', ['name' => 'unused-client']);
        $this->assertDatabaseMissing('personal_access_tokens', ['name' => 'stale-client']);
    }

    public function test_api_rate_limiter_blocks_flood_requests_with_429(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/v1/health')->assertOk();
        }

        $this->getJson('/api/v1/health')
            ->assertStatus(429)
            ->assertJsonStructure(['message']);
    }
}
