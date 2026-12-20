<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Role::query()
            ->whereIn('kode', ['pengampu_tahfidz', 'ustadz'])
            ->where('is_system', true)
            ->get()
            ->each(function (Role $role): void {
                $permissions = array_map('strval', $role->permissions ?? []);
                if (! in_array('tahfidz.cetak', $permissions, true)) {
                    $permissions[] = 'tahfidz.cetak';
                    $role->update(['permissions' => array_values(array_unique($permissions))]);
                }
            });
    }

    public function down(): void
    {
        Role::query()
            ->whereIn('kode', ['pengampu_tahfidz', 'ustadz'])
            ->where('is_system', true)
            ->get()
            ->each(function (Role $role): void {
                $filtered = array_values(array_filter(
                    array_map('strval', $role->permissions ?? []),
                    fn (string $key): bool => $key !== 'tahfidz.cetak'
                ));
                $role->update(['permissions' => $filtered]);
            });
    }
};
