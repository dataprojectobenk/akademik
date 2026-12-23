<?php

namespace App\Http\Middleware;

use App\Models\Jabatan;
use App\Support\EnvironmentPathResolver;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $roleLabel = null;
        $jabatanLabel = null;

        if ($user) {
            $roleLabel = $user->roleLabel();
            try {
                $jabatanLabel = Jabatan::query()->where('kode', $user->jabatan)->value('nama') ?? $user->jabatan;
            } catch (\Throwable) {
                $jabatanLabel = $user->jabatan;
            }
        }

        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'basePath' => EnvironmentPathResolver::resolveBasePath($request),
            'baseUrl' => url('/'),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'username' => $user->username,
                    'nama_lengkap' => $user->nama_lengkap,
                    'niy' => $user->niy,
                    'jabatan' => $user->jabatan,
                    'jabatan_label' => $jabatanLabel,
                    'role' => $user->role,
                    'role_label' => $roleLabel,
                    'roles' => $user->roleCodes(),
                    'role_labels' => $user->roleLabels(),
                    'permissions' => $user->resolvedPermissions(),
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
