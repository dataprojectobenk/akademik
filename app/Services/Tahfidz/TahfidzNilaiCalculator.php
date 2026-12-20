<?php

namespace App\Services\Tahfidz;

use App\Enums\Tahfidz\JenisUjianSertifikat;
use App\Enums\Tahfidz\PredikatSetoran;
use App\Models\TahfidzMustawa;
use App\Models\TahfidzPengaturan;
use App\Models\TahfidzRaport;
use App\Models\TahfidzRaportJuz;
use App\Models\TahfidzRaportTahsin;
use App\Models\TahfidzSertifikat;

/**
 * Menghitung nilai Mustawa 1 (Tahsin), Mustawa 2-6 (Tahfizh), serta ujian sertifikasi PTM/PAM
 * berdasarkan konfigurasi fleksibel di TahfidzPengaturan tanpa risiko #DIV/0!.
 */
class TahfidzNilaiCalculator
{
    public function resolveKkm(?TahfidzMustawa $mustawa, TahfidzPengaturan $pengaturan): float
    {
        if ($mustawa && (float) $mustawa->kkm_default > 0) {
            return (float) $mustawa->kkm_default;
        }

        if ($mustawa && $mustawa->isTahsin()) {
            return (float) $pengaturan->kkm_tahsin_default;
        }

        return (float) $pengaturan->kkm_tahfizh_default;
    }

    public function applyRounding(float $value, TahfidzPengaturan $pengaturan): float
    {
        if ($pengaturan->pembulatan_nilai === 'round_integer') {
            return (float) round($value, 0);
        }

        return round($value, 2);
    }

    public function determinePredikat(?float $nilaiAkhir, float $kkm): ?string
    {
        if ($nilaiAkhir === null) {
            return null;
        }

        if ($nilaiAkhir >= 90.0) {
            return PredikatSetoran::Mumtaz->value;
        }

        if ($nilaiAkhir >= 80.0) {
            return PredikatSetoran::JayyidJiddan->value;
        }

        if ($nilaiAkhir >= $kkm) {
            return PredikatSetoran::Jayyid->value;
        }

        if ($nilaiAkhir >= max(0.0, $kkm - 10.0)) {
            return PredikatSetoran::Maqbul->value;
        }

        return PredikatSetoran::Rosib->value;
    }

    public function calculateTahsinNilai(
        ?float $bacaanAcak,
        ?float $talaqqi,
        ?float $lainnya,
        TahfidzPengaturan $pengaturan,
    ): ?float {
        $components = array_filter(
            [$bacaanAcak, $talaqqi, $lainnya],
            static fn (?float $v): bool => $v !== null
        );

        if ($components === []) {
            return null;
        }

        if ($pengaturan->tahsin_mode_hitung === 'bobot_persen') {
            $pairs = [
                [$bacaanAcak, (int) $pengaturan->tahsin_bobot_acak],
                [$talaqqi, (int) $pengaturan->tahsin_bobot_talaqqi],
                [$lainnya, (int) $pengaturan->tahsin_bobot_lainnya],
            ];

            $weightedSum = 0.0;
            $filledWeight = 0;
            foreach ($pairs as [$val, $weight]) {
                if ($val !== null && $weight > 0) {
                    $weightedSum += $val * $weight;
                    $filledWeight += $weight;
                }
            }

            if ($filledWeight > 0) {
                return $this->applyRounding($weightedSum / $filledWeight, $pengaturan);
            }
        }

        $avg = array_sum($components) / count($components);

        return $this->applyRounding($avg, $pengaturan);
    }

    public function calculateJuzNilaiAkhir(
        ?float $nilaiTasmi,
        ?float $nilaiMunaqosyah,
        TahfidzPengaturan $pengaturan,
    ): ?float {
        if ($nilaiTasmi === null || $nilaiMunaqosyah === null) {
            return null;
        }

        [$bTasmi, $bMunaqosyah] = $this->resolveTahfizhWeights($pengaturan);
        $raw = (($nilaiTasmi * $bTasmi) + ($nilaiMunaqosyah * $bMunaqosyah)) / 100;

        return $this->applyRounding($raw, $pengaturan);
    }

    /**
     * Hitung rata-rata Tasmi', rata-rata Munaqosyah, dan Nilai Akhir dari kumpulan baris juz
     * (aman terhadap sel kosong, tidak pernah menghasilkan #DIV/0!).
     *
     * @param  iterable<int, array{nilai_tasmi?: mixed, nilai_munaqosyah?: mixed}|object>  $juzRows
     * @return array{rata_rata_tasmi: ?float, rata_rata_munaqosyah: ?float, nilai_akhir: ?float}
     */
    public function summarizeJuzScores(iterable $juzRows, TahfidzPengaturan $pengaturan): array
    {
        $tasmiValues = [];
        $munaqosyahValues = [];

        foreach ($juzRows as $row) {
            $tasmi = is_array($row) ? ($row['nilai_tasmi'] ?? null) : ($row->nilai_tasmi ?? null);
            $munaqosyah = is_array($row) ? ($row['nilai_munaqosyah'] ?? null) : ($row->nilai_munaqosyah ?? null);

            if ($tasmi !== null && $tasmi !== '') {
                $tasmiValues[] = (float) $tasmi;
            }
            if ($munaqosyah !== null && $munaqosyah !== '') {
                $munaqosyahValues[] = (float) $munaqosyah;
            }
        }

        $rataTasmi = $tasmiValues !== []
            ? round(array_sum($tasmiValues) / count($tasmiValues), 2)
            : null;
        $rataMunaqosyah = $munaqosyahValues !== []
            ? round(array_sum($munaqosyahValues) / count($munaqosyahValues), 2)
            : null;

        $nilaiAkhir = null;
        if ($rataTasmi !== null && $rataMunaqosyah !== null) {
            [$bTasmi, $bMunaqosyah] = $this->resolveTahfizhWeights($pengaturan);
            $raw = (($rataTasmi * $bTasmi) + ($rataMunaqosyah * $bMunaqosyah)) / 100;
            $nilaiAkhir = $this->applyRounding($raw, $pengaturan);
        }

        return [
            'rata_rata_tasmi' => $rataTasmi,
            'rata_rata_munaqosyah' => $rataMunaqosyah,
            'nilai_akhir' => $nilaiAkhir,
        ];
    }

    public function recalculateRaport(
        TahfidzRaport $raport,
        TahfidzPengaturan $pengaturan,
        ?int $actorId = null,
    ): TahfidzRaport {
        $raport->load(['mustawa', 'tahsin', 'juzs']);
        $mustawa = $raport->mustawa;
        $kkm = $this->resolveKkm($mustawa, $pengaturan);

        if ($mustawa && $mustawa->isTahsin()) {
            /** @var ?TahfidzRaportTahsin $tahsin */
            $tahsin = $raport->tahsin;
            $nilaiAkhir = $tahsin
                ? $this->calculateTahsinNilai(
                    $tahsin->nilai_bacaan_halaman_acak !== null ? (float) $tahsin->nilai_bacaan_halaman_acak : null,
                    $tahsin->nilai_halaman_talaqqi !== null ? (float) $tahsin->nilai_halaman_talaqqi : null,
                    $tahsin->nilai_lainnya !== null ? (float) $tahsin->nilai_lainnya : null,
                    $pengaturan,
                )
                : null;

            if ($tahsin) {
                $tahsin->update([
                    'nilai_rata_rata' => $nilaiAkhir,
                    'updated_by' => $actorId ?? $tahsin->updated_by,
                ]);
            }

            $raport->update([
                'rata_rata_tasmi' => null,
                'rata_rata_munaqosyah' => null,
                'nilai_akhir' => $nilaiAkhir,
                'predikat_akhir' => $this->determinePredikat($nilaiAkhir, $kkm),
                'rekomendasi_kenaikan_mustawa' => $raport->rekomendasi_kenaikan_mustawa ?? ($nilaiAkhir !== null ? $nilaiAkhir >= $kkm : null),
                'updated_by' => $actorId ?? $raport->updated_by,
            ]);

            return $raport->fresh(['mustawa', 'tahsin', 'juzs']);
        }

        // Mustawa 2-6 (Tahfizh)
        foreach ($raport->juzs as $juzRow) {
            /** @var TahfidzRaportJuz $juzRow */
            $nilaiJuz = $this->calculateJuzNilaiAkhir(
                $juzRow->nilai_tasmi !== null ? (float) $juzRow->nilai_tasmi : null,
                $juzRow->nilai_munaqosyah !== null ? (float) $juzRow->nilai_munaqosyah : null,
                $pengaturan,
            );
            if ((string) $juzRow->nilai_akhir_juz !== (string) $nilaiJuz) {
                $juzRow->update(['nilai_akhir_juz' => $nilaiJuz]);
            }
        }

        $summary = $this->summarizeJuzScores($raport->juzs, $pengaturan);

        $raport->update([
            'rata_rata_tasmi' => $summary['rata_rata_tasmi'],
            'rata_rata_munaqosyah' => $summary['rata_rata_munaqosyah'],
            'nilai_akhir' => $summary['nilai_akhir'],
            'predikat_akhir' => $this->determinePredikat($summary['nilai_akhir'], $kkm),
            'updated_by' => $actorId ?? $raport->updated_by,
        ]);

        return $raport->fresh(['mustawa', 'tahsin', 'juzs']);
    }

    public function recalculateSertifikat(
        TahfidzSertifikat $sertifikat,
        TahfidzPengaturan $pengaturan,
        ?int $actorId = null,
    ): TahfidzSertifikat {
        $sertifikat->load('juzs');
        $juzs = $sertifikat->juzs->sortBy('urutan')->values();

        $paketJuz = $juzs->pluck('juz_ke')
            ->filter(static fn ($j): bool => $j !== null)
            ->implode(',');

        $summary = $this->summarizeJuzScores($juzs, $pengaturan);

        $sertifikat->update([
            'paket_juz' => $paketJuz !== '' ? $paketJuz : $sertifikat->paket_juz,
            'rata_rata_tasmi' => $summary['rata_rata_tasmi'],
            'rata_rata_munaqosyah' => $summary['rata_rata_munaqosyah'],
            'nilai_akhir' => $summary['nilai_akhir'],
            'updated_by' => $actorId ?? $sertifikat->updated_by,
        ]);

        return $sertifikat->fresh(['juzs', 'mustawa', 'santri']);
    }

    public function formatPaketLabel(JenisUjianSertifikat|string $jenisUjian, string $paketJuz): string
    {
        $kode = $jenisUjian instanceof JenisUjianSertifikat ? $jenisUjian->value : $jenisUjian;

        return "{$kode} · Juz {$paketJuz}";
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function resolveTahfizhWeights(TahfidzPengaturan $pengaturan): array
    {
        $bTasmi = (int) $pengaturan->tahfizh_bobot_tasmi;
        $bMunaqosyah = (int) $pengaturan->tahfizh_bobot_munaqosyah;

        if (($bTasmi + $bMunaqosyah) !== 100) {
            return [50, 50];
        }

        return [$bTasmi, $bMunaqosyah];
    }
}
