<?php

namespace App\Http\Controllers\Tahfidz;

use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Models\TahfidzMustawa;
use App\Models\TahfidzPengaturan;
use App\Models\TahfidzRaport;
use App\Models\User;
use App\Services\Tahfidz\TahfidzNilaiCalculator;
use Database\Seeders\TahfidzMustawaSeeder;
use Database\Seeders\TahfidzPengaturanSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TahfidzPengaturanController extends Controller
{
    public function __construct(
        private readonly TahfidzNilaiCalculator $calculator,
    ) {}

    public function index(): Response
    {
        if (! TahfidzPengaturan::query()->exists()) {
            (new TahfidzPengaturanSeeder)->run();
        }
        if (! TahfidzMustawa::query()->exists()) {
            (new TahfidzMustawaSeeder)->run();
        }

        $pengaturan = TahfidzPengaturan::query()->with('koordinatorTahfidz:id,nama_lengkap,niy')->firstOrFail();
        $mustawas = TahfidzMustawa::query()->orderBy('urutan')->get();
        $activeSemester = Semester::query()->with('tahunAjaran')->where('is_active', true)->first();

        $asatidzOptions = User::query()
            ->where('is_active', true)
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'niy', 'jabatan', 'role']);

        return Inertia::render('Tahfidz/Pengaturan/Index', [
            'pengaturan' => [
                'id' => $pengaturan->id,
                'koordinator_tahfidz_id' => $pengaturan->koordinator_tahfidz_id,
                'kkm_tahsin_default' => (float) $pengaturan->kkm_tahsin_default,
                'kkm_tahfizh_default' => (float) $pengaturan->kkm_tahfizh_default,
                'tahsin_mode_hitung' => $pengaturan->tahsin_mode_hitung,
                'tahsin_bobot_acak' => (int) $pengaturan->tahsin_bobot_acak,
                'tahsin_bobot_talaqqi' => (int) $pengaturan->tahsin_bobot_talaqqi,
                'tahsin_bobot_lainnya' => (int) $pengaturan->tahsin_bobot_lainnya,
                'tahfizh_bobot_tasmi' => (int) $pengaturan->tahfizh_bobot_tasmi,
                'tahfizh_bobot_munaqosyah' => (int) $pengaturan->tahfizh_bobot_munaqosyah,
                'pembulatan_nilai' => $pengaturan->pembulatan_nilai,
                'mode_periode_kehadiran' => $pengaturan->mode_periode_kehadiran,
                'bulan_kehadiran_aktif' => $pengaturan->bulan_kehadiran_aktif ?? [],
                'sesi_absensi_halaqah' => $pengaturan->resolvedSesiAbsensi(),
                'terlambat_dihitung_hadir' => (bool) $pengaturan->terlambat_dihitung_hadir,
                'ambang_predikat_kehadiran' => $pengaturan->resolvedAmbangPredikat(),
                'sertakan_kelas_13_dan_khatam' => (bool) $pengaturan->sertakan_kelas_13_dan_khatam,
                'judul_raport_tahsin' => $pengaturan->judul_raport_tahsin,
                'judul_raport_tahfidz' => $pengaturan->judul_raport_tahfidz,
                'tampilkan_rekap_setoran' => (bool) $pengaturan->tampilkan_rekap_setoran,
                'tampilkan_riwayat_sertifikat' => (bool) $pengaturan->tampilkan_riwayat_sertifikat,
                'tampilkan_kehadiran_halaqah' => (bool) $pengaturan->tampilkan_kehadiran_halaqah,
                'tampilkan_ttd_mudir' => (bool) $pengaturan->tampilkan_ttd_mudir,
                'tampilkan_ttd_koordinator' => (bool) $pengaturan->tampilkan_ttd_koordinator,
            ],
            'mustawas' => $mustawas->map(fn (TahfidzMustawa $m) => [
                'id' => $m->id,
                'kode' => $m->kode,
                'angka_romawi' => $m->angka_romawi,
                'urutan' => $m->urutan,
                'nama' => $m->nama,
                'tipe' => $m->tipe,
                'kkm_default' => (float) $m->kkm_default,
                'target_juz_min' => $m->target_juz_min,
                'target_juz_max' => $m->target_juz_max,
                'deskripsi' => $m->deskripsi,
                'is_active' => $m->is_active,
            ]),
            'asatidzOptions' => $asatidzOptions,
            'periodeAktif' => $activeSemester ? [
                'tahun_ajaran' => $activeSemester->tahunAjaran?->nama ?? '-',
                'semester' => $activeSemester->nama,
                'kode_angka' => $activeSemester->kode_angka,
            ] : null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'koordinator_tahfidz_id' => ['nullable', 'integer', 'exists:users,id'],
            'kkm_tahsin_default' => ['required', 'numeric', 'min:0', 'max:100'],
            'kkm_tahfizh_default' => ['required', 'numeric', 'min:0', 'max:100'],
            'tahsin_mode_hitung' => ['required', Rule::in(['rata_rata', 'bobot_persen'])],
            'tahsin_bobot_acak' => ['required', 'integer', 'min:0', 'max:100'],
            'tahsin_bobot_talaqqi' => ['required', 'integer', 'min:0', 'max:100'],
            'tahsin_bobot_lainnya' => ['required', 'integer', 'min:0', 'max:100'],
            'tahfizh_bobot_tasmi' => ['required', 'integer', 'min:0', 'max:100'],
            'tahfizh_bobot_munaqosyah' => ['required', 'integer', 'min:0', 'max:100'],
            'pembulatan_nilai' => ['required', Rule::in(['round_integer', 'decimal_2'])],
            'mode_periode_kehadiran' => ['required', Rule::in(['semester', 'triwulan'])],
            'bulan_kehadiran_aktif' => ['nullable', 'array'],
            'bulan_kehadiran_aktif.*' => ['integer', 'min:1', 'max:12'],
            'sesi_absensi_halaqah' => ['nullable', 'array', 'min:1', 'max:8'],
            'sesi_absensi_halaqah.*.kode' => ['required_with:sesi_absensi_halaqah', 'string', 'max:30', 'regex:/^[a-z0-9_]+$/'],
            'sesi_absensi_halaqah.*.label' => ['required_with:sesi_absensi_halaqah', 'string', 'max:60'],
            'terlambat_dihitung_hadir' => ['boolean'],
            'ambang_predikat_kehadiran' => ['nullable', 'array'],
            'ambang_predikat_kehadiran.A.min_persen' => ['nullable', 'integer', 'min:0', 'max:100'],
            'ambang_predikat_kehadiran.A.max_alpa' => ['nullable', 'integer', 'min:0', 'max:365'],
            'ambang_predikat_kehadiran.B.min_persen' => ['nullable', 'integer', 'min:0', 'max:100'],
            'ambang_predikat_kehadiran.B.max_alpa' => ['nullable', 'integer', 'min:0', 'max:365'],
            'ambang_predikat_kehadiran.C.min_persen' => ['nullable', 'integer', 'min:0', 'max:100'],
            'ambang_predikat_kehadiran.C.max_alpa' => ['nullable', 'integer', 'min:0', 'max:365'],
            'sertakan_kelas_13_dan_khatam' => ['boolean'],
            'judul_raport_tahsin' => ['required', 'string', 'max:150'],
            'judul_raport_tahfidz' => ['required', 'string', 'max:150'],
            'tampilkan_rekap_setoran' => ['boolean'],
            'tampilkan_riwayat_sertifikat' => ['boolean'],
            'tampilkan_kehadiran_halaqah' => ['boolean'],
            'tampilkan_ttd_mudir' => ['boolean'],
            'tampilkan_ttd_koordinator' => ['boolean'],
        ]);

        if ($validated['tahsin_mode_hitung'] === 'bobot_persen') {
            $sumTahsin = (int) $validated['tahsin_bobot_acak']
                + (int) $validated['tahsin_bobot_talaqqi']
                + (int) $validated['tahsin_bobot_lainnya'];

            if ($sumTahsin !== 100) {
                return back()->withErrors([
                    'tahsin_bobot_acak' => "Total bobot Tahsin wajib 100% (saat ini {$sumTahsin}%).",
                ])->withInput();
            }
        }

        $sumTahfizh = (int) $validated['tahfizh_bobot_tasmi'] + (int) $validated['tahfizh_bobot_munaqosyah'];
        if ($sumTahfizh !== 100) {
            return back()->withErrors([
                'tahfizh_bobot_tasmi' => "Total bobot Tasmi' + Munaqosyah wajib 100% (saat ini {$sumTahfizh}%).",
            ])->withInput();
        }

        $bulanAktif = array_values(array_unique(array_map('intval', $validated['bulan_kehadiran_aktif'] ?? [])));

        $pengaturan = TahfidzPengaturan::query()->first() ?? new TahfidzPengaturan;

        $sesiPayload = null;
        if (! empty($validated['sesi_absensi_halaqah'])) {
            $seenKode = [];
            $sesiPayload = [];
            foreach ($validated['sesi_absensi_halaqah'] as $item) {
                $kode = strtolower(trim((string) $item['kode']));
                $label = trim((string) $item['label']);
                if ($kode === '' || $label === '' || isset($seenKode[$kode])) {
                    continue;
                }
                $seenKode[$kode] = true;
                $sesiPayload[] = ['kode' => $kode, 'label' => $label];
            }
            if ($sesiPayload === []) {
                return back()->withErrors([
                    'sesi_absensi_halaqah' => 'Minimal harus ada 1 sesi absensi halaqah yang unik.',
                ])->withInput();
            }
        }

        $ambangPayload = null;
        if (array_key_exists('ambang_predikat_kehadiran', $validated) && is_array($validated['ambang_predikat_kehadiran'])) {
            $defaults = $pengaturan->resolvedAmbangPredikat();
            $ambangPayload = [];
            foreach (['A', 'B', 'C'] as $grade) {
                $inputRow = $validated['ambang_predikat_kehadiran'][$grade] ?? [];
                $minPersen = isset($inputRow['min_persen']) && $inputRow['min_persen'] !== ''
                    ? (int) $inputRow['min_persen']
                    : $defaults[$grade]['min_persen'];
                $maxAlpa = array_key_exists('max_alpa', $inputRow)
                    ? ($inputRow['max_alpa'] === null || $inputRow['max_alpa'] === '' ? null : (int) $inputRow['max_alpa'])
                    : $defaults[$grade]['max_alpa'];
                $ambangPayload[$grade] = [
                    'min_persen' => $minPersen,
                    'max_alpa' => $maxAlpa,
                ];
            }

            if (
                $ambangPayload['A']['min_persen'] < $ambangPayload['B']['min_persen']
                || $ambangPayload['B']['min_persen'] < $ambangPayload['C']['min_persen']
            ) {
                return back()->withErrors([
                    'ambang_predikat_kehadiran' => 'Ambang persentase minimal harus berurutan (A ≥ B ≥ C).',
                ])->withInput();
            }
        }

        $pengaturan->fill([
            ...$validated,
            'bulan_kehadiran_aktif' => $bulanAktif === [] ? null : $bulanAktif,
            'sesi_absensi_halaqah' => $sesiPayload ?? ($pengaturan->sesi_absensi_halaqah ?: TahfidzPengaturan::defaultSesiAbsensi()),
            'terlambat_dihitung_hadir' => $request->has('terlambat_dihitung_hadir')
                ? $request->boolean('terlambat_dihitung_hadir')
                : ($pengaturan->exists ? (bool) $pengaturan->terlambat_dihitung_hadir : true),
            'ambang_predikat_kehadiran' => $ambangPayload ?? ($pengaturan->ambang_predikat_kehadiran ?: TahfidzPengaturan::defaultAmbangPredikat()),
            'updated_by' => $request->user()->id,
        ]);
        $pengaturan->save();

        $this->recalculateOpenDraftRaports($pengaturan, $request->user()->id);

        return back()->with('success', 'Pengaturan modul Tahfidz & Tahsin berhasil disimpan.');
    }

    public function updateMustawas(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'exists:tahfidz_mustawas,id'],
            'items.*.nama' => ['required', 'string', 'max:100'],
            'items.*.kkm_default' => ['required', 'numeric', 'min:0', 'max:100'],
            'items.*.is_active' => ['boolean'],
        ]);

        DB::transaction(function () use ($validated): void {
            foreach ($validated['items'] as $row) {
                TahfidzMustawa::query()
                    ->where('id', $row['id'])
                    ->update([
                        'nama' => trim($row['nama']),
                        'kkm_default' => $row['kkm_default'],
                        'is_active' => (bool) ($row['is_active'] ?? true),
                    ]);
            }
        });

        $pengaturan = TahfidzPengaturan::query()->first();
        if ($pengaturan) {
            $this->recalculateOpenDraftRaports($pengaturan, $request->user()->id);
        }

        return back()->with('success', 'Master Mustawa dan KKM per Mustawa berhasil diperbarui.');
    }

    private function recalculateOpenDraftRaports(TahfidzPengaturan $pengaturan, int $actorId): void
    {
        TahfidzRaport::query()
            ->where('status', 'draft')
            ->whereHas('semester', fn ($q) => $q->where('is_locked', false))
            ->get()
            ->each(function (TahfidzRaport $raport) use ($pengaturan, $actorId): void {
                $this->calculator->recalculateRaport($raport, $pengaturan, $actorId);
            });
    }
}
