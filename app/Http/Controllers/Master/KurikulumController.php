<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Ekstrakurikuler;
use App\Models\Kelas;
use App\Models\KelasMataPelajaran;
use App\Models\MataPelajaran;
use App\Models\PengaturanLembaga;
use App\Models\Semester;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\Master\AcademicTransitionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class KurikulumController extends Controller
{
    public function __construct(
        private readonly AcademicTransitionService $transition,
    ) {}

    public function index(Request $request): Response
    {
        $lembaga = PengaturanLembaga::query()->with('mudirAktif:id,nama_lengkap,niy')->first();

        $tahunAjarans = TahunAjaran::query()
            ->with(['semesters' => fn ($q) => $q->orderBy('kode_angka')])
            ->orderByDesc('tahun_mulai')
            ->get();

        $activeSemester = Semester::query()->with('tahunAjaran')->where('is_active', true)->first();
        $selectedSemesterId = $request->integer('semester_id') ?: $activeSemester?->id;
        $selectedSemester = $selectedSemesterId
            ? Semester::query()->with('tahunAjaran')->find($selectedSemesterId)
            : $activeSemester;

        $kelasQuery = Kelas::query()
            ->with(['waliKelas:id,nama_lengkap,niy'])
            ->withCount(['kelasSantris' => fn ($q) => $q->where('status', 'aktif')])
            ->orderBy('tingkat_kelas')
            ->orderBy('nama_kelas');

        if ($selectedSemester) {
            $kelasQuery->where('tahun_ajaran_id', $selectedSemester->tahun_ajaran_id);
        }

        $kelasList = $kelasQuery->get();
        $selectedKelasId = $request->integer('kelas_id') ?: $kelasList->first()?->id;

        $kelasMapelMap = collect();
        if ($selectedSemester && $kelasList->isNotEmpty()) {
            $kelasMapelMap = KelasMataPelajaran::query()
                ->with(['mataPelajaran:id,kode,nama,kategori', 'guruPengampu:id,nama_lengkap,niy'])
                ->where('semester_id', $selectedSemester->id)
                ->whereIn('kelas_id', $kelasList->pluck('id'))
                ->orderBy('urutan')
                ->orderBy('id')
                ->get()
                ->groupBy('kelas_id');
        }

        $asatidzOptions = User::query()
            ->where('is_active', true)
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'niy', 'jabatan', 'role', 'is_pengajar']);

        return Inertia::render('Master/Kurikulum/Index', [
            'lembaga' => $lembaga ? [
                'id' => $lembaga->id,
                'nama_mahad' => $lembaga->nama_mahad,
                'kota' => $lembaga->kota,
                'alamat' => $lembaga->alamat,
                'mudir_aktif_id' => $lembaga->mudir_aktif_id,
                'bobot_uh_default' => $lembaga->bobot_uh_default,
                'bobot_pts_default' => $lembaga->bobot_pts_default,
                'bobot_pas_default' => $lembaga->bobot_pas_default,
                'jp_per_hari' => (int) ($lembaga->jp_per_hari ?? 6),
                'ambang_jp_tidak_masuk' => (int) ($lembaga->ambang_jp_tidak_masuk ?? 4),
                'kbm_terlambat_dihitung_hadir' => (bool) ($lembaga->kbm_terlambat_dihitung_hadir ?? true),
            ] : null,
            'tahunAjarans' => $tahunAjarans->map(fn (TahunAjaran $ta) => [
                'id' => $ta->id,
                'tahun_mulai' => $ta->tahun_mulai,
                'tahun_selesai' => $ta->tahun_selesai,
                'nama' => $ta->nama,
                'is_active' => $ta->is_active,
                'semesters' => $ta->semesters->map(fn (Semester $s) => [
                    'id' => $s->id,
                    'nama' => $s->nama,
                    'kode_angka' => $s->kode_angka,
                    'titimangsa_raport' => $s->titimangsa_raport?->format('Y-m-d'),
                    'kota_titimangsa' => $s->kota_titimangsa,
                    'mudir_nama_snapshot' => $s->mudir_nama_snapshot,
                    'is_active' => $s->is_active,
                    'is_locked' => $s->is_locked,
                ]),
            ]),
            'selectedSemester' => $selectedSemester ? [
                'id' => $selectedSemester->id,
                'tahun_ajaran_id' => $selectedSemester->tahun_ajaran_id,
                'tahun_ajaran' => $selectedSemester->tahunAjaran?->nama ?? '-',
                'nama' => $selectedSemester->nama,
                'kode_angka' => $selectedSemester->kode_angka,
                'is_active' => $selectedSemester->is_active,
                'is_locked' => $selectedSemester->is_locked,
            ] : null,
            'sourceCloneSemesters' => Semester::query()
                ->with('tahunAjaran:id,nama,tahun_mulai')
                ->whereHas('kelasMataPelajarans')
                ->when($selectedSemester, fn ($q) => $q->where('id', '!=', $selectedSemester->id))
                ->orderByDesc('id')
                ->get()
                ->map(fn (Semester $s) => [
                    'id' => $s->id,
                    'tahun_ajaran_id' => $s->tahun_ajaran_id,
                    'nama' => $s->nama,
                    'kode_angka' => $s->kode_angka,
                    'tahun_ajaran' => $s->tahunAjaran?->nama ?? '-',
                    'label' => "{$s->nama} · {$s->tahunAjaran?->nama}",
                ])
                ->values(),
            'selectedKelasId' => $selectedKelasId,
            'kelasList' => $kelasList->map(function (Kelas $k) use ($kelasMapelMap) {
                $items = $kelasMapelMap->get($k->id, collect());

                return [
                    'id' => $k->id,
                    'tahun_ajaran_id' => $k->tahun_ajaran_id,
                    'jenjang' => $k->jenjang,
                    'tingkat_kelas' => $k->tingkat_kelas,
                    'nama_kelas' => $k->nama_kelas,
                    'jenis_kelamin' => $k->jenis_kelamin ?? 'L',
                    'wali_kelas_id' => $k->wali_kelas_id,
                    'wali_kelas_nama' => $k->waliKelas?->nama_lengkap ?? 'Belum ditetapkan',
                    'kkm_default' => (float) $k->kkm_default,
                    'santri_count' => $k->kelas_santris_count,
                    'mapels' => $items->map(fn (KelasMataPelajaran $km) => [
                        'id' => $km->id,
                        'mata_pelajaran_id' => $km->mata_pelajaran_id,
                        'kode' => $km->mataPelajaran?->kode,
                        'nama' => $km->mataPelajaran?->nama ?? '-',
                        'kategori' => $km->mataPelajaran?->kategori ?? 'pokok',
                        'guru_pengampu_id' => $km->guru_pengampu_id,
                        'kkm' => (float) $km->kkm,
                        'bobot_uh' => $km->bobot_uh,
                        'bobot_pts' => $km->bobot_pts,
                        'bobot_pas' => $km->bobot_pas,
                        'urutan' => $km->urutan,
                        'status_input' => $km->status_input,
                    ])->values(),
                ];
            }),
            'mataPelajarans' => MataPelajaran::query()
                ->orderByRaw("CASE WHEN kategori = 'pokok' THEN 1 ELSE 2 END")
                ->orderBy('id')
                ->get(['id', 'kode', 'nama', 'kategori', 'is_active']),
            'ekstrakurikulers' => Ekstrakurikuler::query()
                ->with('pembina:id,nama_lengkap')
                ->orderBy('nama')
                ->get()
                ->map(fn (Ekstrakurikuler $e) => [
                    'id' => $e->id,
                    'nama' => $e->nama,
                    'pembina_id' => $e->pembina_id,
                    'pembina_nama' => $e->pembina?->nama_lengkap ?? 'Belum ditetapkan',
                    'is_active' => $e->is_active,
                ]),
            'asatidzOptions' => $asatidzOptions,
            'periodeAktif' => $activeSemester ? [
                'tahun_ajaran' => $activeSemester->tahunAjaran?->nama ?? '-',
                'semester' => $activeSemester->nama,
            ] : null,
        ]);
    }

    public function rombel(Request $request): Response
    {
        $tahunAjarans = TahunAjaran::query()
            ->with(['semesters' => fn ($q) => $q->orderBy('kode_angka')])
            ->orderByDesc('tahun_mulai')
            ->get();

        $activeSemester = Semester::query()->with('tahunAjaran')->where('is_active', true)->first();
        $selectedTahunAjaranId = $request->integer('tahun_ajaran_id') ?: $activeSemester?->tahun_ajaran_id;
        $selectedSemester = $selectedTahunAjaranId
            ? Semester::query()
                ->where('tahun_ajaran_id', $selectedTahunAjaranId)
                ->orderByDesc('is_active')
                ->orderBy('kode_angka')
                ->first()
            : $activeSemester;

        $kelasQuery = Kelas::query()
            ->with(['waliKelas:id,nama_lengkap,niy', 'tahunAjaran:id,nama'])
            ->withCount(['kelasSantris' => fn ($q) => $q->where('status', 'aktif')])
            ->orderBy('tingkat_kelas')
            ->orderBy('nama_kelas');

        if ($selectedTahunAjaranId) {
            $kelasQuery->where('tahun_ajaran_id', $selectedTahunAjaranId);
        }

        $kelasList = $kelasQuery->get();

        $mapelCounts = collect();
        if ($selectedSemester && $kelasList->isNotEmpty()) {
            $mapelCounts = KelasMataPelajaran::query()
                ->where('semester_id', $selectedSemester->id)
                ->whereIn('kelas_id', $kelasList->pluck('id'))
                ->selectRaw('kelas_id, COUNT(*) as total')
                ->groupBy('kelas_id')
                ->pluck('total', 'kelas_id');
        }

        $asatidzOptions = User::query()
            ->where('is_active', true)
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'niy', 'jabatan', 'role', 'is_pengajar']);

        return Inertia::render('Master/Rombel/Index', [
            'tahunAjarans' => $tahunAjarans->map(fn (TahunAjaran $ta) => [
                'id' => $ta->id,
                'nama' => $ta->nama,
                'is_active' => $ta->is_active,
            ]),
            'selectedTahunAjaranId' => $selectedTahunAjaranId,
            'kelasList' => $kelasList->map(fn (Kelas $k) => [
                'id' => $k->id,
                'tahun_ajaran_id' => $k->tahun_ajaran_id,
                'tahun_ajaran_nama' => $k->tahunAjaran?->nama ?? '-',
                'jenjang' => $k->jenjang,
                'tingkat_kelas' => $k->tingkat_kelas,
                'nama_kelas' => $k->nama_kelas,
                'jenis_kelamin' => $k->jenis_kelamin ?? 'L',
                'wali_kelas_id' => $k->wali_kelas_id,
                'wali_kelas_nama' => $k->waliKelas?->nama_lengkap ?? 'Belum ditetapkan',
                'kkm_default' => (float) $k->kkm_default,
                'santri_count' => $k->kelas_santris_count,
                'mapel_count' => (int) ($mapelCounts->get($k->id) ?? 0),
            ]),
            'asatidzOptions' => $asatidzOptions,
            'periodeAktif' => $activeSemester ? [
                'tahun_ajaran' => $activeSemester->tahunAjaran?->nama ?? '-',
                'semester' => $activeSemester->nama,
            ] : null,
        ]);
    }

    public function updateLembaga(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_mahad' => ['required', 'string', 'max:150'],
            'kota' => ['required', 'string', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'mudir_aktif_id' => ['nullable', 'integer', 'exists:users,id'],
            'bobot_uh_default' => ['required', 'integer', 'min:0', 'max:100'],
            'bobot_pts_default' => ['required', 'integer', 'min:0', 'max:100'],
            'bobot_pas_default' => ['required', 'integer', 'min:0', 'max:100'],
            'jp_per_hari' => ['nullable', 'integer', 'min:1', 'max:12'],
            'ambang_jp_tidak_masuk' => ['nullable', 'integer', 'min:1', 'max:12'],
            'kbm_terlambat_dihitung_hadir' => ['nullable', 'boolean'],
        ]);

        if (isset($validated['jp_per_hari'], $validated['ambang_jp_tidak_masuk'])
            && (int) $validated['ambang_jp_tidak_masuk'] > (int) $validated['jp_per_hari']) {
            return back()->withErrors([
                'ambang_jp_tidak_masuk' => 'Ambang JP tidak masuk tidak boleh melebihi jumlah JP per hari.',
            ]);
        }

        $totalBobot = (int) $validated['bobot_uh_default'] + (int) $validated['bobot_pts_default'] + (int) $validated['bobot_pas_default'];
        if ($totalBobot !== 100) {
            return back()->withErrors([
                'bobot_uh_default' => "Jumlah bobot UH + PTS + PAS harus tepat 100% (saat ini {$totalBobot}%).",
            ]);
        }

        $lembaga = PengaturanLembaga::query()->first();
        if ($lembaga) {
            $lembaga->update($validated);
        } else {
            PengaturanLembaga::query()->create($validated);
        }

        return back()->with('success', 'Pengaturan lembaga dan bobot default berhasil disimpan.');
    }

    public function storePeriode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun_mulai' => ['required', 'integer', 'min:2020', 'max:2100'],
            'tahun_selesai' => ['required', 'integer', 'gte:tahun_mulai', 'max:2101'],
            'semester_nama' => ['required', Rule::in(['Ganjil', 'Genap'])],
            'titimangsa_raport' => ['nullable', 'date'],
            'kota_titimangsa' => ['required', 'string', 'max:100'],
            'set_active' => ['boolean'],
            'source_tahun_ajaran_id' => ['nullable', 'integer', 'exists:tahun_ajarans,id'],
            'clone_rombel' => ['boolean'],
            'auto_clone_from_ganjil' => ['boolean'],
        ]);

        $namaTa = "{$validated['tahun_mulai']} - {$validated['tahun_selesai']}";
        $kodeAngka = $validated['semester_nama'] === 'Ganjil' ? 1 : 2;
        $setActive = (bool) ($validated['set_active'] ?? false);
        $autoCloneGanjil = (bool) ($validated['auto_clone_from_ganjil'] ?? true);

        $summaryNotes = [];

        DB::transaction(function () use ($validated, $namaTa, $kodeAngka, $setActive, $autoCloneGanjil, &$summaryNotes) {
            $ta = TahunAjaran::query()->firstOrCreate(
                ['nama' => $namaTa],
                [
                    'tahun_mulai' => $validated['tahun_mulai'],
                    'tahun_selesai' => $validated['tahun_selesai'],
                    'is_active' => false,
                ]
            );

            $lembaga = PengaturanLembaga::query()->with('mudirAktif')->first();

            $semester = Semester::query()->updateOrCreate(
                ['tahun_ajaran_id' => $ta->id, 'kode_angka' => $kodeAngka],
                [
                    'nama' => $validated['semester_nama'],
                    'titimangsa_raport' => $validated['titimangsa_raport'] ?? null,
                    'kota_titimangsa' => trim($validated['kota_titimangsa']),
                    'mudir_nama_snapshot' => $lembaga?->mudirAktif?->nama_lengkap,
                ]
            );

            if (! empty($validated['clone_rombel']) && ! empty($validated['source_tahun_ajaran_id'])) {
                $sourceTa = TahunAjaran::query()->find($validated['source_tahun_ajaran_id']);
                if ($sourceTa && $sourceTa->id !== $ta->id) {
                    $res = $this->transition->cloneRombelAndMapelToTahunAjaran($sourceTa, $ta, includeMapels: true, targetSemester: $semester);
                    if ($res['kelas_created'] > 0 || $res['mapels_added'] > 0) {
                        $summaryNotes[] = "{$res['kelas_created']} rombel & {$res['mapels_added']} plotting mapel disalin dari TA {$sourceTa->nama}";
                    }
                }
            }

            if ($kodeAngka === 2 && $autoCloneGanjil && ! $semester->is_locked) {
                $ganjil = Semester::query()
                    ->where('tahun_ajaran_id', $ta->id)
                    ->where('kode_angka', 1)
                    ->first();
                if ($ganjil) {
                    $cloned = $this->transition->cloneMapelBetweenSemesters($ganjil, $semester);
                    if ($cloned['added'] > 0) {
                        $summaryNotes[] = "{$cloned['added']} plotting mapel disalin otomatis dari Semester Ganjil";
                    }
                }
            }

            if ($setActive) {
                $this->activateSemesterRecord($semester);
            }
        });

        $extra = $summaryNotes !== [] ? ' ('.implode('; ', $summaryNotes).').' : '.';

        return back()->with('success', "Periode {$namaTa} ({$validated['semester_nama']}) berhasil disimpan{$extra}");
    }

    public function activateSemester(Semester $semester): RedirectResponse
    {
        $clonedAdded = 0;
        $clonedKelas = 0;

        DB::transaction(function () use ($semester, &$clonedAdded, &$clonedKelas) {
            $this->activateSemesterRecord($semester);

            if ((int) $semester->kode_angka === 2 && ! $semester->is_locked) {
                $ganjil = Semester::query()
                    ->where('tahun_ajaran_id', $semester->tahun_ajaran_id)
                    ->where('kode_angka', 1)
                    ->first();

                if ($ganjil) {
                    $res = $this->transition->cloneMapelBetweenSemesters($ganjil, $semester);
                    $clonedAdded = $res['added'];
                    $clonedKelas = $res['kelas_count'];
                }
            }
        });

        $suffix = $clonedAdded > 0
            ? " {$clonedAdded} plotting mapel dari {$clonedKelas} kelas disalin otomatis dari Semester Ganjil."
            : '';

        return back()->with('success', "Semester {$semester->nama} ({$semester->tahunAjaran?->nama}) ditetapkan sebagai periode aktif.{$suffix}");
    }

    public function cloneSemesterMapel(Request $request, Semester $semester): RedirectResponse
    {
        $validated = $request->validate([
            'source_semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'kelas_id' => ['nullable', 'integer', 'exists:kelas,id'],
            'sync_unstarted' => ['boolean'],
        ]);

        $source = Semester::query()->findOrFail($validated['source_semester_id']);
        $kelasId = ! empty($validated['kelas_id']) ? (int) $validated['kelas_id'] : null;
        $syncUnstarted = (bool) ($validated['sync_unstarted'] ?? false);

        $res = $this->transition->cloneMapelBetweenSemesters($source, $semester, $kelasId, $syncUnstarted);

        if ($res['added'] === 0 && $res['updated'] === 0) {
            return back()->with('success', 'Seluruh plotting mapel dari semester sumber sudah tersedia pada semester target.');
        }

        return back()->with(
            'success',
            "Berhasil menyalin {$res['added']} mapel baru dan memperbarui {$res['updated']} mapel (status belum mulai) pada {$res['kelas_count']} kelas."
        );
    }

    public function cloneRombelFromTahunAjaran(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'source_tahun_ajaran_id' => ['required', 'integer', 'exists:tahun_ajarans,id'],
            'target_tahun_ajaran_id' => ['required', 'integer', 'exists:tahun_ajarans,id', 'different:source_tahun_ajaran_id'],
            'include_mapels' => ['boolean'],
        ]);

        $sourceTa = TahunAjaran::query()->findOrFail($validated['source_tahun_ajaran_id']);
        $targetTa = TahunAjaran::query()->findOrFail($validated['target_tahun_ajaran_id']);
        $includeMapels = (bool) ($validated['include_mapels'] ?? true);

        $res = $this->transition->cloneRombelAndMapelToTahunAjaran($sourceTa, $targetTa, $includeMapels);

        if ($res['kelas_created'] === 0 && $res['mapels_added'] === 0) {
            return back()->with('success', "Seluruh rombel dari TA {$sourceTa->nama} sudah ada pada TA {$targetTa->nama}.");
        }

        return back()->with(
            'success',
            "Berhasil menyalin {$res['kelas_created']} rombel dan {$res['mapels_added']} plotting mapel dari TA {$sourceTa->nama} ke TA {$targetTa->nama}."
        );
    }

    public function updateSemester(Request $request, Semester $semester): RedirectResponse
    {
        $validated = $request->validate([
            'titimangsa_raport' => ['nullable', 'date'],
            'kota_titimangsa' => ['required', 'string', 'max:100'],
            'mudir_nama_snapshot' => ['nullable', 'string', 'max:150'],
            'is_locked' => ['boolean'],
        ]);

        $semester->update([
            'titimangsa_raport' => $validated['titimangsa_raport'] ?? null,
            'kota_titimangsa' => trim($validated['kota_titimangsa']),
            'mudir_nama_snapshot' => $validated['mudir_nama_snapshot'] ? trim($validated['mudir_nama_snapshot']) : null,
            'is_locked' => (bool) ($validated['is_locked'] ?? $semester->is_locked),
        ]);

        return back()->with('success', 'Metadata semester berhasil diperbarui.');
    }

    public function storeKelas(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun_ajaran_id' => ['required', 'integer', 'exists:tahun_ajarans,id'],
            'jenjang' => ['required', Rule::in(['wustha', 'ulya'])],
            'tingkat_kelas' => ['required', 'integer', 'min:7', 'max:12'],
            'nama_kelas' => [
                'required',
                'string',
                'max:50',
                Rule::unique('kelas', 'nama_kelas')->where('tahun_ajaran_id', $request->input('tahun_ajaran_id')),
            ],
            'jenis_kelamin' => ['nullable', Rule::in(['L', 'P'])],
            'wali_kelas_id' => ['nullable', 'integer', 'exists:users,id'],
            'kkm_default' => ['required', 'numeric', 'min:0', 'max:100'],
            'auto_sync_mapel' => ['boolean'],
            'mata_pelajaran_ids' => ['nullable', 'array'],
            'mata_pelajaran_ids.*' => ['integer', 'exists:mata_pelajarans,id'],
        ]);

        $kelasGender = $validated['jenis_kelamin']
            ?? (preg_match('/\b(akhwat|putri|pi)\b/i', $validated['nama_kelas']) === 1 ? 'P' : 'L');

        DB::transaction(function () use ($validated, $kelasGender) {
            $kelas = Kelas::query()->create([
                'tahun_ajaran_id' => $validated['tahun_ajaran_id'],
                'jenjang' => $validated['jenjang'],
                'tingkat_kelas' => $validated['tingkat_kelas'],
                'nama_kelas' => trim($validated['nama_kelas']),
                'jenis_kelamin' => $kelasGender,
                'wali_kelas_id' => $validated['wali_kelas_id'] ?? null,
                'kkm_default' => $validated['kkm_default'],
            ]);

            $selectedMapelIds = $validated['mata_pelajaran_ids'] ?? [];
            $shouldAutoSync = (bool) ($validated['auto_sync_mapel'] ?? false);

            if ($selectedMapelIds !== [] || $shouldAutoSync) {
                $targetSemesters = Semester::query()
                    ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
                    ->where('is_locked', false)
                    ->orderByDesc('is_active')
                    ->orderBy('kode_angka')
                    ->get();

                if ($targetSemesters->isEmpty()) {
                    $fallbackSemester = Semester::query()
                        ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
                        ->orderByDesc('is_active')
                        ->orderBy('kode_angka')
                        ->first();
                    if ($fallbackSemester) {
                        $targetSemesters = collect([$fallbackSemester]);
                    }
                }

                foreach ($targetSemesters as $semester) {
                    $this->syncMapelForKelasAndSemester(
                        $kelas,
                        $semester,
                        $selectedMapelIds !== [] ? $selectedMapelIds : null
                    );
                }
            }
        });

        return back()->with('success', "Rombel {$validated['nama_kelas']} berhasil ditambahkan.");
    }

    public function updateKelas(Request $request, Kelas $kelas): RedirectResponse
    {
        $validated = $request->validate([
            'jenjang' => ['required', Rule::in(['wustha', 'ulya'])],
            'tingkat_kelas' => ['required', 'integer', 'min:7', 'max:12'],
            'nama_kelas' => [
                'required',
                'string',
                'max:50',
                Rule::unique('kelas', 'nama_kelas')
                    ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
                    ->ignore($kelas->id),
            ],
            'jenis_kelamin' => ['nullable', Rule::in(['L', 'P'])],
            'wali_kelas_id' => ['nullable', 'integer', 'exists:users,id'],
            'kkm_default' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $kelas->update([
            'jenjang' => $validated['jenjang'],
            'tingkat_kelas' => $validated['tingkat_kelas'],
            'nama_kelas' => trim($validated['nama_kelas']),
            'jenis_kelamin' => $validated['jenis_kelamin'] ?? $kelas->jenis_kelamin ?? 'L',
            'wali_kelas_id' => $validated['wali_kelas_id'] ?? null,
            'kkm_default' => $validated['kkm_default'],
        ]);

        return back()->with('success', "Data rombel {$kelas->nama_kelas} berhasil diperbarui.");
    }

    public function syncKelasMapel(Request $request, Kelas $kelas): RedirectResponse
    {
        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'mata_pelajaran_ids' => ['required', 'array', 'min:1'],
            'mata_pelajaran_ids.*' => ['integer', 'exists:mata_pelajarans,id'],
        ], [
            'mata_pelajaran_ids.required' => 'Pilih minimal satu mata pelajaran untuk ditambahkan ke kelas.',
            'mata_pelajaran_ids.min' => 'Pilih minimal satu mata pelajaran untuk ditambahkan ke kelas.',
        ]);

        $semesterId = $validated['semester_id'] ?? null;
        $semester = $semesterId
            ? Semester::query()->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)->find($semesterId)
            : Semester::query()->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)->orderByDesc('is_active')->first();

        if (! $semester) {
            return back()->with('error', 'Tidak ada semester yang cocok untuk tahun ajaran rombel ini.');
        }

        if ($semester->is_locked) {
            return back()->with('error', "Semester {$semester->nama} sudah dikunci sehingga plotting mapel tidak dapat diubah.");
        }

        $added = $this->syncMapelForKelasAndSemester($kelas, $semester, $validated['mata_pelajaran_ids']);

        return back()->with('success', $added > 0
            ? "{$added} mata pelajaran terpilih ditambahkan ke {$kelas->nama_kelas}."
            : "Seluruh mata pelajaran yang dipilih sudah terpasang di {$kelas->nama_kelas}.");
    }

    public function detachKelasMapel(Kelas $kelas, KelasMataPelajaran $kelasMataPelajaran): RedirectResponse
    {
        if ($kelasMataPelajaran->kelas_id !== $kelas->id) {
            abort(404);
        }

        if ($kelasMataPelajaran->semester?->is_locked) {
            return back()->with('error', 'Semester sudah dikunci sehingga mapel tidak dapat dilepas dari kelas.');
        }

        $namaMapel = $kelasMataPelajaran->mataPelajaran?->nama ?? 'Mata pelajaran';

        if ($kelasMataPelajaran->raportNilais()->exists()) {
            return back()->with('error', "{$namaMapel} tidak dapat dilepas dari {$kelas->nama_kelas} karena sudah memiliki data nilai raport.");
        }

        $kelasMataPelajaran->delete();

        return back()->with('success', "{$namaMapel} berhasil dilepas dari {$kelas->nama_kelas}.");
    }

    public function bulkUpdateKelasMapel(Request $request, Kelas $kelas): RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'exists:kelas_mata_pelajarans,id'],
            'items.*.guru_pengampu_id' => ['nullable', 'integer', 'exists:users,id'],
            'items.*.kkm' => ['required', 'numeric', 'min:0', 'max:100'],
            'items.*.bobot_uh' => ['required', 'integer', 'min:0', 'max:100'],
            'items.*.bobot_pts' => ['required', 'integer', 'min:0', 'max:100'],
            'items.*.bobot_pas' => ['required', 'integer', 'min:0', 'max:100'],
            'items.*.urutan' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        foreach ($validated['items'] as $idx => $item) {
            $sum = (int) $item['bobot_uh'] + (int) $item['bobot_pts'] + (int) $item['bobot_pas'];
            if ($sum !== 100) {
                return back()->withErrors([
                    "items.{$idx}.bobot_uh" => 'Total bobot UH + PTS + PAS pada baris ke-'.($idx + 1)." harus 100% (saat ini {$sum}%).",
                ]);
            }
        }

        $itemIds = array_column($validated['items'], 'id');
        $hasLockedSemester = KelasMataPelajaran::query()
            ->where('kelas_id', $kelas->id)
            ->whereIn('id', $itemIds)
            ->whereHas('semester', fn ($q) => $q->where('is_locked', true))
            ->exists();

        if ($hasLockedSemester) {
            return back()->with('error', 'Semester sudah dikunci sehingga plotting pengampu, KKM, dan bobot tidak dapat diubah.');
        }

        DB::transaction(function () use ($validated, $kelas) {
            foreach ($validated['items'] as $item) {
                KelasMataPelajaran::query()
                    ->where('id', $item['id'])
                    ->where('kelas_id', $kelas->id)
                    ->update([
                        'guru_pengampu_id' => $item['guru_pengampu_id'] ?: null,
                        'kkm' => $item['kkm'],
                        'bobot_uh' => $item['bobot_uh'],
                        'bobot_pts' => $item['bobot_pts'],
                        'bobot_pas' => $item['bobot_pas'],
                        'urutan' => $item['urutan'],
                    ]);
            }
        });

        return back()->with('success', "Plotting pengampu, KKM, dan bobot untuk {$kelas->nama_kelas} berhasil disimpan.");
    }

    public function storeMapel(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['nullable', 'string', 'max:20', Rule::unique('mata_pelajarans', 'kode')],
            'nama' => ['required', 'string', 'max:100'],
            'kategori' => ['required', Rule::in(['pokok', 'tambahan'])],
            'is_active' => ['boolean'],
        ]);

        MataPelajaran::query()->create([
            'kode' => $validated['kode'] ? strtoupper(trim($validated['kode'])) : null,
            'nama' => trim($validated['nama']),
            'kategori' => $validated['kategori'],
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return back()->with('success', "Mata pelajaran {$validated['nama']} berhasil ditambahkan.");
    }

    public function updateMapel(Request $request, MataPelajaran $mataPelajaran): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['nullable', 'string', 'max:20', Rule::unique('mata_pelajarans', 'kode')->ignore($mataPelajaran->id)],
            'nama' => ['required', 'string', 'max:100'],
            'kategori' => ['required', Rule::in(['pokok', 'tambahan'])],
            'is_active' => ['boolean'],
        ]);

        $mataPelajaran->update([
            'kode' => $validated['kode'] ? strtoupper(trim($validated['kode'])) : null,
            'nama' => trim($validated['nama']),
            'kategori' => $validated['kategori'],
            'is_active' => (bool) ($validated['is_active'] ?? $mataPelajaran->is_active),
        ]);

        return back()->with('success', "Mata pelajaran {$mataPelajaran->nama} berhasil diperbarui.");
    }

    public function storeEkskul(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'pembina_id' => ['nullable', 'integer', 'exists:users,id'],
            'is_active' => ['boolean'],
        ]);

        Ekstrakurikuler::query()->create([
            'nama' => trim($validated['nama']),
            'pembina_id' => $validated['pembina_id'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return back()->with('success', "Ekstrakurikuler {$validated['nama']} berhasil ditambahkan.");
    }

    public function updateEkskul(Request $request, Ekstrakurikuler $ekstrakurikuler): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'pembina_id' => ['nullable', 'integer', 'exists:users,id'],
            'is_active' => ['boolean'],
        ]);

        $ekstrakurikuler->update([
            'nama' => trim($validated['nama']),
            'pembina_id' => $validated['pembina_id'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? $ekstrakurikuler->is_active),
        ]);

        return back()->with('success', "Ekstrakurikuler {$ekstrakurikuler->nama} berhasil diperbarui.");
    }

    private function activateSemesterRecord(Semester $semester): void
    {
        TahunAjaran::query()->update(['is_active' => false]);
        Semester::query()->update(['is_active' => false]);

        $semester->tahunAjaran()->update(['is_active' => true]);

        $lembaga = PengaturanLembaga::query()->with('mudirAktif')->first();
        $semester->update([
            'is_active' => true,
            'mudir_nama_snapshot' => $semester->mudir_nama_snapshot ?: $lembaga?->mudirAktif?->nama_lengkap,
        ]);
    }

    /**
     * @param  array<int, int|string>|null  $onlyMapelIds
     */
    private function syncMapelForKelasAndSemester(Kelas $kelas, Semester $semester, ?array $onlyMapelIds = null): int
    {
        $lembaga = PengaturanLembaga::query()->first();
        $bobotUh = $lembaga?->bobot_uh_default ?? 40;
        $bobotPts = $lembaga?->bobot_pts_default ?? 30;
        $bobotPas = $lembaga?->bobot_pas_default ?? 30;

        $mapelsQuery = MataPelajaran::query()
            ->where('is_active', true)
            ->orderByRaw("CASE WHEN kategori = 'pokok' THEN 1 ELSE 2 END")
            ->orderBy('id');

        if ($onlyMapelIds !== null) {
            $mapelsQuery->whereIn('id', array_map('intval', $onlyMapelIds));
        }

        $activeMapels = $mapelsQuery->get();

        $existingIds = KelasMataPelajaran::query()
            ->where('kelas_id', $kelas->id)
            ->where('semester_id', $semester->id)
            ->pluck('mata_pelajaran_id')
            ->all();

        $nextUrutan = ((int) KelasMataPelajaran::query()
            ->where('kelas_id', $kelas->id)
            ->where('semester_id', $semester->id)
            ->max('urutan')) + 1;

        $added = 0;
        foreach ($activeMapels as $mapel) {
            if (in_array($mapel->id, $existingIds, true)) {
                continue;
            }

            KelasMataPelajaran::query()->create([
                'kelas_id' => $kelas->id,
                'semester_id' => $semester->id,
                'mata_pelajaran_id' => $mapel->id,
                'kkm' => $kelas->kkm_default,
                'bobot_uh' => $bobotUh,
                'bobot_pts' => $bobotPts,
                'bobot_pas' => $bobotPas,
                'urutan' => $nextUrutan++,
                'status_input' => 'belum_mulai',
            ]);
            $added++;
        }

        return $added;
    }
}
