<?php

use App\Models\Jabatan;
use App\Models\Role;
use App\Support\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $rolePermMap = [
            'ustadz' => ['kbm.jurnal', 'kbm.rekap'],
            'wali_kelas' => ['kbm.jurnal', 'kbm.rekap'],
            'mudir' => ['kbm.rekap', 'kesehatan.view'],
        ];

        foreach ($rolePermMap as $kode => $addedPerms) {
            $role = Role::query()->where('kode', $kode)->where('is_system', true)->first();
            if (! $role) {
                continue;
            }
            $current = array_map('strval', $role->permissions ?? []);
            $role->update([
                'permissions' => array_values(array_unique([...$current, ...$addedPerms])),
            ]);
        }

        foreach (PermissionCatalog::defaultJabatans() as $jabatan) {
            if ($jabatan['kode'] !== 'kesehatan') {
                continue;
            }
            Jabatan::query()->firstOrCreate(
                ['kode' => $jabatan['kode']],
                [
                    'nama' => $jabatan['nama'],
                    'deskripsi' => $jabatan['deskripsi'],
                    'is_system' => $jabatan['is_system'],
                    'is_active' => true,
                    'urutan' => $jabatan['urutan'],
                ]
            );
        }

        foreach (PermissionCatalog::defaultRoles() as $roleDef) {
            if ($roleDef['kode'] !== 'kesehatan') {
                continue;
            }
            Role::query()->firstOrCreate(
                ['kode' => $roleDef['kode']],
                [
                    'nama' => $roleDef['nama'],
                    'deskripsi' => $roleDef['deskripsi'],
                    'permissions' => $roleDef['permissions'],
                    'is_system' => $roleDef['is_system'],
                    'is_active' => true,
                    'urutan' => $roleDef['urutan'],
                ]
            );
        }
    }

    public function down(): void
    {
        $removed = ['kbm.jurnal', 'kbm.rekap', 'kesehatan.view', 'kesehatan.manage'];

        Role::query()
            ->whereIn('kode', ['ustadz', 'wali_kelas', 'mudir'])
            ->where('is_system', true)
            ->get()
            ->each(function (Role $role) use ($removed): void {
                $filtered = array_values(array_filter(
                    array_map('strval', $role->permissions ?? []),
                    fn (string $p): bool => ! in_array($p, $removed, true)
                ));
                $role->update(['permissions' => $filtered]);
            });
    }
};
