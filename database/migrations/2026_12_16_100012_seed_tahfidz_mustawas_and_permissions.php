<?php

use App\Models\Role;
use App\Support\PermissionCatalog;
use Database\Seeders\TahfidzMustawaSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new TahfidzMustawaSeeder())->run();

        $defaultRolesByKode = collect(PermissionCatalog::defaultRoles())->keyBy('kode');

        Role::query()
            ->where('is_system', true)
            ->get()
            ->each(function (Role $role) use ($defaultRolesByKode): void {
                $defaultRole = $defaultRolesByKode->get($role->kode);
                if (! $defaultRole) {
                    return;
                }

                $tahfidzDefaults = array_values(array_filter(
                    $defaultRole['permissions'],
                    fn (string $key) => str_starts_with($key, 'tahfidz.')
                ));

                if ($tahfidzDefaults === []) {
                    return;
                }

                $merged = array_values(array_unique(array_merge(
                    array_map('strval', $role->permissions ?? []),
                    $tahfidzDefaults
                )));

                $role->update(['permissions' => $merged]);
            });
    }

    public function down(): void
    {
        Role::query()
            ->where('is_system', true)
            ->get()
            ->each(function (Role $role): void {
                $filtered = array_values(array_filter(
                    array_map('strval', $role->permissions ?? []),
                    fn (string $key) => ! str_starts_with($key, 'tahfidz.')
                ));

                $role->update(['permissions' => $filtered]);
            });
    }
};
