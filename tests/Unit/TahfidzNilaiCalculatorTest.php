<?php

namespace Tests\Unit;

use App\Models\TahfidzPengaturan;
use App\Services\Tahfidz\TahfidzNilaiCalculator;
use Tests\TestCase;

class TahfidzNilaiCalculatorTest extends TestCase
{
    public function test_tahsin_rata_rata_and_bobot_persen_calculations(): void
    {
        $calc = new TahfidzNilaiCalculator;

        $pengaturanRata = new TahfidzPengaturan([
            'tahsin_mode_hitung' => 'rata_rata',
            'pembulatan_nilai' => 'round_integer',
        ]);

        // All null -> null (no division by zero)
        $this->assertNull($calc->calculateTahsinNilai(null, null, null, $pengaturanRata));
        // Only 2 filled -> averaged fairly over 2, rounded to integer
        $this->assertSame(86.0, $calc->calculateTahsinNilai(85.0, 86.0, null, $pengaturanRata));
        // All 3 filled -> (80+85+90)/3 = 85
        $this->assertSame(85.0, $calc->calculateTahsinNilai(80.0, 85.0, 90.0, $pengaturanRata));

        $pengaturanBobot = new TahfidzPengaturan([
            'tahsin_mode_hitung' => 'bobot_persen',
            'tahsin_bobot_acak' => 40,
            'tahsin_bobot_talaqqi' => 40,
            'tahsin_bobot_lainnya' => 20,
            'pembulatan_nilai' => 'decimal_2',
        ]);

        // (90*40 + 80*40 + 70*20) / 100 = (3600 + 3200 + 1400) / 100 = 82.00
        $this->assertSame(82.0, $calc->calculateTahsinNilai(90.0, 80.0, 70.0, $pengaturanBobot));

        // Partial filled components in bobot_persen normalize over filled weights (not treating null as 0)
        // (90*40 + 80*40) / 80 = 85.00
        $this->assertSame(85.0, $calc->calculateTahsinNilai(90.0, 80.0, null, $pengaturanBobot));

        // Custom bulan_kehadiran_aktif sorts chronologically and respects Ganjil vs Genap
        $pengaturanBulan = new TahfidzPengaturan([
            'mode_periode_kehadiran' => 'semester',
            'bulan_kehadiran_aktif' => [10, 7, 8],
        ]);
        $this->assertSame([7, 8, 10], $pengaturanBulan->resolvedBulanAktif(1));
        $this->assertSame([1, 2, 3, 4, 5, 6], $pengaturanBulan->resolvedBulanAktif(2));
    }

    public function test_pam_6_juz_and_empty_slots_never_produce_div_zero(): void
    {
        $calc = new TahfidzNilaiCalculator;
        $pengaturan = new TahfidzPengaturan([
            'tahfizh_bobot_tasmi' => 50,
            'tahfizh_bobot_munaqosyah' => 50,
            'pembulatan_nilai' => 'round_integer',
        ]);

        // Empty slots -> null everywhere
        $empty = $calc->summarizeJuzScores([
            ['nilai_tasmi' => null, 'nilai_munaqosyah' => null],
            ['nilai_tasmi' => '', 'nilai_munaqosyah' => ''],
        ], $pengaturan);
        $this->assertNull($empty['rata_rata_tasmi']);
        $this->assertNull($empty['rata_rata_munaqosyah']);
        $this->assertNull($empty['nilai_akhir']);

        // Only Tasmi filled -> rata_rata_tasmi computed, rata_rata_munaqosyah & nilai_akhir null
        $partial = $calc->summarizeJuzScores([
            ['nilai_tasmi' => 90, 'nilai_munaqosyah' => null],
            ['nilai_tasmi' => 80, 'nilai_munaqosyah' => null],
        ], $pengaturan);
        $this->assertSame(85.0, $partial['rata_rata_tasmi']);
        $this->assertNull($partial['rata_rata_munaqosyah']);
        $this->assertNull($partial['nilai_akhir']);

        // Full 6 Juz PAM: all 6 juzs must be included in average (unlike legacy sheet bug)
        $pam = $calc->summarizeJuzScores([
            ['nilai_tasmi' => 90, 'nilai_munaqosyah' => 80],
            ['nilai_tasmi' => 90, 'nilai_munaqosyah' => 80],
            ['nilai_tasmi' => 90, 'nilai_munaqosyah' => 80],
            ['nilai_tasmi' => 70, 'nilai_munaqosyah' => 60],
            ['nilai_tasmi' => 70, 'nilai_munaqosyah' => 60],
            ['nilai_tasmi' => 70, 'nilai_munaqosyah' => 60],
        ], $pengaturan);

        $this->assertSame(80.0, $pam['rata_rata_tasmi']);
        $this->assertSame(70.0, $pam['rata_rata_munaqosyah']);
        $this->assertSame(75.0, $pam['nilai_akhir']);
    }

    public function test_predikat_determination(): void
    {
        $calc = new TahfidzNilaiCalculator;

        $this->assertNull($calc->determinePredikat(null, 70));
        $this->assertSame('Mumtaz', $calc->determinePredikat(92, 70));
        $this->assertSame('Jayyid Jiddan', $calc->determinePredikat(84, 70));
        $this->assertSame('Jayyid', $calc->determinePredikat(70, 70));
        $this->assertSame('Maqbul', $calc->determinePredikat(65, 70));
        $this->assertSame('Rosib', $calc->determinePredikat(55, 70));
    }
}
