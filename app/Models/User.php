<?php

namespace App\Models;

use App\Support\PermissionCatalog;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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

    private ?Role $cachedRoleRecord = null;

    private bool $roleLookupAttempted = false;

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

    private function resolveActiveRoleRecord(): ?Role
    {
        if ($this->roleLookupAttempted) {
            return $this->cachedRoleRecord;
        }

        $this->roleLookupAttempted = true;

        try {
            return $this->cachedRoleRecord = Role::query()
                ->where('kode', $this->role)
                ->where('is_active', true)
                ->first(['kode', 'nama', 'permissions']);
        } catch (\Throwable) {
            return $this->cachedRoleRecord = null;
        }
    }

    public function roleLabel(): string
    {
        $roleRecord = $this->resolveActiveRoleRecord();
        if ($roleRecord?->nama) {
            return $roleRecord->nama;
        }

        foreach (PermissionCatalog::defaultRoles() as $defaultRole) {
            if ($defaultRole['kode'] === $this->role) {
                return $defaultRole['nama'];
            }
        }

        return $this->role;
    }

    /**
     * Mengembalikan daftar kode hak akses efektif milik pengguna.
     *
     * @return list<string>
     */
    public function resolvedPermissions(): array
    {
        if ($this->role === 'super_admin') {
            return PermissionCatalog::allKeys();
        }

        if ($this->cachedPermissions !== null) {
            return $this->cachedPermissions;
        }

        $permissions = [];
        $roleRecord = $this->resolveActiveRoleRecord();
        if ($roleRecord) {
            $permissions = array_values(array_unique(array_map('strval', $roleRecord->permissions ?? [])));
        } else {
            foreach (PermissionCatalog::defaultRoles() as $defaultRole) {
                if ($defaultRole['kode'] === $this->role) {
                    $permissions = $defaultRole['permissions'];
                    break;
                }
            }
        }

        if ($this->is_active && $this->exists) {
            $permissions = $this->mergeContextualAssignmentPermissions($permissions);
        }

        return $this->cachedPermissions = $permissions;
    }

    /**
     * Tambahkan hak akses akademik kontekstual jika pengguna aktif merangkap penugasan
     * sebagai guru pengampu mapel, pembina/pengampu ekstrakurikuler, atau wali kelas.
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
                || ! in_array('kbm.rekap', $permissions, true);

            if ($needsMapelPerm && $this->kelasMataPelajarans()->exists()) {
                $permissions[] = 'rapor.nilai';
                $permissions[] = 'rapor.minat';
                $permissions[] = 'kbm.jurnal';
                $permissions[] = 'kbm.rekap';
            }

            if (! in_array('rapor.minat', $permissions, true)
                && $this->ekstrakurikulers()->where('is_active', true)->exists()) {
                $permissions[] = 'rapor.minat';
            }

            $waliPerms = ['rapor.nilai', 'rapor.minat', 'rapor.sikap', 'rapor.absensi', 'rapor.catatan', 'rapor.cetak', 'kbm.jurnal', 'kbm.rekap'];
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
        if ($this->role === 'super_admin') {
            return true;
        }

        return in_array($permission, $this->resolvedPermissions(), true);
    }

    /**
     * @param  array<int, string>  $permissions
     */
    public function hasAnyPermission(array $permissions): bool
    {
        if ($this->role === 'super_admin') {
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
        $this->cachedRoleRecord = null;
        $this->roleLookupAttempted = false;
    }
}
