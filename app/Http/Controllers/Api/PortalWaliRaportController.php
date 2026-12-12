<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AspekSikapPerilaku;
use App\Models\PengaturanLembaga;
use App\Models\Raport;
use App\Models\Santri;
use App\Services\Raport\RaportWorkspaceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class PortalWaliRaportController extends Controller
{
    public function __construct(
        private readonly RaportWorkspaceService $workspace,
    ) {}

    /**
     * Daftar semester e-rapor berstatus published milik santri berdasarkan NIS.
     */
    public function semesters(string $nis): JsonResponse
    {
        $santri = $this->findActiveSantriByNis($nis);
        if (! $santri) {
            return response()->json([
                'message' => 'Data santri tidak ditemukan.',
            ], 404);
        }

        $publishedRaports = $this->getPublishedRaports($santri->id);

        return response()->json([
            'status' => true,
            'data' => [
                'santri' => $this->serializeSantriSummary($santri),
                'semesters' => $this->formatPublishedSemesters($publishedRaports)->values(),
            ],
        ]);
    }

    /**
     * Detail dokumen lengkap e-rapor berstatus published untuk satu semester (default: terbaru).
     */
    public function raport(Request $request, string $nis): JsonResponse
    {
        $santri = $this->findActiveSantriByNis($nis);
        if (! $santri) {
            return response()->json([
                'message' => 'Data santri tidak ditemukan.',
            ], 404);
        }

        $publishedRaports = $this->getPublishedRaports($santri->id);
        if ($publishedRaports->isEmpty()) {
            return response()->json([
                'message' => 'Belum ada e-rapor yang dipublikasikan untuk santri ini.',
            ], 404);
        }

        $requestedSemesterId = $request->integer('semester_id');
        /** @var ?Raport $selectedRaport */
        $selectedRaport = $requestedSemesterId > 0
            ? $publishedRaports->firstWhere('semester_id', $requestedSemesterId)
            : $publishedRaports->first();

        if (! $selectedRaport) {
            return response()->json([
                'message' => 'E-Rapor pada semester yang diminta belum dipublikasikan atau tidak ditemukan.',
            ], 404);
        }

        $lembaga = PengaturanLembaga::query()->with('mudirAktif:id,nama_lengkap,niy')->first();
        $aspeks = AspekSikapPerilaku::query()
            ->where('is_active', true)
            ->orderBy('kategori')
            ->orderBy('urutan')
            ->get();

        $document = $this->workspace->buildPrintableDocument($selectedRaport, $lembaga, $aspeks);

        return response()->json([
            'status' => true,
            'data' => [
                'raport' => $document,
                'available_semesters' => $this->formatPublishedSemesters($publishedRaports)->values(),
            ],
        ]);
    }

    private function findActiveSantriByNis(string $nis): ?Santri
    {
        return Santri::query()
            ->with(['kelasSantris' => fn ($q) => $q->where('status', 'aktif')->with('kelas')])
            ->where('nis', trim($nis))
            ->first();
    }

    /**
     * @return Collection<int, Raport>
     */
    private function getPublishedRaports(int $santriId): Collection
    {
        return Raport::query()
            ->with(['semester.tahunAjaran', 'kelas'])
            ->where('santri_id', $santriId)
            ->where('status', 'published')
            ->orderByDesc('semester_id')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeSantriSummary(Santri $santri): array
    {
        $activeKelas = $santri->kelasSantris->first()?->kelas;

        return [
            'nis' => $santri->nis,
            'nisn' => $santri->nisn,
            'nama_lengkap' => $santri->nama_lengkap,
            'jenis_kelamin' => $santri->jenis_kelamin,
            'jenjang' => strtoupper((string) ($activeKelas?->jenjang ?? $santri->jenjang_aktif)),
            'kelas' => $activeKelas?->nama_kelas ?? '-',
            'status_santri' => $santri->status_santri,
        ];
    }

    /**
     * @param  Collection<int, Raport>  $raports
     * @return Collection<int, array<string, mixed>>
     */
    private function formatPublishedSemesters(Collection $raports): Collection
    {
        return $raports->map(fn (Raport $r) => [
            'raport_id' => $r->id,
            'semester_id' => $r->semester_id,
            'tahun_ajaran' => $r->semester?->tahunAjaran?->nama ?? '-',
            'semester' => $r->semester?->nama ?? '-',
            'kode_angka' => $r->semester?->kode_angka ?? 1,
            'kelas' => $r->kelas?->nama_kelas ?? '-',
            'jenjang' => strtoupper((string) ($r->kelas?->jenjang ?? '-')),
            'jumlah_nilai' => $r->jumlah_nilai !== null ? (float) $r->jumlah_nilai : null,
            'rata_rata_nilai' => $r->rata_rata_nilai !== null ? (float) $r->rata_rata_nilai : null,
            'peringkat' => $r->peringkat,
            'finalized_at' => $r->finalized_at?->toIso8601String(),
        ]);
    }
}
