<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreAsatidzRequest;
use App\Http\Requests\Master\UpdateAsatidzRequest;
use App\Models\Jabatan;
use App\Models\Role;
use App\Models\Semester;
use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class AsatidzController extends Controller
{
    public function index(Request $request): Response
    {
        $semesterAktif = Semester::query()->with('tahunAjaran')->where('is_active', true)->first();

        $search = trim((string) $request->string('q'));
        $roleFilter = $request->input('role');
        $statusFilter = $request->input('status');
        $perPage = in_array((int) $request->input('per_page', 15), [10, 15, 25, 50, 100], true)
            ? (int) $request->input('per_page', 15)
            : 15;

        $query = User::query()
            ->with(['assignedRoles:id,kode,nama'])
            ->withCount(['kelasWali', 'kelasMataPelajarans']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('niy', 'like', "%{$search}%");
            });
        }

        if ($roleFilter !== null && $roleFilter !== '' && $roleFilter !== 'all') {
            $query->where(function ($q) use ($roleFilter): void {
                $q->where('role', $roleFilter)
                    ->orWhereHas('assignedRoles', fn ($rq) => $rq->where('kode', $roleFilter));
            });
        }

        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        } elseif ($statusFilter === 'with_login') {
            $query->whereNotNull('username');
        } elseif ($statusFilter === 'no_login') {
            $query->whereNull('username');
        }

        $users = $query
            ->orderByRaw("CASE role WHEN 'super_admin' THEN 1 WHEN 'mudir' THEN 2 WHEN 'wali_kelas' THEN 3 WHEN 'ustadz' THEN 4 ELSE 5 END")
            ->orderBy('nama_lengkap')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (User $u) => [
                'id' => $u->id,
                'nama_lengkap' => $u->nama_lengkap,
                'niy' => $u->niy,
                'username' => $u->username,
                'no_hp' => $u->no_hp,
                'jabatan' => $u->jabatan,
                'role' => $u->role,
                'roles' => $u->roleCodes(),
                'role_labels' => $u->roleLabels(),
                'is_pengajar' => $u->is_pengajar,
                'is_active' => $u->is_active,
                'has_password' => $u->password !== null,
                'kelas_wali_count' => $u->kelas_wali_count,
                'mapel_ampu_count' => $u->kelas_mata_pelajarans_count,
            ]);

        $jabatans = Jabatan::query()->orderBy('urutan')->orderBy('nama')->get(['kode', 'nama', 'is_active']);
        $roles = Role::query()->orderBy('urutan')->orderBy('nama')->get(['kode', 'nama', 'deskripsi', 'is_active']);

        $canManage = (bool) $request->user()?->hasPermission('asatidz.manage');

        return Inertia::render('Master/Asatidz/Index', [
            'asatidzList' => $users,
            'summary' => [
                'total' => User::query()->count(),
                'aktif' => User::query()->where('is_active', true)->count(),
                'dengan_akun' => User::query()->whereNotNull('username')->count(),
                'pengajar' => User::query()->where('is_pengajar', true)->count(),
            ],
            'jabatanOptions' => $jabatans->map(fn (Jabatan $j) => [
                'kode' => $j->kode,
                'nama' => $j->nama,
                'is_active' => $j->is_active,
            ])->values(),
            'roleOptions' => $roles->map(fn (Role $r) => [
                'kode' => $r->kode,
                'nama' => $r->nama,
                'deskripsi' => $r->deskripsi,
                'is_active' => $r->is_active,
            ])->values(),
            'canManage' => $canManage,
            'filters' => [
                'q' => $search,
                'role' => $roleFilter ?: 'all',
                'status' => $statusFilter ?: 'all',
                'per_page' => $perPage,
            ],
            'periodeAktif' => $semesterAktif ? [
                'tahun_ajaran' => $semesterAktif->tahunAjaran?->nama ?? '-',
                'semester' => $semesterAktif->nama,
            ] : null,
            'defaultCredentials' => $canManage ? [
                'password' => (string) config('auth.default_user_password', 'mafatih123'),
                'existing_usernames' => User::query()
                    ->whereNotNull('username')
                    ->pluck('username')
                    ->map(fn (string $u) => strtolower($u))
                    ->values()
                    ->all(),
            ] : [
                'password' => '',
                'existing_usernames' => [],
            ],
        ]);
    }

    public function store(StoreAsatidzRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $username = $this->nullIfEmpty($validated['username'] ?? null);
        $rawPassword = $this->nullIfEmpty($validated['password'] ?? null);

        $niy = $this->nullIfEmpty($validated['niy'] ?? null);
        $roleKodes = array_values(array_unique(array_map('strval', $validated['roles'] ?? [$validated['role']])));
        $primaryRole = $validated['primary_role'] ?? $validated['role'] ?? $roleKodes[0];
        if (! in_array($primaryRole, $roleKodes, true)) {
            $primaryRole = $roleKodes[0];
        }
        $jabatan = $this->nullIfEmpty($validated['jabatan'] ?? null) ?? PermissionCatalog::roleToJabatanCode($primaryRole);

        $user = User::query()->create([
            'nama_lengkap' => trim($validated['nama_lengkap']),
            'niy' => $niy ? strtoupper($niy) : null,
            'no_hp' => $this->nullIfEmpty($validated['no_hp'] ?? null),
            'jabatan' => $jabatan,
            'role' => $primaryRole,
            'is_pengajar' => (bool) ($validated['is_pengajar'] ?? true),
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'username' => $username ? strtolower($username) : null,
            'password' => $username && $rawPassword ? Hash::make($rawPassword) : null,
        ]);

        $user->syncRoles($roleKodes, $primaryRole);

        return back()->with('success', 'Data pengguna / asatidz berhasil ditambahkan.');
    }

    public function update(UpdateAsatidzRequest $request, User $asatidz): RedirectResponse
    {
        $validated = $request->validated();
        $actingUser = $request->user();

        $roleKodes = array_values(array_unique(array_map('strval', $validated['roles'] ?? [$validated['role']])));
        $primaryRole = $validated['primary_role'] ?? $validated['role'] ?? $roleKodes[0];
        if (! in_array($primaryRole, $roleKodes, true)) {
            $primaryRole = $roleKodes[0];
        }

        if ($actingUser && $actingUser->id === $asatidz->id) {
            if (array_key_exists('is_active', $validated) && ! $validated['is_active']) {
                return back()->withErrors(['is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
            }
            if ($actingUser->isSuperAdmin() && ! in_array('super_admin', $roleKodes, true)) {
                return back()->withErrors(['roles' => 'Anda tidak dapat menurunkan peran super_admin milik sendiri.']);
            }
        }

        $username = $this->nullIfEmpty($validated['username'] ?? null);
        $rawPassword = $this->nullIfEmpty($validated['password'] ?? null);

        if ($username !== null && $asatidz->password === null && $rawPassword === null) {
            return back()->withErrors([
                'password' => 'Kata sandi awal wajib diisi saat mengaktifkan username login untuk pertama kali.',
            ]);
        }

        $niy = $this->nullIfEmpty($validated['niy'] ?? null);
        $jabatan = $this->nullIfEmpty($validated['jabatan'] ?? null) ?? PermissionCatalog::roleToJabatanCode($primaryRole);

        $payload = [
            'nama_lengkap' => trim($validated['nama_lengkap']),
            'niy' => $niy ? strtoupper($niy) : null,
            'no_hp' => $this->nullIfEmpty($validated['no_hp'] ?? null),
            'jabatan' => $jabatan,
            'role' => $primaryRole,
            'is_pengajar' => (bool) ($validated['is_pengajar'] ?? $asatidz->is_pengajar),
            'is_active' => (bool) ($validated['is_active'] ?? $asatidz->is_active),
            'username' => $username ? strtolower($username) : null,
        ];

        if ($username === null) {
            $payload['password'] = null;
        } elseif ($rawPassword !== null) {
            $payload['password'] = Hash::make($rawPassword);
        }

        $asatidz->update($payload);
        $asatidz->syncRoles($roleKodes, $primaryRole);

        return back()->with('success', 'Data pengguna / asatidz berhasil diperbarui.');
    }

    public function toggleActive(Request $request, User $asatidz): RedirectResponse
    {
        $actingUser = $request->user();

        if ($asatidz->isSuperAdmin() && ! $actingUser?->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang berhak mengubah status akun Super Admin.');
        }

        if ($actingUser?->id === $asatidz->id) {
            return back()->with('error', 'Akun yang sedang digunakan tidak dapat dinonaktifkan.');
        }

        $asatidz->update(['is_active' => ! $asatidz->is_active]);

        $statusLabel = $asatidz->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun {$asatidz->nama_lengkap} berhasil {$statusLabel}.");
    }

    private function nullIfEmpty(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }
}
