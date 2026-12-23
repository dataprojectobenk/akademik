<?php

namespace App\Models;

use App\Support\PermissionCatalog;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'username',
    'password',
    'niy',
    'nama_lengkap',
    'no_hp',
    'jabatan',
    'role',
    'is_pengajar',
    'is_active',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /** @var list<string>|null */
    private ?array $cachedPermissions = null;

    /** @var list<string>|null */
    private ?array $cachedRoleCodes = null;

    /** @var array<string, Role>|null */
    private ?array $cachedRoleRecords = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_pengajar' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopePengajar(Builder $query): Builder
    {
        return $query->where('is_pengajar', true);
    }

    public function kelasWali(): HasMany
    {
        return $this->hasMany(Kelas::class, 'wali_kelas_id');
    }

    public function kelasMataPelajarans(): HasMany
    {
        return $this->hasMany(KelasMataPelajaran::class, 'guru_pengampu_id');
    }

    public function ekstrakurikulers(): HasMany
    {
        return $this->hasMany(Ekstrakurikuler::class, 'pembina_id');
    }

    public function tahfidzHalaqahs(): HasMany
    {
        return $this->hasMany(TahfidzHalaqah::class, 'muhaffizh_id');
    }

    public function tahfidzRaports(): HasMany
    {
        return $this->hasMany(TahfidzRaport::class, 'muhaffizh_id');
    }

    public function kbmJurnals(): HasMany
    {
        return $this->hasMany(KbmJurnalPertemuan::class, 'guru_id');
    }

    public function kesehatanPerawatans(): HasMany
    {
        return $this->hasMany(KesehatanPerawatan::class, 'dilaporkan_oleh');
    }

    public function jabatanMaster(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'jabatan', 'kode');
    }

    public function roleMaster(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role', 'kode');
    }

    public function assignedRoles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user', 'user_id', 'role_id')
            ->withPivot('is_primary')
            ->withTimestamps()
            ->orderByDesc('role_user.is_primary')
            ->orderBy('roles.urutan')
            ->orderBy('roles.nama');
    }

    /**
     * Kembalikan seluruh kode amanah/peran milik pengguna (utama + rangkap).
     *
     * @return list<string>
     */
    public function roleCodes(): array
    {
        if ($this->cachedRoleCodes !== null) {
            return $this->cachedRoleCodes;
        }

        $codes = [];
        if ($this->role !== null && $this->role !== '') {
            $codes[] = (string) $this->role;
        }

        if ($this->exists) {
            try {
                $pivotRoles = $this->relationLoaded('assignedRoles')
                    ? $this->assignedRoles
                    : $this->assignedRoles()->get(['roles.id', 'roles.kode', 'roles.nama', 'roles.permissions', 'roles.is_active']);

                foreach ($pivotRoles as $roleModel) {
                    if ($roleModel->kode !== '') {
                        $codes[] = (string) $roleModel->kode;
                    }
                }
            } catch (\Throwable) {
                // Abaikan bila tabel pivot belum tersedia.
            }
        }

        return $this->cachedRoleCodes = array_values(array_unique($codes));
    }

    public function hasRole(string $role): bool
    {
        return in_array($role, $this->roleCodes(), true);
    }

    /**
     * @param  array<int, string>  $roles
     */
    public function hasAnyRole(array $roles): bool
    {
        $assigned = $this->roleCodes();
        foreach ($roles as $role) {
            if (in_array($role, $assigned, true)) {
                return true;
            }
        }

        return false;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }

    /**
     * Sinkronkan daftar amanah/peran pengguna ke tabel pivot dan perbarui kolom utama.
     *
     * @param  array<int, string>  $roleKodes
     */
    public function syncRoles(array $roleKodes, ?string $primaryRoleKode = null): void
    {
        $normalized = array_values(array_unique(array_filter(array_map('strval', $roleKodes))));
        if ($normalized === []) {
            return;
        }

        $primary = ($primaryRoleKode !== null && in_array($primaryRoleKode, $normalized, true))
            ? $primaryRoleKode
            : $normalized[0];

        $roleIds = Role::query()->whereIn('kode', $normalized)->pluck('id', 'kode');
        $syncPayload = [];
        foreach ($normalized as $kode) {
            $roleId = $roleIds->get($kode);
            if ($roleId !== null) {
                $syncPayload[(int) $roleId] = ['is_primary' => $kode === $primary];
            }
        }

        if ($syncPayload !== []) {
            $this->assignedRoles()->sync($syncPayload);
        }

        if ($this->role !== $primary) {
            $this->forceFill(['role' => $primary])->save();
        }

        $this->unsetRelation('assignedRoles');
        $this->clearPermissionCache();
    }

    /**
     * @return array<string, Role>
     */
    private function resolveActiveRoleRecords(): array
    {
        if ($this->cachedRoleRecords !== null) {
            return $this->cachedRoleRecords;
        }

        $codes = $this->roleCodes();
        if ($codes === []) {
            return $this->cachedRoleRecords = [];
        }

        try {
            $records = Role::query()
                ->whereIn('kode', $codes)
                ->where('is_active', true)
                ->get(['id', 'kode', 'nama', 'permissions'])
                ->keyBy('kode')
                ->all();

            return $this->cachedRoleRecords = $records;
        } catch (\Throwable) {
            return $this->cachedRoleRecords = [];
        }
    }

    /**
     * @return list<string>
     */
    public function roleLabels(): array
    {
        $records = $this->resolveActiveRoleRecords();
        $defaultByKode = [];
        foreach (PermissionCatalog::defaultRoles() as $defaultRole) {
            $defaultByKode[$defaultRole['kode']] = $defaultRole['nama'];
        }

        $labels = [];
        foreach ($this->roleCodes() as $kode) {
            if (isset($records[$kode]?->nama)) {
                $labels[] = $records[$kode]->nama;
            } elseif (isset($defaultByKode[$kode])) {
                $labels[] = $defaultByKode[$kode];
            } else {
                $labels[] = $kode;
            }
        }

        return $labels;
    }

    public function roleLabel(): string
    {
        $labels = $this->roleLabels();

        return $labels !== [] ? implode(', ', $labels) : (string) $this->role;
    }

    /**
     * Mengembalikan daftar kode hak akses efektif milik pengguna (gabungan seluruh amanah + penugasan aktif).
     *
     * @return list<string>
     */
    public function resolvedPermissions(): array
    {
        if ($this->isSuperAdmin()) {
            return PermissionCatalog::allKeys();
        }

        if ($this->cachedPermissions !== null) {
            return $this->cachedPermissions;
        }

        $permissions = [];
        $records = $this->resolveActiveRoleRecords();
        $defaultByKode = [];
        foreach (PermissionCatalog::defaultRoles() as $defaultRole) {
            $defaultByKode[$defaultRole['kode']] = $defaultRole['permissions'];
        }

        foreach ($this->roleCodes() as $kode) {
            if (isset($records[$kode])) {
                foreach ($records[$kode]->permissions ?? [] as $perm) {
                    $permissions[] = (string) $perm;
                }
            } elseif (isset($defaultByKode[$kode])) {
                foreach ($defaultByKode[$kode] as $perm) {
                    $permissions[] = (string) $perm;
                }
            }
        }

        $permissions = array_values(array_unique($permissions));

        if ($this->is_active && $this->exists) {
            $permissions = $this->mergeContextualAssignmentPermissions($permissions);
        }

        return $this->cachedPermissions = $permissions;
    }

    /**
     * Tambahkan hak akses akademik/tahfidz kontekstual jika pengguna aktif merangkap penugasan
     * sebagai guru pengampu mapel, pembina/pengampu ekstrakurikuler, wali kelas, atau muhaffizh halaqah.
     *
     * @param  list<string>  $permissions
     * @return list<string>
     */
    private function mergeContextualAssignmentPermissions(array $permissions): array
    {
        try {
            $needsMapelPerm = ! in_array('rapor.nilai', $permissions, true)
                || ! in_array('rapor.minat', $permissions, true)
                || ! in_array('kbm.jurnal', $permissions, true)
                || ! in_array('kbm.rekap.pengampu', $permissions, true);

            if ($needsMapelPerm && $this->kelasMataPelajarans()->exists()) {
                $permissions[] = 'rapor.nilai';
                $permissions[] = 'rapor.minat';
                $permissions[] = 'kbm.jurnal';
                $permissions[] = 'kbm.rekap.pengampu';
            }

            if (! in_array('rapor.minat', $permissions, true)
                && $this->ekstrakurikulers()->where('is_active', true)->exists()) {
                $permissions[] = 'rapor.minat';
            }

            $tahfidzPerms = ['tahfidz.setoran', 'tahfidz.nilai', 'tahfidz.cetak'];
            $missingTahfidzPerm = false;
            foreach ($tahfidzPerms as $perm) {
                if (! in_array($perm, $permissions, true)) {
                    $missingTahfidzPerm = true;
                    break;
                }
            }

            if ($missingTahfidzPerm && $this->tahfidzHalaqahs()->where('is_active', true)->exists()) {
                $permissions = [...$permissions, ...$tahfidzPerms];
            }

            $waliPerms = ['rapor.nilai', 'rapor.minat', 'rapor.sikap', 'rapor.absensi', 'rapor.catatan', 'rapor.cetak', 'kbm.jurnal', 'kbm.rekap.wali'];
            $missingWaliPerm = false;
            foreach ($waliPerms as $perm) {
                if (! in_array($perm, $permissions, true)) {
                    $missingWaliPerm = true;
                    break;
                }
            }

            if ($missingWaliPerm && $this->kelasWali()->exists()) {
                $permissions = [...$permissions, ...$waliPerms];
            }
        } catch (\Throwable) {
            // Abaikan bila tabel penugasan belum tersedia (mis. saat unit test terisolasi).
        }

        return array_values(array_unique($permissions));
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return in_array($permission, $this->resolvedPermissions(), true);
    }

    /**
     * @param  array<int, string>  $permissions
     */
    public function hasAnyPermission(array $permissions): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $granted = $this->resolvedPermissions();
        foreach ($permissions as $permission) {
            if (in_array($permission, $granted, true)) {
                return true;
            }
        }

        return false;
    }

    public function clearPermissionCache(): void
    {
        $this->cachedPermissions = null;
        $this->cachedRoleCodes = null;
        $this->cachedRoleRecords = null;
    }
}
