<?php

namespace App\Http\Controllers\Tahfidz;

use App\Http\Controllers\Controller;
use App\Models\Santri;
use App\Models\Semester;
use App\Models\TahfidzHalaqah;
use App\Models\TahfidzHalaqahSantri;
use App\Models\TahfidzMustawa;
use App\Models\TahfidzPengaturan;
use App\Models\TahfidzProfil;
use App\Models\TahfidzRaport;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\Tahfidz\TahfidzNilaiCalculator;
use App\Services\Tahfidz\TahfidzSheetImportService;
use App\Services\Tahfidz\TahfidzWorkspaceService;
use Database\Seeders\TahfidzMustawaSeeder;
use Database\Seeders\TahfidzPengaturanSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TahfidzHalaqahController extends Controller
{
    public function __construct(
        private readonly TahfidzSheetImportService $importService,
        private readonly TahfidzWorkspaceService $workspace,
        private readonly TahfidzNilaiCalculator $calculator,
    ) {}

    public function index(Request $request): Response
    {
        if (! TahfidzMustawa::query()->exists()) {
            (new TahfidzMustawaSeeder)->run();
        }
        if (! TahfidzPengaturan::query()->exists()) {
            (new TahfidzPengaturanSeeder)->run();
        }

        $pengaturan = TahfidzPengaturan::query()->first();
        $activeSemester = Semester::query()->with('tahunAjaran')->where('is_active', true)->first();
        $tahunAjarans = TahunAjaran::query()->orderByDesc('tahun_mulai')->get(['id', 'nama', 'is_active']);

        $selectedTahunAjaranId = $activeSemester?->tahun_ajaran_id
            ?: $tahunAjarans->firstWhere('is_active', true)?->id
            ?: $tahunAjarans->first()?->id;

        $mustawas = TahfidzMustawa::query()->orderBy('urutan')->get();

        $halaqahQuery = TahfidzHalaqah::query()
            ->with([
                'mustawa:id,kode,angka_romawi,nama,tipe',
                'muhaffizh:id,nama_lengkap,niy',
                'halaqahSantris' => fn ($q) => $q->where('is_active', true)
                    ->with([
                        'santri' => fn ($sq) => $sq->with([
                            'tahfidzProfil.mustawaAktif:id,kode,angka_romawi,nama',
                            'kelasSantris' => fn ($kq) => $kq->where('status', 'aktif')->with('kelas:id,nama_kelas'),
                        ]),
                    ]),
            ])
            ->orderBy('jenis_kelamin')
            ->orderBy('mustawa_id')
            ->orderBy('nama_halaqah');

        if ($selectedTahunAjaranId) {
            $halaqahQuery->where('tahun_ajaran_id', $selectedTahunAjaranId);
        }

        $halaqahs = $halaqahQuery->get();

        $activePlacementBySantri = [];
        foreach ($halaqahs as $halaqah) {
            foreach ($halaqah->halaqahSantris as $hs) {
                if ($hs->santri) {
                    $activePlacementBySantri[$hs->santri_id] = [
                        'halaqah_id' => $halaqah->id,
                        'nama_halaqah' => $halaqah->nama_halaqah,
                        'mustawa_kode' => $halaqah->mustawa?->kode,
                    ];
                }
            }
        }

        $santriQuery = Santri::query()
            ->where('status_santri', 'aktif')
            ->with([
                'tahfidzProfil.mustawaAktif:id,kode,angka_romawi,nama',
                'kelasSantris' => fn ($q) => $q->where('status', 'aktif')->with('kelas:id,nama_kelas'),
            ])
            ->orderBy('jenis_kelamin')
            ->orderBy('nama_lengkap');

        if ($pengaturan && ! $pengaturan->sertakan_kelas_13_dan_khatam) {
            $santriQuery->where(function ($q): void {
                $q->whereNull('jenjang_aktif')
                    ->orWhere('jenjang_aktif', '!=', 'pengabdian');
            });
        }

        $santris = $santriQuery->get()->map(function (Santri $s) use ($activePlacementBySantri) {
            $kelasAktif = $s->kelasSantris->first()?->kelas?->nama_kelas;
            if (! $kelasAktif && $s->jenjang_aktif === 'pengabdian') {
                $kelasAktif = 'Pengabdian (13)';
            }

            $placement = $activePlacementBySantri[$s->id] ?? null;

            return [
                'id' => $s->id,
                'nis' => $s->nis,
                'nama_lengkap' => $s->nama_lengkap,
                'jenis_kelamin' => $s->jenis_kelamin,
                'jenjang_aktif' => $s->jenjang_aktif,
                'tingkat_kelas_aktif' => $s->tingkat_kelas_aktif,
                'kelas_label' => $kelasAktif ?? '-',
                'halaqah_aktif_id' => $placement['halaqah_id'] ?? null,
                'halaqah_aktif_nama' => $placement['nama_halaqah'] ?? null,
                'profil' => $s->tahfidzProfil ? [
                    'mustawa_aktif_id' => $s->tahfidzProfil->mustawa_aktif_id,
                    'mustawa_nama' => $s->tahfidzProfil->mustawaAktif?->nama,
                    'total_hafalan_juz' => (float) $s->tahfidzProfil->total_hafalan_juz,
                    'rincian_hafalan' => $s->tahfidzProfil->rincian_hafalan,
                    'juz_saat_ini' => $s->tahfidzProfil->juz_saat_ini,
                    'halaman_saat_ini' => $s->tahfidzProfil->halaman_saat_ini,
                    'is_khatam' => (bool) $s->tahfidzProfil->is_khatam,
                    'catatan_umum' => $s->tahfidzProfil->catatan_umum,
                ] : null,
            ];
        });

        $asatidzOptions = User::query()
            ->where('is_active', true)
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'niy', 'jabatan', 'role', 'is_pengajar']);

        return Inertia::render('Tahfidz/Halaqah/Index', [
            'tahunAjarans' => $tahunAjarans,
            'selectedTahunAjaranId' => $selectedTahunAjaranId,
            'mustawas' => $mustawas->map(fn (TahfidzMustawa $m) => [
                'id' => $m->id,
                'kode' => $m->kode,
                'angka_romawi' => $m->angka_romawi,
                'nama' => $m->nama,
                'tipe' => $m->tipe,
                'kkm_default' => (float) $m->kkm_default,
                'target_juz_min' => $m->target_juz_min,
                'target_juz_max' => $m->target_juz_max,
                'is_active' => $m->is_active,
            ]),
            'halaqahs' => $halaqahs->map(function (TahfidzHalaqah $h) {
                $anggota = $h->halaqahSantris
                    ->filter(fn (TahfidzHalaqahSantri $hs) => $hs->santri !== null)
                    ->sortBy(fn (TahfidzHalaqahSantri $hs) => $hs->santri->nama_lengkap)
                    ->values()
                    ->map(function (TahfidzHalaqahSantri $hs) {
                        $s = $hs->santri;
                        $kelasLabel = $s->kelasSantris->first()?->kelas?->nama_kelas
                            ?? ($s->jenjang_aktif === 'pengabdian' ? 'Pengabdian (13)' : '-');

                        return [
                            'id' => $s->id,
                            'nis' => $s->nis,
                            'nama_lengkap' => $s->nama_lengkap,
                            'jenis_kelamin' => $s->jenis_kelamin,
                            'kelas_label' => $kelasLabel,
                            'tanggal_gabung' => $hs->tanggal_gabung?->format('Y-m-d'),
                            'profil' => [
                                'total_hafalan_juz' => (float) ($s->tahfidzProfil?->total_hafalan_juz ?? 0),
                                'rincian_hafalan' => $s->tahfidzProfil?->rincian_hafalan ?? '',
                                'juz_saat_ini' => $s->tahfidzProfil?->juz_saat_ini,
                                'halaman_saat_ini' => $s->tahfidzProfil?->halaman_saat_ini,
                                'is_khatam' => (bool) ($s->tahfidzProfil?->is_khatam ?? false),
                                'catatan_umum' => $s->tahfidzProfil?->catatan_umum ?? '',
                            ],
                        ];
                    });

                return [
                    'id' => $h->id,
                    'tahun_ajaran_id' => $h->tahun_ajaran_id,
                    'mustawa_id' => $h->mustawa_id,
                    'mustawa_kode' => $h->mustawa?->kode,
                    'mustawa_romawi' => $h->mustawa?->angka_romawi,
                    'mustawa_nama' => $h->mustawa?->nama ?? '-',
                    'mustawa_tipe' => $h->mustawa?->tipe ?? 'tahfizh',
                    'nama_halaqah' => $h->nama_halaqah,
                    'jenis_kelamin' => $h->jenis_kelamin,
                    'gender_label' => $h->genderLabel(),
                    'muhaffizh_id' => $h->muhaffizh_id,
                    'muhaffizh_nama' => $h->muhaffizh?->nama_lengkap ?? 'Belum ditetapkan',
                    'is_active' => (bool) $h->is_active,
                    'anggota_count' => $anggota->count(),
                    'anggota' => $anggota,
                ];
            }),
            'santriOptions' => $santris,
            'asatidzOptions' => $asatidzOptions,
            'periodeAktif' => $activeSemester ? [
                'tahun_ajaran' => $activeSemester->tahunAjaran?->nama ?? '-',
                'semester' => $activeSemester->nama,
            ] : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $activeSemester = Semester::query()->where('is_active', true)->first();
        $activeTaId = $activeSemester?->tahun_ajaran_id
            ?? TahunAjaran::query()->where('is_active', true)->value('id')
            ?? TahunAjaran::query()->orderByDesc('tahun_mulai')->value('id');

        $validated = $request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', 'exists:tahun_ajarans,id'],
            'mustawa_id' => ['required', 'integer', 'exists:tahfidz_mustawas,id'],
            'nama_halaqah' => [
                'required',
                'string',
                'max:100',
                Rule::unique('tahfidz_halaqahs', 'nama_halaqah')
                    ->where('tahun_ajaran_id', $activeTaId),
            ],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'muhaffizh_id' => ['nullable', 'integer', 'exists:users,id'],
            'is_active' => ['boolean'],
        ]);

        if (! empty($validated['tahun_ajaran_id']) && (int) $validated['tahun_ajaran_id'] !== (int) $activeTaId) {
            return back()->withErrors(['tahun_ajaran_id' => 'Penambahan halaqah hanya diizinkan pada Tahun Ajaran aktif.']);
        }

        TahfidzHalaqah::query()->create([
            'tahun_ajaran_id' => $activeTaId,
            'mustawa_id' => $validated['mustawa_id'],
            'nama_halaqah' => trim($validated['nama_halaqah']),
            'jenis_kelamin' => $validated['jenis_kelamin'],
            'muhaffizh_id' => $validated['muhaffizh_id'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return back()->with('success', "Halaqah {$validated['nama_halaqah']} berhasil dibuat.");
    }

    public function update(Request $request, TahfidzHalaqah $halaqah): RedirectResponse
    {
        $validated = $request->validate([
            'mustawa_id' => ['required', 'integer', 'exists:tahfidz_mustawas,id'],
            'nama_halaqah' => [
                'required',
                'string',
                'max:100',
                Rule::unique('tahfidz_halaqahs', 'nama_halaqah')
                    ->where('tahun_ajaran_id', $halaqah->tahun_ajaran_id)
                    ->ignore($halaqah->id),
            ],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'muhaffizh_id' => ['nullable', 'integer', 'exists:users,id'],
            'is_active' => ['boolean'],
        ]);

        DB::transaction(function () use ($halaqah, $validated, $request): void {
            $mustawaChanged = (int) $halaqah->mustawa_id !== (int) $validated['mustawa_id'];
            $muhaffizhChanged = (int) ($halaqah->muhaffizh_id ?? 0) !== (int) ($validated['muhaffizh_id'] ?? 0);

            $halaqah->update([
                'mustawa_id' => $validated['mustawa_id'],
                'nama_halaqah' => trim($validated['nama_halaqah']),
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'muhaffizh_id' => $validated['muhaffizh_id'] ?? null,
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);

            $activeSantriIds = $halaqah->halaqahSantris()
                ->where('is_active', true)
                ->pluck('santri_id');

            if ($activeSantriIds->isNotEmpty()) {
                TahfidzProfil::query()
                    ->whereIn('santri_id', $activeSantriIds)
                    ->update([
                        'mustawa_aktif_id' => $halaqah->mustawa_id,
                        'muhaffizh_aktif_id' => $halaqah->muhaffizh_id,
                    ]);
            }

            if ($mustawaChanged || $muhaffizhChanged) {
                $muhaffizhNama = $halaqah->muhaffizh_id
                    ? User::query()->find($halaqah->muhaffizh_id)?->nama_lengkap
                    : null;
                $pengaturan = $this->workspace->resolvePengaturan();

                TahfidzRaport::query()
                    ->where('halaqah_id', $halaqah->id)
                    ->where('status', 'draft')
                    ->whereHas('semester', fn ($q) => $q->where('tahun_ajaran_id', $halaqah->tahun_ajaran_id)->where('is_locked', false))
                    ->get()
                    ->each(function (TahfidzRaport $raport) use ($halaqah, $muhaffizhNama, $mustawaChanged, $pengaturan, $request): void {
                        $raport->update([
                            'mustawa_id' => $halaqah->mustawa_id,
                            'muhaffizh_id' => $halaqah->muhaffizh_id,
                            'muhaffizh_nama_snapshot' => $muhaffizhNama,
                            'updated_by' => $request->user()->id,
                        ]);

                        if ($mustawaChanged) {
                            $this->calculator->recalculateRaport($raport, $pengaturan, $request->user()->id);
                        }
                    });
            }
        });

        return back()->with('success', "Halaqah {$halaqah->nama_halaqah} berhasil diperbarui.");
    }

    public function destroy(TahfidzHalaqah $halaqah): RedirectResponse
    {
        if (
            $halaqah->halaqahSantris()->where('is_active', true)->exists()
            || $halaqah->setorans()->exists()
            || $halaqah->absensiSesis()->exists()
            || $halaqah->raports()->exists()
        ) {
            return back()->with('error', "Halaqah {$halaqah->nama_halaqah} masih memiliki santri aktif atau riwayat setoran/absensi/raport. Nonaktifkan saja.");
        }

        $nama = $halaqah->nama_halaqah;
        $halaqah->delete();

        return back()->with('success', "Halaqah {$nama} berhasil dihapus.");
    }

    public function assignSantris(Request $request, TahfidzHalaqah $halaqah): RedirectResponse
    {
        $validated = $request->validate([
            'santri_ids' => ['required', 'array', 'min:1'],
            'santri_ids.*' => ['integer', 'exists:santris,id'],
            'tanggal_gabung' => ['nullable', 'date'],
        ]);

        $santris = Santri::query()->whereIn('id', $validated['santri_ids'])->get();
        foreach ($santris as $santri) {
            if ($santri->jenis_kelamin !== $halaqah->jenis_kelamin) {
                $genderLabel = $halaqah->genderLabel();

                return back()->withErrors([
                    'santri_ids' => "{$santri->nama_lengkap} tidak sesuai kelompok {$genderLabel} pada halaqah {$halaqah->nama_halaqah}.",
                ]);
            }
        }

        $mustawa = $halaqah->mustawa;
        $tanggalGabung = $validated['tanggal_gabung'] ?? now()->toDateString();

        DB::transaction(function () use ($halaqah, $santris, $mustawa, $tanggalGabung, $request): void {
            foreach ($santris as $santri) {
                TahfidzHalaqahSantri::query()
                    ->where('tahun_ajaran_id', $halaqah->tahun_ajaran_id)
                    ->where('santri_id', $santri->id)
                    ->where('halaqah_id', '!=', $halaqah->id)
                    ->where('is_active', true)
                    ->update([
                        'is_active' => false,
                        'tanggal_keluar' => $tanggalGabung,
                    ]);

                TahfidzHalaqahSantri::query()->updateOrCreate(
                    [
                        'halaqah_id' => $halaqah->id,
                        'santri_id' => $santri->id,
                    ],
                    [
                        'tahun_ajaran_id' => $halaqah->tahun_ajaran_id,
                        'tanggal_gabung' => $tanggalGabung,
                        'tanggal_keluar' => null,
                        'is_active' => true,
                    ]
                );

                TahfidzProfil::query()->updateOrCreate(
                    ['santri_id' => $santri->id],
                    [
                        'mustawa_aktif_id' => $halaqah->mustawa_id,
                        'muhaffizh_aktif_id' => $halaqah->muhaffizh_id,
                        'is_khatam' => $mustawa?->kode === 'KHATAM',
                        'updated_by' => $request->user()->id,
                    ]
                );
            }
        });

        return back()->with('success', count($santris)." santri berhasil ditempatkan ke {$halaqah->nama_halaqah}.");
    }

    public function removeSantri(TahfidzHalaqah $halaqah, Santri $santri): RedirectResponse
    {
        TahfidzHalaqahSantri::query()
            ->where('halaqah_id', $halaqah->id)
            ->where('santri_id', $santri->id)
            ->where('is_active', true)
            ->update([
                'is_active' => false,
                'tanggal_keluar' => now()->toDateString(),
            ]);

        return back()->with('success', "{$santri->nama_lengkap} dikeluarkan dari halaqah {$halaqah->nama_halaqah}.");
    }

    public function updateProfil(Request $request, Santri $santri): RedirectResponse
    {
        $validated = $request->validate([
            'total_hafalan_juz' => ['required', 'numeric', 'min:0', 'max:30'],
            'rincian_hafalan' => ['nullable', 'string', 'max:1000'],
            'juz_saat_ini' => ['nullable', 'integer', 'min:1', 'max:30'],
            'halaman_saat_ini' => ['nullable', 'integer', 'min:1', 'max:604'],
            'is_khatam' => ['boolean'],
            'catatan_umum' => ['nullable', 'string', 'max:1000'],
        ]);

        TahfidzProfil::query()->updateOrCreate(
            ['santri_id' => $santri->id],
            [
                'total_hafalan_juz' => $validated['total_hafalan_juz'],
                'rincian_hafalan' => $validated['rincian_hafalan'] ?? null,
                'juz_saat_ini' => $validated['juz_saat_ini'] ?? null,
                'halaman_saat_ini' => $validated['halaman_saat_ini'] ?? null,
                'is_khatam' => (bool) ($validated['is_khatam'] ?? ((float) $validated['total_hafalan_juz'] >= 30.0)),
                'catatan_umum' => $validated['catatan_umum'] ?? null,
                'updated_by' => $request->user()->id,
            ]
        );

        return back()->with('success', "Profil hafalan {$santri->nama_lengkap} berhasil diperbarui.");
    }

    public function downloadTemplate(): BinaryFileResponse
    {
        $path = $this->importService->generateTemplateXlsx();

        return response()
            ->download($path, 'template-impor-tahfidz-mustawa.xlsx')
            ->deleteFileAfterSend(true);
    }

    public function previewImport(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
        ]);

        $preview = $this->importService->parseAndMatch($request->file('file'));

        return response()->json([
            'status' => true,
            'data' => $preview,
        ]);
    }

    public function commitImport(Request $request): RedirectResponse
    {
        $activeSemester = Semester::query()->where('is_active', true)->first();
        $activeTaId = $activeSemester?->tahun_ajaran_id
            ?? TahunAjaran::query()->where('is_active', true)->value('id')
            ?? TahunAjaran::query()->orderByDesc('tahun_mulai')->value('id');

        $validated = $request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', 'exists:tahun_ajarans,id'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.santri_id' => ['nullable', 'integer', 'exists:santris,id'],
            'rows.*.mustawa_id' => ['nullable', 'integer', 'exists:tahfidz_mustawas,id'],
            'rows.*.muhaffizh_id' => ['nullable', 'integer', 'exists:users,id'],
            'rows.*.total_hafalan_juz' => ['nullable', 'numeric', 'min:0', 'max:30'],
            'rows.*.rincian_hafalan' => ['nullable', 'string', 'max:1000'],
            'rows.*.juz_saat_ini' => ['nullable', 'integer', 'min:1', 'max:30'],
        ]);

        if (! empty($validated['tahun_ajaran_id']) && (int) $validated['tahun_ajaran_id'] !== (int) $activeTaId) {
            return back()->withErrors(['tahun_ajaran_id' => 'Impor halaqah hanya diizinkan pada Tahun Ajaran aktif.']);
        }

        $result = $this->importService->commitImport(
            (int) $activeTaId,
            $validated['rows'],
            $request->user()->id
        );

        return back()->with(
            'success',
            "Impor selesai: {$result['imported']} santri dipetakan ke halaqah ({$result['halaqahs_created']} halaqah baru, {$result['skipped']} dilewati)."
        );
    }
}
