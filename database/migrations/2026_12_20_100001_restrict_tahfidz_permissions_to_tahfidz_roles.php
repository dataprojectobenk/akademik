<?php

use App\Models\Role;
use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Pusatkan hak akses Tahfidz hanya pada super_admin, pj_tahfidz, pengampu_tahfidz, serta cetak baca-saja untuk mudir.
     */
    public function up(): void
    {
        $removedPermissions = ['tahfidz.halaqah.manage', 'tahfidz.setoran', 'tahfidz.nilai', 'tahfidz.cetak'];

        Role::query()
            ->whereIn('kode', ['ustadz', 'musyrif'])
            ->where('is_system', true)
            ->get()
            ->each(function (Role $role) use ($removedPermissions): void {
                $filtered = array_values(array_filter(
                    array_map('strval', $role->permissions ?? []),
                    fn (string $perm): bool => ! in_array($perm, $removedPermissions, true),
                ));
                $role->update(['permissions' => $filtered]);
            });

        $defaultRoles = collect(PermissionCatalog::defaultRoles())->keyBy('kode');
        foreach (['pengampu_tahfidz', 'pj_tahfidz', 'mudir'] as $kode) {
            if (! $defaultRoles->has($kode)) {
                continue;
            }
            $def = $defaultRoles->get($kode);
            Role::query()->updateOrCreate(
                ['kode' => $kode],
                [
                    'nama' => $def['nama'],
                    'deskripsi' => $def['deskripsi'],
                    'permissions' => $def['permissions'],
                    'is_system' => true,
                    'is_active' => true,
                    'urutan' => $def['urutan'],
                ]
            );
        }

        // Pindahkan akun pengampu halaqah bawaan dari musyrif asrama ke pengampu_tahfidz agar akses tahfidz tetap berjalan.
        User::query()
            ->whereIn('username', ['putra', 'hadad', 'syukron', 'rifda'])
            ->where('role', 'musyrif')
            ->update([
                'jabatan' => 'pengampu_tahfidz',
                'role' => 'pengampu_tahfidz',
            ]);
    }

    public function down(): void
    {
        $grantPermissions = ['tahfidz.setoran', 'tahfidz.nilai', 'tahfidz.cetak'];

        Role::query()
            ->whereIn('kode', ['ustadz', 'musyrif'])
            ->where('is_system', true)
            ->get()
            ->each(function (Role $role) use ($grantPermissions): void {
                $current = array_map('strval', $role->permissions ?? []);
                $role->update([
                    'permissions' => array_values(array_unique([...$current, ...$grantPermissions])),
                ]);
            });
    }
};
