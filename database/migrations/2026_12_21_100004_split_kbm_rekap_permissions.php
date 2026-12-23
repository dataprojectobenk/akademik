<?php

use App\Support\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $mapping = [
            'super_admin' => PermissionCatalog::allKeys(),
            'mudir' => ['kbm.rekap.admin'],
            'wali_kelas' => ['kbm.rekap.wali'],
            'ustadz' => ['kbm.rekap.pengampu'],
        ];

        $roles = DB::table('roles')->get(['id', 'kode', 'permissions']);
        foreach ($roles as $role) {
            $perms = json_decode((string) $role->permissions, true);
            if (! is_array($perms)) {
                $perms = [];
            }

            if ($role->kode === 'super_admin') {
                $updated = PermissionCatalog::allKeys();
            } elseif (in_array('kbm.rekap', $perms, true)) {
                $filtered = array_values(array_filter($perms, fn ($p) => $p !== 'kbm.rekap'));
                $additions = $mapping[$role->kode] ?? ['kbm.rekap.pengampu'];
                $updated = array_values(array_unique([...$filtered, ...$additions]));
            } else {
                continue;
            }

            DB::table('roles')
                ->where('id', $role->id)
                ->update(['permissions' => json_encode($updated)]);
        }
    }

    public function down(): void
    {
        $splitKeys = ['kbm.rekap.pengampu', 'kbm.rekap.wali', 'kbm.rekap.admin'];
        $roles = DB::table('roles')->get(['id', 'kode', 'permissions']);
        foreach ($roles as $role) {
            $perms = json_decode((string) $role->permissions, true);
            if (! is_array($perms)) {
                continue;
            }

            if ($role->kode === 'super_admin') {
                continue;
            }

            $hasSplit = false;
            foreach ($splitKeys as $k) {
                if (in_array($k, $perms, true)) {
                    $hasSplit = true;
                    break;
                }
            }

            if (! $hasSplit) {
                continue;
            }

            $filtered = array_values(array_filter($perms, fn ($p) => ! in_array($p, $splitKeys, true)));
            $filtered[] = 'kbm.rekap';

            DB::table('roles')
                ->where('id', $role->id)
                ->update(['permissions' => json_encode(array_values(array_unique($filtered)))]);
        }
    }
};
