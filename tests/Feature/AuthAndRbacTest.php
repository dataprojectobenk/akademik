<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_internal_user_can_login_with_username_and_access_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::factory()->create([
            'username' => 'ustadz_bima',
            'password' => Hash::make('secret123'),
            'role' => 'ustadz',
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'username' => 'ustadz_bima',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user, 'web');

        $this->get('/dashboard')->assertOk();
    }

    public function test_inactive_or_credential_less_user_cannot_login(): void
    {
        User::factory()->create([
            'username' => 'nonaktif',
            'password' => Hash::make('secret123'),
            'is_active' => false,
        ]);

        User::factory()->withoutCredentials()->create([
            'nama_lengkap' => 'Tanpa Akun',
            'is_active' => true,
        ]);

        $this->post('/login', [
            'username' => 'nonaktif',
            'password' => 'secret123',
        ])->assertSessionHasErrors('username');

        $this->post('/login', [
            'username' => '',
            'password' => 'secret123',
        ])->assertSessionHasErrors('username');

        $this->assertGuest('web');
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        User::factory()->create([
            'username' => 'admin_test',
            'password' => Hash::make('correct-password'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'username' => 'admin_test',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('username');
        }

        $this->post('/login', [
            'username' => 'admin_test',
            'password' => 'correct-password',
        ])->assertSessionHasErrors('username');

        $this->assertGuest('web');
    }

    public function test_rbac_middleware_restricts_access_by_role(): void
    {
        Route::middleware(['web', 'auth:web', 'role:super_admin'])->get('/test-admin-only', fn () => response('ok'));

        $ustadz = User::factory()->create(['role' => 'ustadz', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);

        $this->actingAs($ustadz, 'web')
            ->get('/test-admin-only')
            ->assertForbidden();

        $this->actingAs($admin, 'web')
            ->get('/test-admin-only')
            ->assertOk();
    }
}
