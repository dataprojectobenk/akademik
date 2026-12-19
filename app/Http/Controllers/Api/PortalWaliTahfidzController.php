<?php

namespace App\Http\Controllers\Api;

use App\Enums\Tahfidz\StatusRaportTahfidz;
use App\Enums\Tahfidz\StatusSertifikatTahfidz;
use App\Http\Controllers\Controller;
use App\Models\PengaturanLembaga;
use App\Models\Santri;
use App\Models\TahfidzRaport;
use App\Models\TahfidzSertifikat;
use App\Services\Tahfidz\TahfidzWorkspaceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class PortalWaliTahfidzController extends Controller
{
    public function __construct(
        private readonly TahfidzWorkspaceService $workspace,
    ) {}

    /**
     * Daftar semester e-rapor Tahfidz/Tahsin berstatus published milik santri berdasarkan NIS.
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
     * Detail e-rapor Tahfidz/Tahsin berstatus published beserta profil hafalan & sertifikat terbit.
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
                'message' => 'Belum ada e-rapor tahfidz yang dipublikasikan untuk santri ini.',
            ], 404);
        }

        $requestedSemesterId = $request->integer('semester_id');
        /** @var ?TahfidzRaport $selectedRaport */
        $selectedRaport = $requestedSemesterId > 0
            ? $publishedRaports->firstWhere('semester_id', $requestedSemesterId)
            : $publishedRaports->first();

        if (! $selectedRaport) {
            return response()->json([
                'message' => 'E-Rapor tahfidz pada semester yang diminta belum dipublikasikan atau tidak ditemukan.',
            ], 404);
        }

        $pengaturan = $this->workspace->resolvePengaturan();
        $lembaga = PengaturanLembaga::query()->with('mudirAktif:id,nama_lengkap,niy')->first();
        $document = $this->workspace->buildPrintableRaportDocument($selectedRaport, $pengaturan, $lembaga);

        $sertifikats = TahfidzSertifikat::query()
            ->with('mustawa:id,kode,angka_romawi,nama')
            ->where('santri_id', $santri->id)
            ->where('status', StatusSertifikatTahfidz::Terbit->value)
            ->orderByDesc('tanggal_sertifikat')
            ->orderByDesc('id')
            ->get()
            ->map(fn (TahfidzSertifikat $s) => [
                'id' => $s->id,
                'jenis_ujian' => $s->jenis_ujian?->value ?? 'PTM',
                'mustawa' => $s->mustawa?->nama ?? '-',
                'paket_juz' => $s->paket_juz,
                'rata_rata_tasmi' => $s->rata_rata_tasmi !== null ? (float) $s->rata_rata_tasmi : null,
                'rata_rata_munaqosyah' => $s->rata_rata_munaqosyah !== null ? (float) $s->rata_rata_munaqosyah : null,
                'nilai_akhir' => $s->nilai_akhir !== null ? (float) $s->nilai_akhir : null,
                'no_sertifikat' => $s->no_sertifikat,
                'no_bulan_keluar' => $s->no_bulan_keluar,
                'tanggal_sertifikat' => $s->tanggal_sertifikat?->format('Y-m-d'),
            ])
            ->values();

        return response()->json([
            'status' => true,
            'data' => [
                'raport' => $document,
                'sertifikats' => $sertifikats,
                'available_semesters' => $this->formatPublishedSemesters($publishedRaports)->values(),
            ],
        ]);
    }

    private function findActiveSantriByNis(string $nis): ?Santri
    {
        return Santri::query()
            ->with([
                'tahfidzProfil.mustawaAktif:id,kode,angka_romawi,nama',
                'kelasSantris' => fn ($q) => $q->where('status', 'aktif')->with('kelas'),
            ])
            ->where('nis', trim($nis))
            ->first();
    }

    /**
     * @return Collection<int, TahfidzRaport>
     */
    private function getPublishedRaports(int $santriId): Collection
    {
        return TahfidzRaport::query()
            ->with(['semester.tahunAjaran', 'mustawa', 'halaqah'])
            ->where('santri_id', $santriId)
            ->where('status', StatusRaportTahfidz::Published->value)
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
        $profil = $santri->tahfidzProfil;

        return [
            'nis' => $santri->nis,
            'nisn' => $santri->nisn,
            'nama_lengkap' => $santri->nama_lengkap,
            'jenis_kelamin' => $santri->jenis_kelamin,
            'kelas' => $activeKelas?->nama_kelas ?? ($santri->jenjang_aktif === 'pengabdian' ? 'Pengabdian (13)' : '-'),
            'mustawa_aktif' => $profil?->mustawaAktif?->nama ?? '-',
            'total_hafalan_juz' => $profil?->total_hafalan_juz !== null ? (float) $profil->total_hafalan_juz : 0.0,
            'rincian_hafalan' => $profil?->rincian_hafalan ?? '-',
            'is_khatam' => (bool) ($profil?->is_khatam ?? false),
        ];
    }

    /**
     * @param  Collection<int, TahfidzRaport>  $raports
     * @return Collection<int, array<string, mixed>>
     */
    private function formatPublishedSemesters(Collection $raports): Collection
    {
        return $raports->map(fn (TahfidzRaport $r) => [
            'raport_id' => $r->id,
            'semester_id' => $r->semester_id,
            'tahun_ajaran' => $r->semester?->tahunAjaran?->nama ?? '-',
            'semester' => $r->semester?->nama ?? '-',
            'kode_angka' => $r->semester?->kode_angka,
            'mustawa' => $r->mustawa?->nama ?? '-',
            'halaqah' => $r->halaqah?->nama_halaqah ?? '-',
            'nilai_akhir' => $r->nilai_akhir !== null ? (float) $r->nilai_akhir : null,
            'predikat_akhir' => $r->predikat_akhir,
            'finalized_at' => $r->finalized_at?->toIso8601String(),
        ]);
    }
}
