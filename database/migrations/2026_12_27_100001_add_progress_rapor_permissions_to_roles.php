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
            'mudir' => ['rapor.progress', 'tahfidz.progress'],
            'wali_kelas' => ['rapor.progress'],
            'pj_tahfidz' => ['tahfidz.progress'],
        ];

        $roles = DB::table('roles')->get(['id', 'kode', 'permissions']);
        foreach ($roles as $role) {
            if (! array_key_exists($role->kode, $mapping)) {
                continue;
            }

            if ($role->kode === 'super_admin') {
                $updated = PermissionCatalog::allKeys();
            } else {
                $perms = json_decode((string) $role->permissions, true);
                if (! is_array($perms)) {
                    $perms = [];
                }
                $updated = array_values(array_unique([...$perms, ...$mapping[$role->kode]]));
            }

            DB::table('roles')
                ->where('id', $role->id)
                ->update(['permissions' => json_encode($updated)]);
        }
    }

    public function down(): void
    {
        $added = ['rapor.progress', 'tahfidz.progress'];
        $roles = DB::table('roles')->get(['id', 'kode', 'permissions']);
        foreach ($roles as $role) {
            $perms = json_decode((string) $role->permissions, true);
            if (! is_array($perms)) {
                continue;
            }

            $filtered = array_values(array_filter($perms, fn ($p) => ! in_array($p, $added, true)));
            DB::table('roles')
                ->where('id', $role->id)
                ->update(['permissions' => json_encode($filtered)]);
        }
    }
};
