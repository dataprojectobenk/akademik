<?php

namespace App\Services\Tahfidz;

use App\Enums\Tahfidz\StatusAbsensiHalaqah;
use App\Enums\Tahfidz\StatusRaportTahfidz;
use App\Enums\Tahfidz\StatusSertifikatTahfidz;
use App\Models\PengaturanLembaga;
use App\Models\Santri;
use App\Models\Semester;
use App\Models\TahfidzAbsensiKetidakhadiran;
use App\Models\TahfidzAbsensiSesi;
use App\Models\TahfidzHalaqah;
use App\Models\TahfidzHalaqahSantri;
use App\Models\TahfidzMustawa;
use App\Models\TahfidzPengaturan;
use App\Models\TahfidzProfil;
use App\Models\TahfidzRaport;
use App\Models\TahfidzRaportJuz;
use App\Models\TahfidzSertifikat;
use App\Models\TahfidzSertifikatJuz;
use App\Models\TahfidzSetoran;
use App\Models\User;
use Database\Seeders\TahfidzMustawaSeeder;
use Database\Seeders\TahfidzPengaturanSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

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
     * Kunci periode operasional Tahfidz ke semester aktif tunggal.
     *
     * @return array{
     *     semesters: Collection<int, Semester>,
     *     selectedSemester: ?Semester,
     *     activeSemester: ?Semester
     * }
     */
    public function resolvePeriod(Request $request): array
    {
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
        ];
    }

    /**
     * Pastikan mutasi/akses operasional Tahfidz hanya berlangsung pada semester aktif tunggal.
     */
    public function resolveActiveSemesterOrFail(int|string|null $requestedSemesterId = null, string $context = 'Operasi Tahfidz'): Semester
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
     * Ambil daftar halaqah yang dapat diakses pengguna pada tahun ajaran semester terkait.
     *
     * @return Collection<int, TahfidzHalaqah>
     */
    public function resolveAccessibleHalaqahs(
        User $user,
        ?Semester $semester,
        bool $includeInactiveWithRaports = false,
    ): Collection {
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
            ->orderByDesc('is_active')
            ->orderBy('jenis_kelamin')
            ->orderBy('mustawa_id')
            ->orderBy('nama_halaqah');

        if ($includeInactiveWithRaports) {
            $query->where(function ($q) use ($semester): void {
                $q->where('is_active', true)
                    ->orWhereHas('raports', fn ($rq) => $rq->where('semester_id', $semester->id));
            });
        } else {
            $query->where('is_active', true);
        }

        if (! $user->hasAnyRole(['super_admin', 'mudir', 'pj_tahfidz'])) {
            $query->where('muhaffizh_id', $user->id);
        }

        return $query->get();
    }

    public function canEditHalaqah(User $user, TahfidzHalaqah $halaqah): bool
    {
        return $user->hasAnyRole(['super_admin', 'pj_tahfidz'])
            || (int) $halaqah->muhaffizh_id === (int) $user->id;
    }

    public function authorizeHalaqahEditor(User $user, TahfidzHalaqah $halaqah): void
    {
        if (! $this->canEditHalaqah($user, $halaqah)) {
            abort(403, "Anda bukan pembimbing halaqah {$halaqah->nama_halaqah}.");
        }
    }

    /**
     * Pastikan halaqah masih aktif dan berada pada tahun ajaran yang sama dengan semester target.
     */
    public function validateHalaqahSemesterMatch(TahfidzHalaqah $halaqah, Semester $semester): void
    {
        if (! $halaqah->is_active) {
            throw ValidationException::withMessages([
                'halaqah_id' => "Halaqah {$halaqah->nama_halaqah} sudah tidak aktif.",
            ]);
        }

        if ((int) $halaqah->tahun_ajaran_id !== (int) $semester->tahun_ajaran_id) {
            throw ValidationException::withMessages([
                'halaqah_id' => "Halaqah {$halaqah->nama_halaqah} tidak berada pada tahun ajaran yang sesuai dengan semester terpilih.",
            ]);
        }
    }

    public function isRaportLocked(?TahfidzRaport $raport): bool
    {
        if (! $raport) {
            return false;
        }

        $status = $raport->status instanceof StatusRaportTahfidz
            ? $raport->status->value
            : (string) $raport->status;

        return in_array($status, [
            StatusRaportTahfidz::Final->value,
            StatusRaportTahfidz::Published->value,
        ], true);
    }

    public function ensureRaportEditable(int $semesterId, int $santriId, string $contextLabel = 'data setoran'): void
    {
        $raport = TahfidzRaport::query()
            ->where('semester_id', $semesterId)
            ->where('santri_id', $santriId)
            ->first();

        if ($this->isRaportLocked($raport)) {
            $status = $raport->status instanceof StatusRaportTahfidz
                ? $raport->status->value
                : (string) $raport->status;

            throw ValidationException::withMessages([
                'santri_id' => "Raport tahfidz santri sudah berstatus {$status}, sehingga {$contextLabel} tidak dapat diubah.",
            ]);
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
        $halaqah->loadMissing('mustawa');
        $pengaturan = $this->resolvePengaturan();
        $calculator = app(TahfidzNilaiCalculator::class);

        return $members->map(function (TahfidzHalaqahSantri $hs) use (
            $existingRaports,
            $semester,
            $halaqah,
            $muhaffizhNama,
            $actorId,
            $pengaturan,
            $calculator
        ) {
            $santri = $hs->santri;
            $raport = $existingRaports->get($santri->id);

            if (! $raport) {
                $profil = $santri->tahfidzProfil;
                $raport = TahfidzRaport::query()->firstOrCreate(
                    [
                        'semester_id' => $semester->id,
                        'santri_id' => $santri->id,
                    ],
                    [
                        'mustawa_id' => $halaqah->mustawa_id,
                        'halaqah_id' => $halaqah->id,
                        'muhaffizh_id' => $halaqah->muhaffizh_id,
                        'muhaffizh_nama_snapshot' => $muhaffizhNama,
                        'total_juz_awal' => $profil?->total_hafalan_juz,
                        'total_juz_akhir' => $profil?->total_hafalan_juz,
                        'rincian_hafalan_snapshot' => $profil?->rincian_hafalan,
                        'status' => 'draft',
                        'updated_by' => $actorId,
                    ]
                );
            } elseif (! $this->isRaportLocked($raport)) {
                $updates = [];
                $mustawaChanged = (int) $raport->mustawa_id !== (int) $halaqah->mustawa_id;
                $prevIsTahsin = $raport->mustawa?->isTahsin();
                $nextIsTahsin = $halaqah->mustawa?->isTahsin();
                $modeSwitched = $mustawaChanged && $prevIsTahsin !== null && $nextIsTahsin !== null && $prevIsTahsin !== $nextIsTahsin;

                if ($mustawaChanged) {
                    $updates['mustawa_id'] = $halaqah->mustawa_id;
                }
                if ((int) $raport->halaqah_id !== (int) $halaqah->id) {
                    $updates['halaqah_id'] = $halaqah->id;
                }
                if ((int) ($raport->muhaffizh_id ?? 0) !== (int) ($halaqah->muhaffizh_id ?? 0)) {
                    $updates['muhaffizh_id'] = $halaqah->muhaffizh_id;
                    $updates['muhaffizh_nama_snapshot'] = $muhaffizhNama;
                } elseif (empty($raport->muhaffizh_nama_snapshot) && $muhaffizhNama) {
                    $updates['muhaffizh_nama_snapshot'] = $muhaffizhNama;
                }

                if ($modeSwitched) {
                    $updates['rekomendasi_kenaikan_mustawa'] = null;
                }

                if ($updates !== []) {
                    $updates['updated_by'] = $actorId ?? $raport->updated_by;
                    $raport->update($updates);
                }

                if ($mustawaChanged) {
                    $raport = $calculator->recalculateRaport($raport->fresh(), $pengaturan, $actorId);
                }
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
        } else {
            $profil = TahfidzProfil::query()->where('santri_id', $santriId)->first();
            if ($profil && $profil->halaman_saat_ini !== null) {
                $profil->update([
                    'halaman_saat_ini' => null,
                    'updated_by' => $actorId ?? $profil->updated_by,
                ]);
            }
        }
    }

    /**
     * Susun payload dokumen resmi Raport Tahfidz / Tahsin (dipakai oleh Cetak A4 dan API Portal Wali).
     *
     * @return array<string, mixed>
     */
    public function buildPrintableRaportDocument(
        TahfidzRaport $raport,
        ?TahfidzPengaturan $pengaturan = null,
        ?PengaturanLembaga $lembaga = null,
    ): array {
        $pengaturan ??= $this->resolvePengaturan();
        $pengaturan->loadMissing('koordinatorTahfidz:id,nama_lengkap,niy');
        $lembaga ??= PengaturanLembaga::query()->with('mudirAktif:id,nama_lengkap,niy')->first();

        $raport->loadMissing([
            'semester.tahunAjaran',
            'santri' => fn ($q) => $q->with([
                'tahfidzProfil',
                'kelasSantris' => fn ($kq) => $kq->where('status', 'aktif')->with('kelas:id,nama_kelas,tingkat_kelas'),
            ]),
            'mustawa',
            'halaqah.muhaffizh:id,nama_lengkap,niy',
            'muhaffizh:id,nama_lengkap,niy',
            'tahsin',
            'juzs.penguji:id,nama_lengkap,niy',
            'kehadirans',
        ]);

        $calculator = app(TahfidzNilaiCalculator::class);
        $semester = $raport->semester;
        $santri = $raport->santri;
        $mustawa = $raport->mustawa;
        $profil = $santri?->tahfidzProfil;
        $mode = $mustawa?->isTahsin() ? 'tahsin' : 'tahfizh';
        $kkm = $calculator->resolveKkm($mustawa, $pengaturan);

        $activeKelas = $santri?->kelasSantris->first()?->kelas;
        $kelasLabel = $activeKelas?->nama_kelas
            ?? ($santri?->jenjang_aktif === 'pengabdian' ? 'Pengabdian (13)' : '-');
        $tingkatKelas = $activeKelas?->tingkat_kelas
            ?? $santri?->tingkat_kelas_aktif;

        $muhaffizhNama = $raport->muhaffizh_nama_snapshot
            ?: $raport->muhaffizh?->nama_lengkap
            ?: $raport->halaqah?->muhaffizh?->nama_lengkap
            ?: '-';

        $mudirNama = $semester?->mudir_nama_snapshot
            ?: ($lembaga?->mudirAktif?->nama_lengkap ?? '-');

        $koordinatorNama = $pengaturan->koordinatorTahfidz?->nama_lengkap;
        if (! $koordinatorNama) {
            $koordinatorNama = User::query()
                ->where('is_active', true)
                ->where(function ($q): void {
                    $q->where('role', 'pj_tahfidz')
                        ->orWhereHas('assignedRoles', fn ($rq) => $rq->where('kode', 'pj_tahfidz'));
                })
                ->value('nama_lengkap') ?? '-';
        }

        $bulanHeaders = $semester ? $this->resolveKehadiranMonths($semester, $pengaturan) : [];
        $kehadiranByKey = $raport->kehadirans->keyBy(fn ($k) => "{$k->tahun}-{$k->bulan}");

        $kehadiranBulanan = array_map(function (array $bh) use ($kehadiranByKey) {
            $key = "{$bh['tahun']}-{$bh['bulan']}";
            $item = $kehadiranByKey->get($key);

            return [
                'bulan' => $bh['bulan'],
                'tahun' => $bh['tahun'],
                'label' => $bh['label'],
                'short_label' => $bh['short_label'],
                'predikat' => $item?->predikat?->value,
                'total_sesi' => $item?->total_sesi,
                'jumlah_hadir' => $item?->jumlah_hadir,
                'jumlah_sakit' => $item?->jumlah_sakit,
                'jumlah_izin' => $item?->jumlah_izin,
                'jumlah_alpa' => $item?->jumlah_alpa,
                'jumlah_terlambat' => $item?->jumlah_terlambat,
            ];
        }, $bulanHeaders);

        $kehadiranRingkasan = $this->resolveKehadiranRingkasan($raport, $pengaturan);

        $eligibleSemesterIds = null;
        if ($semester) {
            $semester->loadMissing('tahunAjaran');
            $targetTahunMulai = (int) ($semester->tahunAjaran?->tahun_mulai ?? 0);
            $targetKode = (int) $semester->kode_angka;
            if ($targetTahunMulai > 0) {
                $eligibleSemesterIds = Semester::query()
                    ->with('tahunAjaran:id,tahun_mulai')
                    ->get(['id', 'tahun_ajaran_id', 'kode_angka'])
                    ->filter(function (Semester $s) use ($targetTahunMulai, $targetKode): bool {
                        $tm = (int) ($s->tahunAjaran?->tahun_mulai ?? 0);

                        return $tm < $targetTahunMulai || ($tm === $targetTahunMulai && (int) $s->kode_angka <= $targetKode);
                    })
                    ->pluck('id')
                    ->all();
            }
        }

        $sertifikats = $santri
            ? TahfidzSertifikat::query()
                ->where('santri_id', $santri->id)
                ->where('status', StatusSertifikatTahfidz::Terbit->value)
                ->when($eligibleSemesterIds !== null, function ($q) use ($eligibleSemesterIds, $semester): void {
                    $q->where(function ($sub) use ($eligibleSemesterIds, $semester): void {
                        $sub->whereIn('semester_id', $eligibleSemesterIds === [] ? [0] : $eligibleSemesterIds);
                        if ($semester?->titimangsa_raport) {
                            $sub->orWhere(function ($oq) use ($semester): void {
                                $oq->whereNull('semester_id')
                                    ->whereDate('tanggal_sertifikat', '<=', $semester->titimangsa_raport);
                            });
                        }
                    });
                })
                ->orderByDesc('tanggal_sertifikat')
                ->orderByDesc('id')
                ->get()
                ->map(fn (TahfidzSertifikat $s) => [
                    'id' => $s->id,
                    'jenis_ujian' => $s->jenis_ujian?->value ?? 'PTM',
                    'paket_juz' => $s->paket_juz,
                    'nilai_akhir' => $s->nilai_akhir !== null ? (float) $s->nilai_akhir : null,
                    'no_sertifikat' => $s->no_sertifikat,
                    'no_bulan_keluar' => $s->no_bulan_keluar,
                    'tanggal_sertifikat' => $s->tanggal_sertifikat?->translatedFormat('d F Y'),
                ])
                ->values()
                ->all()
            : [];

        $nilaiAkhir = $raport->nilai_akhir !== null ? (float) $raport->nilai_akhir : null;
        $statusVal = $raport->status instanceof StatusRaportTahfidz ? $raport->status->value : (string) $raport->status;
        $rincianHafalan = ($raport->rincian_hafalan_snapshot !== null && $raport->rincian_hafalan_snapshot !== '')
            ? $raport->rincian_hafalan_snapshot
            : ($statusVal === StatusRaportTahfidz::Draft->value ? ($profil?->rincian_hafalan ?? '-') : '-');

        return [
            'id' => $raport->id,
            'mode' => $mode,
            'judul_dokumen' => $mode === 'tahsin'
                ? $pengaturan->judul_raport_tahsin
                : $pengaturan->judul_raport_tahfidz,
            'status' => $statusVal,
            'finalized_at' => $raport->finalized_at?->toIso8601String(),
            'lembaga' => [
                'nama_mahad' => $lembaga?->nama_mahad ?? 'Pesantren Mafatih',
                'kota' => $lembaga?->kota ?? 'Purwakarta',
                'mudir_nama' => $mudirNama,
                'koordinator_nama' => $koordinatorNama,
            ],
            'periode' => [
                'semester_id' => $semester?->id,
                'tahun_ajaran' => $semester?->tahunAjaran?->nama ?? '-',
                'semester' => $semester?->nama ?? '-',
                'kode_angka' => $semester?->kode_angka,
                'kota_titimangsa' => $semester?->kota_titimangsa ?? ($lembaga?->kota ?? 'Purwakarta'),
                'titimangsa' => $semester?->titimangsa_raport?->translatedFormat('d F Y')
                    ?? $raport->finalized_at?->translatedFormat('d F Y')
                    ?? now()->translatedFormat('d F Y'),
            ],
            'santri' => [
                'nis' => $santri?->nis ?? '-',
                'nisn' => $santri?->nisn ?? '-',
                'nama_lengkap' => $santri?->nama_lengkap ?? '-',
                'jenis_kelamin' => $santri?->jenis_kelamin === 'P' ? 'Banat' : 'Banin',
                'kelas' => $kelasLabel,
                'tingkat_kelas' => $tingkatKelas !== null ? (string) $tingkatKelas : null,
                'mustawa_kode' => $mustawa?->kode ?? '-',
                'mustawa_romawi' => $mustawa?->angka_romawi ?? '-',
                'mustawa_nama' => $mustawa?->nama ?? '-',
                'halaqah_nama' => $raport->halaqah?->nama_halaqah ?? '-',
                'muhaffizh_nama' => $muhaffizhNama,
            ],
            'kkm' => $kkm,
            'rekap_hafalan' => [
                'total_juz_awal' => $raport->total_juz_awal !== null ? (float) $raport->total_juz_awal : ($profil?->total_hafalan_juz !== null ? (float) $profil->total_hafalan_juz : 0.0),
                'total_juz_akhir' => $raport->total_juz_akhir !== null ? (float) $raport->total_juz_akhir : ($profil?->total_hafalan_juz !== null ? (float) $profil->total_hafalan_juz : 0.0),
                'rincian_hafalan' => $rincianHafalan,
                'juz_saat_ini' => $profil?->juz_saat_ini,
                'halaman_saat_ini' => $profil?->halaman_saat_ini,
                'is_khatam' => (bool) ($profil?->is_khatam ?? false),
            ],
            'rekap_setoran' => [
                'total_ziyadah' => (int) $raport->total_halaman_ziyadah,
                'total_dauriyyah' => (int) $raport->total_halaman_dauriyyah,
                'total_itqoniyyah' => (int) $raport->total_halaman_itqoniyyah,
                'frekuensi_setoran' => (int) $raport->frekuensi_setoran,
            ],
            'tahsin' => $mode === 'tahsin' ? [
                'nilai_bacaan_halaman_acak' => $raport->tahsin?->nilai_bacaan_halaman_acak !== null ? (float) $raport->tahsin->nilai_bacaan_halaman_acak : null,
                'nilai_halaman_talaqqi' => $raport->tahsin?->nilai_halaman_talaqqi !== null ? (float) $raport->tahsin->nilai_halaman_talaqqi : null,
                'nilai_lainnya' => $raport->tahsin?->nilai_lainnya !== null ? (float) $raport->tahsin->nilai_lainnya : null,
                'nilai_rata_rata' => $raport->tahsin?->nilai_rata_rata !== null ? (float) $raport->tahsin->nilai_rata_rata : $nilaiAkhir,
                'catatan' => $raport->tahsin?->catatan ?? '',
            ] : null,
            'juz_ujians' => $mode === 'tahfizh'
                ? $raport->juzs->sortBy('urutan')->values()->map(fn (TahfidzRaportJuz $j) => [
                    'juz_ke' => $j->juz_ke,
                    'nilai_tasmi' => $j->nilai_tasmi !== null ? (float) $j->nilai_tasmi : null,
                    'nilai_munaqosyah' => $j->nilai_munaqosyah !== null ? (float) $j->nilai_munaqosyah : null,
                    'nilai_akhir_juz' => $j->nilai_akhir_juz !== null ? (float) $j->nilai_akhir_juz : null,
                    'penguji_nama' => $j->penguji?->nama_lengkap ?? $j->penguji_nama_snapshot ?? '-',
                    'tanggal_ujian' => $j->tanggal_ujian?->format('d/m/Y') ?? '-',
                    'is_remedial' => (bool) $j->is_remedial,
                    'catatan' => $j->catatan ?? '',
                ])->all()
                : [],
            'ringkasan_nilai' => [
                'rata_rata_tasmi' => $raport->rata_rata_tasmi !== null ? (float) $raport->rata_rata_tasmi : null,
                'rata_rata_munaqosyah' => $raport->rata_rata_munaqosyah !== null ? (float) $raport->rata_rata_munaqosyah : null,
                'nilai_akhir' => $nilaiAkhir,
                'predikat_akhir' => $raport->predikat_akhir,
                'status_tuntas' => $nilaiAkhir !== null ? ($nilaiAkhir >= $kkm ? 'Tuntas' : 'Belum Tuntas') : '-',
                'rekomendasi_kenaikan_mustawa' => $raport->rekomendasi_kenaikan_mustawa,
            ],
            'kehadiran_bulanan' => $kehadiranBulanan,
            'kehadiran_ringkasan' => $kehadiranRingkasan,
            'sertifikats' => $sertifikats,
            'catatan_muhaffizh' => $raport->catatan_muhaffizh ?? '',
            'tampilan' => [
                'tampilkan_rekap_setoran' => (bool) $pengaturan->tampilkan_rekap_setoran,
                'tampilkan_riwayat_sertifikat' => (bool) $pengaturan->tampilkan_riwayat_sertifikat,
                'tampilkan_kehadiran_halaqah' => (bool) $pengaturan->tampilkan_kehadiran_halaqah,
                'tampilkan_ttd_mudir' => (bool) $pengaturan->tampilkan_ttd_mudir,
                'tampilkan_ttd_koordinator' => (bool) $pengaturan->tampilkan_ttd_koordinator,
                'pembulatan_nilai' => $pengaturan->pembulatan_nilai,
            ],
        ];
    }

    /**
     * Hitung ringkasan kehadiran semester (persentase hadir, sakit, izin, tanpa keterangan).
     * Mengutamakan agregasi tahfidz_raport_kehadirans, dengan fallback ke sesi absensi harian bila belum disinkronkan.
     *
     * @return array{
     *     total_sesi: int,
     *     jumlah_hadir: int,
     *     jumlah_sakit: int,
     *     jumlah_izin: int,
     *     jumlah_alpa: int,
     *     jumlah_terlambat: int,
     *     persentase_hadir: ?float
     * }
     */
    private function resolveKehadiranRingkasan(TahfidzRaport $raport, TahfidzPengaturan $pengaturan): array
    {
        $terlambatDihitungHadir = (bool) $pengaturan->terlambat_dihitung_hadir;
        $totalSesi = 0;
        $totalHadir = 0;
        $totalSakit = 0;
        $totalIzin = 0;
        $totalAlpa = 0;
        $totalTerlambat = 0;

        foreach ($raport->kehadirans as $row) {
            $sesi = (int) ($row->total_sesi ?? 0);
            $sakit = (int) ($row->jumlah_sakit ?? 0);
            $izin = (int) ($row->jumlah_izin ?? 0);
            $alpa = (int) ($row->jumlah_alpa ?? 0);
            $terlambat = (int) ($row->jumlah_terlambat ?? 0);

            if ($sesi <= 0 && ($sakit + $izin + $alpa + $terlambat) === 0) {
                continue;
            }

            $hadir = $row->jumlah_hadir !== null
                ? (int) $row->jumlah_hadir
                : max(0, $sesi - ($sakit + $izin + $alpa + ($terlambatDihitungHadir ? 0 : $terlambat)));

            $totalSesi += $sesi;
            $totalHadir += $hadir;
            $totalSakit += $sakit;
            $totalIzin += $izin;
            $totalAlpa += $alpa;
            $totalTerlambat += $terlambat;
        }

        if ($totalSesi === 0 && $raport->semester_id && $raport->halaqah_id && $raport->santri_id) {
            $sesiIds = TahfidzAbsensiSesi::query()
                ->where('semester_id', $raport->semester_id)
                ->where('halaqah_id', $raport->halaqah_id)
                ->pluck('id');

            $sesiCount = $sesiIds->count();
            if ($sesiCount > 0) {
                $counts = TahfidzAbsensiKetidakhadiran::query()
                    ->whereIn('tahfidz_absensi_sesi_id', $sesiIds)
                    ->where('santri_id', $raport->santri_id)
                    ->selectRaw('status, COUNT(*) as total')
                    ->groupBy('status')
                    ->pluck('total', 'status');

                $totalSesi = $sesiCount;
                $totalSakit = (int) ($counts[StatusAbsensiHalaqah::Sakit->value] ?? 0);
                $totalIzin = (int) ($counts[StatusAbsensiHalaqah::Izin->value] ?? 0);
                $totalAlpa = (int) ($counts[StatusAbsensiHalaqah::Alpa->value] ?? 0);
                $totalTerlambat = (int) ($counts[StatusAbsensiHalaqah::Terlambat->value] ?? 0);
                $tidakHadir = $totalSakit + $totalIzin + $totalAlpa + ($terlambatDihitungHadir ? 0 : $totalTerlambat);
                $totalHadir = max(0, $totalSesi - $tidakHadir);
            }
        }

        $persentaseHadir = $totalSesi > 0
            ? round(($totalHadir / $totalSesi) * 100, 1)
            : null;

        return [
            'total_sesi' => $totalSesi,
            'jumlah_hadir' => $totalHadir,
            'jumlah_sakit' => $totalSakit,
            'jumlah_izin' => $totalIzin,
            'jumlah_alpa' => $totalAlpa,
            'jumlah_terlambat' => $totalTerlambat,
            'persentase_hadir' => $persentaseHadir,
        ];
    }

    /**
     * Susun payload dokumen resmi Sertifikat Kelulusan Juz (PTM 3 Juz / PAM 6 Juz).
     *
     * @return array<string, mixed>
     */
    public function buildPrintableSertifikatDocument(
        TahfidzSertifikat $sertifikat,
        ?TahfidzPengaturan $pengaturan = null,
        ?PengaturanLembaga $lembaga = null,
    ): array {
        $pengaturan ??= $this->resolvePengaturan();
        $pengaturan->loadMissing('koordinatorTahfidz:id,nama_lengkap,niy');
        $lembaga ??= PengaturanLembaga::query()->with('mudirAktif:id,nama_lengkap,niy')->first();

        $sertifikat->loadMissing([
            'semester.tahunAjaran',
            'santri' => fn ($q) => $q->with([
                'kelasSantris' => fn ($kq) => $kq->where('status', 'aktif')->with('kelas:id,nama_kelas'),
            ]),
            'mustawa',
            'juzs.penguji:id,nama_lengkap,niy',
        ]);

        $calculator = app(TahfidzNilaiCalculator::class);
        $semester = $sertifikat->semester;
        $santri = $sertifikat->santri;
        $mustawa = $sertifikat->mustawa;
        $kkm = $calculator->resolveKkm($mustawa, $pengaturan);
        $nilaiAkhir = $sertifikat->nilai_akhir !== null ? (float) $sertifikat->nilai_akhir : null;

        $kelasLabel = $santri?->kelasSantris->first()?->kelas?->nama_kelas
            ?? ($santri?->jenjang_aktif === 'pengabdian' ? 'Pengabdian (13)' : '-');

        return [
            'id' => $sertifikat->id,
            'jenis_ujian' => $sertifikat->jenis_ujian?->value ?? 'PTM',
            'jenis_label' => $sertifikat->jenis_ujian?->label() ?? 'Penilaian Mustawa',
            'paket_juz' => $sertifikat->paket_juz,
            'no_sertifikat' => $sertifikat->no_sertifikat ?: '-',
            'no_bulan_keluar' => $sertifikat->no_bulan_keluar ?: '-',
            'tanggal_sertifikat' => $sertifikat->tanggal_sertifikat?->translatedFormat('d F Y')
                ?? $semester?->titimangsa_raport?->translatedFormat('d F Y')
                ?? now()->translatedFormat('d F Y'),
            'status' => $sertifikat->status?->value ?? 'draft',
            'lembaga' => [
                'nama_mahad' => $lembaga?->nama_mahad ?? 'Pesantren Mafatih',
                'kota' => $lembaga?->kota ?? 'Purwakarta',
                'alamat' => $lembaga?->alamat ?? '',
                'mudir_nama' => $semester?->mudir_nama_snapshot ?: ($lembaga?->mudirAktif?->nama_lengkap ?? '-'),
                'koordinator_nama' => $pengaturan->koordinatorTahfidz?->nama_lengkap ?? '-',
            ],
            'periode' => [
                'tahun_ajaran' => $semester?->tahunAjaran?->nama ?? '-',
                'semester' => $semester?->nama ?? '-',
                'kota_titimangsa' => $semester?->kota_titimangsa ?? ($lembaga?->kota ?? 'Purwakarta'),
            ],
            'santri' => [
                'nis' => $santri?->nis ?? '-',
                'nisn' => $santri?->nisn ?? '-',
                'nama_lengkap' => $santri?->nama_lengkap ?? '-',
                'jenis_kelamin' => $santri?->jenis_kelamin === 'P' ? 'Banat' : 'Banin',
                'kelas' => $kelasLabel,
                'mustawa_nama' => $mustawa?->nama ?? '-',
                'mustawa_romawi' => $mustawa?->angka_romawi ?? '-',
            ],
            'rata_rata_tasmi' => $sertifikat->rata_rata_tasmi !== null ? (float) $sertifikat->rata_rata_tasmi : null,
            'rata_rata_munaqosyah' => $sertifikat->rata_rata_munaqosyah !== null ? (float) $sertifikat->rata_rata_munaqosyah : null,
            'nilai_akhir' => $nilaiAkhir,
            'predikat_akhir' => $calculator->determinePredikat($nilaiAkhir, $kkm),
            'catatan' => $sertifikat->catatan ?? '',
            'juzs' => $sertifikat->juzs->sortBy('urutan')->values()->map(fn (TahfidzSertifikatJuz $j) => [
                'juz_ke' => $j->juz_ke,
                'nilai_tasmi' => $j->nilai_tasmi !== null ? (float) $j->nilai_tasmi : null,
                'nilai_munaqosyah' => $j->nilai_munaqosyah !== null ? (float) $j->nilai_munaqosyah : null,
                'nilai_akhir_juz' => $calculator->calculateJuzNilaiAkhir(
                    $j->nilai_tasmi !== null ? (float) $j->nilai_tasmi : null,
                    $j->nilai_munaqosyah !== null ? (float) $j->nilai_munaqosyah : null,
                    $pengaturan
                ),
                'penguji_nama' => $j->penguji?->nama_lengkap ?? $j->penguji_nama_snapshot ?? '-',
                'tanggal_ujian' => $j->tanggal_ujian?->format('d/m/Y') ?? '-',
            ])->all(),
            'tampilan' => [
                'tampilkan_ttd_mudir' => (bool) $pengaturan->tampilkan_ttd_mudir,
                'tampilkan_ttd_koordinator' => (bool) $pengaturan->tampilkan_ttd_koordinator,
                'pembulatan_nilai' => $pengaturan->pembulatan_nilai,
            ],
        ];
    }
}
