<?php

namespace App\Services\Dashboard;

use App\Enums\Kesehatan\StatusPerawatanKesehatan;
use App\Enums\Kesehatan\StatusVerifikasiKesehatan;
use App\Enums\Pesantren\KondisiSarpras;
use App\Enums\Pesantren\StatusLaporanSarpras;
use App\Enums\Pesantren\StatusPelanggaran;
use App\Enums\Pesantren\StatusPeminjamanSarpras;
use App\Enums\Pesantren\StatusPerizinan;
use App\Enums\Pesantren\UrgensiLaporanSarpras;
use App\Enums\Tahfidz\StatusRaportTahfidz;
use App\Enums\Tahfidz\StatusSertifikatTahfidz;
use App\Models\KbmJurnalPertemuan;
use App\Models\Kelas;
use App\Models\KesehatanPerawatan;
use App\Models\PesantrenAbsensiSesi;
use App\Models\PesantrenPelanggaran;
use App\Models\PesantrenPerizinan;
use App\Models\Raport;
use App\Models\RaportNilai;
use App\Models\SarprasInventaris;
use App\Models\SarprasLaporan;
use App\Models\SarprasLokasi;
use App\Models\SarprasPeminjaman;
use App\Models\Semester;
use App\Models\TahfidzHalaqah;
use App\Models\TahfidzHalaqahSantri;
use App\Models\TahfidzMustawa;
use App\Models\TahfidzRaport;
use App\Models\TahfidzSertifikat;
use App\Models\TahfidzSetoran;
use App\Models\User;
use App\Services\Raport\RaportWorkspaceService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class RoleDashboardService
{
    public function __construct(
        private readonly RaportWorkspaceService $raportWorkspace,
    ) {}

    /**
     * Bangun payload dashboard adaptif per peran beserta daftar tugas mendesak lintas amanah.
     *
     * @param  Collection<int, Kelas>  $kelasList
     * @param  Collection<int, array<string, mixed>>  $mapelProgress
     * @return array<string, mixed>
     */
    public function build(
        User $user,
        ?Semester $semester,
        Collection $kelasList,
        Collection $mapelProgress,
        int $totalSantriAktif,
    ): array {
        $roleCodes = $user->roleCodes();
        $today = Carbon::today()->toDateString();
        $monthStart = Carbon::today()->startOfMonth()->toDateString();

        $activeSections = [];
        $sections = [];
        $urgentTasks = [];

        $isAdmin = $user->isSuperAdmin();
        $isMudir = $user->hasRole('mudir');
        $isWali = $user->hasRole('wali_kelas')
            || ($user->hasPermission('rapor.progress') && ! $isAdmin && ! $isMudir);

        $taughtMapels = $semester
            ? $mapelProgress->filter(fn (array $m) => (int) ($m['guru_pengampu_id'] ?? 0) === (int) $user->id)->values()
            : collect();

        $isPengampuMapel = $user->hasRole('ustadz')
            || ($user->hasAnyPermission(['kbm.jurnal', 'rapor.nilai']) && $taughtMapels->isNotEmpty() && ! $isAdmin);

        $isSarpras = $user->hasRole('sarpras') || ($user->hasPermission('pesantren.sarpras.manage') && ! $isAdmin);
        $isPjTahfidz = $user->hasRole('pj_tahfidz')
            || ($user->hasPermission('tahfidz.progress') && ! $isAdmin && ! $isMudir);
        $isPengampuTahfidz = $user->hasRole('pengampu_tahfidz')
            || (! $isAdmin && $user->hasPermission('tahfidz.setoran') && $this->hasOwnedHalaqah($user, $semester));
        $isKesehatan = $user->hasRole('kesehatan') || ($user->hasPermission('kesehatan.manage') && ! $isAdmin);
        $isMusyrif = $user->hasRole('musyrif')
            || (! $isAdmin && ! $isMudir && ! $isWali && $user->hasAnyPermission(['pesantren.absensi', 'pesantren.pelanggaran']));

        if ($isAdmin) {
            $activeSections[] = ['kode' => 'super_admin', 'nama' => 'Admin / TU'];
            $sections['super_admin'] = $this->buildAdminSection($semester, $kelasList, $mapelProgress, $totalSantriAktif, $urgentTasks);
        }

        if ($isMudir) {
            $activeSections[] = ['kode' => 'mudir', 'nama' => "Mudir Ma'had"];
            $sections['mudir'] = $this->buildMudirSection($semester, $kelasList, $mapelProgress, $totalSantriAktif, $today, $urgentTasks);
        }

        if ($isWali) {
            $activeSections[] = ['kode' => 'wali_kelas', 'nama' => 'Wali Kelas'];
            $sections['wali_kelas'] = $this->buildWaliKelasSection($user, $semester, $kelasList, $mapelProgress, $today, $urgentTasks);
        }

        if ($isPengampuMapel) {
            $activeSections[] = ['kode' => 'ustadz', 'nama' => 'Pengampu Mapel'];
            $sections['ustadz'] = $this->buildPengampuMapelSection($user, $semester, $taughtMapels, $today, $monthStart, $urgentTasks);
        }

        if ($isPjTahfidz) {
            $activeSections[] = ['kode' => 'pj_tahfidz', 'nama' => 'PJ Tahfidz'];
            $sections['pj_tahfidz'] = $this->buildPjTahfidzSection($semester, $today, $urgentTasks);
        }

        if ($isPengampuTahfidz) {
            $activeSections[] = ['kode' => 'pengampu_tahfidz', 'nama' => 'Pengampu Tahfidz'];
            $sections['pengampu_tahfidz'] = $this->buildPengampuTahfidzSection($user, $semester, $today, $urgentTasks);
        }

        if ($isKesehatan) {
            $activeSections[] = ['kode' => 'kesehatan', 'nama' => 'PJ Kesehatan'];
            $sections['kesehatan'] = $this->buildKesehatanSection($semester, $urgentTasks);
        }

        if ($isSarpras) {
            $activeSections[] = ['kode' => 'sarpras', 'nama' => 'Divisi Sarpras'];
            $sections['sarpras'] = $this->buildSarprasSection($semester, $today, $urgentTasks);
        }

        if ($isMusyrif) {
            $activeSections[] = ['kode' => 'musyrif', 'nama' => 'Musyrif Asrama'];
            $sections['musyrif'] = $this->buildMusyrifSection($semester, $today, $urgentTasks);
        }

        // Fallback untuk peran kustom yang belum memetakan satu pun blok di atas
        if ($activeSections === []) {
            $activeSections[] = [
                'kode' => $roleCodes[0] ?? 'umum',
                'nama' => $user->roleLabel(),
            ];
        }

        return [
            'is_multi_role' => count($activeSections) > 1,
            'active_sections' => $activeSections,
            'urgent_tasks' => array_slice($urgentTasks, 0, 6),
            'sections' => $sections,
        ];
    }

    private function hasOwnedHalaqah(User $user, ?Semester $semester): bool
    {
        if (! $semester) {
            return false;
        }

        return TahfidzHalaqah::query()
            ->where('tahun_ajaran_id', $semester->tahun_ajaran_id)
            ->where('muhaffizh_id', $user->id)
            ->where('is_active', true)
            ->exists();
    }

    /**
     * @param  Collection<int, Kelas>  $kelasList
     * @param  Collection<int, array<string, mixed>>  $mapelProgress
     * @param  list<array<string, mixed>>  $urgentTasks
     * @return array<string, mixed>
     */
    private function buildAdminSection(
        ?Semester $semester,
        Collection $kelasList,
        Collection $mapelProgress,
        int $totalSantriAktif,
        array &$urgentTasks,
    ): array {
        $halaqahCount = $semester
            ? TahfidzHalaqah::query()->where('tahun_ajaran_id', $semester->tahun_ajaran_id)->where('is_active', true)->count()
            : 0;

        $totalMapel = $mapelProgress->count();
        $mapelSelesai = $mapelProgress->whereIn('status_input', ['selesai', 'terkunci'])->count();
        $raportAkademikSiap = $semester
            ? Raport::query()->where('semester_id', $semester->id)->whereIn('status', ['final', 'published'])->count()
            : 0;

        $tahfidzTotal = $semester
            ? TahfidzHalaqahSantri::query()
                ->where('tahun_ajaran_id', $semester->tahun_ajaran_id)
                ->where('is_active', true)
                ->count()
            : 0;
        $tahfidzFinal = $semester
            ? TahfidzRaport::query()
                ->where('semester_id', $semester->id)
                ->whereIn('status', [StatusRaportTahfidz::Final->value, StatusRaportTahfidz::Published->value])
                ->count()
            : 0;

        $uksPending = KesehatanPerawatan::query()
            ->where('status_verifikasi', StatusVerifikasiKesehatan::Pending->value)
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->count();

        $sarprasTiketAktif = SarprasLaporan::query()
            ->whereIn('status', [
                StatusLaporanSarpras::Dilaporkan->value,
                StatusLaporanSarpras::Diproses->value,
                StatusLaporanSarpras::MenungguKomponen->value,
            ])
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->count();

        $sarprasPinjamMenunggu = SarprasPeminjaman::query()
            ->where('status', StatusPeminjamanSarpras::Menunggu->value)
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->count();

        $pelanggaranAktif = PesantrenPelanggaran::query()
            ->whereIn('status', [StatusPelanggaran::Tercatat->value, StatusPelanggaran::Pembinaan->value])
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->count();

        if ($uksPending > 0) {
            $urgentTasks[] = [
                'id' => 'admin-uks-pending',
                'role' => 'super_admin',
                'role_label' => 'Admin / TU',
                'title' => "{$uksPending} laporan sakit menunggu pemeriksaan UKS",
                'count' => $uksPending,
                'severity' => 'amber',
                'href' => '/kesehatan',
            ];
        }
        if ($sarprasPinjamMenunggu > 0) {
            $urgentTasks[] = [
                'id' => 'admin-sarpras-pinjam',
                'role' => 'super_admin',
                'role_label' => 'Admin / TU',
                'title' => "{$sarprasPinjamMenunggu} ajuan peminjaman sarpras menunggu",
                'count' => $sarprasPinjamMenunggu,
                'severity' => 'sky',
                'href' => '/sarpras',
            ];
        }

        return [
            'kpis' => [
                'santri_aktif' => $totalSantriAktif,
                'rombel_aktif' => $kelasList->count(),
                'halaqah_aktif' => $halaqahCount,
                'asatidz_aktif' => User::query()->where('is_active', true)->count(),
                'akun_login' => User::query()->whereNotNull('username')->count(),
            ],
            'raport_summary' => [
                'akademik_mapel_selesai' => $mapelSelesai,
                'akademik_mapel_total' => $totalMapel,
                'akademik_pct' => $totalMapel > 0 ? (int) round(($mapelSelesai / $totalMapel) * 100) : 0,
                'akademik_raport_siap' => $raportAkademikSiap,
                'tahfidz_final' => $tahfidzFinal,
                'tahfidz_total' => $tahfidzTotal,
                'tahfidz_pct' => $tahfidzTotal > 0 ? (int) min(100, round(($tahfidzFinal / $tahfidzTotal) * 100)) : 0,
            ],
            'queues' => [
                'uks_pending' => $uksPending,
                'sarpras_tiket_aktif' => $sarprasTiketAktif,
                'sarpras_pinjam_menunggu' => $sarprasPinjamMenunggu,
                'pelanggaran_aktif' => $pelanggaranAktif,
            ],
        ];
    }

    /**
     * @param  Collection<int, Kelas>  $kelasList
     * @param  Collection<int, array<string, mixed>>  $mapelProgress
     * @param  list<array<string, mixed>>  $urgentTasks
     * @return array<string, mixed>
     */
    private function buildMudirSection(
        ?Semester $semester,
        Collection $kelasList,
        Collection $mapelProgress,
        int $totalSantriAktif,
        string $today,
        array &$urgentTasks,
    ): array {
        $totalMapel = $mapelProgress->count();
        $mapelSelesai = $mapelProgress->whereIn('status_input', ['selesai', 'terkunci'])->count();
        $raportAkademikSiap = $semester
            ? Raport::query()->where('semester_id', $semester->id)->whereIn('status', ['final', 'published'])->count()
            : 0;

        $tahfidzTotal = $semester
            ? TahfidzHalaqahSantri::query()
                ->where('tahun_ajaran_id', $semester->tahun_ajaran_id)
                ->where('is_active', true)
                ->count()
            : 0;
        $tahfidzFinal = $semester
            ? TahfidzRaport::query()
                ->where('semester_id', $semester->id)
                ->whereIn('status', [StatusRaportTahfidz::Final->value, StatusRaportTahfidz::Published->value])
                ->count()
            : 0;

        $santriDirawat = KesehatanPerawatan::query()
            ->with(['santri:id,nis,nama_lengkap'])
            ->where('status_verifikasi', StatusVerifikasiKesehatan::Approved->value)
            ->where('status_perawatan', '!=', StatusPerawatanKesehatan::Sembuh->value)
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->orderByDesc('tanggal_mulai')
            ->limit(5)
            ->get();

        $santriDirawatCount = KesehatanPerawatan::query()
            ->where('status_verifikasi', StatusVerifikasiKesehatan::Approved->value)
            ->where('status_perawatan', '!=', StatusPerawatanKesehatan::Sembuh->value)
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->count();

        $izinKeluarCount = PesantrenPerizinan::query()
            ->where('status', StatusPerizinan::Keluar->value)
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->count();

        $izinTerlambatCount = PesantrenPerizinan::query()
            ->where('status', StatusPerizinan::Terlambat->value)
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->count();

        $pelanggaranAktifCount = PesantrenPelanggaran::query()
            ->whereIn('status', [StatusPelanggaran::Tercatat->value, StatusPelanggaran::Pembinaan->value])
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->count();

        $sarprasKritis = SarprasLaporan::query()
            ->with(['lokasi:id,kode,nama'])
            ->where('urgensi', UrgensiLaporanSarpras::Tinggi->value)
            ->whereIn('status', [
                StatusLaporanSarpras::Dilaporkan->value,
                StatusLaporanSarpras::Diproses->value,
                StatusLaporanSarpras::MenungguKomponen->value,
            ])
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->orderByDesc('tanggal_lapor')
            ->limit(4)
            ->get()
            ->map(fn (SarprasLaporan $l) => [
                'id' => $l->id,
                'kode_tiket' => $l->kode_tiket,
                'judul' => $l->judul,
                'lokasi' => $l->lokasi?->nama ?? '-',
                'status' => $l->status?->label() ?? (string) $l->status,
                'tanggal_lapor' => $l->tanggal_lapor?->format('d M Y') ?? '-',
            ])
            ->values();

        if ($sarprasKritis->isNotEmpty()) {
            $urgentTasks[] = [
                'id' => 'mudir-sarpras-kritis',
                'role' => 'mudir',
                'role_label' => 'Mudir',
                'title' => "{$sarprasKritis->count()} tiket sarpras prioritas tinggi terbuka",
                'count' => $sarprasKritis->count(),
                'severity' => 'rose',
                'href' => '/sarpras',
            ];
        }
        if ($izinTerlambatCount > 0) {
            $urgentTasks[] = [
                'id' => 'mudir-izin-terlambat',
                'role' => 'mudir',
                'role_label' => 'Mudir',
                'title' => "{$izinTerlambatCount} santri terlambat kembali izin",
                'count' => $izinTerlambatCount,
                'severity' => 'amber',
                'href' => '/pelanggaran',
            ];
        }

        return [
            'kpis' => [
                'santri_aktif' => $totalSantriAktif,
                'akademik_pct' => $totalMapel > 0 ? (int) round(($mapelSelesai / $totalMapel) * 100) : 0,
                'akademik_selesai' => $mapelSelesai,
                'akademik_total' => $totalMapel,
                'akademik_raport_siap' => $raportAkademikSiap,
                'tahfidz_pct' => $tahfidzTotal > 0 ? (int) min(100, round(($tahfidzFinal / $tahfidzTotal) * 100)) : 0,
                'tahfidz_final' => $tahfidzFinal,
                'tahfidz_total' => $tahfidzTotal,
                'santri_dirawat' => $santriDirawatCount,
            ],
            'highlights' => [
                'izin_keluar' => $izinKeluarCount,
                'izin_terlambat' => $izinTerlambatCount,
                'pelanggaran_aktif' => $pelanggaranAktifCount,
                'rombel_count' => $kelasList->count(),
                'santri_dirawat_list' => $santriDirawat->map(fn (KesehatanPerawatan $p) => [
                    'id' => $p->id,
                    'nama' => $p->santri?->nama_lengkap ?? '-',
                    'status' => $p->status_perawatan?->label() ?? '-',
                    'tanggal' => $p->tanggal_mulai?->format('d M') ?? '-',
                ])->values(),
            ],
            'sarpras_kritis' => $sarprasKritis,
            'tanggal_hari_ini' => Carbon::parse($today)->translatedFormat('d F Y'),
        ];
    }

    /**
     * @param  Collection<int, Kelas>  $kelasList
     * @param  Collection<int, array<string, mixed>>  $mapelProgress
     * @param  list<array<string, mixed>>  $urgentTasks
     * @return array<string, mixed>
     */
    private function buildWaliKelasSection(
        User $user,
        ?Semester $semester,
        Collection $kelasList,
        Collection $mapelProgress,
        string $today,
        array &$urgentTasks,
    ): array {
        $waliKelasModels = $kelasList->filter(fn (Kelas $k) => (int) $k->wali_kelas_id === (int) $user->id)->values();

        if ($waliKelasModels->isEmpty()) {
            return [
                'has_kelas' => false,
                'kelas_cards' => [],
                'pending_mapels' => [],
                'kondisi_santri' => [
                    'sakit_aktif' => [],
                    'izin_keluar' => [],
                    'pelanggaran_aktif' => 0,
                ],
            ];
        }

        $kelasIds = $waliKelasModels->pluck('id')->all();
        $kelasCards = $waliKelasModels->map(function (Kelas $kelas) use ($semester): array {
            $readiness = $semester
                ? $this->raportWorkspace->buildKelasReadiness($kelas, $semester)
                : [
                    'total_santri' => (int) $kelas->kelas_santris_count,
                    'mapel_metrics' => collect(),
                    'non_akademik' => ['sikap_complete' => 0, 'catatan_filled' => 0, 'ekskul_filled' => 0],
                    'readiness_percent' => 0,
                ];

            $metrics = collect($readiness['mapel_metrics']);
            $mapelTotal = $metrics->count();
            $mapelSelesai = $metrics->whereIn('status_input', ['selesai', 'terkunci'])->count();
            $finalPublished = $semester
                ? Raport::query()
                    ->where('semester_id', $semester->id)
                    ->where('kelas_id', $kelas->id)
                    ->whereIn('status', ['final', 'published'])
                    ->count()
                : 0;

            return [
                'id' => $kelas->id,
                'nama_kelas' => $kelas->nama_kelas,
                'jenjang' => strtoupper((string) $kelas->jenjang),
                'santri_count' => (int) $readiness['total_santri'],
                'kkm_default' => (float) $kelas->kkm_default,
                'mapel_total' => $mapelTotal,
                'mapel_selesai' => $mapelSelesai,
                'sikap_complete' => (int) ($readiness['non_akademik']['sikap_complete'] ?? 0),
                'catatan_filled' => (int) ($readiness['non_akademik']['catatan_filled'] ?? 0),
                'ekskul_filled' => (int) ($readiness['non_akademik']['ekskul_filled'] ?? 0),
                'raport_final' => $finalPublished,
                'readiness_percent' => (int) ($readiness['readiness_percent'] ?? 0),
            ];
        })->values();

        $pendingMapels = $mapelProgress
            ->filter(fn (array $m) => in_array((int) $m['kelas_id'], $kelasIds, true)
                && ! in_array($m['status_input'], ['selesai', 'terkunci'], true))
            ->values();

        $sakitAktif = KesehatanPerawatan::query()
            ->with(['santri:id,nama_lengkap,nis'])
            ->where('status_verifikasi', StatusVerifikasiKesehatan::Approved->value)
            ->where('status_perawatan', '!=', StatusPerawatanKesehatan::Sembuh->value)
            ->whereHas('santri.kelasSantris', fn ($q) => $q->whereIn('kelas_id', $kelasIds)->where('status', 'aktif'))
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->orderByDesc('tanggal_mulai')
            ->limit(6)
            ->get()
            ->map(fn (KesehatanPerawatan $p) => [
                'id' => $p->id,
                'santri_nama' => $p->santri?->nama_lengkap ?? '-',
                'status' => $p->status_perawatan?->label() ?? '-',
                'tanggal' => $p->tanggal_mulai?->format('d M') ?? '-',
            ])->values();

        $izinKeluar = PesantrenPerizinan::query()
            ->with(['santri:id,nama_lengkap,nis'])
            ->belumKembaliPadaTanggal($today)
            ->whereHas('santri.kelasSantris', fn ($q) => $q->whereIn('kelas_id', $kelasIds)->where('status', 'aktif'))
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [StatusPerizinan::Keluar->value])
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn (PesantrenPerizinan $iz) => [
                'id' => $iz->id,
                'santri_nama' => $iz->santri?->nama_lengkap ?? '-',
                'status' => $iz->isOverduePadaTanggal($today)
                    ? 'Belum Kembali (Lewat Estimasi)'
                    : ($iz->status?->label() ?? 'Sedang Keluar / Pulang'),
            ])->values();

        $pelanggaranAktif = PesantrenPelanggaran::query()
            ->whereIn('status', [StatusPelanggaran::Tercatat->value, StatusPelanggaran::Pembinaan->value])
            ->whereHas('santri.kelasSantris', fn ($q) => $q->whereIn('kelas_id', $kelasIds)->where('status', 'aktif'))
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->count();

        if ($pendingMapels->isNotEmpty()) {
            $urgentTasks[] = [
                'id' => 'wali-pending-mapel',
                'role' => 'wali_kelas',
                'role_label' => 'Wali Kelas',
                'title' => "{$pendingMapels->count()} mapel di kelas binaan belum tuntas input nilai",
                'count' => $pendingMapels->count(),
                'severity' => 'amber',
                'href' => '/rapor/progress',
            ];
        }

        return [
            'has_kelas' => true,
            'kelas_cards' => $kelasCards,
            'pending_mapels' => $pendingMapels->take(8)->values(),
            'pending_mapels_total' => $pendingMapels->count(),
            'kondisi_santri' => [
                'sakit_aktif' => $sakitAktif,
                'izin_keluar' => $izinKeluar,
                'pelanggaran_aktif' => $pelanggaranAktif,
            ],
            'tanggal' => Carbon::parse($today)->translatedFormat('d F Y'),
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $taughtMapels
     * @param  list<array<string, mixed>>  $urgentTasks
     * @return array<string, mixed>
     */
    private function buildPengampuMapelSection(
        User $user,
        ?Semester $semester,
        Collection $taughtMapels,
        string $today,
        string $monthStart,
        array &$urgentTasks,
    ): array {
        $taughtKmIds = $taughtMapels->pluck('id')->all();
        $taughtKelasIds = $taughtMapels->pluck('kelas_id')->unique()->values()->all();

        $jurnalBulanIni = ($semester && $taughtKmIds !== [])
            ? KbmJurnalPertemuan::query()
                ->where('semester_id', $semester->id)
                ->where('guru_id', $user->id)
                ->whereDate('tanggal', '>=', $monthStart)
                ->count()
            : 0;

        $remedialCount = ($semester && $taughtKmIds !== [])
            ? RaportNilai::query()
                ->whereIn('kelas_mata_pelajaran_id', $taughtKmIds)
                ->whereHas('raport', fn ($q) => $q->where('semester_id', $semester->id))
                ->whereNotNull('nilai_murni')
                ->whereNull('nilai_remedial')
                ->whereRaw('nilai_murni < (SELECT kkm FROM kelas_mata_pelajarans WHERE kelas_mata_pelajarans.id = raport_nilais.kelas_mata_pelajaran_id)')
                ->count()
            : 0;

        $santriBerhalangan = [];
        if ($semester && $taughtKelasIds !== []) {
            $sakitRows = KesehatanPerawatan::query()
                ->with(['santri:id,nama_lengkap', 'santri.kelasSantris' => fn ($q) => $q->where('status', 'aktif')->with('kelas:id,nama_kelas')])
                ->where('semester_id', $semester->id)
                ->where('status_verifikasi', StatusVerifikasiKesehatan::Approved->value)
                ->where('status_perawatan', '!=', StatusPerawatanKesehatan::Sembuh->value)
                ->whereHas('santri.kelasSantris', fn ($q) => $q->whereIn('kelas_id', $taughtKelasIds)->where('status', 'aktif'))
                ->limit(6)
                ->get();

            foreach ($sakitRows as $p) {
                $kelasNama = $p->santri?->kelasSantris->first()?->kelas?->nama_kelas ?? '-';
                $santriBerhalangan[] = [
                    'id' => "uks-{$p->id}",
                    'santri_nama' => $p->santri?->nama_lengkap ?? '-',
                    'kelas' => $kelasNama,
                    'jenis' => 'Sakit UKS',
                    'keterangan' => $p->status_perawatan?->label() ?? 'Dirawat',
                ];
            }

            $izinRows = PesantrenPerizinan::query()
                ->with(['santri:id,nama_lengkap', 'santri.kelasSantris' => fn ($q) => $q->where('status', 'aktif')->with('kelas:id,nama_kelas')])
                ->where('semester_id', $semester->id)
                ->belumKembaliPadaTanggal($today)
                ->whereHas('santri.kelasSantris', fn ($q) => $q->whereIn('kelas_id', $taughtKelasIds)->where('status', 'aktif'))
                ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [StatusPerizinan::Keluar->value])
                ->orderByDesc('id')
                ->limit(6)
                ->get();

            foreach ($izinRows as $iz) {
                $matchedKs = $iz->santri?->kelasSantris
                    ->first(fn ($ks) => in_array((int) $ks->kelas_id, $taughtKelasIds, true))
                    ?? $iz->santri?->kelasSantris->first();
                $kelasNama = $matchedKs?->kelas?->nama_kelas ?? '-';
                $isOverdue = $iz->isOverduePadaTanggal($today);
                $estimasi = $iz->estimasi_kembali?->format('d M') ?? '-';
                if ($iz->jam_estimasi_kembali) {
                    $estimasi .= ' '.$iz->jam_estimasi_kembali;
                }
                $keperluan = trim((string) $iz->keperluan) ?: ($iz->jenis_izin?->label() ?? 'Izin Pondok');

                $santriBerhalangan[] = [
                    'id' => "izin-{$iz->id}",
                    'santri_nama' => $iz->santri?->nama_lengkap ?? '-',
                    'kelas' => $kelasNama,
                    'jenis' => $isOverdue ? 'Izin Belum Kembali' : 'Izin Keluar',
                    'is_overdue' => $isOverdue,
                    'keterangan' => "{$keperluan} · Est. {$estimasi}",
                ];
            }
        }

        $mapelSelesai = $taughtMapels->whereIn('status_input', ['selesai', 'terkunci'])->count();
        $mapelBelum = $taughtMapels->count() - $mapelSelesai;

        if ($mapelBelum > 0) {
            $urgentTasks[] = [
                'id' => 'ustadz-nilai-belum',
                'role' => 'ustadz',
                'role_label' => 'Pengampu Mapel',
                'title' => "{$mapelBelum} mapel diampu belum selesai input nilai",
                'count' => $mapelBelum,
                'severity' => 'amber',
                'href' => '/rapor/nilai',
            ];
        }

        return [
            'kpis' => [
                'total_mapel' => $taughtMapels->count(),
                'mapel_selesai' => $mapelSelesai,
                'jurnal_bulan_ini' => $jurnalBulanIni,
                'remedial_pending' => $remedialCount,
            ],
            'mapels' => $taughtMapels->all(),
            'santri_berhalangan' => array_slice($santriBerhalangan, 0, 12),
            'tanggal' => Carbon::parse($today)->translatedFormat('d F Y'),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $urgentTasks
     * @return array<string, mixed>
     */
    private function buildSarprasSection(?Semester $semester, string $today, array &$urgentTasks): array
    {
        $tiketBaru = SarprasLaporan::query()
            ->where('status', StatusLaporanSarpras::Dilaporkan->value)
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->count();

        $tiketDiproses = SarprasLaporan::query()
            ->whereIn('status', [StatusLaporanSarpras::Diproses->value, StatusLaporanSarpras::MenungguKomponen->value])
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->count();

        $pinjamMenunggu = SarprasPeminjaman::query()
            ->whereIn('status', [StatusPeminjamanSarpras::Menunggu->value, StatusPeminjamanSarpras::Dipinjam->value])
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->count();

        $asetBermasalah = SarprasInventaris::query()
            ->where('is_active', true)
            ->whereIn('kondisi', [KondisiSarpras::RusakRingan->value, KondisiSarpras::RusakBerat->value, KondisiSarpras::Hilang->value])
            ->count();

        $antreanTiket = SarprasLaporan::query()
            ->with(['lokasi:id,kode,nama', 'pelapor:id,nama_lengkap'])
            ->whereIn('status', [
                StatusLaporanSarpras::Dilaporkan->value,
                StatusLaporanSarpras::Diproses->value,
                StatusLaporanSarpras::MenungguKomponen->value,
            ])
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->orderByRaw("CASE urgensi WHEN 'tinggi' THEN 1 WHEN 'sedang' THEN 2 ELSE 3 END")
            ->orderByDesc('tanggal_lapor')
            ->limit(6)
            ->get()
            ->map(fn (SarprasLaporan $l) => [
                'id' => $l->id,
                'kode_tiket' => $l->kode_tiket,
                'judul' => $l->judul,
                'lokasi' => $l->lokasi?->nama ?? '-',
                'pelapor' => $l->pelapor?->nama_lengkap ?? '-',
                'urgensi' => $l->urgensi?->value ?? 'sedang',
                'urgensi_label' => $l->urgensi?->label() ?? 'Sedang',
                'status_label' => $l->status?->label() ?? (string) $l->status,
                'tanggal_lapor' => $l->tanggal_lapor?->format('d M') ?? '-',
            ])->values();

        $antreanPinjam = SarprasPeminjaman::query()
            ->with(['pemohon:id,nama_lengkap', 'inventaris:id,nama_barang'])
            ->whereIn('status', [
                StatusPeminjamanSarpras::Menunggu->value,
                StatusPeminjamanSarpras::Disetujui->value,
                StatusPeminjamanSarpras::Dipinjam->value,
            ])
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->orderBy('tanggal_kembali_rencana')
            ->limit(6)
            ->get()
            ->map(fn (SarprasPeminjaman $p) => [
                'id' => $p->id,
                'kode' => $p->kode_peminjaman,
                'kebutuhan' => $p->inventaris?->nama_barang ?? $p->nama_kebutuhan,
                'pemohon' => $p->pemohon?->nama_lengkap ?? '-',
                'status' => $p->status?->value ?? 'menunggu',
                'status_label' => $p->status?->label() ?? 'Menunggu',
                'kembali_rencana' => $p->tanggal_kembali_rencana?->format('d M') ?? '-',
                'is_overdue' => $p->status?->value === StatusPeminjamanSarpras::Dipinjam->value
                    && $p->tanggal_kembali_rencana !== null
                    && $p->tanggal_kembali_rencana->toDateString() < $today,
            ])->values();

        $lokasiRingkas = SarprasLokasi::query()
            ->where('is_active', true)
            ->withCount(['inventaris as total_aset' => fn ($q) => $q->where('is_active', true)])
            ->withCount(['inventaris as rusak_aset' => fn ($q) => $q->where('is_active', true)->where('kondisi', '!=', KondisiSarpras::Baik->value)])
            ->orderBy('nama')
            ->limit(6)
            ->get()
            ->map(fn (SarprasLokasi $lok) => [
                'id' => $lok->id,
                'kode' => $lok->kode,
                'nama' => $lok->nama,
                'total_aset' => (int) $lok->total_aset,
                'rusak_aset' => (int) $lok->rusak_aset,
            ])->values();

        if ($tiketBaru > 0) {
            $urgentTasks[] = [
                'id' => 'sarpras-tiket-baru',
                'role' => 'sarpras',
                'role_label' => 'Sarpras',
                'title' => "{$tiketBaru} tiket kerusakan baru menunggu tindak lanjut",
                'count' => $tiketBaru,
                'severity' => 'rose',
                'href' => '/sarpras',
            ];
        }

        return [
            'kpis' => [
                'tiket_baru' => $tiketBaru,
                'tiket_diproses' => $tiketDiproses,
                'pinjam_aktif' => $pinjamMenunggu,
                'aset_bermasalah' => $asetBermasalah,
            ],
            'antrean_tiket' => $antreanTiket,
            'antrean_pinjam' => $antreanPinjam,
            'lokasi_ringkas' => $lokasiRingkas,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $urgentTasks
     * @return array<string, mixed>
     */
    private function buildPjTahfidzSection(?Semester $semester, string $today, array &$urgentTasks): array
    {
        if (! $semester) {
            return [
                'kpis' => ['total_halaqah' => 0, 'total_santri' => 0, 'setoran_hari_ini' => 0, 'raport_final' => 0],
                'halaqah_today' => [],
                'mustawa_ringkas' => [],
                'sertifikat_draft' => 0,
            ];
        }

        $halaqahs = TahfidzHalaqah::query()
            ->with(['mustawa:id,kode,angka_romawi,nama', 'muhaffizh:id,nama_lengkap'])
            ->withCount(['halaqahSantris' => fn ($q) => $q->where('is_active', true)->whereHas('santri')])
            ->where('tahun_ajaran_id', $semester->tahun_ajaran_id)
            ->where('is_active', true)
            ->orderBy('mustawa_id')
            ->orderBy('nama_halaqah')
            ->get();

        $setoranTodayByHalaqah = TahfidzSetoran::query()
            ->where('semester_id', $semester->id)
            ->whereDate('tanggal_setor', $today)
            ->selectRaw('halaqah_id, COUNT(*) as total')
            ->groupBy('halaqah_id')
            ->pluck('total', 'halaqah_id');

        $raportFinal = TahfidzRaport::query()
            ->where('semester_id', $semester->id)
            ->whereIn('status', [StatusRaportTahfidz::Final->value, StatusRaportTahfidz::Published->value])
            ->count();

        $sertifikatDraft = TahfidzSertifikat::query()
            ->where('semester_id', $semester->id)
            ->where('status', StatusSertifikatTahfidz::Draft->value)
            ->count();

        $totalSantri = (int) $halaqahs->sum('halaqah_santris_count');
        $setoranHariIni = (int) $setoranTodayByHalaqah->sum();
        $belumSetorHalaqah = $halaqahs->filter(fn (TahfidzHalaqah $h) => ((int) ($setoranTodayByHalaqah->get($h->id) ?? 0)) === 0)->count();

        if ($belumSetorHalaqah > 0) {
            $urgentTasks[] = [
                'id' => 'pj-tahfidz-belum-setor',
                'role' => 'pj_tahfidz',
                'role_label' => 'PJ Tahfidz',
                'title' => "{$belumSetorHalaqah} halaqah belum input setoran hari ini",
                'count' => $belumSetorHalaqah,
                'severity' => 'amber',
                'href' => '/tahfidz/setoran',
            ];
        }

        $mustawas = TahfidzMustawa::aktif()->get();
        $raportFilledByMustawa = TahfidzRaport::query()
            ->where('semester_id', $semester->id)
            ->whereNotNull('nilai_akhir')
            ->selectRaw('mustawa_id, COUNT(*) as total')
            ->groupBy('mustawa_id')
            ->pluck('total', 'mustawa_id');

        $mustawaRingkas = $mustawas->map(function (TahfidzMustawa $m) use ($halaqahs, $raportFilledByMustawa): array {
            $mHalaqahs = $halaqahs->where('mustawa_id', $m->id);
            $santri = (int) $mHalaqahs->sum('halaqah_santris_count');
            $filled = (int) ($raportFilledByMustawa->get($m->id) ?? 0);

            return [
                'id' => $m->id,
                'angka_romawi' => $m->angka_romawi,
                'nama' => $m->nama,
                'halaqah_count' => $mHalaqahs->count(),
                'santri_count' => $santri,
                'nilai_filled' => $filled,
                'pct' => $santri > 0 ? (int) min(100, round(($filled / $santri) * 100)) : 0,
            ];
        })->values();

        return [
            'kpis' => [
                'total_halaqah' => $halaqahs->count(),
                'total_santri' => $totalSantri,
                'setoran_hari_ini' => $setoranHariIni,
                'raport_final' => $raportFinal,
            ],
            'halaqah_today' => $halaqahs->take(8)->map(fn (TahfidzHalaqah $h) => [
                'id' => $h->id,
                'nama_halaqah' => $h->nama_halaqah,
                'mustawa' => $h->mustawa?->angka_romawi ?? '-',
                'muhaffizh' => $h->muhaffizh?->nama_lengkap ?? 'Belum ditetapkan',
                'anggota_count' => (int) $h->halaqah_santris_count,
                'setoran_today' => (int) ($setoranTodayByHalaqah->get($h->id) ?? 0),
            ])->values(),
            'mustawa_ringkas' => $mustawaRingkas,
            'sertifikat_draft' => $sertifikatDraft,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $urgentTasks
     * @return array<string, mixed>
     */
    private function buildPengampuTahfidzSection(User $user, ?Semester $semester, string $today, array &$urgentTasks): array
    {
        if (! $semester) {
            return ['halaqahs' => [], 'kpis' => ['total_halaqah' => 0, 'total_santri' => 0, 'setoran_hari_ini' => 0, 'nilai_filled' => 0]];
        }

        $halaqahs = TahfidzHalaqah::query()
            ->with(['mustawa:id,angka_romawi,nama'])
            ->withCount(['halaqahSantris' => fn ($q) => $q->where('is_active', true)->whereHas('santri')])
            ->where('tahun_ajaran_id', $semester->tahun_ajaran_id)
            ->where('muhaffizh_id', $user->id)
            ->where('is_active', true)
            ->get();

        $ids = $halaqahs->pluck('id')->all();
        $setoranToday = $ids !== []
            ? TahfidzSetoran::query()
                ->where('semester_id', $semester->id)
                ->whereIn('halaqah_id', $ids)
                ->whereDate('tanggal_setor', $today)
                ->selectRaw('halaqah_id, COUNT(*) as total')
                ->groupBy('halaqah_id')
                ->pluck('total', 'halaqah_id')
            : collect();

        $nilaiFilled = $ids !== []
            ? TahfidzRaport::query()
                ->where('semester_id', $semester->id)
                ->whereIn('halaqah_id', $ids)
                ->whereNotNull('nilai_akhir')
                ->count()
            : 0;

        $totalSantri = (int) $halaqahs->sum('halaqah_santris_count');
        $setoranCount = (int) $setoranToday->sum();

        if ($halaqahs->isNotEmpty() && $setoranCount === 0) {
            $urgentTasks[] = [
                'id' => 'pengampu-tahfidz-setoran',
                'role' => 'pengampu_tahfidz',
                'role_label' => 'Pengampu Tahfidz',
                'title' => 'Belum ada input setoran halaqah hari ini',
                'count' => $halaqahs->count(),
                'severity' => 'sky',
                'href' => '/tahfidz/setoran',
            ];
        }

        return [
            'kpis' => [
                'total_halaqah' => $halaqahs->count(),
                'total_santri' => $totalSantri,
                'setoran_hari_ini' => $setoranCount,
                'nilai_filled' => $nilaiFilled,
            ],
            'halaqahs' => $halaqahs->map(fn (TahfidzHalaqah $h) => [
                'id' => $h->id,
                'nama_halaqah' => $h->nama_halaqah,
                'mustawa' => $h->mustawa?->nama ?? '-',
                'gender' => $h->genderLabel(),
                'anggota_count' => (int) $h->halaqah_santris_count,
                'setoran_today' => (int) ($setoranToday->get($h->id) ?? 0),
            ])->values(),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $urgentTasks
     * @return array<string, mixed>
     */
    private function buildKesehatanSection(?Semester $semester, array &$urgentTasks): array
    {
        $baseQuery = KesehatanPerawatan::query()
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id), fn ($q) => $q->whereRaw('1 = 0'));

        $pendingCount = (clone $baseQuery)->where('status_verifikasi', StatusVerifikasiKesehatan::Pending->value)->count();
        $dirawatCount = (clone $baseQuery)
            ->where('status_verifikasi', StatusVerifikasiKesehatan::Approved->value)
            ->where('status_perawatan', '!=', StatusPerawatanKesehatan::Sembuh->value)
            ->count();
        $sembuhCount = (clone $baseQuery)
            ->where('status_verifikasi', StatusVerifikasiKesehatan::Approved->value)
            ->where('status_perawatan', StatusPerawatanKesehatan::Sembuh->value)
            ->count();
        $ditolakCount = (clone $baseQuery)->where('status_verifikasi', StatusVerifikasiKesehatan::Rejected->value)->count();

        $antreanPending = KesehatanPerawatan::query()
            ->with([
                'santri:id,nis,nama_lengkap',
                'santri.kelasSantris' => fn ($q) => $q->where('status', 'aktif')->with('kelas:id,nama_kelas'),
                'pelapor:id,nama_lengkap',
            ])
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->where('status_verifikasi', StatusVerifikasiKesehatan::Pending->value)
            ->orderByDesc('created_at')
            ->limit(6)
            ->get()
            ->map(fn (KesehatanPerawatan $p) => [
                'id' => $p->id,
                'santri_nama' => $p->santri?->nama_lengkap ?? '-',
                'kelas' => $p->santri?->kelasSantris->first()?->kelas?->nama_kelas ?? '-',
                'pelapor' => $p->pelapor?->nama_lengkap ?? '-',
                'keluhan' => $p->keluhan_awal ?? '-',
                'tanggal' => $p->tanggal_mulai?->format('d M') ?? '-',
            ])->values();

        $dirawatAktif = KesehatanPerawatan::query()
            ->with([
                'santri:id,nis,nama_lengkap',
                'santri.kelasSantris' => fn ($q) => $q->where('status', 'aktif')->with('kelas:id,nama_kelas'),
            ])
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->where('status_verifikasi', StatusVerifikasiKesehatan::Approved->value)
            ->where('status_perawatan', '!=', StatusPerawatanKesehatan::Sembuh->value)
            ->orderByDesc('tanggal_mulai')
            ->limit(8)
            ->get()
            ->map(fn (KesehatanPerawatan $p) => [
                'id' => $p->id,
                'santri_nama' => $p->santri?->nama_lengkap ?? '-',
                'kelas' => $p->santri?->kelasSantris->first()?->kelas?->nama_kelas ?? '-',
                'tanggal_mulai' => $p->tanggal_mulai?->format('d M Y') ?? '-',
                'keluhan' => $p->keluhan_awal ?? '-',
                'status' => $p->status_perawatan?->label() ?? 'Dirawat',
            ])->values();

        if ($pendingCount > 0) {
            $urgentTasks[] = [
                'id' => 'kesehatan-pending',
                'role' => 'kesehatan',
                'role_label' => 'PJ Kesehatan',
                'title' => "{$pendingCount} laporan sakit kelas menunggu pemeriksaan UKS",
                'count' => $pendingCount,
                'severity' => 'amber',
                'href' => '/kesehatan',
            ];
        }

        return [
            'kpis' => [
                'pending' => $pendingCount,
                'dirawat' => $dirawatCount,
                'sembuh' => $sembuhCount,
                'ditolak' => $ditolakCount,
            ],
            'antrean_pending' => $antreanPending,
            'dirawat_aktif' => $dirawatAktif,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $urgentTasks
     * @return array<string, mixed>
     */
    private function buildMusyrifSection(?Semester $semester, string $today, array &$urgentTasks): array
    {
        $izinKeluar = PesantrenPerizinan::query()
            ->where('status', StatusPerizinan::Keluar->value)
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->count();

        $izinTerlambat = PesantrenPerizinan::query()
            ->where('status', StatusPerizinan::Terlambat->value)
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->count();

        $pelanggaranAktif = PesantrenPelanggaran::query()
            ->whereIn('status', [StatusPelanggaran::Tercatat->value, StatusPelanggaran::Pembinaan->value])
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->count();

        $sesiHariIni = PesantrenAbsensiSesi::query()
            ->whereDate('tanggal', $today)
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->count();

        if ($izinTerlambat > 0) {
            $urgentTasks[] = [
                'id' => 'musyrif-terlambat',
                'role' => 'musyrif',
                'role_label' => 'Musyrif Asrama',
                'title' => "{$izinTerlambat} santri terlambat kembali izin pondok",
                'count' => $izinTerlambat,
                'severity' => 'rose',
                'href' => '/pelanggaran',
            ];
        }

        return [
            'kpis' => [
                'izin_keluar' => $izinKeluar,
                'izin_terlambat' => $izinTerlambat,
                'pelanggaran_aktif' => $pelanggaranAktif,
                'sesi_absensi_hari_ini' => $sesiHariIni,
            ],
        ];
    }
}
