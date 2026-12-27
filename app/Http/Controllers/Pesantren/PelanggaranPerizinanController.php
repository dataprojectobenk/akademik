<?php

namespace App\Http\Controllers\Pesantren;

use App\Enums\Pesantren\JenisPerizinan;
use App\Enums\Pesantren\StatusPelanggaran;
use App\Enums\Pesantren\StatusPerizinan;
use App\Enums\Pesantren\TingkatPelanggaran;
use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\KelasSantri;
use App\Models\PesantrenPelanggaran;
use App\Models\PesantrenPelanggaranKategori;
use App\Models\PesantrenPerizinan;
use App\Models\Santri;
use App\Models\Semester;
use App\Models\User;
use App\Services\Pesantren\PelanggaranPerizinanService;
use App\Services\Raport\RaportWorkspaceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PelanggaranPerizinanController extends Controller
{
    public function __construct(
        private readonly RaportWorkspaceService $workspace,
        private readonly PelanggaranPerizinanService $service,
    ) {}

    public function index(Request $request): Response
    {
        $payload = $this->buildPayload($request);

        return Inertia::render('Pesantren/Pelanggaran/Index', $payload);
    }

    public function storePelanggaran(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeWrite($user);

        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'santri_id' => ['required', 'integer', 'exists:santris,id'],
            'kategori_id' => ['nullable', 'integer', 'exists:pesantren_pelanggaran_kategoris,id'],
            'tanggal' => ['required', 'date'],
            'tingkat' => ['nullable', Rule::in(array_column(TingkatPelanggaran::cases(), 'value'))],
            'poin' => ['nullable', 'integer', 'min:0', 'max:500'],
            'uraian' => ['required', 'string', 'max:2000'],
            'tindakan_pembinaan' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', Rule::in(array_column(StatusPelanggaran::cases(), 'value'))],
        ]);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Pencatatan pelanggaran');
        $validated['semester_id'] = $semester->id;
        $santri = Santri::query()->findOrFail($validated['santri_id']);
        $this->authorizeSantriScope($user, $santri, $semester);

        $record = $this->service->recordPelanggaran($validated, $user->id);

        return back()->with('success', "Catatan pelanggaran {$santri->nama_lengkap} ({$record->poin} poin) berhasil disimpan.");
    }

    public function updatePelanggaranStatus(Request $request, PesantrenPelanggaran $pelanggaran): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeWrite($user);

        $pelanggaran->loadMissing(['santri', 'semester']);
        $this->workspace->resolveActiveSemesterOrFail($pelanggaran->semester_id, 'Pembaruan status pelanggaran');
        if ($pelanggaran->santri && $pelanggaran->semester) {
            $this->authorizeSantriScope($user, $pelanggaran->santri, $pelanggaran->semester);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(array_column(StatusPelanggaran::cases(), 'value'))],
            'tindakan_pembinaan' => ['nullable', 'string', 'max:1000'],
            'catatan_penyelesaian' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->service->updatePelanggaranStatus(
            $pelanggaran,
            $validated['status'],
            $validated['tindakan_pembinaan'] ?? null,
            $validated['catatan_penyelesaian'] ?? null,
            $user->id,
        );

        return back()->with('success', "Status pembinaan {$pelanggaran->santri?->nama_lengkap} diperbarui.");
    }

    public function destroyPelanggaran(Request $request, PesantrenPelanggaran $pelanggaran): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeWrite($user);

        $pelanggaran->loadMissing(['santri', 'semester']);
        $this->workspace->resolveActiveSemesterOrFail($pelanggaran->semester_id, 'Penghapusan catatan pelanggaran');
        if ($pelanggaran->santri && $pelanggaran->semester) {
            $this->authorizeSantriScope($user, $pelanggaran->santri, $pelanggaran->semester);
        }

        $nama = $pelanggaran->santri?->nama_lengkap ?? 'santri';
        $pelanggaran->delete();

        return back()->with('success', "Catatan pelanggaran {$nama} berhasil dihapus.");
    }

    public function storePerizinan(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeWrite($user);

        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'santri_id' => ['required', 'integer', 'exists:santris,id'],
            'jenis_izin' => ['required', Rule::in(array_column(JenisPerizinan::cases(), 'value'))],
            'keperluan' => ['required', 'string', 'max:255'],
            'penjemput' => ['nullable', 'string', 'max:150'],
            'no_hp_penjemput' => ['nullable', 'string', 'max:30'],
            'tanggal_keluar' => ['required', 'date'],
            'jam_keluar' => ['nullable', 'string', 'max:10'],
            'estimasi_kembali' => ['required', 'date'],
            'jam_estimasi_kembali' => ['nullable', 'string', 'max:10'],
            'status' => ['nullable', Rule::in([
                StatusPerizinan::Menunggu->value,
                StatusPerizinan::Disetujui->value,
                StatusPerizinan::Keluar->value,
            ])],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Pencatatan perizinan');
        $validated['semester_id'] = $semester->id;
        $santri = Santri::query()->findOrFail($validated['santri_id']);
        $this->authorizeSantriScope($user, $santri, $semester);

        $this->service->recordPerizinan($validated, $user->id);

        return back()->with('success', "Perizinan untuk {$santri->nama_lengkap} berhasil dicatat.");
    }

    public function verifyPerizinan(Request $request, PesantrenPerizinan $perizinan): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeWrite($user);

        $perizinan->loadMissing(['santri', 'semester']);
        $this->workspace->resolveActiveSemesterOrFail($perizinan->semester_id, 'Verifikasi perizinan');
        if ($perizinan->santri && $perizinan->semester) {
            $this->authorizeSantriScope($user, $perizinan->santri, $perizinan->semester);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in([
                StatusPerizinan::Disetujui->value,
                StatusPerizinan::Keluar->value,
                StatusPerizinan::Ditolak->value,
            ])],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->service->verifyPerizinan(
            $perizinan,
            $validated['status'],
            $validated['catatan'] ?? null,
            $user->id,
        );

        return back()->with('success', "Status perizinan {$perizinan->santri?->nama_lengkap} diperbarui.");
    }

    public function returnPerizinan(Request $request, PesantrenPerizinan $perizinan): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeWrite($user);

        $perizinan->loadMissing(['santri', 'semester']);
        $this->workspace->resolveActiveSemesterOrFail($perizinan->semester_id, 'Pencatatan kepulangan santri');
        if ($perizinan->santri && $perizinan->semester) {
            $this->authorizeSantriScope($user, $perizinan->santri, $perizinan->semester);
        }

        $validated = $request->validate([
            'waktu_kembali_aktual' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $updated = $this->service->markPerizinanReturned(
            $perizinan,
            $validated['waktu_kembali_aktual'],
            $validated['catatan'] ?? null,
            $user->id,
        );

        $statusLabel = $updated->status === StatusPerizinan::Terlambat
            ? 'tercatat KEMBALI TERLAMBAT'
            : 'tercatat sudah kembali tepat waktu';

        return back()->with('success', "{$perizinan->santri?->nama_lengkap} {$statusLabel}.");
    }

    public function storeKategori(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeKategoriWrite($user);

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:pesantren_pelanggaran_kategoris,kode'],
            'nama' => ['required', 'string', 'max:150'],
            'tingkat' => ['required', Rule::in(array_column(TingkatPelanggaran::cases(), 'value'))],
            'poin' => ['required', 'integer', 'min:0', 'max:500'],
            'tindakan_bawaan' => ['nullable', 'string', 'max:255'],
        ]);

        $nextUrutan = ((int) PesantrenPelanggaranKategori::query()->max('urutan')) + 1;

        PesantrenPelanggaranKategori::query()->create([
            'kode' => strtoupper(trim($validated['kode'])),
            'nama' => trim($validated['nama']),
            'tingkat' => $validated['tingkat'],
            'poin' => (int) $validated['poin'],
            'tindakan_bawaan' => trim((string) ($validated['tindakan_bawaan'] ?? '')) ?: null,
            'is_active' => true,
            'urutan' => $nextUrutan,
        ]);

        return back()->with('success', 'Kategori pelanggaran tata tertib berhasil ditambahkan.');
    }

    public function updateKategori(Request $request, PesantrenPelanggaranKategori $kategori): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeKategoriWrite($user);

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('pesantren_pelanggaran_kategoris', 'kode')->ignore($kategori->id)],
            'nama' => ['required', 'string', 'max:150'],
            'tingkat' => ['required', Rule::in(array_column(TingkatPelanggaran::cases(), 'value'))],
            'poin' => ['required', 'integer', 'min:0', 'max:500'],
            'tindakan_bawaan' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        $kategori->update([
            'kode' => strtoupper(trim($validated['kode'])),
            'nama' => trim($validated['nama']),
            'tingkat' => $validated['tingkat'],
            'poin' => (int) $validated['poin'],
            'tindakan_bawaan' => trim((string) ($validated['tindakan_bawaan'] ?? '')) ?: null,
            'is_active' => (bool) ($validated['is_active'] ?? $kategori->is_active),
        ]);

        return back()->with('success', "Kategori {$kategori->kode} berhasil diperbarui.");
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $payload = $this->buildPayload($request);
        $semester = Semester::query()->with('tahunAjaran')->findOrFail((int) $payload['selectedSemester']['id']);

        $path = $this->service->generateWorkbook(
            semester: $semester,
            pelanggaranRows: $payload['pelanggaranRows'],
            poinRows: $payload['poinRows'],
            perizinanRows: $payload['perizinanRows'],
        );

        $slug = Str::slug("{$semester->nama}-{$semester->tahunAjaran?->nama}");

        return response()
            ->download($path, "pelanggaran-dan-perizinan-{$slug}.xlsx", [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPayload(Request $request): array
    {
        /** @var User $user */
        $user = $request->user();
        $period = $this->workspace->resolvePeriod($request);
        $semester = $period['selectedSemester'];

        $isGlobalViewer = $user->isSuperAdmin() || $user->hasAnyRole(['mudir', 'musyrif']);
        $waliKelasIds = collect();

        if (! $isGlobalViewer && $user->hasRole('wali_kelas') && $semester) {
            $waliKelasIds = Kelas::query()
                ->where('tahun_ajaran_id', $semester->tahun_ajaran_id)
                ->where('wali_kelas_id', $user->id)
                ->pluck('id');
        }

        $kelasOptions = $semester
            ? Kelas::query()
                ->where('tahun_ajaran_id', $semester->tahun_ajaran_id)
                ->when(! $isGlobalViewer, fn ($q) => $q->whereIn('id', $waliKelasIds->all() ?: [0]))
                ->orderBy('tingkat_kelas')
                ->orderBy('nama_kelas')
                ->get(['id', 'nama_kelas', 'jenis_kelamin'])
            : collect();

        $kelasFilter = $request->integer('kelas_id') ?: null;
        $search = trim((string) $request->query('q', ''));

        $scopedSantriIds = null;
        if (! $isGlobalViewer) {
            $scopedSantriIds = KelasSantri::query()
                ->whereIn('kelas_id', $waliKelasIds->all() ?: [0])
                ->where('status', 'aktif')
                ->pluck('santri_id')
                ->unique()
                ->values()
                ->all();
        }
        if ($kelasFilter !== null) {
            $kelasSantriIds = KelasSantri::query()
                ->where('kelas_id', $kelasFilter)
                ->where('status', 'aktif')
                ->pluck('santri_id')
                ->all();
            $scopedSantriIds = $scopedSantriIds !== null
                ? array_values(array_intersect($scopedSantriIds, $kelasSantriIds))
                : $kelasSantriIds;
        }

        $pelanggarans = $semester
            ? PesantrenPelanggaran::query()
                ->with([
                    'santri:id,nis,nama_lengkap,jenis_kelamin',
                    'santri.kelasSantris' => fn ($q) => $q->where('status', 'aktif')->with('kelas:id,nama_kelas'),
                    'kategori:id,kode,nama,tingkat,poin',
                    'pencatat:id,nama_lengkap',
                    'penyelesai:id,nama_lengkap',
                ])
                ->where('semester_id', $semester->id)
                ->when($scopedSantriIds !== null, fn ($q) => $q->whereIn('santri_id', $scopedSantriIds ?: [0]))
                ->when($search !== '', function ($q) use ($search): void {
                    $q->whereHas('santri', function ($sq) use ($search): void {
                        $sq->where('nama_lengkap', 'like', "%{$search}%")
                            ->orWhere('nis', 'like', "%{$search}%");
                    });
                })
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->get()
            : collect();

        $perizinans = $semester
            ? PesantrenPerizinan::query()
                ->with([
                    'santri:id,nis,nama_lengkap,jenis_kelamin',
                    'santri.kelasSantris' => fn ($q) => $q->where('status', 'aktif')->with('kelas:id,nama_kelas'),
                    'pengaju:id,nama_lengkap',
                    'penyetuju:id,nama_lengkap',
                    'pencatatKembali:id,nama_lengkap',
                ])
                ->where('semester_id', $semester->id)
                ->when($scopedSantriIds !== null, fn ($q) => $q->whereIn('santri_id', $scopedSantriIds ?: [0]))
                ->when($search !== '', function ($q) use ($search): void {
                    $q->whereHas('santri', function ($sq) use ($search): void {
                        $sq->where('nama_lengkap', 'like', "%{$search}%")
                            ->orWhere('nis', 'like', "%{$search}%");
                    });
                })
                ->orderByDesc('tanggal_keluar')
                ->orderByDesc('id')
                ->get()
            : collect();

        $pelanggaranRows = $pelanggarans->map(function (PesantrenPelanggaran $p): array {
            $tingkat = $p->tingkat instanceof TingkatPelanggaran ? $p->tingkat : TingkatPelanggaran::tryFrom((string) $p->tingkat);
            $status = $p->status instanceof StatusPelanggaran ? $p->status : StatusPelanggaran::tryFrom((string) $p->status);

            return [
                'id' => $p->id,
                'santri_id' => $p->santri_id,
                'nis' => $p->santri?->nis ?? '-',
                'nama_lengkap' => $p->santri?->nama_lengkap ?? '-',
                'kelas_nama' => $p->santri?->kelasSantris?->first()?->kelas?->nama_kelas ?? '-',
                'kategori_id' => $p->kategori_id,
                'kategori_nama' => $p->kategori ? "{$p->kategori->kode} · {$p->kategori->nama}" : 'Pelanggaran Lainnya',
                'tanggal' => $p->tanggal->format('Y-m-d'),
                'tingkat' => $tingkat?->value ?? (string) $p->tingkat,
                'tingkat_label' => $tingkat?->label() ?? (string) $p->tingkat,
                'poin' => (int) $p->poin,
                'uraian' => $p->uraian,
                'tindakan_pembinaan' => $p->tindakan_pembinaan,
                'status' => $status?->value ?? (string) $p->status,
                'status_label' => $status?->label() ?? (string) $p->status,
                'catatan_penyelesaian' => $p->catatan_penyelesaian,
                'pencatat_nama' => $p->pencatat?->nama_lengkap ?? '-',
                'penyelesai_nama' => $p->penyelesai?->nama_lengkap,
                'selesai_at' => $p->selesai_at?->format('d/m/Y H:i'),
            ];
        })->values()->all();

        $poinRows = $this->service->buildPoinSummary($pelanggarans);

        $perizinanRows = $perizinans->map(function (PesantrenPerizinan $i): array {
            $jenis = $i->jenis_izin instanceof JenisPerizinan ? $i->jenis_izin : JenisPerizinan::tryFrom((string) $i->jenis_izin);
            $status = $i->status instanceof StatusPerizinan ? $i->status : StatusPerizinan::tryFrom((string) $i->status);
            $isOverdue = $this->service->isCurrentlyOverdue($i);

            return [
                'id' => $i->id,
                'santri_id' => $i->santri_id,
                'nis' => $i->santri?->nis ?? '-',
                'nama_lengkap' => $i->santri?->nama_lengkap ?? '-',
                'kelas_nama' => $i->santri?->kelasSantris?->first()?->kelas?->nama_kelas ?? '-',
                'jenis_izin' => $jenis?->value ?? (string) $i->jenis_izin,
                'jenis_izin_label' => $jenis?->label() ?? (string) $i->jenis_izin,
                'keperluan' => $i->keperluan,
                'penjemput' => $i->penjemput,
                'no_hp_penjemput' => $i->no_hp_penjemput,
                'tanggal_keluar' => $i->tanggal_keluar->format('Y-m-d'),
                'jam_keluar' => $i->jam_keluar,
                'estimasi_kembali' => $i->estimasi_kembali->format('Y-m-d'),
                'jam_estimasi_kembali' => $i->jam_estimasi_kembali,
                'status' => $status?->value ?? (string) $i->status,
                'status_label' => $status?->label() ?? (string) $i->status,
                'is_overdue' => $isOverdue,
                'tanggal_kembali_aktual' => $i->tanggal_kembali_aktual?->format('Y-m-d\TH:i'),
                'tanggal_kembali_aktual_label' => $i->tanggal_kembali_aktual?->format('d/m/Y H:i'),
                'catatan' => $i->catatan,
                'pengaju_nama' => $i->pengaju?->nama_lengkap ?? '-',
                'penyetuju_nama' => $i->penyetuju?->nama_lengkap,
                'pencatat_kembali_nama' => $i->pencatatKembali?->nama_lengkap,
            ];
        })->values()->all();

        $canManage = $this->canWrite($user);
        $canManageKategori = $this->canWriteKategori($user);

        $santriOptions = $canManage
            ? Santri::query()
                ->with(['kelasSantris' => fn ($q) => $q->where('status', 'aktif')->with('kelas:id,nama_kelas')])
                ->where('status_santri', 'aktif')
                ->when(! $isGlobalViewer, fn ($q) => $q->whereIn('id', $scopedSantriIds ?: [0]))
                ->orderBy('nama_lengkap')
                ->get(['id', 'nis', 'nama_lengkap'])
                ->map(fn (Santri $s) => [
                    'id' => $s->id,
                    'nis' => $s->nis,
                    'nama_lengkap' => $s->nama_lengkap,
                    'kelas_nama' => $s->kelasSantris?->first()?->kelas?->nama_kelas ?? '-',
                ])
                ->values()
            : collect();

        $kategoris = PesantrenPelanggaranKategori::query()
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->map(fn (PesantrenPelanggaranKategori $k) => [
                'id' => $k->id,
                'kode' => $k->kode,
                'nama' => $k->nama,
                'tingkat' => $k->tingkat instanceof TingkatPelanggaran ? $k->tingkat->value : (string) $k->tingkat,
                'tingkat_label' => $k->tingkat instanceof TingkatPelanggaran ? $k->tingkat->label() : (string) $k->tingkat,
                'poin' => (int) $k->poin,
                'tindakan_bawaan' => $k->tindakan_bawaan,
                'is_active' => (bool) $k->is_active,
            ])
            ->values();

        $dalamPembinaanCount = collect($pelanggaranRows)
            ->where('status', '!=', StatusPelanggaran::Selesai->value)
            ->count();
        $sedangIzinCount = collect($perizinanRows)
            ->where('status', StatusPerizinan::Keluar->value)
            ->count();
        $terlambatCount = collect($perizinanRows)
            ->filter(fn (array $r): bool => $r['is_overdue'] || $r['status'] === StatusPerizinan::Terlambat->value)
            ->count();

        return [
            ...$this->workspace->serializePeriodProps($period['semesters'], $semester, $period['activeSemester']),
            'kelasOptions' => $kelasOptions->values(),
            'activeKelasId' => $kelasFilter ? (string) $kelasFilter : 'all',
            'searchQuery' => $search,
            'today' => now()->format('Y-m-d'),
            'nowDatetime' => now()->format('Y-m-d\TH:i'),
            'pelanggaranRows' => $pelanggaranRows,
            'poinRows' => $poinRows,
            'perizinanRows' => $perizinanRows,
            'kategoris' => $kategoris,
            'santriOptions' => $santriOptions,
            'canManage' => $canManage,
            'canManageKategori' => $canManageKategori,
            'summary' => [
                'total_kasus' => count($pelanggaranRows),
                'dalam_pembinaan' => $dalamPembinaanCount,
                'sedang_keluar' => $sedangIzinCount,
                'terlambat_count' => $terlambatCount,
            ],
        ];
    }

    private function canWrite(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->hasRole('mudir') && ! $user->hasAnyRole(['musyrif', 'wali_kelas'])) {
            return false;
        }

        return $user->hasPermission('pesantren.pelanggaran');
    }

    private function canWriteKategori(User $user): bool
    {
        return $user->isSuperAdmin() || $user->hasRole('musyrif');
    }

    private function authorizeWrite(User $user): void
    {
        if (! $this->canWrite($user)) {
            abort(403, 'Anda hanya memiliki akses pantau (baca-saja) pada modul Pelanggaran & Perizinan.');
        }
    }

    private function authorizeKategoriWrite(User $user): void
    {
        if (! $this->canWriteKategori($user)) {
            abort(403, 'Hanya Musyrif atau Super Admin yang dapat mengubah master kategori tata tertib.');
        }
    }

    private function authorizeSantriScope(User $user, Santri $santri, Semester $semester): void
    {
        if ($user->isSuperAdmin() || $user->hasRole('musyrif') || ! $user->hasRole('wali_kelas')) {
            return;
        }

        $isBinaan = KelasSantri::query()
            ->where('santri_id', $santri->id)
            ->where('status', 'aktif')
            ->whereHas('kelas', function ($q) use ($user, $semester): void {
                $q->where('tahun_ajaran_id', $semester->tahun_ajaran_id)
                    ->where('wali_kelas_id', $user->id);
            })
            ->exists();

        if ($isBinaan) {
            return;
        }

        abort(403, "Santri {$santri->nama_lengkap} bukan anggota rombel binaan Anda.");
    }
}
