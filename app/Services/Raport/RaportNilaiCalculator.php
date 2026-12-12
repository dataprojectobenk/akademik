<?php

namespace App\Services\Raport;

use App\Models\KelasMataPelajaran;
use App\Models\Raport;
use App\Models\RaportNilai;
use Illuminate\Support\Facades\DB;

/**
 * Menghitung Nilai Akhir (NA) berbasis komponen PTS, UH 1-4, PAS, aturan remedial cap KKM, serta peringkat kelas.
 */
class RaportNilaiCalculator
{
    /**
     * Hitung Nilai Akhir murni (sebelum remedial). Komponen yang belum diisi (null) dihitung 0.
     */
    public function calculateNilaiMurni(
        ?float $pts,
        ?float $uh1,
        ?float $uh2,
        ?float $uh3,
        ?float $uh4,
        ?float $pas,
        int $bobotPts = 30,
        int $bobotUh = 40,
        int $bobotPas = 30,
    ): float {
        $bobotPerUh = $bobotUh / 4;

        $total = (($pts ?? 0.0) * $bobotPts)
            + ((($uh1 ?? 0.0) + ($uh2 ?? 0.0) + ($uh3 ?? 0.0) + ($uh4 ?? 0.0)) * $bobotPerUh)
            + (($pas ?? 0.0) * $bobotPas);

        return round($total / 100, 2);
    }

    /**
     * Terapkan aturan remedial yang menimpa Nilai Akhir mapel dan mengunci hasil maksimal pada KKM bila tuntas.
     *
     * @return array{is_remedial: bool, nilai_akademik: float}
     */
    public function applyRemedialRule(float $nilaiMurni, ?float $nilaiRemedial, float $kkm): array
    {
        if ($nilaiRemedial === null) {
            return [
                'is_remedial' => false,
                'nilai_akademik' => round($nilaiMurni, 2),
            ];
        }

        $nilaiAkademik = $nilaiRemedial >= $kkm
            ? $kkm
            : max($nilaiMurni, $nilaiRemedial);

        return [
            'is_remedial' => true,
            'nilai_akademik' => round($nilaiAkademik, 2),
        ];
    }

    /**
     * Hitung ulang dan lengkapi kolom turunan pada model RaportNilai sesuai konfigurasi KelasMataPelajaran.
     */
    public function populateComputedFields(RaportNilai $raportNilai, KelasMataPelajaran $kelasMapel): RaportNilai
    {
        $hasAnyNumericScore = $raportNilai->nilai_pts !== null
            || $raportNilai->uh_1 !== null
            || $raportNilai->uh_2 !== null
            || $raportNilai->uh_3 !== null
            || $raportNilai->uh_4 !== null
            || $raportNilai->nilai_pas !== null;

        $kkm = (float) $kelasMapel->kkm;
        $raportNilai->kkm_snapshot = $kkm;

        if (! $hasAnyNumericScore && $raportNilai->nilai_remedial === null) {
            $raportNilai->nilai_murni = null;
            $raportNilai->is_remedial = false;
            $raportNilai->nilai_akademik = null;

            return $raportNilai;
        }

        $nilaiMurni = $this->calculateNilaiMurni(
            pts: $raportNilai->nilai_pts !== null ? (float) $raportNilai->nilai_pts : null,
            uh1: $raportNilai->uh_1 !== null ? (float) $raportNilai->uh_1 : null,
            uh2: $raportNilai->uh_2 !== null ? (float) $raportNilai->uh_2 : null,
            uh3: $raportNilai->uh_3 !== null ? (float) $raportNilai->uh_3 : null,
            uh4: $raportNilai->uh_4 !== null ? (float) $raportNilai->uh_4 : null,
            pas: $raportNilai->nilai_pas !== null ? (float) $raportNilai->nilai_pas : null,
            bobotPts: (int) $kelasMapel->bobot_pts,
            bobotUh: (int) $kelasMapel->bobot_uh,
            bobotPas: (int) $kelasMapel->bobot_pas,
        );

        $remedialResult = $this->applyRemedialRule(
            nilaiMurni: $nilaiMurni,
            nilaiRemedial: $raportNilai->nilai_remedial !== null ? (float) $raportNilai->nilai_remedial : null,
            kkm: $kkm,
        );

        $raportNilai->nilai_murni = $nilaiMurni;
        $raportNilai->is_remedial = $remedialResult['is_remedial'];
        $raportNilai->nilai_akademik = $remedialResult['nilai_akademik'];

        return $raportNilai;
    }

    /**
     * Hitung ulang jumlah nilai, rata-rata, dan peringkat seluruh santri dalam satu kelas & semester.
     */
    public function recalculateKelasRanking(int $kelasId, int $semesterId): void
    {
        DB::transaction(function () use ($kelasId, $semesterId): void {
            $raports = Raport::query()
                ->where('kelas_id', $kelasId)
                ->where('semester_id', $semesterId)
                ->with('raportNilais')
                ->get();

            foreach ($raports as $raport) {
                $nilaiTerisi = $raport->raportNilais
                    ->whereNotNull('nilai_akademik')
                    ->pluck('nilai_akademik')
                    ->map(static fn (mixed $v): float => (float) $v);

                if ($nilaiTerisi->isEmpty()) {
                    $raport->jumlah_nilai = null;
                    $raport->rata_rata_nilai = null;
                    $raport->peringkat = null;
                } else {
                    $raport->jumlah_nilai = round($nilaiTerisi->sum(), 2);
                    $raport->rata_rata_nilai = round($nilaiTerisi->avg(), 2);
                }
            }

            $ranked = $raports
                ->filter(static fn (Raport $r): bool => $r->jumlah_nilai !== null)
                ->sortByDesc(static fn (Raport $r): float => (float) $r->jumlah_nilai)
                ->values();

            $position = 0;
            $previousScore = null;

            foreach ($ranked as $index => $raport) {
                $score = (float) $raport->jumlah_nilai;
                if ($previousScore === null || $score < $previousScore) {
                    $position = $index + 1;
                    $previousScore = $score;
                }
                $raport->peringkat = $position;
            }

            foreach ($raports as $raport) {
                $raport->save();
            }
        });
    }
}
