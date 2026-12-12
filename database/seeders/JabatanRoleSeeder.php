<?php

namespace Database\Seeders;

use App\Models\Jabatan;
use App\Models\Role;
use App\Support\PermissionCatalog;
use Illuminate\Database\Seeder;

class JabatanRoleSeeder extends Seeder
{
    /**
     * Seed daftar master jabatan lembaga dan peran akses (RBAC) awal.
     */
    public function run(): void
    {
        foreach (PermissionCatalog::defaultJabatans() as $jabatan) {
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

        foreach (PermissionCatalog::defaultRoles() as $role) {
            Role::query()->firstOrCreate(
                ['kode' => $role['kode']],
                [
                    'nama' => $role['nama'],
                    'deskripsi' => $role['deskripsi'],
                    'permissions' => $role['permissions'],
                    'is_system' => $role['is_system'],
                    'is_active' => true,
                    'urutan' => $role['urutan'],
                ]
            );
        }
    }
}
