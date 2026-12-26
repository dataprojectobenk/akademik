<?php

namespace App\Services\Raport;

use App\Models\AspekSikapPerilaku;
use App\Models\Ekstrakurikuler;
use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\KelasSantri;
use App\Models\PengaturanLembaga;
use App\Models\Raport;
use App\Models\RaportEkstrakurikuler;
use App\Models\RaportNilai;
use App\Models\RaportSikapPerilaku;
use App\Models\Santri;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RaportWorkspaceService
{
    /**
     * Ambil daftar semester serta kunci periode operasional ke semester aktif tunggal.
     *
     * @return array{
     *     semesters: Collection<int, Semester>,
     *     selectedSemester: ?Semester,
     *     activeSemester: ?Semester,
     *     lembaga: ?PengaturanLembaga
     * }
     */
    public function resolvePeriod(Request $request): array
    {
        $lembaga = PengaturanLembaga::query()->with('mudirAktif:id,nama_lengkap,niy')->first();
        $activeSemester = Semester::query()
            ->with('tahunAjaran:id,tahun_mulai,tahun_selesai,nama,is_active')
            ->where('is_active', true)
            ->orderByDesc('id')
            ->first()
            ?? Semester::query()
                ->with('tahunAjaran:id,tahun_mulai,tahun_selesai,nama,is_active')
                ->orderByDesc('id')
                ->first();

        $semesters = $activeSemester ? collect([$activeSemester]) : collect();

        return [
            'semesters' => $semesters,
            'selectedSemester' => $activeSemester,
            'activeSemester' => $activeSemester,
            'lembaga' => $lembaga,
        ];
    }

    /**
     * Pastikan mutasi/akses operasional hanya berlangsung pada semester aktif tunggal.
     */
    public function resolveActiveSemesterOrFail(int|string|null $requestedSemesterId = null, string $context = 'Operasi'): Semester
    {
        $activeSemester = Semester::query()
            ->with('tahunAjaran:id,tahun_mulai,tahun_selesai,nama,is_active')
            ->where('is_active', true)
            ->orderByDesc('id')
            ->first()
            ?? Semester::query()
                ->with('tahunAjaran:id,tahun_mulai,tahun_selesai,nama,is_active')
                ->orderByDesc('id')
                ->firstOrFail();

        if ($requestedSemesterId !== null && $requestedSemesterId !== '' && (int) $requestedSemesterId !== (int) $activeSemester->id) {
            $label = "{$activeSemester->nama} · ".($activeSemester->tahunAjaran?->nama ?? '-');
            throw ValidationException::withMessages([
                'semester_id' => "{$context} hanya diizinkan pada periode semester aktif ({$label}).",
            ]);
        }

        return $activeSemester;
    }

    /**
     * Ambil daftar kelas sesuai cakupan otorisasi pengguna pada tahun ajaran semester terkait.
     *
     * @return Collection<int, Kelas>
     */
    public function resolveAccessibleKelas(User $user, ?Semester $semester, string $scope = 'wali'): Collection
    {
        if (! $semester) {
            return collect();
        }

        $query = Kelas::query()
            ->with('waliKelas:id,nama_lengkap,niy')
            ->withCount(['kelasSantris' => fn ($q) => $q->where('status', 'aktif')->whereHas('santri')])
            ->where('tahun_ajaran_id', $semester->tahun_ajaran_id)
            ->orderBy('tingkat_kelas')
            ->orderBy('jenis_kelamin')
            ->orderBy('nama_kelas');

        if (! $user->hasAnyRole(['super_admin', 'mudir']) && ! ($scope === 'cetak' && $user->hasPermission('rapor.publish'))) {
            $isPembinaEkskul = $scope === 'minat'
                && Ekstrakurikuler::query()->where('pembina_id', $user->id)->where('is_active', true)->exists();

            if (! $isPembinaEkskul) {
                $query->where(function ($q) use ($user, $semester, $scope): void {
                    $q->where('wali_kelas_id', $user->id);

                    if (in_array($scope, ['nilai', 'minat'], true)) {
                        $q->orWhereHas('kelasMataPelajarans', function ($km) use ($user, $semester): void {
                            $km->where('semester_id', $semester->id)
                                ->where('guru_pengampu_id', $user->id);
                        });
                    }
                });
            }
        }

        return $query->get();
    }

    public function canEditWaliModule(User $user, Kelas $kelas): bool
    {
        return $user->isSuperAdmin() || (int) $kelas->wali_kelas_id === (int) $user->id;
    }

    public function canEditKelasMapel(User $user, KelasMataPelajaran $kelasMapel): bool
    {
        return $user->isSuperAdmin() || (int) $kelasMapel->guru_pengampu_id === (int) $user->id;
    }

    public function authorizeWaliOrAdmin(User $user, Kelas $kelas): void
    {
        if (! $this->canEditWaliModule($user, $kelas)) {
            abort(403, "Anda bukan wali kelas {$kelas->nama_kelas}.");
        }
    }

    public function authorizeMapelEditor(User $user, KelasMataPelajaran $kelasMapel): void
    {
        if (! $this->canEditKelasMapel($user, $kelasMapel)) {
            abort(403, 'Anda bukan guru pengampu mata pelajaran ini.');
        }
    }

    /**
     * Pastikan setiap santri aktif dalam kelas memiliki record Raport pada semester terkait,
     * serta pertahankan santri historis yang sudah memiliki record Raport pada (semester_id, kelas_id).
     *
     * @return Collection<int, array{kelas_santri: ?KelasSantri, santri: Santri, raport: Raport}>
     */
    public function ensureKelasRosterWithRaports(Kelas $kelas, Semester $semester, ?int $actingUserId = null): Collection
    {
        $activeRoster = KelasSantri::query()
            ->with(['santri.orangTua'])
            ->where('kelas_id', $kelas->id)
            ->where('status', 'aktif')
            ->whereHas('santri')
            ->get()
            ->sortBy(fn (KelasSantri $ks) => [
                $ks->no_urut ?? 9999,
                mb_strtolower((string) $ks->santri?->nama_lengkap),
            ])
            ->values();

        $activeSantriIds = $activeRoster->pluck('santri_id')->all();

        $historicalRaports = Raport::query()
            ->with('santri.orangTua')
            ->where('semester_id', $semester->id)
            ->where('kelas_id', $kelas->id)
            ->when($activeSantriIds !== [], fn ($q) => $q->whereNotIn('santri_id', $activeSantriIds))
            ->whereHas('santri')
            ->get();

        if ($activeRoster->isEmpty() && $historicalRaports->isEmpty()) {
            return collect();
        }

        $existingRaports = Raport::query()
            ->where('semester_id', $semester->id)
            ->whereIn('santri_id', $activeSantriIds === [] ? [0] : $activeSantriIds)
            ->get()
            ->keyBy('santri_id');

        if ($activeRoster->isNotEmpty()) {
            DB::transaction(function () use ($activeRoster, $existingRaports, $kelas, $semester, $actingUserId): void {
                foreach ($activeRoster as $ks) {
                    $existing = $existingRaports->get($ks->santri_id);
                    if (! $existing) {
                        $created = Raport::query()->create([
                            'semester_id' => $semester->id,
                            'kelas_id' => $kelas->id,
                            'santri_id' => $ks->santri_id,
                            'status' => 'draft',
                            'wali_kelas_nama_snapshot' => $kelas->waliKelas?->nama_lengkap,
                            'updated_by' => $actingUserId,
                        ]);
                        $existingRaports->put($ks->santri_id, $created);
                    } elseif ($existing->kelas_id !== $kelas->id && $existing->status === 'draft') {
                        $existing->update([
                            'kelas_id' => $kelas->id,
                            'wali_kelas_nama_snapshot' => $kelas->waliKelas?->nama_lengkap,
                        ]);
                    }
                }
            });
        }

        $entries = $activeRoster->map(fn (KelasSantri $ks) => [
            'kelas_santri' => $ks,
            'santri' => $ks->santri,
            'raport' => $existingRaports->get($ks->santri_id),
            'sort_urutan' => $ks->no_urut ?? 9999,
        ]);

        if ($historicalRaports->isNotEmpty()) {
            $historicalKsBySantri = KelasSantri::query()
                ->where('kelas_id', $kelas->id)
                ->whereIn('santri_id', $historicalRaports->pluck('santri_id')->all())
                ->get()
                ->keyBy('santri_id');

            foreach ($historicalRaports as $histRaport) {
                $histKs = $historicalKsBySantri->get($histRaport->santri_id);
                $entries->push([
                    'kelas_santri' => $histKs,
                    'santri' => $histRaport->santri,
                    'raport' => $histRaport,
                    'sort_urutan' => $histKs?->no_urut ?? 9999,
                ]);
            }
        }

        return $entries
            ->sortBy(fn (array $entry) => [
                $entry['sort_urutan'],
                mb_strtolower((string) $entry['santri']?->nama_lengkap),
            ])
            ->values()
            ->map(fn (array $entry) => [
                'kelas_santri' => $entry['kelas_santri'],
                'santri' => $entry['santri'],
                'raport' => $entry['raport'],
            ]);
    }

    /**
     * Hitung metrik kesiapan cetak & kelengkapan entry per kelas dan semester.
     *
     * @return array<string, mixed>
     */
    public function buildKelasReadiness(Kelas $kelas, Semester $semester): array
    {
        $roster = $this->ensureKelasRosterWithRaports($kelas, $semester);
        $totalSantri = $roster->count();
        $raportIds = $roster->pluck('raport.id')->filter()->values()->all();

        $kelasMapels = KelasMataPelajaran::query()
            ->with(['mataPelajaran:id,kode,nama,kategori', 'guruPengampu:id,nama_lengkap'])
            ->where('kelas_id', $kelas->id)
            ->where('semester_id', $semester->id)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $nilaisByKm = $raportIds !== []
            ? RaportNilai::query()
                ->whereIn('raport_id', $raportIds)
                ->get()
                ->groupBy('kelas_mata_pelajaran_id')
            : collect();

        $mapelMetrics = $kelasMapels->map(function (KelasMataPelajaran $km) use ($nilaisByKm, $totalSantri) {
            $rows = $nilaisByKm->get($km->id, collect());
            $ptsFilled = $rows->whereNotNull('nilai_pts')->count();
            $uhFilled = $rows->filter(fn (RaportNilai $n) => $n->uh_1 !== null || $n->uh_2 !== null || $n->uh_3 !== null || $n->uh_4 !== null)->count();
            $pasFilled = $rows->whereNotNull('nilai_pas')->count();
            $minatFilled = $rows->whereNotNull('predikat_minat')->count();
            $naFilled = $rows->whereNotNull('nilai_akademik')->count();
            $remedialPending = $rows->filter(function (RaportNilai $n) use ($km): bool {
                return $n->nilai_murni !== null
                    && (float) $n->nilai_murni < (float) $km->kkm
                    && $n->nilai_remedial === null;
            })->count();

            return [
                'id' => $km->id,
                'kode' => $km->mataPelajaran?->kode,
                'nama' => $km->mataPelajaran?->nama ?? '-',
                'kategori' => $km->mataPelajaran?->kategori ?? 'pokok',
                'pengampu' => $km->guruPengampu?->nama_lengkap ?? 'Belum ditetapkan',
                'kkm' => (float) $km->kkm,
                'status_input' => $km->status_input,
                'pts_filled' => $ptsFilled,
                'uh_filled' => $uhFilled,
                'pas_filled' => $pasFilled,
                'minat_filled' => $minatFilled,
                'na_filled' => $naFilled,
                'remedial_pending' => $remedialPending,
                'total_santri' => $totalSantri,
            ];
        })->values();

        $totalAspek = AspekSikapPerilaku::query()->where('is_active', true)->count();
        $spCounts = $raportIds !== []
            ? RaportSikapPerilaku::query()
                ->whereIn('raport_id', $raportIds)
                ->whereNotNull('predikat')
                ->selectRaw('raport_id, COUNT(*) as total')
                ->groupBy('raport_id')
                ->pluck('total', 'raport_id')
            : collect();

        $sikapCompleteCount = 0;
        $catatanFilledCount = 0;
        foreach ($roster as $entry) {
            /** @var Raport $r */
            $r = $entry['raport'];
            if ($totalAspek > 0 && ((int) ($spCounts->get($r->id) ?? 0)) >= $totalAspek) {
                $sikapCompleteCount++;
            }
            if (trim((string) ($r->catatan_asatidz ?? '')) !== '') {
                $catatanFilledCount++;
            }
        }

        $ekskulCount = $raportIds !== []
            ? RaportEkstrakurikuler::query()->whereIn('raport_id', $raportIds)->distinct('raport_id')->count('raport_id')
            : 0;

        $totalSlots = max(1, ($mapelMetrics->count() * $totalSantri) + ($totalSantri * 2));
        $filledSlots = $mapelMetrics->sum('na_filled') + $sikapCompleteCount + $catatanFilledCount;
        $readinessPercent = $totalSantri === 0
            ? 0
            : (int) min(100, round(($filledSlots / $totalSlots) * 100));

        return [
            'total_santri' => $totalSantri,
            'mapel_metrics' => $mapelMetrics,
            'non_akademik' => [
                'total_aspek_sp' => $totalAspek,
                'sikap_complete' => $sikapCompleteCount,
                'catatan_filled' => $catatanFilledCount,
                'ekskul_filled' => $ekskulCount,
            ],
            'readiness_percent' => $readinessPercent,
        ];
    }

    /**
     * Format data periode standar untuk props Inertia halaman Rapor.
     *
     * @param  Collection<int, Semester>  $semesters
     * @return array<string, mixed>
     */
    public function serializePeriodProps(Collection $semesters, ?Semester $selectedSemester, ?Semester $activeSemester): array
    {
        return [
            'semesters' => $semesters->map(fn (Semester $s) => [
                'id' => $s->id,
                'nama' => $s->nama,
                'tahun_ajaran_id' => $s->tahun_ajaran_id,
                'tahun_ajaran' => $s->tahunAjaran?->nama ?? '-',
                'is_active' => $s->is_active,
                'is_locked' => $s->is_locked,
            ])->values(),
            'selectedSemester' => $selectedSemester ? [
                'id' => $selectedSemester->id,
                'nama' => $selectedSemester->nama,
                'tahun_ajaran_id' => $selectedSemester->tahun_ajaran_id,
                'tahun_ajaran' => $selectedSemester->tahunAjaran?->nama ?? '-',
                'is_active' => $selectedSemester->is_active,
                'is_locked' => $selectedSemester->is_locked,
                'titimangsa_raport' => $selectedSemester->titimangsa_raport?->format('Y-m-d'),
                'kota_titimangsa' => $selectedSemester->kota_titimangsa,
            ] : null,
            'periodeAktif' => $activeSemester ? [
                'tahun_ajaran' => $activeSemester->tahunAjaran?->nama ?? '-',
                'semester' => $activeSemester->nama,
            ] : null,
        ];
    }

    /**
     * Susun dokumen lengkap e-rapor santri (dipakai bersama oleh Cetak PDF dan API Portal Wali).
     *
     * @param  Collection<int, AspekSikapPerilaku>  $aspeks
     * @return array<string, mixed>
     */
    public function buildPrintableDocument(Raport $raport, ?PengaturanLembaga $lembaga, Collection $aspeks): array
    {
        $raport->load([
            'semester.tahunAjaran',
            'kelas.waliKelas',
            'santri',
            'raportNilais.kelasMataPelajaran.mataPelajaran',
            'raportEkstrakurikulers.ekstrakurikuler',
            'raportSikapPerilakus',
            'raportPrestasis',
        ]);

        $semester = $raport->semester;
        $kelas = $raport->kelas;
        $santri = $raport->santri;

        $kelasMapels = KelasMataPelajaran::query()
            ->with('mataPelajaran')
            ->where('kelas_id', $raport->kelas_id)
            ->where('semester_id', $raport->semester_id)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        // Hitung rata-rata kelas per mata pelajaran untuk kolom "Rata-Rata"
        $classAverages = RaportNilai::query()
            ->whereIn('kelas_mata_pelajaran_id', $kelasMapels->pluck('id'))
            ->whereNotNull('nilai_akademik')
            ->whereHas('raport', fn ($q) => $q->where('kelas_id', $raport->kelas_id)->where('semester_id', $raport->semester_id))
            ->selectRaw('kelas_mata_pelajaran_id, AVG(nilai_akademik) as rata_kelas')
            ->groupBy('kelas_mata_pelajaran_id')
            ->pluck('rata_kelas', 'kelas_mata_pelajaran_id');

        $nilaiByKmId = $raport->raportNilais->keyBy('kelas_mata_pelajaran_id');

        $mapelRows = $kelasMapels->map(function (KelasMataPelajaran $km) use ($nilaiByKmId, $classAverages) {
            /** @var ?RaportNilai $n */
            $n = $nilaiByKmId->get($km->id);
            $kkm = (float) ($n?->kkm_snapshot ?? $km->kkm);
            $na = $n?->nilai_akademik !== null ? (float) $n->nilai_akademik : null;
            $tuntas = $na !== null ? ($na >= $kkm) : null;
            $avgRaw = $classAverages->get($km->id);

            return [
                'nama' => $km->mataPelajaran?->nama ?? '-',
                'kategori' => $km->mataPelajaran?->kategori ?? 'pokok',
                'kkm' => $kkm,
                'rata_rata_kelas' => $avgRaw !== null ? round((float) $avgRaw) : null,
                'nilai_akademik' => $na,
                'is_remedial' => (bool) ($n?->is_remedial ?? false),
                'predikat_minat' => $n?->predikat_minat ?? '-',
                'status_tuntas' => $tuntas === null ? '-' : ($tuntas ? 'TUNTAS' : 'TIDAK TUNTAS'),
                'is_tuntas' => $tuntas,
            ];
        })->values();

        $spMap = $raport->raportSikapPerilakus->pluck('predikat', 'aspek_sikap_perilaku_id');
        $sikapRows = $aspeks->where('kategori', 'sikap')->values()->map(fn (AspekSikapPerilaku $a) => [
            'nama' => $a->nama,
            'predikat' => $spMap->get($a->id) ?? '-',
        ]);
        $perilakuRows = $aspeks->where('kategori', 'perilaku')->values()->map(fn (AspekSikapPerilaku $a) => [
            'nama' => $a->nama,
            'predikat' => $spMap->get($a->id) ?? '-',
        ]);

        $totalSiswa = Raport::query()
            ->where('kelas_id', $raport->kelas_id)
            ->where('semester_id', $raport->semester_id)
            ->count();

        return [
            'id' => $raport->id,
            'lembaga' => [
                'nama_mahad' => $lembaga?->nama_mahad ?? 'Mafatih Purwakarta',
                'kota' => $lembaga?->kota ?? 'Purwakarta',
                'alamat' => $lembaga?->alamat ?? '',
                'mudir_nama' => $semester?->mudir_nama_snapshot ?: ($lembaga?->mudirAktif?->nama_lengkap ?? '-'),
            ],
            'periode' => [
                'semester_id' => $semester?->id,
                'tahun_ajaran' => $semester?->tahunAjaran?->nama ?? '-',
                'semester' => $semester?->nama ?? '-',
                'kode_angka' => $semester?->kode_angka ?? 1,
                'kota_titimangsa' => $semester?->kota_titimangsa ?? ($lembaga?->kota ?? 'Purwakarta'),
                'titimangsa' => $semester?->titimangsa_raport?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y'),
            ],
            'santri' => [
                'nis' => $santri?->nis ?? '-',
                'nisn' => $santri?->nisn ?? '-',
                'nama_lengkap' => $santri?->nama_lengkap ?? '-',
                'kelas' => $kelas?->nama_kelas ?? '-',
                'jenjang' => strtoupper((string) ($kelas?->jenjang ?? '-')),
                'wali_kelas' => $raport->wali_kelas_nama_snapshot ?: ($kelas?->waliKelas?->nama_lengkap ?? '-'),
            ],
            'sikaps' => $sikapRows,
            'perilakus' => $perilakuRows,
            'mapel_pokok' => $mapelRows->where('kategori', 'pokok')->values(),
            'mapel_tambahan' => $mapelRows->where('kategori', 'tambahan')->values(),
            'ekskuls' => $raport->raportEkstrakurikulers->map(fn ($e) => [
                'nama' => $e->ekstrakurikuler?->nama ?? '-',
                'minat' => $e->nilai_minat ?? '-',
                'kesungguhan' => $e->nilai_kesungguhan ?? '-',
                'inovasi' => $e->nilai_inovasi ?? '-',
            ])->values(),
            'prestasis' => $raport->raportPrestasis->map(fn ($p) => [
                'jenis_kegiatan' => $p->jenis_kegiatan,
                'keterangan_nilai' => $p->keterangan_nilai,
            ])->values(),
            'absensi' => [
                'sakit' => (int) $raport->sakit,
                'izin' => (int) $raport->izin,
                'tanpa_keterangan' => (int) $raport->tanpa_keterangan,
            ],
            'rekap' => [
                'jumlah_nilai' => $raport->jumlah_nilai !== null ? number_format((float) $raport->jumlah_nilai, 2) : '-',
                'rata_rata_nilai' => $raport->rata_rata_nilai !== null ? number_format((float) $raport->rata_rata_nilai, 2) : '-',
                'peringkat' => $raport->peringkat ?? '-',
                'total_siswa' => $totalSiswa,
                'finalized_at' => $raport->finalized_at?->toIso8601String(),
            ],
            'catatan_asatidz' => $raport->catatan_asatidz ?? '-',
            'tanggapan_orang_tua' => $raport->tanggapan_orang_tua ?? '',
            'status' => $raport->status,
        ];
    }

    /**
     * Susun payload sampul raport santri.
     *
     * @return array<string, mixed>
     */
    public function buildCoverPayload(Santri $santri, ?Kelas $kelas, ?PengaturanLembaga $lembaga): array
    {
        $jenjangRaw = $kelas?->jenjang ?? $santri->jenjang_aktif ?? 'ulya';
        $tingkatLabel = $jenjangRaw === 'wustha' ? 'TINGKAT WUSTHA' : "TINGKAT ULYA'";

        return [
            'id' => $santri->id,
            'nama_mahad' => $lembaga?->nama_mahad ?? 'PESANTREN MAFATIH',
            'tingkat_label' => $tingkatLabel,
            'nama_lengkap' => $santri->nama_lengkap,
            'no_induk' => $santri->nisn ?: $santri->nis,
            'nis' => $santri->nis,
        ];
    }
}
