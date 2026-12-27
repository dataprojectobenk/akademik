<?php

namespace App\Http\Controllers\Pesantren;

use App\Enums\Pesantren\JenisPeminjamanSarpras;
use App\Enums\Pesantren\KategoriBarangSarpras;
use App\Enums\Pesantren\KategoriLokasiSarpras;
use App\Enums\Pesantren\KondisiSarpras;
use App\Enums\Pesantren\StatusLaporanSarpras;
use App\Enums\Pesantren\StatusPeminjamanSarpras;
use App\Enums\Pesantren\UrgensiLaporanSarpras;
use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\SarprasInventaris;
use App\Models\SarprasLaporan;
use App\Models\SarprasLokasi;
use App\Models\SarprasPeminjaman;
use App\Models\Semester;
use App\Models\User;
use App\Services\Pesantren\SarprasService;
use App\Services\Raport\RaportWorkspaceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SarprasController extends Controller
{
    public function __construct(
        private readonly RaportWorkspaceService $workspace,
        private readonly SarprasService $service,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Pesantren/Sarpras/Index', $this->buildPayload($request));
    }

    public function storeLaporan(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeReport($user);

        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'lokasi_id' => ['required', 'integer', 'exists:sarpras_lokasis,id'],
            'inventaris_id' => ['nullable', 'integer', 'exists:sarpras_inventaris,id'],
            'urgensi' => ['required', Rule::in(array_column(UrgensiLaporanSarpras::cases(), 'value'))],
            'judul' => ['required', 'string', 'max:180'],
            'uraian' => ['required', 'string', 'max:3000'],
            'jumlah_terdampak' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'tanggal_lapor' => ['nullable', 'date'],
            'tandai_aset_rusak' => ['nullable', 'boolean'],
        ]);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Pelaporan kerusakan sarpras');

        if (! empty($validated['inventaris_id'])) {
            $item = SarprasInventaris::query()->findOrFail((int) $validated['inventaris_id']);
            if ((int) $item->lokasi_id !== (int) $validated['lokasi_id']) {
                return back()->withErrors(['inventaris_id' => 'Barang inventaris tidak berada pada lokasi yang dipilih.']);
            }
        }

        $validated['semester_id'] = $semester->id;
        $record = $this->service->recordLaporan($validated, $user->id);

        return back()->with('success', "Tiket laporan {$record->kode_tiket} berhasil dikirim ke tim Sarpras.");
    }

    public function handleLaporan(Request $request, SarprasLaporan $laporan): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeManage($user);
        $this->workspace->resolveActiveSemesterOrFail($laporan->semester_id, 'Tindak lanjut laporan sarpras');

        $validated = $request->validate([
            'status' => ['required', Rule::in(array_column(StatusLaporanSarpras::cases(), 'value'))],
            'tindakan_perbaikan' => ['nullable', 'string', 'max:2000'],
            'catatan_penolakan' => ['nullable', 'string', 'max:1000'],
            'tanggal_selesai' => ['nullable', 'date'],
            'pulihkan_kondisi_aset' => ['nullable', 'boolean'],
            'kondisi_aset' => ['nullable', Rule::in(array_column(KondisiSarpras::cases(), 'value'))],
        ]);

        if ($validated['status'] === StatusLaporanSarpras::Ditolak->value && trim((string) ($validated['catatan_penolakan'] ?? '')) === '') {
            return back()->withErrors(['catatan_penolakan' => 'Alasan penolakan wajib diisi ketika menolak laporan.']);
        }

        $updated = $this->service->handleLaporan($laporan, $validated, $user->id);

        return back()->with('success', "Status tiket {$updated->kode_tiket} diperbarui menjadi {$updated->status?->label()}.");
    }

    public function destroyLaporan(Request $request, SarprasLaporan $laporan): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->workspace->resolveActiveSemesterOrFail($laporan->semester_id, 'Pembatalan laporan sarpras');

        $isManager = $this->canManage($user);
        $isOwnerPending = (int) $laporan->pelapor_id === (int) $user->id
            && $laporan->status === StatusLaporanSarpras::Dilaporkan;

        if (! $isManager && ! $isOwnerPending) {
            abort(403, 'Laporan yang sudah diproses hanya dapat dikelola oleh Koordinator Sarpras.');
        }

        $kode = $laporan->kode_tiket;
        $laporan->delete();

        return back()->with('success', "Tiket laporan {$kode} berhasil dibatalkan/dihapus.");
    }

    public function storePeminjaman(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeReport($user);

        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'jenis' => ['required', Rule::in(array_column(JenisPeminjamanSarpras::cases(), 'value'))],
            'lokasi_id' => ['nullable', 'integer', 'exists:sarpras_lokasis,id'],
            'inventaris_id' => ['nullable', 'integer', 'exists:sarpras_inventaris,id'],
            'nama_kebutuhan' => ['required', 'string', 'max:180'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:1000'],
            'keperluan' => ['required', 'string', 'max:255'],
            'tanggal_pakai' => ['required', 'date'],
            'tanggal_kembali_rencana' => ['nullable', 'date', 'after_or_equal:tanggal_pakai'],
        ]);

        if ($validated['jenis'] === JenisPeminjamanSarpras::PeminjamanAset->value && empty($validated['tanggal_kembali_rencana'])) {
            return back()->withErrors(['tanggal_kembali_rencana' => 'Tanggal rencana pengembalian wajib diisi untuk peminjaman alat/ruangan.']);
        }

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Pengajuan peminjaman sarpras');
        $validated['semester_id'] = $semester->id;

        $record = $this->service->recordPeminjaman($validated, $user->id);

        return back()->with('success', "Pengajuan {$record->kode_peminjaman} berhasil dikirim dan menunggu persetujuan Sarpras.");
    }

    public function handlePeminjaman(Request $request, SarprasPeminjaman $peminjaman): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeManage($user);
        $this->workspace->resolveActiveSemesterOrFail($peminjaman->semester_id, 'Pembaruan status peminjaman sarpras');

        $validated = $request->validate([
            'status' => ['required', Rule::in(array_column(StatusPeminjamanSarpras::cases(), 'value'))],
            'tanggal_kembali_aktual' => ['nullable', 'date'],
            'catatan_petugas' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validated['status'] === StatusPeminjamanSarpras::Ditolak->value && trim((string) ($validated['catatan_petugas'] ?? '')) === '') {
            return back()->withErrors(['catatan_petugas' => 'Alasan penolakan wajib diisi ketika menolak peminjaman/permintaan.']);
        }

        $updated = $this->service->handlePeminjaman($peminjaman, $validated, $user->id);

        return back()->with('success', "Pengajuan {$updated->kode_peminjaman} diperbarui menjadi {$updated->status?->label()}.");
    }

    public function destroyPeminjaman(Request $request, SarprasPeminjaman $peminjaman): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->workspace->resolveActiveSemesterOrFail($peminjaman->semester_id, 'Pembatalan peminjaman sarpras');

        $isManager = $this->canManage($user);
        $isOwnerPending = (int) $peminjaman->pemohon_id === (int) $user->id
            && $peminjaman->status === StatusPeminjamanSarpras::Menunggu;

        if (! $isManager && ! $isOwnerPending) {
            abort(403, 'Pengajuan yang sudah diproses hanya dapat dikelola oleh Koordinator Sarpras.');
        }

        $kode = $peminjaman->kode_peminjaman;
        $peminjaman->delete();

        return back()->with('success', "Pengajuan {$kode} berhasil dibatalkan/dihapus.");
    }

    public function storeLokasi(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeManage($user);

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:30', 'unique:sarpras_lokasis,kode'],
            'nama' => ['required', 'string', 'max:120'],
            'kategori' => ['required', Rule::in(array_column(KategoriLokasiSarpras::cases(), 'value'))],
            'kelas_id' => ['nullable', 'integer', 'exists:kelas,id'],
            'penanggung_jawab_id' => ['nullable', 'integer', 'exists:users,id'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $lokasi = SarprasLokasi::query()->create([
            'kode' => strtoupper(trim($validated['kode'])),
            'nama' => trim($validated['nama']),
            'kategori' => $validated['kategori'],
            'kelas_id' => $validated['kelas_id'] ?? null,
            'penanggung_jawab_id' => $validated['penanggung_jawab_id'] ?? null,
            'keterangan' => trim((string) ($validated['keterangan'] ?? '')) ?: null,
            'is_active' => true,
        ]);

        return back()->with('success', "Lokasi {$lokasi->nama} ({$lokasi->kode}) berhasil ditambahkan.");
    }

    public function updateLokasi(Request $request, SarprasLokasi $lokasi): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeManage($user);

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('sarpras_lokasis', 'kode')->ignore($lokasi->id)],
            'nama' => ['required', 'string', 'max:120'],
            'kategori' => ['required', Rule::in(array_column(KategoriLokasiSarpras::cases(), 'value'))],
            'kelas_id' => ['nullable', 'integer', 'exists:kelas,id'],
            'penanggung_jawab_id' => ['nullable', 'integer', 'exists:users,id'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        $lokasi->update([
            'kode' => strtoupper(trim($validated['kode'])),
            'nama' => trim($validated['nama']),
            'kategori' => $validated['kategori'],
            'kelas_id' => $validated['kelas_id'] ?? null,
            'penanggung_jawab_id' => $validated['penanggung_jawab_id'] ?? null,
            'keterangan' => trim((string) ($validated['keterangan'] ?? '')) ?: null,
            'is_active' => (bool) ($validated['is_active'] ?? $lokasi->is_active),
        ]);

        return back()->with('success', "Lokasi {$lokasi->nama} berhasil diperbarui.");
    }

    public function storeInventaris(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeManage($user);

        $validated = $request->validate([
            'lokasi_id' => ['required', 'integer', 'exists:sarpras_lokasis,id'],
            'kode_inventaris' => ['nullable', 'string', 'max:40', 'unique:sarpras_inventaris,kode_inventaris'],
            'nama_barang' => ['required', 'string', 'max:150'],
            'kategori_barang' => ['required', Rule::in(array_column(KategoriBarangSarpras::cases(), 'value'))],
            'jumlah' => ['required', 'integer', 'min:1', 'max:100000'],
            'satuan' => ['required', 'string', 'max:30'],
            'kondisi' => ['required', Rule::in(array_column(KondisiSarpras::cases(), 'value'))],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $lokasi = SarprasLokasi::query()->findOrFail((int) $validated['lokasi_id']);
        $kode = trim((string) ($validated['kode_inventaris'] ?? '')) !== ''
            ? strtoupper(trim((string) $validated['kode_inventaris']))
            : $this->service->generateKodeInventaris($lokasi);

        $item = SarprasInventaris::query()->create([
            'lokasi_id' => $lokasi->id,
            'kode_inventaris' => $kode,
            'nama_barang' => trim($validated['nama_barang']),
            'kategori_barang' => $validated['kategori_barang'],
            'jumlah' => (int) $validated['jumlah'],
            'satuan' => trim($validated['satuan']),
            'kondisi' => $validated['kondisi'],
            'catatan' => trim((string) ($validated['catatan'] ?? '')) ?: null,
            'is_active' => true,
        ]);

        return back()->with('success', "Aset {$item->nama_barang} ({$item->kode_inventaris}) berhasil ditambahkan ke {$lokasi->nama}.");
    }

    public function updateInventaris(Request $request, SarprasInventaris $inventaris): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeManage($user);

        $validated = $request->validate([
            'lokasi_id' => ['required', 'integer', 'exists:sarpras_lokasis,id'],
            'kode_inventaris' => ['required', 'string', 'max:40', Rule::unique('sarpras_inventaris', 'kode_inventaris')->ignore($inventaris->id)],
            'nama_barang' => ['required', 'string', 'max:150'],
            'kategori_barang' => ['required', Rule::in(array_column(KategoriBarangSarpras::cases(), 'value'))],
            'jumlah' => ['required', 'integer', 'min:1', 'max:100000'],
            'satuan' => ['required', 'string', 'max:30'],
            'kondisi' => ['required', Rule::in(array_column(KondisiSarpras::cases(), 'value'))],
            'catatan' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        $inventaris->update([
            'lokasi_id' => (int) $validated['lokasi_id'],
            'kode_inventaris' => strtoupper(trim($validated['kode_inventaris'])),
            'nama_barang' => trim($validated['nama_barang']),
            'kategori_barang' => $validated['kategori_barang'],
            'jumlah' => (int) $validated['jumlah'],
            'satuan' => trim($validated['satuan']),
            'kondisi' => $validated['kondisi'],
            'catatan' => trim((string) ($validated['catatan'] ?? '')) ?: null,
            'is_active' => (bool) ($validated['is_active'] ?? $inventaris->is_active),
        ]);

        return back()->with('success', "Data aset {$inventaris->nama_barang} berhasil diperbarui.");
    }

    public function destroyInventaris(Request $request, SarprasInventaris $inventaris): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeManage($user);

        $hasActiveRefs = $inventaris->laporans()
            ->whereIn('status', [
                StatusLaporanSarpras::Dilaporkan->value,
                StatusLaporanSarpras::Diproses->value,
                StatusLaporanSarpras::MenungguKomponen->value,
            ])
            ->exists()
            || $inventaris->peminjamans()
                ->whereIn('status', [
                    StatusPeminjamanSarpras::Menunggu->value,
                    StatusPeminjamanSarpras::Disetujui->value,
                    StatusPeminjamanSarpras::Dipinjam->value,
                ])
                ->exists();

        if ($hasActiveRefs) {
            return back()->with('error', 'Aset masih memiliki tiket kerusakan atau peminjaman aktif sehingga tidak dapat dihapus.');
        }

        $nama = $inventaris->nama_barang;
        $inventaris->delete();

        return back()->with('success', "Aset {$nama} berhasil dihapus.");
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $payload = $this->buildPayload($request);
        $semester = Semester::query()->with('tahunAjaran')->findOrFail((int) $payload['selectedSemester']['id']);

        $path = $this->service->generateWorkbook(
            semester: $semester,
            laporanRows: $payload['laporanRows'],
            peminjamanRows: $payload['peminjamanRows'],
            inventarisRows: $payload['inventarisRows'],
        );

        $slug = Str::slug(($semester->tahunAjaran?->nama ?? '').'-'.$semester->nama);

        return response()
            ->download($path, "koordinasi-sarpras-{$slug}.xlsx", [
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

        $lokasiFilter = $request->query('lokasi_id', 'all');
        $statusLaporanFilter = trim((string) $request->query('status_laporan', 'all'));
        $urgensiFilter = trim((string) $request->query('urgensi', 'all'));
        $kondisiFilter = trim((string) $request->query('kondisi', 'all'));
        $search = trim((string) $request->query('q', ''));

        $lokasis = SarprasLokasi::query()
            ->with(['kelas:id,nama_kelas', 'penanggungJawab:id,nama_lengkap'])
            ->withCount('inventaris')
            ->orderByDesc('is_active')
            ->orderBy('kategori')
            ->orderBy('nama')
            ->get();

        $inventarisQuery = SarprasInventaris::query()
            ->with('lokasi:id,kode,nama,kategori')
            ->when($lokasiFilter !== 'all' && is_numeric($lokasiFilter), fn ($q) => $q->where('lokasi_id', (int) $lokasiFilter))
            ->when($kondisiFilter !== 'all' && $kondisiFilter !== '', fn ($q) => $q->where('kondisi', $kondisiFilter))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('nama_barang', 'like', "%{$search}%")
                        ->orWhere('kode_inventaris', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('is_active')
            ->orderBy('lokasi_id')
            ->orderBy('nama_barang');

        $inventarisAll = SarprasInventaris::query()->where('is_active', true)->get(['id', 'kondisi']);
        $inventarisRows = $inventarisQuery->get()->map(fn (SarprasInventaris $item) => $this->service->serializeInventaris($item))->values()->all();

        $allLaporans = SarprasLaporan::query()
            ->with(['lokasi:id,kode,nama', 'inventaris:id,kode_inventaris,nama_barang', 'pelapor:id,nama_lengkap', 'petugas:id,nama_lengkap'])
            ->when($semester !== null, fn ($q) => $q->where('semester_id', $semester->id))
            ->orderByDesc('tanggal_lapor')
            ->orderByDesc('id')
            ->get();

        $filteredLaporans = $allLaporans->filter(function (SarprasLaporan $lap) use ($lokasiFilter, $statusLaporanFilter, $urgensiFilter, $search): bool {
            if ($lokasiFilter !== 'all' && is_numeric($lokasiFilter) && (int) $lap->lokasi_id !== (int) $lokasiFilter) {
                return false;
            }

            $statusVal = $lap->status instanceof StatusLaporanSarpras ? $lap->status->value : (string) $lap->status;
            if ($statusLaporanFilter !== 'all' && $statusLaporanFilter !== '' && $statusVal !== $statusLaporanFilter) {
                return false;
            }

            $urgensiVal = $lap->urgensi instanceof UrgensiLaporanSarpras ? $lap->urgensi->value : (string) $lap->urgensi;
            if ($urgensiFilter !== 'all' && $urgensiFilter !== '' && $urgensiVal !== $urgensiFilter) {
                return false;
            }

            if ($search !== '') {
                $needle = mb_strtolower($search);
                $haystack = mb_strtolower(implode(' ', [
                    $lap->kode_tiket,
                    $lap->judul,
                    $lap->uraian,
                    $lap->lokasi?->nama ?? '',
                    $lap->inventaris?->nama_barang ?? '',
                    $lap->pelapor?->nama_lengkap ?? '',
                ]));
                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        });

        $laporanRows = $filteredLaporans->map(function (SarprasLaporan $lap) use ($user): array {
            $urgensi = $lap->urgensi instanceof UrgensiLaporanSarpras
                ? $lap->urgensi
                : UrgensiLaporanSarpras::tryFrom((string) $lap->urgensi);
            $status = $lap->status instanceof StatusLaporanSarpras
                ? $lap->status
                : StatusLaporanSarpras::tryFrom((string) $lap->status);

            $statusVal = $status?->value ?? (string) $lap->status;
            $canCancel = $this->canManage($user)
                || ((int) $lap->pelapor_id === (int) $user->id && $statusVal === StatusLaporanSarpras::Dilaporkan->value);

            return [
                'id' => $lap->id,
                'kode_tiket' => $lap->kode_tiket,
                'lokasi_id' => $lap->lokasi_id,
                'lokasi_nama' => $lap->lokasi?->nama ?? '-',
                'inventaris_id' => $lap->inventaris_id,
                'inventaris_nama' => $lap->inventaris?->nama_barang,
                'inventaris_kode' => $lap->inventaris?->kode_inventaris,
                'urgensi' => $urgensi?->value ?? (string) $lap->urgensi,
                'urgensi_label' => $urgensi?->label() ?? (string) $lap->urgensi,
                'judul' => $lap->judul,
                'uraian' => $lap->uraian,
                'jumlah_terdampak' => (int) $lap->jumlah_terdampak,
                'status' => $statusVal,
                'status_label' => $status?->label() ?? $statusVal,
                'pelapor_id' => $lap->pelapor_id,
                'pelapor_nama' => $lap->pelapor?->nama_lengkap ?? '-',
                'petugas_nama' => $lap->petugas?->nama_lengkap,
                'tindakan_perbaikan' => $lap->tindakan_perbaikan,
                'catatan_penolakan' => $lap->catatan_penolakan,
                'tanggal_lapor' => $lap->tanggal_lapor?->format('Y-m-d') ?? '-',
                'tanggal_selesai' => $lap->tanggal_selesai?->format('Y-m-d'),
                'can_cancel' => $canCancel,
            ];
        })->values()->all();

        $allPeminjamans = SarprasPeminjaman::query()
            ->with(['lokasi:id,kode,nama', 'inventaris:id,kode_inventaris,nama_barang', 'pemohon:id,nama_lengkap', 'penyetuju:id,nama_lengkap'])
            ->when($semester !== null, fn ($q) => $q->where('semester_id', $semester->id))
            ->orderByDesc('tanggal_pakai')
            ->orderByDesc('id')
            ->get();

        $peminjamanRows = $allPeminjamans->filter(function (SarprasPeminjaman $pjm) use ($lokasiFilter, $search): bool {
            if ($lokasiFilter !== 'all' && is_numeric($lokasiFilter) && $pjm->lokasi_id !== null && (int) $pjm->lokasi_id !== (int) $lokasiFilter) {
                return false;
            }
            if ($search !== '') {
                $needle = mb_strtolower($search);
                $haystack = mb_strtolower(implode(' ', [
                    $pjm->kode_peminjaman,
                    $pjm->nama_kebutuhan,
                    $pjm->keperluan,
                    $pjm->pemohon?->nama_lengkap ?? '',
                    $pjm->lokasi?->nama ?? '',
                ]));
                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        })->map(function (SarprasPeminjaman $pjm) use ($user): array {
            $jenis = $pjm->jenis instanceof JenisPeminjamanSarpras
                ? $pjm->jenis
                : JenisPeminjamanSarpras::tryFrom((string) $pjm->jenis);
            $status = $pjm->status instanceof StatusPeminjamanSarpras
                ? $pjm->status
                : StatusPeminjamanSarpras::tryFrom((string) $pjm->status);

            $statusVal = $status?->value ?? (string) $pjm->status;
            $canCancel = $this->canManage($user)
                || ((int) $pjm->pemohon_id === (int) $user->id && $statusVal === StatusPeminjamanSarpras::Menunggu->value);

            return [
                'id' => $pjm->id,
                'kode_peminjaman' => $pjm->kode_peminjaman,
                'jenis' => $jenis?->value ?? (string) $pjm->jenis,
                'jenis_label' => $jenis?->label() ?? (string) $pjm->jenis,
                'lokasi_id' => $pjm->lokasi_id,
                'lokasi_nama' => $pjm->lokasi?->nama ?? '-',
                'inventaris_id' => $pjm->inventaris_id,
                'inventaris_nama' => $pjm->inventaris?->nama_barang,
                'nama_kebutuhan' => $pjm->nama_kebutuhan,
                'jumlah' => (int) $pjm->jumlah,
                'keperluan' => $pjm->keperluan,
                'tanggal_pakai' => $pjm->tanggal_pakai?->format('Y-m-d') ?? '-',
                'tanggal_kembali_rencana' => $pjm->tanggal_kembali_rencana?->format('Y-m-d'),
                'tanggal_kembali_aktual' => $pjm->tanggal_kembali_aktual?->format('Y-m-d'),
                'status' => $statusVal,
                'status_label' => $status?->label() ?? $statusVal,
                'is_overdue' => $this->service->isPeminjamanOverdue($pjm),
                'pemohon_id' => $pjm->pemohon_id,
                'pemohon_nama' => $pjm->pemohon?->nama_lengkap ?? '-',
                'penyetuju_nama' => $pjm->penyetuju?->nama_lengkap,
                'catatan_petugas' => $pjm->catatan_petugas,
                'can_cancel' => $canCancel,
            ];
        })->values()->all();

        $canManage = $this->canManage($user);
        $canReport = $this->canReport($user);

        $kelasOptions = $semester
            ? Kelas::query()
                ->where('tahun_ajaran_id', $semester->tahun_ajaran_id)
                ->orderBy('tingkat_kelas')
                ->orderBy('nama_kelas')
                ->get(['id', 'nama_kelas'])
            : collect();

        $staffOptions = $canManage
            ? User::query()->where('is_active', true)->orderBy('nama_lengkap')->get(['id', 'nama_lengkap'])
            : collect();

        $asetBaikCount = $inventarisAll->where('kondisi', KondisiSarpras::Baik)->count();
        $asetRusakCount = $inventarisAll->filter(fn (SarprasInventaris $i) => $i->kondisi !== KondisiSarpras::Baik)->count();

        $laporanAktifCount = $allLaporans->filter(fn (SarprasLaporan $l) => in_array(
            $l->status instanceof StatusLaporanSarpras ? $l->status->value : (string) $l->status,
            [StatusLaporanSarpras::Dilaporkan->value, StatusLaporanSarpras::Diproses->value, StatusLaporanSarpras::MenungguKomponen->value],
            true
        ))->count();

        $peminjamanAktifCount = $allPeminjamans->filter(fn (SarprasPeminjaman $p) => in_array(
            $p->status instanceof StatusPeminjamanSarpras ? $p->status->value : (string) $p->status,
            [StatusPeminjamanSarpras::Menunggu->value, StatusPeminjamanSarpras::Disetujui->value, StatusPeminjamanSarpras::Dipinjam->value],
            true
        ))->count();

        $overdueCount = $allPeminjamans->filter(fn (SarprasPeminjaman $p) => $this->service->isPeminjamanOverdue($p))->count();

        return [
            ...$this->workspace->serializePeriodProps($period['semesters'], $semester, $period['activeSemester']),
            'canManage' => $canManage,
            'canReport' => $canReport,
            'today' => now()->toDateString(),
            'filters' => [
                'lokasi_id' => $lokasiFilter === 'all' ? 'all' : (string) $lokasiFilter,
                'status_laporan' => $statusLaporanFilter,
                'urgensi' => $urgensiFilter,
                'kondisi' => $kondisiFilter,
                'q' => $search,
            ],
            'lokasis' => $lokasis->map(fn (SarprasLokasi $loc) => $this->service->serializeLokasi($loc))->values(),
            'inventarisRows' => $inventarisRows,
            'inventarisOptions' => SarprasInventaris::query()
                ->with('lokasi:id,kode,nama')
                ->where('is_active', true)
                ->orderBy('lokasi_id')
                ->orderBy('nama_barang')
                ->get()
                ->map(fn (SarprasInventaris $item) => $this->service->serializeInventaris($item))
                ->values(),
            'laporanRows' => $laporanRows,
            'peminjamanRows' => $peminjamanRows,
            'kelasOptions' => $kelasOptions,
            'staffOptions' => $staffOptions,
            'options' => [
                'kategoriLokasi' => array_map(fn (KategoriLokasiSarpras $c) => ['value' => $c->value, 'label' => $c->label()], KategoriLokasiSarpras::cases()),
                'kategoriBarang' => array_map(fn (KategoriBarangSarpras $c) => ['value' => $c->value, 'label' => $c->label()], KategoriBarangSarpras::cases()),
                'kondisi' => array_map(fn (KondisiSarpras $c) => ['value' => $c->value, 'label' => $c->label()], KondisiSarpras::cases()),
                'urgensi' => array_map(fn (UrgensiLaporanSarpras $c) => ['value' => $c->value, 'label' => $c->label()], UrgensiLaporanSarpras::cases()),
                'statusLaporan' => array_map(fn (StatusLaporanSarpras $c) => ['value' => $c->value, 'label' => $c->label()], StatusLaporanSarpras::cases()),
                'jenisPeminjaman' => array_map(fn (JenisPeminjamanSarpras $c) => ['value' => $c->value, 'label' => $c->label()], JenisPeminjamanSarpras::cases()),
                'statusPeminjaman' => array_map(fn (StatusPeminjamanSarpras $c) => ['value' => $c->value, 'label' => $c->label()], StatusPeminjamanSarpras::cases()),
            ],
            'summary' => [
                'aset_baik' => $asetBaikCount,
                'aset_rusak' => $asetRusakCount,
                'laporan_aktif' => $laporanAktifCount,
                'peminjaman_aktif' => $peminjamanAktifCount,
                'peminjaman_overdue' => $overdueCount,
            ],
        ];
    }

    private function canManage(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->hasRole('sarpras')
            || $user->hasPermission('pesantren.sarpras.manage');
    }

    private function canReport(User $user): bool
    {
        if ($this->canManage($user)) {
            return true;
        }

        if ($user->hasRole('mudir')) {
            return false;
        }

        return $user->hasPermission('pesantren.sarpras');
    }

    private function authorizeManage(User $user): void
    {
        if (! $this->canManage($user)) {
            abort(403, 'Hanya Divisi / Koordinator Sarpras atau Super Admin yang dapat mengelola data ini.');
        }
    }

    private function authorizeReport(User $user): void
    {
        if (! $this->canReport($user)) {
            abort(403, 'Anda hanya memiliki akses pantau (baca-saja) pada modul Koordinasi Sarpras.');
        }
    }
}
