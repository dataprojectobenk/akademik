<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreSantriRequest;
use App\Http\Requests\Master\UpdateSantriRequest;
use App\Models\Kelas;
use App\Models\KelasSantri;
use App\Models\Santri;
use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SantriController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $semesterAktif = Semester::query()->with('tahunAjaran')->where('is_active', true)->first();

        $isGlobalSantriViewer = $user->hasAnyRole(['super_admin', 'mudir', 'pj_tahfidz', 'kesehatan', 'staff_tu', 'musyrif'])
            || $user->hasPermission('santri.manage');
        $hasScopedRole = ! $isGlobalSantriViewer && $user->hasAnyRole(['wali_kelas', 'pengampu_tahfidz']);

        $kelasQuery = Kelas::query()->orderBy('tingkat_kelas')->orderBy('nama_kelas');
        if ($semesterAktif) {
            $kelasQuery->where('tahun_ajaran_id', $semesterAktif->tahun_ajaran_id);
        }
        if ($hasScopedRole) {
            $kelasQuery->where(function ($q) use ($user, $semesterAktif): void {
                $hasCondition = false;
                if ($user->hasRole('wali_kelas')) {
                    $q->where('wali_kelas_id', $user->id);
                    $hasCondition = true;
                }
                if ($user->hasRole('pengampu_tahfidz')) {
                    $method = $hasCondition ? 'orWhereHas' : 'whereHas';
                    $q->{$method}('kelasSantris', function ($kq) use ($user, $semesterAktif): void {
                        $kq->where('status', 'aktif')
                            ->whereHas('santri.tahfidzHalaqahSantris', function ($hq) use ($user, $semesterAktif): void {
                                $hq->where('is_active', true)
                                    ->whereHas('halaqah', function ($q2) use ($user, $semesterAktif): void {
                                        $q2->where('muhaffizh_id', $user->id);
                                        if ($semesterAktif) {
                                            $q2->where('tahun_ajaran_id', $semesterAktif->tahun_ajaran_id);
                                        }
                                    });
                            });
                    });
                }
            });
        }
        $kelasOptions = $kelasQuery->get(['id', 'nama_kelas', 'jenis_kelamin', 'jenjang', 'tingkat_kelas']);

        $search = trim((string) $request->string('q'));
        $kelasFilter = $request->input('kelas_id');
        $statusFilter = $request->input('status_santri');
        $canManage = $user->hasPermission('santri.manage');
        $isArchive = $canManage && $request->boolean('arsip');
        $perPage = in_array((int) $request->input('per_page', 15), [10, 15, 25, 50, 100], true)
            ? (int) $request->input('per_page', 15)
            : 15;

        $santriQuery = ($isArchive ? Santri::onlyTrashed() : Santri::query())
            ->withExists('raports')
            ->with([
                'orangTua',
                'kelasSantris' => fn ($q) => $q->where('status', 'aktif')->with('kelas:id,nama_kelas,jenjang,tingkat_kelas'),
            ]);

        if ($hasScopedRole) {
            $waliKelasIds = $user->hasRole('wali_kelas')
                ? $kelasOptions->filter(fn ($k) => true)->pluck('id')
                : collect();

            if ($user->hasRole('wali_kelas')) {
                $waliKelasIds = Kelas::query()
                    ->where('wali_kelas_id', $user->id)
                    ->when($semesterAktif, fn ($q) => $q->where('tahun_ajaran_id', $semesterAktif->tahun_ajaran_id))
                    ->pluck('id');
            }

            $santriQuery->where(function ($q) use ($user, $semesterAktif, $waliKelasIds): void {
                $hasCondition = false;
                if ($user->hasRole('wali_kelas')) {
                    $q->whereHas('kelasSantris', fn ($kq) => $kq->whereIn('kelas_id', $waliKelasIds)->where('status', 'aktif'));
                    $hasCondition = true;
                }
                if ($user->hasRole('pengampu_tahfidz')) {
                    $method = $hasCondition ? 'orWhereHas' : 'whereHas';
                    $q->{$method}('tahfidzHalaqahSantris', function ($hq) use ($user, $semesterAktif): void {
                        $hq->where('is_active', true)
                            ->whereHas('halaqah', function ($q2) use ($user, $semesterAktif): void {
                                $q2->where('muhaffizh_id', $user->id);
                                if ($semesterAktif) {
                                    $q2->where('tahun_ajaran_id', $semesterAktif->tahun_ajaran_id);
                                }
                            });
                    });
                }
            });
        }

        if ($search !== '') {
            $santriQuery->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nis', 'like', "%{$search}%")
                    ->orWhere('nisn', 'like', "%{$search}%");
            });
        }

        if ($kelasFilter !== null && $kelasFilter !== '' && $kelasFilter !== 'all') {
            if ($kelasFilter === 'unassigned') {
                $santriQuery->whereDoesntHave('kelasSantris', fn ($q) => $q->where('status', 'aktif'));
            } else {
                $santriQuery->whereHas('kelasSantris', fn ($q) => $q->where('kelas_id', (int) $kelasFilter)->where('status', 'aktif'));
            }
        }

        if ($statusFilter !== null && $statusFilter !== '' && $statusFilter !== 'all') {
            $santriQuery->where('status_santri', $statusFilter);
        }

        $santris = $santriQuery
            ->orderBy('nama_lengkap')
            ->paginate($perPage)
            ->withQueryString()
            ->through(function (Santri $santri) {
                $activeAssignment = $santri->kelasSantris->first();

                return [
                    'id' => $santri->id,
                    'nis' => $santri->nis,
                    'nisn' => $santri->nisn,
                    'nama_lengkap' => $santri->nama_lengkap,
                    'tempat_lahir' => $santri->tempat_lahir,
                    'tanggal_lahir' => $santri->tanggal_lahir?->format('Y-m-d'),
                    'jenis_kelamin' => $santri->jenis_kelamin,
                    'agama' => $santri->agama,
                    'pendidikan_sebelumnya' => $santri->pendidikan_sebelumnya,
                    'alamat' => $santri->alamat,
                    'jenjang_aktif' => $santri->jenjang_aktif,
                    'tingkat_kelas_aktif' => $santri->tingkat_kelas_aktif,
                    'status_santri' => $santri->status_santri,
                    'kelas_id' => $activeAssignment?->kelas_id,
                    'nama_kelas' => $activeAssignment?->kelas?->nama_kelas,
                    'has_raports' => (bool) $santri->raports_exists,
                    'deleted_at' => $santri->deleted_at?->format('Y-m-d H:i'),
                    'orang_tua' => $santri->orangTua ? [
                        'nama_ayah' => $santri->orangTua->nama_ayah,
                        'profesi_ayah' => $santri->orangTua->profesi_ayah,
                        'alamat_ayah' => $santri->orangTua->alamat_ayah,
                        'nama_ibu' => $santri->orangTua->nama_ibu,
                        'profesi_ibu' => $santri->orangTua->profesi_ibu,
                        'alamat_ibu' => $santri->orangTua->alamat_ibu,
                        'nama_wali' => $santri->orangTua->nama_wali,
                        'profesi_wali' => $santri->orangTua->profesi_wali,
                        'alamat_wali' => $santri->orangTua->alamat_wali,
                        'no_hp_orang_tua' => $santri->orangTua->no_hp_orang_tua,
                    ] : null,
                ];
            });

        return Inertia::render('Master/Santri/Index', [
            'santris' => $santris,
            'kelasOptions' => $kelasOptions,
            'filters' => [
                'q' => $search,
                'kelas_id' => $kelasFilter ?: 'all',
                'status_santri' => $statusFilter ?: 'all',
                'per_page' => $perPage,
                'arsip' => $isArchive,
            ],
            'archivedCount' => $canManage ? Santri::onlyTrashed()->count() : 0,
            'canManage' => $canManage,
            'periodeAktif' => $semesterAktif ? [
                'tahun_ajaran' => $semesterAktif->tahunAjaran?->nama ?? '-',
                'semester' => $semesterAktif->nama,
            ] : null,
        ]);
    }

    public function store(StoreSantriRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated) {
            $isPengabdian = ($validated['jenjang_aktif'] ?? null) === 'pengabdian';
            $kelas = ! $isPengabdian && ! empty($validated['kelas_id'])
                ? Kelas::query()->find($validated['kelas_id'])
                : null;

            $santri = Santri::query()->create([
                'nis' => trim($validated['nis']),
                'nisn' => trim($validated['nisn']),
                'nama_lengkap' => trim($validated['nama_lengkap']),
                'tempat_lahir' => $this->nullIfEmpty($validated['tempat_lahir'] ?? null),
                'tanggal_lahir' => $validated['tanggal_lahir'] ?? null,
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'agama' => $this->nullIfEmpty($validated['agama'] ?? null) ?? 'Islam',
                'pendidikan_sebelumnya' => $this->nullIfEmpty($validated['pendidikan_sebelumnya'] ?? null),
                'alamat' => $this->nullIfEmpty($validated['alamat'] ?? null),
                'jenjang_aktif' => $isPengabdian ? 'pengabdian' : $kelas?->jenjang,
                'tingkat_kelas_aktif' => $isPengabdian ? 13 : $kelas?->tingkat_kelas,
                'status_santri' => $validated['status_santri'],
            ]);

            $this->upsertOrangTua($santri, $validated);

            if ($kelas) {
                $this->assignToKelas($santri, $kelas);
            }
        });

        return back()->with('success', 'Data santri berhasil ditambahkan.');
    }

    public function update(UpdateSantriRequest $request, Santri $santri): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($santri, $validated) {
            $isPengabdian = ($validated['jenjang_aktif'] ?? null) === 'pengabdian';
            $kelas = ! $isPengabdian && ! empty($validated['kelas_id'])
                ? Kelas::query()->find($validated['kelas_id'])
                : null;

            $santri->update([
                'nis' => trim($validated['nis']),
                'nisn' => trim($validated['nisn']),
                'nama_lengkap' => trim($validated['nama_lengkap']),
                'tempat_lahir' => $this->nullIfEmpty($validated['tempat_lahir'] ?? null),
                'tanggal_lahir' => $validated['tanggal_lahir'] ?? null,
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'agama' => $this->nullIfEmpty($validated['agama'] ?? null) ?? 'Islam',
                'pendidikan_sebelumnya' => $this->nullIfEmpty($validated['pendidikan_sebelumnya'] ?? null),
                'alamat' => $this->nullIfEmpty($validated['alamat'] ?? null),
                'jenjang_aktif' => $isPengabdian ? 'pengabdian' : ($kelas ? $kelas->jenjang : ($santri->jenjang_aktif === 'pengabdian' ? null : $santri->jenjang_aktif)),
                'tingkat_kelas_aktif' => $isPengabdian ? 13 : ($kelas ? $kelas->tingkat_kelas : ($santri->jenjang_aktif === 'pengabdian' ? null : $santri->tingkat_kelas_aktif)),
                'status_santri' => $validated['status_santri'],
            ]);

            $this->upsertOrangTua($santri, $validated);

            if ($isPengabdian) {
                KelasSantri::query()
                    ->where('santri_id', $santri->id)
                    ->where('status', 'aktif')
                    ->update(['status' => 'lulus']);
            } elseif ($kelas) {
                $this->assignToKelas($santri, $kelas);
            }
        });

        return back()->with('success', 'Data santri berhasil diperbarui.');
    }

    public function destroy(Santri $santri): RedirectResponse
    {
        $santri->delete();

        return back()->with('success', 'Data santri berhasil diarsipkan.');
    }

    public function restore(int $santri): RedirectResponse
    {
        $record = Santri::onlyTrashed()->findOrFail($santri);
        $record->restore();

        return back()->with('success', "Data santri {$record->nama_lengkap} berhasil dipulihkan dari arsip.");
    }

    public function forceDestroy(int $santri): RedirectResponse
    {
        $record = Santri::withTrashed()->findOrFail($santri);

        if ($record->raports()->exists()) {
            return back()->with('error', "Santri {$record->nama_lengkap} tidak dapat dihapus permanen karena sudah memiliki data raport. Gunakan Arsipkan.");
        }

        $nama = $record->nama_lengkap;
        $nis = $record->nis;
        $record->forceDelete();

        return back()->with('success', "Data santri {$nama} (NIS {$nis}) berhasil dihapus permanen.");
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function upsertOrangTua(Santri $santri, array $data): void
    {
        $fields = [
            'nama_ayah' => $this->nullIfEmpty($data['nama_ayah'] ?? null),
            'profesi_ayah' => $this->nullIfEmpty($data['profesi_ayah'] ?? null),
            'alamat_ayah' => $this->nullIfEmpty($data['alamat_ayah'] ?? null),
            'nama_ibu' => $this->nullIfEmpty($data['nama_ibu'] ?? null),
            'profesi_ibu' => $this->nullIfEmpty($data['profesi_ibu'] ?? null),
            'alamat_ibu' => $this->nullIfEmpty($data['alamat_ibu'] ?? null),
            'nama_wali' => $this->nullIfEmpty($data['nama_wali'] ?? null),
            'profesi_wali' => $this->nullIfEmpty($data['profesi_wali'] ?? null),
            'alamat_wali' => $this->nullIfEmpty($data['alamat_wali'] ?? null),
            'no_hp_orang_tua' => $this->nullIfEmpty($data['no_hp_orang_tua'] ?? null),
        ];

        if (array_filter($fields, fn ($v) => $v !== null) === [] && ! $santri->orangTua()->exists()) {
            return;
        }

        $santri->orangTua()->updateOrCreate(['santri_id' => $santri->id], $fields);
    }

    private function assignToKelas(Santri $santri, Kelas $kelas): void
    {
        KelasSantri::query()
            ->where('santri_id', $santri->id)
            ->where('kelas_id', '!=', $kelas->id)
            ->where('status', 'aktif')
            ->update(['status' => 'naik_kelas']);

        KelasSantri::query()->updateOrCreate(
            ['kelas_id' => $kelas->id, 'santri_id' => $santri->id],
            ['status' => 'aktif']
        );
    }

    private function nullIfEmpty(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }
}
