<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Jabatan;
use App\Models\Role;
use App\Models\Semester;
use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AccessControlController extends Controller
{
    public function index(): Response
    {
        $semesterAktif = Semester::query()->with('tahunAjaran')->where('is_active', true)->first();

        $jabatans = Jabatan::query()
            ->withCount('users')
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get()
            ->map(fn (Jabatan $j) => [
                'id' => $j->id,
                'kode' => $j->kode,
                'nama' => $j->nama,
                'deskripsi' => $j->deskripsi,
                'is_system' => $j->is_system,
                'is_active' => $j->is_active,
                'urutan' => $j->urutan,
                'users_count' => $j->users_count,
            ]);

        $primaryUserIdsByRoleKode = User::query()
            ->select(['id', 'role'])
            ->get()
            ->groupBy('role')
            ->map(fn ($group) => $group->pluck('id')->all());

        $pivotUserIdsByRoleId = DB::table('role_user')
            ->select(['role_id', 'user_id'])
            ->get()
            ->groupBy('role_id')
            ->map(fn ($group) => $group->pluck('user_id')->all());

        $roles = Role::query()
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get()
            ->map(function (Role $r) use ($primaryUserIdsByRoleKode, $pivotUserIdsByRoleId) {
                $userIds = array_unique([
                    ...($primaryUserIdsByRoleKode->get($r->kode, [])),
                    ...($pivotUserIdsByRoleId->get($r->id, [])),
                ]);

                return [
                    'id' => $r->id,
                    'kode' => $r->kode,
                    'nama' => $r->nama,
                    'deskripsi' => $r->deskripsi,
                    'permissions' => $r->kode === 'super_admin' ? PermissionCatalog::allKeys() : array_values($r->permissions ?? []),
                    'is_system' => $r->is_system,
                    'is_active' => $r->is_active,
                    'urutan' => $r->urutan,
                    'users_count' => count($userIds),
                ];
            });

        return Inertia::render('Master/AccessControl/Index', [
            'jabatans' => $jabatans,
            'roles' => $roles,
            'permissionGroups' => PermissionCatalog::groups(),
            'periodeAktif' => $semesterAktif ? [
                'tahun_ajaran' => $semesterAktif->tahunAjaran?->nama ?? '-',
                'semester' => $semesterAktif->nama,
            ] : null,
        ]);
    }

    public function storeJabatan(Request $request): RedirectResponse
    {
        $request->merge(['kode' => strtolower(trim((string) $request->input('kode', '')))]);

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9_]+$/', Rule::unique('jabatans', 'kode')],
            'nama' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'kode.regex' => 'Kode jabatan hanya boleh berisi huruf kecil, angka, dan garis bawah (_).',
        ], [
            'kode' => 'kode jabatan',
            'nama' => 'nama jabatan',
        ]);

        Jabatan::query()->create([
            'kode' => $validated['kode'],
            'nama' => trim($validated['nama']),
            'deskripsi' => $this->nullIfEmpty($validated['deskripsi'] ?? null),
            'is_system' => false,
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'urutan' => (int) ($validated['urutan'] ?? (Jabatan::query()->max('urutan') + 1)),
        ]);

        return back()->with('success', "Jabatan {$validated['nama']} berhasil ditambahkan.");
    }

    public function updateJabatan(Request $request, Jabatan $jabatan): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [], [
            'nama' => 'nama jabatan',
        ]);

        $jabatan->update([
            'nama' => trim($validated['nama']),
            'deskripsi' => $this->nullIfEmpty($validated['deskripsi'] ?? null),
            'is_active' => (bool) ($validated['is_active'] ?? $jabatan->is_active),
            'urutan' => (int) ($validated['urutan'] ?? $jabatan->urutan),
        ]);

        return back()->with('success', "Jabatan {$jabatan->nama} berhasil diperbarui.");
    }

    public function destroyJabatan(Jabatan $jabatan): RedirectResponse
    {
        if ($jabatan->is_system) {
            return back()->with('error', "Jabatan bawaan {$jabatan->nama} tidak dapat dihapus.");
        }

        if ($jabatan->users()->exists()) {
            return back()->with('error', "Jabatan {$jabatan->nama} tidak dapat dihapus karena masih digunakan oleh pengguna.");
        }

        $nama = $jabatan->nama;
        $jabatan->delete();

        return back()->with('success', "Jabatan {$nama} berhasil dihapus.");
    }

    public function storeRole(Request $request): RedirectResponse
    {
        $request->merge(['kode' => strtolower(trim((string) $request->input('kode', '')))]);

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9_]+$/', Rule::unique('roles', 'kode')],
            'nama' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['string', Rule::in(PermissionCatalog::allKeys())],
            'is_active' => ['boolean'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'kode.regex' => 'Kode peran hanya boleh berisi huruf kecil, angka, dan garis bawah (_).',
            'permissions.min' => 'Pilih minimal satu hak akses untuk peran ini.',
        ], [
            'kode' => 'kode peran',
            'nama' => 'nama peran',
            'permissions' => 'hak akses',
        ]);

        Role::query()->create([
            'kode' => $validated['kode'],
            'nama' => trim($validated['nama']),
            'deskripsi' => $this->nullIfEmpty($validated['deskripsi'] ?? null),
            'permissions' => array_values(array_unique($validated['permissions'])),
            'is_system' => false,
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'urutan' => (int) ($validated['urutan'] ?? (Role::query()->max('urutan') + 1)),
        ]);

        return back()->with('success', "Peran {$validated['nama']} berhasil ditambahkan.");
    }

    public function updateRole(Request $request, Role $role): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['string', Rule::in(PermissionCatalog::allKeys())],
            'is_active' => ['boolean'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'permissions.min' => 'Pilih minimal satu hak akses untuk peran ini.',
        ], [
            'nama' => 'nama peran',
            'permissions' => 'hak akses',
        ]);

        $isSuperAdmin = $role->kode === 'super_admin';

        $role->update([
            'nama' => trim($validated['nama']),
            'deskripsi' => $this->nullIfEmpty($validated['deskripsi'] ?? null),
            'permissions' => $isSuperAdmin
                ? PermissionCatalog::allKeys()
                : array_values(array_unique($validated['permissions'])),
            'is_active' => $isSuperAdmin ? true : (bool) ($validated['is_active'] ?? $role->is_active),
            'urutan' => (int) ($validated['urutan'] ?? $role->urutan),
        ]);

        return back()->with('success', "Peran & hak akses {$role->nama} berhasil diperbarui.");
    }

    public function destroyRole(Role $role): RedirectResponse
    {
        if ($role->is_system || $role->kode === 'super_admin') {
            return back()->with('error', "Peran bawaan {$role->nama} tidak dapat dihapus.");
        }

        if ($role->users()->exists() || $role->assignedUsers()->exists()) {
            return back()->with('error', "Peran {$role->nama} tidak dapat dihapus karena masih digunakan oleh pengguna.");
        }

        $nama = $role->nama;
        $role->delete();

        return back()->with('success', "Peran {$nama} berhasil dihapus.");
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
