<?php

namespace App\Services\Tahfidz;

use App\Models\Santri;
use App\Models\Semester;
use App\Models\TahfidzHalaqah;
use App\Models\TahfidzHalaqahSantri;
use App\Models\TahfidzMustawa;
use App\Models\TahfidzPengaturan;
use App\Models\TahfidzProfil;
use App\Models\TahfidzRaport;
use App\Models\TahfidzSetoran;
use App\Models\User;
use Database\Seeders\TahfidzMustawaSeeder;
use Database\Seeders\TahfidzPengaturanSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class TahfidzWorkspaceService
{
    public const BULAN_NAMES = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public function resolvePengaturan(): TahfidzPengaturan
    {
        if (! TahfidzPengaturan::query()->exists()) {
            (new TahfidzPengaturanSeeder)->run();
        }
        if (! TahfidzMustawa::query()->exists()) {
            (new TahfidzMustawaSeeder)->run();
        }

        return TahfidzPengaturan::query()->firstOrFail();
    }

    /**
     * Ambil daftar semester dan semester terpilih (default semester aktif).
     *
     * @return array{
     *     semesters: Collection<int, Semester>,
     *     selectedSemester: ?Semester,
     *     activeSemester: ?Semester
     * }
     */
    public function resolvePeriod(Request $request): array
    {
        $semesters = Semester::query()
            ->with('tahunAjaran:id,tahun_mulai,tahun_selesai,nama,is_active')
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->get();

        $activeSemester = $semesters->firstWhere('is_active', true) ?? $semesters->first();
        $requestedId = $request->integer('semester_id');
        $selectedSemester = $requestedId
            ? ($semesters->firstWhere('id', $requestedId) ?? $activeSemester)
            : $activeSemester;

        return [
            'semesters' => $semesters,
            'selectedSemester' => $selectedSemester,
            'activeSemester' => $activeSemester,
        ];
    }

    /**
     * Ambil daftar halaqah yang dapat diakses pengguna pada tahun ajaran semester terkait.
     *
     * @return Collection<int, TahfidzHalaqah>
     */
    public function resolveAccessibleHalaqahs(User $user, ?Semester $semester): Collection
    {
        if (! $semester) {
            return collect();
        }

        $query = TahfidzHalaqah::query()
            ->with([
                'mustawa:id,kode,angka_romawi,nama,tipe,kkm_default',
                'muhaffizh:id,nama_lengkap,niy',
            ])
            ->withCount(['halaqahSantris' => fn ($q) => $q->where('is_active', true)->whereHas('santri')])
            ->where('tahun_ajaran_id', $semester->tahun_ajaran_id)
            ->where('is_active', true)
            ->orderBy('jenis_kelamin')
            ->orderBy('mustawa_id')
            ->orderBy('nama_halaqah');

        if (! in_array($user->role, ['super_admin', 'mudir', 'pj_tahfidz'], true)) {
            $query->where('muhaffizh_id', $user->id);
        }

        return $query->get();
    }

    public function canEditHalaqah(User $user, TahfidzHalaqah $halaqah): bool
    {
        return in_array($user->role, ['super_admin', 'pj_tahfidz'], true)
            || (int) $halaqah->muhaffizh_id === (int) $user->id;
    }

    public function authorizeHalaqahEditor(User $user, TahfidzHalaqah $halaqah): void
    {
        if (! $this->canEditHalaqah($user, $halaqah)) {
            abort(403, "Anda bukan pembimbing halaqah {$halaqah->nama_halaqah}.");
        }
    }

    /**
     * Daftar header bulan kehadiran halaqah (bulan & tahun) untuk semester terkait.
     *
     * @return list<array{bulan: int, tahun: int, label: string, short_label: string}>
     */
    public function resolveKehadiranMonths(Semester $semester, TahfidzPengaturan $pengaturan): array
    {
        $tahunMulai = (int) ($semester->tahunAjaran?->tahun_mulai ?? now()->year);
        $tahunSelesai = (int) ($semester->tahunAjaran?->tahun_selesai ?? ($tahunMulai + 1));
        $bulanList = $pengaturan->resolvedBulanAktif((int) $semester->kode_angka);

        $headers = [];
        foreach ($bulanList as $bulan) {
            $tahun = $bulan >= 7 ? $tahunMulai : $tahunSelesai;
            $namaBulan = self::BULAN_NAMES[$bulan] ?? (string) $bulan;
            $headers[] = [
                'bulan' => $bulan,
                'tahun' => $tahun,
                'label' => "{$namaBulan} {$tahun}",
                'short_label' => mb_substr($namaBulan, 0, 3),
            ];
        }

        return $headers;
    }

    /**
     * Pastikan seluruh anggota aktif halaqah memiliki header raport tahfidz pada semester berjalan.
     *
     * @return Collection<int, array{santri: Santri, raport: TahfidzRaport}>
     */
    public function ensureHalaqahRosterWithRaports(TahfidzHalaqah $halaqah, Semester $semester, ?int $actorId = null): Collection
    {
        $members = TahfidzHalaqahSantri::query()
            ->with(['santri.tahfidzProfil', 'santri.kelasSantris' => fn ($q) => $q->where('status', 'aktif')->with('kelas:id,nama_kelas')])
            ->where('halaqah_id', $halaqah->id)
            ->where('is_active', true)
            ->whereHas('santri')
            ->get()
            ->sortBy(fn (TahfidzHalaqahSantri $hs) => $hs->santri->nama_lengkap)
            ->values();

        if ($members->isEmpty()) {
            return collect();
        }

        $santriIds = $members->pluck('santri_id')->all();
        $existingRaports = TahfidzRaport::query()
            ->where('semester_id', $semester->id)
            ->whereIn('santri_id', $santriIds)
            ->get()
            ->keyBy('santri_id');

        $muhaffizhNama = $halaqah->muhaffizh?->nama_lengkap;

        return $members->map(function (TahfidzHalaqahSantri $hs) use (
            $existingRaports,
            $semester,
            $halaqah,
            $muhaffizhNama,
            $actorId
        ) {
            $santri = $hs->santri;
            $raport = $existingRaports->get($santri->id);

            if (! $raport) {
                $profil = $santri->tahfidzProfil;
                $raport = TahfidzRaport::query()->create([
                    'semester_id' => $semester->id,
                    'santri_id' => $santri->id,
                    'mustawa_id' => $halaqah->mustawa_id,
                    'halaqah_id' => $halaqah->id,
                    'muhaffizh_id' => $halaqah->muhaffizh_id,
                    'muhaffizh_nama_snapshot' => $muhaffizhNama,
                    'total_juz_awal' => $profil?->total_hafalan_juz,
                    'total_juz_akhir' => $profil?->total_hafalan_juz,
                    'rincian_hafalan_snapshot' => $profil?->rincian_hafalan,
                    'status' => 'draft',
                    'updated_by' => $actorId,
                ]);
            }

            return [
                'santri' => $santri,
                'raport' => $raport,
            ];
        });
    }

    /**
     * Hitung ulang agregat setoran harian (Ziyadah, Dauriyyah, Itqoniyyah, Frekuensi) ke raport & profil santri.
     */
    public function syncSetoranAggregates(int $semesterId, int $santriId, ?int $actorId = null): void
    {
        $rows = TahfidzSetoran::query()
            ->where('semester_id', $semesterId)
            ->where('santri_id', $santriId)
            ->selectRaw('jenis_setoran, COALESCE(SUM(jumlah_halaman), 0) as total_halaman, COUNT(*) as frekuensi')
            ->groupBy('jenis_setoran')
            ->get()
            ->keyBy(fn ($r) => $r->jenis_setoran instanceof \BackedEnum ? $r->jenis_setoran->value : (string) $r->jenis_setoran);

        $totalZiyadah = (int) ($rows->get('ziyadah')?->total_halaman ?? 0);
        $totalDauriyyah = (int) ($rows->get('dauriyyah')?->total_halaman ?? 0);
        $totalItqoniyyah = (int) ($rows->get('itqoniyyah')?->total_halaman ?? 0);
        $frekuensi = (int) $rows->sum('frekuensi');

        $raport = TahfidzRaport::query()
            ->where('semester_id', $semesterId)
            ->where('santri_id', $santriId)
            ->first();

        if (! $raport) {
            $semester = Semester::query()->find($semesterId);
            $activePlacement = $semester
                ? TahfidzHalaqahSantri::query()
                    ->with('halaqah.muhaffizh')
                    ->where('tahun_ajaran_id', $semester->tahun_ajaran_id)
                    ->where('santri_id', $santriId)
                    ->where('is_active', true)
                    ->first()
                : null;

            if ($activePlacement?->halaqah) {
                $hq = $activePlacement->halaqah;
                $profil = TahfidzProfil::query()->where('santri_id', $santriId)->first();
                $raport = TahfidzRaport::query()->create([
                    'semester_id' => $semesterId,
                    'santri_id' => $santriId,
                    'mustawa_id' => $hq->mustawa_id,
                    'halaqah_id' => $hq->id,
                    'muhaffizh_id' => $hq->muhaffizh_id,
                    'muhaffizh_nama_snapshot' => $hq->muhaffizh?->nama_lengkap,
                    'total_juz_awal' => $profil?->total_hafalan_juz,
                    'total_juz_akhir' => $profil?->total_hafalan_juz,
                    'rincian_hafalan_snapshot' => $profil?->rincian_hafalan,
                    'status' => 'draft',
                    'updated_by' => $actorId,
                ]);
            }
        }

        if ($raport) {
            $raport->update([
                'total_halaman_ziyadah' => $totalZiyadah,
                'total_halaman_dauriyyah' => $totalDauriyyah,
                'total_halaman_itqoniyyah' => $totalItqoniyyah,
                'frekuensi_setoran' => $frekuensi,
                'updated_by' => $actorId ?? $raport->updated_by,
            ]);
        }

        $latestZiyadah = TahfidzSetoran::query()
            ->where('santri_id', $santriId)
            ->where('jenis_setoran', 'ziyadah')
            ->orderByDesc('tanggal_setor')
            ->orderByDesc('id')
            ->first();

        if ($latestZiyadah) {
            $profil = TahfidzProfil::query()->firstOrNew(['santri_id' => $santriId]);
            if ($latestZiyadah->juz_sampai !== null || $latestZiyadah->juz_mulai !== null) {
                $profil->juz_saat_ini = $latestZiyadah->juz_sampai ?? $latestZiyadah->juz_mulai;
            }
            if ($latestZiyadah->halaman_sampai !== null || $latestZiyadah->halaman_mulai !== null) {
                $profil->halaman_saat_ini = $latestZiyadah->halaman_sampai ?? $latestZiyadah->halaman_mulai;
            }
            $profil->updated_by = $actorId ?? $profil->updated_by;
            $profil->save();
        }
    }
}
