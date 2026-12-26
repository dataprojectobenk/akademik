<?php

namespace App\Http\Controllers\Kesehatan;

use App\Enums\Kesehatan\StatusPerawatanKesehatan;
use App\Enums\Kesehatan\StatusVerifikasiKesehatan;
use App\Http\Controllers\Controller;
use App\Models\KesehatanPerawatan;
use App\Models\Santri;
use App\Services\Kesehatan\KesehatanService;
use App\Services\Raport\RaportWorkspaceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class KesehatanController extends Controller
{
    public function __construct(
        private readonly RaportWorkspaceService $workspace,
        private readonly KesehatanService $kesehatanService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $period = $this->workspace->resolvePeriod($request);
        $semester = $period['selectedSemester'];
        $search = trim((string) $request->query('q', ''));

        $baseQuery = KesehatanPerawatan::query()
            ->with([
                'santri:id,nis,nama_lengkap,jenis_kelamin',
                'santri.kelasSantris' => fn ($q) => $q->where('status', 'aktif')->with('kelas:id,nama_kelas'),
                'pelapor:id,nama_lengkap',
                'verifikator:id,nama_lengkap',
                'jurnalPemicu:id,tanggal,jam_ke_mulai,jam_ke_selesai,kelas_mata_pelajaran_id,kelas_id',
                'jurnalPemicu.kelas:id,nama_kelas',
                'jurnalPemicu.kelasMataPelajaran.mataPelajaran:id,nama',
            ])
            ->when($semester !== null, fn ($q) => $q->where('semester_id', $semester->id))
            ->when($search !== '', function ($q) use ($search): void {
                $q->whereHas('santri', function ($sq) use ($search): void {
                    $sq->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id');

        $allRecords = $baseQuery->get();

        $serialize = function (KesehatanPerawatan $rec): array {
            $statusPerawatan = $rec->status_perawatan instanceof StatusPerawatanKesehatan
                ? $rec->status_perawatan
                : StatusPerawatanKesehatan::tryFrom((string) $rec->status_perawatan);
            $statusVerif = $rec->status_verifikasi instanceof StatusVerifikasiKesehatan
                ? $rec->status_verifikasi
                : StatusVerifikasiKesehatan::tryFrom((string) $rec->status_verifikasi);

            $kelasNama = $rec->jurnalPemicu?->kelas?->nama_kelas
                ?? $rec->santri?->kelasSantris?->first()?->kelas?->nama_kelas
                ?? '-';

            return [
                'id' => $rec->id,
                'santri_id' => $rec->santri_id,
                'nis' => $rec->santri?->nis ?? '-',
                'nama_lengkap' => $rec->santri?->nama_lengkap ?? '-',
                'kelas_nama' => $kelasNama,
                'tanggal_mulai' => $rec->tanggal_mulai->format('Y-m-d'),
                'tanggal_selesai' => $rec->tanggal_selesai?->format('Y-m-d'),
                'status_perawatan' => $statusPerawatan?->value ?? (string) $rec->status_perawatan,
                'status_perawatan_label' => $statusPerawatan?->label() ?? (string) $rec->status_perawatan,
                'status_verifikasi' => $statusVerif?->value ?? (string) $rec->status_verifikasi,
                'status_verifikasi_label' => $statusVerif?->label() ?? (string) $rec->status_verifikasi,
                'sumber' => $rec->sumber,
                'keluhan_awal' => $rec->keluhan_awal,
                'tindakan_medis' => $rec->tindakan_medis,
                'catatan_verifikasi' => $rec->catatan_verifikasi,
                'tindak_lanjut_ditolak' => $rec->tindak_lanjut_ditolak,
                'pelapor_nama' => $rec->pelapor?->nama_lengkap ?? '-',
                'verifikator_nama' => $rec->verifikator?->nama_lengkap,
                'verified_at' => $rec->verified_at?->format('d/m/Y H:i'),
                'jurnal_info' => $rec->jurnalPemicu ? [
                    'mapel' => $rec->jurnalPemicu->kelasMataPelajaran?->mataPelajaran?->nama ?? '-',
                    'jam_ke' => "JP {$rec->jurnalPemicu->jam_ke_mulai}–{$rec->jurnalPemicu->jam_ke_selesai}",
                    'tanggal' => $rec->jurnalPemicu->tanggal->format('Y-m-d'),
                ] : null,
            ];
        };

        $pendingReports = $allRecords
            ->where('status_verifikasi', StatusVerifikasiKesehatan::Pending)
            ->values()
            ->map($serialize);

        $activeCases = $allRecords
            ->filter(fn (KesehatanPerawatan $r) => $r->status_verifikasi === StatusVerifikasiKesehatan::Approved
                && $r->status_perawatan !== StatusPerawatanKesehatan::Sembuh)
            ->values()
            ->map($serialize);

        $historyCases = $allRecords
            ->filter(fn (KesehatanPerawatan $r) => $r->status_verifikasi === StatusVerifikasiKesehatan::Rejected
                || $r->status_perawatan === StatusPerawatanKesehatan::Sembuh)
            ->values()
            ->map($serialize);

        $canManage = $user->hasPermission('kesehatan.manage');

        $santriOptions = $canManage
            ? Santri::query()
                ->with(['kelasSantris' => fn ($q) => $q->where('status', 'aktif')->with('kelas:id,nama_kelas')])
                ->where('status_santri', 'aktif')
                ->orderBy('nama_lengkap')
                ->get(['id', 'nis', 'nama_lengkap'])
                ->map(fn (Santri $s) => [
                    'id' => $s->id,
                    'nis' => $s->nis,
                    'nama_lengkap' => $s->nama_lengkap,
                    'kelas_nama' => $s->kelasSantris->first()?->kelas?->nama_kelas ?? '-',
                ])
                ->values()
            : collect();

        return Inertia::render('Kesehatan/Index', [
            ...$this->workspace->serializePeriodProps($period['semesters'], $semester, $period['activeSemester']),
            'pendingReports' => $pendingReports,
            'activeCases' => $activeCases,
            'historyCases' => $historyCases,
            'santriOptions' => $santriOptions,
            'canManage' => $canManage,
            'searchQuery' => $search,
            'today' => now()->toDateString(),
            'summary' => [
                'pending_count' => $pendingReports->count(),
                'active_count' => $activeCases->count(),
                'history_count' => $historyCases->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'santri_id' => ['required', 'integer', 'exists:santris,id'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'status_perawatan' => ['required', Rule::in(['dirawat_uks', 'istirahat_asrama', 'pulang_sakit'])],
            'keluhan_awal' => ['nullable', 'string', 'max:255'],
            'tindakan_medis' => ['nullable', 'string', 'max:2000'],
            'catatan_verifikasi' => ['nullable', 'string', 'max:255'],
        ]);

        $semester = $this->workspace->resolveActiveSemesterOrFail($validated['semester_id'] ?? null, 'Pencatatan data kesehatan');
        $santri = Santri::query()->findOrFail($validated['santri_id']);

        $this->kesehatanService->createDirectRecord($santri, $semester, $validated, $request->user()->id);

        return back()->with('success', "Status sakit {$santri->nama_lengkap} tercatat dan otomatis memberi tahu asatidz di kelas.");
    }

    public function verify(Request $request, KesehatanPerawatan $perawatan): RedirectResponse
    {
        $this->workspace->resolveActiveSemesterOrFail($perawatan->semester_id, 'Verifikasi laporan kesehatan');

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'status_perawatan' => ['nullable', Rule::in(['dirawat_uks', 'istirahat_asrama', 'pulang_sakit'])],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:'.$perawatan->tanggal_mulai->format('Y-m-d')],
            'tindakan_medis' => ['nullable', 'string', 'max:2000'],
            'tindak_lanjut_ditolak' => ['nullable', Rule::in(['hadir', 'izin', 'alpa'])],
            'catatan_verifikasi' => ['nullable', 'string', 'max:255'],
        ]);

        $this->kesehatanService->verifyClassReport($perawatan, $validated, $request->user()->id);

        $santriNama = $perawatan->santri?->nama_lengkap ?? 'Santri';
        $msg = $validated['decision'] === 'approved'
            ? "Laporan sakit {$santriNama} disetujui dan notifikasi kelas diaktifkan."
            : "Laporan sakit {$santriNama} ditolak dan absensi kelas diperbarui.";

        return back()->with('success', $msg);
    }

    public function markRecovered(Request $request, KesehatanPerawatan $perawatan): RedirectResponse
    {
        $this->workspace->resolveActiveSemesterOrFail($perawatan->semester_id, 'Pembaruan status sembuh');

        $validated = $request->validate([
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:'.$perawatan->tanggal_mulai->format('Y-m-d')],
            'tindakan_medis' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->kesehatanService->markRecovered(
            $perawatan,
            $validated['tanggal_selesai'],
            $validated['tindakan_medis'] ?? null,
            $request->user()->id,
        );

        return back()->with('success', "Santri {$perawatan->santri?->nama_lengkap} ditandai telah sembuh.");
    }
}
