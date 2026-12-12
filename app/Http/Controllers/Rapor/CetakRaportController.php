<?php

namespace App\Http\Controllers\Rapor;

use App\Http\Controllers\Controller;
use App\Models\AspekSikapPerilaku;
use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\PengaturanLembaga;
use App\Models\Raport;
use App\Models\RaportNilai;
use App\Models\Santri;
use App\Models\Semester;
use App\Services\Raport\RaportNilaiCalculator;
use App\Services\Raport\RaportWorkspaceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CetakRaportController extends Controller
{
    public function __construct(
        private readonly RaportWorkspaceService $workspace,
        private readonly RaportNilaiCalculator $calculator,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $period = $this->workspace->resolvePeriod($request);
        $semester = $period['selectedSemester'];

        $kelasList = $this->workspace->resolveAccessibleKelas($user, $semester, 'wali');
        $requestedKelasId = $request->integer('kelas_id');
        $activeKelas = $requestedKelasId
            ? ($kelasList->firstWhere('id', $requestedKelasId) ?? $kelasList->first())
            : $kelasList->first();

        $readiness = null;
        $raportRows = collect();

        if ($activeKelas && $semester) {
            $readiness = $this->workspace->buildKelasReadiness($activeKelas, $semester);
            $roster = $this->workspace->ensureKelasRosterWithRaports($activeKelas, $semester, $user->id);
            $raportIds = $roster->pluck('raport.id')->all();

            $mapelCount = KelasMataPelajaran::query()
                ->where('kelas_id', $activeKelas->id)
                ->where('semester_id', $semester->id)
                ->count();

            $nilaisByRaport = $raportIds !== []
                ? RaportNilai::query()->whereIn('raport_id', $raportIds)->get()->groupBy('raport_id')
                : collect();

            $raportRows = $roster->values()->map(function (array $item, int $idx) use ($nilaisByRaport, $mapelCount) {
                /** @var Santri $s */
                $s = $item['santri'];
                /** @var Raport $r */
                $r = $item['raport'];
                $nilais = $nilaisByRaport->get($r->id, collect());
                $tuntasCount = $nilais->filter(fn (RaportNilai $n) => $n->isTuntas())->count();

                return [
                    'no' => $idx + 1,
                    'raport_id' => $r->id,
                    'santri_id' => $s->id,
                    'nis' => $s->nis,
                    'nisn' => $s->nisn,
                    'nama_lengkap' => $s->nama_lengkap,
                    'jumlah_nilai' => $r->jumlah_nilai !== null ? (float) $r->jumlah_nilai : null,
                    'rata_rata_nilai' => $r->rata_rata_nilai !== null ? (float) $r->rata_rata_nilai : null,
                    'peringkat' => $r->peringkat,
                    'tuntas_count' => $tuntasCount,
                    'filled_mapel_count' => $nilais->whereNotNull('nilai_akademik')->count(),
                    'mapel_count' => $mapelCount,
                    'sakit' => (int) $r->sakit,
                    'izin' => (int) $r->izin,
                    'tanpa_keterangan' => (int) $r->tanpa_keterangan,
                    'status' => $r->status,
                ];
            });
        }

        return Inertia::render('Rapor/Cetak/Index', [
            ...$this->workspace->serializePeriodProps($period['semesters'], $semester, $period['activeSemester']),
            'kelasOptions' => $kelasList->map(fn (Kelas $k) => [
                'id' => $k->id,
                'nama_kelas' => $k->nama_kelas,
                'jenis_kelamin' => $k->jenis_kelamin ?? 'L',
                'wali_kelas_nama' => $k->waliKelas?->nama_lengkap ?? 'Belum ditetapkan',
                'santri_count' => $k->kelas_santris_count,
            ])->values(),
            'activeKelas' => $activeKelas ? [
                'id' => $activeKelas->id,
                'nama_kelas' => $activeKelas->nama_kelas,
                'jenis_kelamin' => $activeKelas->jenis_kelamin ?? 'L',
                'wali_kelas_nama' => $activeKelas->waliKelas?->nama_lengkap ?? 'Belum ditetapkan',
            ] : null,
            'readiness' => $readiness,
            'raportRows' => $raportRows->values(),
            'canManageKelas' => $activeKelas !== null
                && $semester !== null
                && ! $semester->is_locked
                && $this->workspace->canEditWaliModule($user, $activeKelas),
            'isSuperAdmin' => $user->role === 'super_admin',
        ]);
    }

    public function recalculate(Request $request, Kelas $kelas): RedirectResponse
    {
        $user = $request->user();
        $this->workspace->authorizeWaliOrAdmin($user, $kelas);

        $validated = $request->validate([
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
        ]);

        $semester = Semester::query()->findOrFail($validated['semester_id']);
        $this->workspace->ensureKelasRosterWithRaports($kelas, $semester, $user->id);
        $this->calculator->recalculateKelasRanking($kelas->id, $semester->id);

        return back()->with('success', "Jumlah nilai, rata-rata, dan peringkat {$kelas->nama_kelas} berhasil dihitung ulang.");
    }

    public function updateKelasStatus(Request $request, Kelas $kelas): RedirectResponse
    {
        $user = $request->user();
        $this->workspace->authorizeWaliOrAdmin($user, $kelas);

        $validated = $request->validate([
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'status' => ['required', Rule::in(['draft', 'final', 'published'])],
        ]);

        $semester = Semester::query()->findOrFail($validated['semester_id']);
        if ($semester->is_locked) {
            return back()->with('error', 'Semester sudah dikunci.');
        }

        if ($validated['status'] !== 'final' && $user->role !== 'super_admin') {
            abort(403, 'Hanya Super Admin yang berhak mempublikasikan atau membuka kembali status raport.');
        }

        $this->workspace->ensureKelasRosterWithRaports($kelas, $semester, $user->id);
        $this->calculator->recalculateKelasRanking($kelas->id, $semester->id);

        $waliSnapshot = $kelas->waliKelas?->nama_lengkap;

        Raport::query()
            ->where('kelas_id', $kelas->id)
            ->where('semester_id', $semester->id)
            ->update([
                'status' => $validated['status'],
                'wali_kelas_nama_snapshot' => $waliSnapshot,
                'finalized_at' => $validated['status'] === 'draft' ? null : now(),
                'updated_by' => $user->id,
            ]);

        $label = match ($validated['status']) {
            'final' => 'difinalisasi',
            'published' => 'dipublikasikan',
            default => 'dikembalikan ke draft',
        };

        return back()->with('success', "Seluruh raport kelas {$kelas->nama_kelas} berhasil {$label}.");
    }

    public function updateSingleStatus(Request $request, Raport $raport): RedirectResponse
    {
        $user = $request->user();
        $raport->loadMissing('kelas.waliKelas', 'semester');
        $this->workspace->authorizeWaliOrAdmin($user, $raport->kelas);

        if ($raport->semester?->is_locked) {
            return back()->with('error', 'Semester sudah dikunci.');
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(['draft', 'final', 'published'])],
        ]);

        if ($validated['status'] !== 'final' && $user->role !== 'super_admin') {
            abort(403, 'Hanya Super Admin yang berhak mempublikasikan atau membuka kembali status raport.');
        }

        $this->calculator->recalculateKelasRanking($raport->kelas_id, $raport->semester_id);

        $raport->update([
            'status' => $validated['status'],
            'wali_kelas_nama_snapshot' => $raport->wali_kelas_nama_snapshot ?: $raport->kelas?->waliKelas?->nama_lengkap,
            'finalized_at' => $validated['status'] === 'draft' ? null : now(),
            'updated_by' => $user->id,
        ]);

        return back()->with('success', 'Status raport santri berhasil diperbarui.');
    }

    public function printRaport(Request $request, Raport $raport): Response
    {
        $user = $request->user();
        $raport->loadMissing('kelas');

        if (! in_array($user->role, ['super_admin', 'mudir'], true) && (int) $raport->kelas?->wali_kelas_id !== (int) $user->id) {
            abort(403, 'Anda tidak berhak mencetak raport santri kelas ini.');
        }

        $lembaga = PengaturanLembaga::query()->with('mudirAktif:id,nama_lengkap,niy')->first();
        $aspeks = AspekSikapPerilaku::query()->where('is_active', true)->orderBy('kategori')->orderBy('urutan')->get();

        return Inertia::render('Rapor/Cetak/PrintRaport', [
            'title' => "Raport {$raport->santri?->nama_lengkap}",
            'documents' => [$this->buildPrintableDocument($raport, $lembaga, $aspeks)],
        ]);
    }

    public function printKelasRaport(Request $request, Kelas $kelas): Response
    {
        $user = $request->user();
        if (! in_array($user->role, ['super_admin', 'mudir'], true) && (int) $kelas->wali_kelas_id !== (int) $user->id) {
            abort(403, 'Anda tidak berhak mencetak raport kelas ini.');
        }

        $period = $this->workspace->resolvePeriod($request);
        $semester = $period['selectedSemester'];
        abort_if(! $semester, 404, 'Periode semester belum tersedia.');

        $roster = $this->workspace->ensureKelasRosterWithRaports($kelas, $semester, $user->id);
        $lembaga = $period['lembaga'];
        $aspeks = AspekSikapPerilaku::query()->where('is_active', true)->orderBy('kategori')->orderBy('urutan')->get();

        $documents = $roster->map(
            fn (array $entry) => $this->buildPrintableDocument($entry['raport'], $lembaga, $aspeks)
        )->values();

        return Inertia::render('Rapor/Cetak/PrintRaport', [
            'title' => "Raport Kelas {$kelas->nama_kelas}",
            'documents' => $documents,
        ]);
    }

    public function printSampul(Request $request, Santri $santri): Response
    {
        $user = $request->user();
        $santri->load(['kelasSantris' => fn ($q) => $q->where('status', 'aktif')->with('kelas')]);
        $activeKelas = $santri->kelasSantris->first()?->kelas;

        if (! in_array($user->role, ['super_admin', 'mudir'], true)) {
            if (! $activeKelas || (int) $activeKelas->wali_kelas_id !== (int) $user->id) {
                abort(403, 'Anda tidak berhak mencetak sampul raport santri ini.');
            }
        }

        $period = $this->workspace->resolvePeriod($request);

        return Inertia::render('Rapor/Cetak/PrintSampul', [
            'title' => "Sampul Raport {$santri->nama_lengkap}",
            'covers' => [$this->buildCoverPayload($santri, $activeKelas, $period['lembaga'])],
        ]);
    }

    public function printKelasSampul(Request $request, Kelas $kelas): Response
    {
        $user = $request->user();
        if (! in_array($user->role, ['super_admin', 'mudir'], true) && (int) $kelas->wali_kelas_id !== (int) $user->id) {
            abort(403, 'Anda tidak berhak mencetak sampul raport kelas ini.');
        }

        $period = $this->workspace->resolvePeriod($request);
        $semester = $period['selectedSemester'];
        abort_if(! $semester, 404, 'Periode semester belum tersedia.');

        $roster = $this->workspace->ensureKelasRosterWithRaports($kelas, $semester, $user->id);

        return Inertia::render('Rapor/Cetak/PrintSampul', [
            'title' => "Sampul Raport Kelas {$kelas->nama_kelas}",
            'covers' => $roster->map(
                fn (array $entry) => $this->buildCoverPayload($entry['santri'], $kelas, $period['lembaga'])
            )->values(),
        ]);
    }

    public function printBiodata(Request $request, Santri $santri): Response
    {
        $user = $request->user();
        $santri->load(['orangTua', 'kelasSantris' => fn ($q) => $q->where('status', 'aktif')->with('kelas.waliKelas')]);
        $activeKelas = $santri->kelasSantris->first()?->kelas;

        if (! in_array($user->role, ['super_admin', 'mudir'], true)) {
            if (! $activeKelas || (int) $activeKelas->wali_kelas_id !== (int) $user->id) {
                abort(403, 'Anda tidak berhak mencetak biodata santri ini.');
            }
        }

        $period = $this->workspace->resolvePeriod($request);
        $semester = $period['selectedSemester'];
        $lembaga = $period['lembaga'];

        return Inertia::render('Rapor/Cetak/PrintBiodata', [
            'lembaga' => [
                'nama_mahad' => $lembaga?->nama_mahad ?? 'Pesantren Mafatih',
                'kota' => $lembaga?->kota ?? 'Purwakarta',
                'alamat' => $lembaga?->alamat ?? '',
                'mudir_nama' => $semester?->mudir_nama_snapshot ?: ($lembaga?->mudirAktif?->nama_lengkap ?? '-'),
            ],
            'periode' => [
                'tahun_ajaran' => $semester?->tahunAjaran?->nama ?? '-',
                'semester' => $semester?->nama ?? '-',
                'kota_titimangsa' => $semester?->kota_titimangsa ?? ($lembaga?->kota ?? 'Purwakarta'),
                'titimangsa' => $semester?->titimangsa_raport?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y'),
            ],
            'santri' => [
                'nis' => $santri->nis,
                'nisn' => $santri->nisn ?? '-',
                'nama_lengkap' => $santri->nama_lengkap,
                'tempat_lahir' => $santri->tempat_lahir ?? '-',
                'tanggal_lahir' => $santri->tanggal_lahir?->translatedFormat('d F Y') ?? '-',
                'jenis_kelamin' => $santri->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki',
                'agama' => $santri->agama ?? 'Islam',
                'pendidikan_sebelumnya' => $santri->pendidikan_sebelumnya ?? '-',
                'alamat' => $santri->alamat ?? '-',
                'kelas' => $activeKelas?->nama_kelas ?? '-',
                'orang_tua' => [
                    'nama_ayah' => $santri->orangTua?->nama_ayah ?? '-',
                    'profesi_ayah' => $santri->orangTua?->profesi_ayah ?? '-',
                    'alamat_ayah' => $santri->orangTua?->alamat_ayah ?? '-',
                    'nama_ibu' => $santri->orangTua?->nama_ibu ?? '-',
                    'profesi_ibu' => $santri->orangTua?->profesi_ibu ?? '-',
                    'alamat_ibu' => $santri->orangTua?->alamat_ibu ?? '-',
                    'nama_wali' => $santri->orangTua?->nama_wali ?? '-',
                    'profesi_wali' => $santri->orangTua?->profesi_wali ?? '-',
                    'alamat_wali' => $santri->orangTua?->alamat_wali ?? '-',
                    'no_hp_orang_tua' => $santri->orangTua?->no_hp_orang_tua ?? '-',
                ],
            ],
        ]);
    }

    /**
     * @param  Collection<int, AspekSikapPerilaku>  $aspeks
     * @return array<string, mixed>
     */
    private function buildPrintableDocument(Raport $raport, ?PengaturanLembaga $lembaga, Collection $aspeks): array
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
            ],
            'catatan_asatidz' => $raport->catatan_asatidz ?? '-',
            'tanggapan_orang_tua' => $raport->tanggapan_orang_tua ?? '',
            'status' => $raport->status,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildCoverPayload(Santri $santri, ?Kelas $kelas, ?PengaturanLembaga $lembaga): array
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
