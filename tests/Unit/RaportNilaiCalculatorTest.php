<?php

namespace Tests\Unit;

use App\Services\Raport\RaportNilaiCalculator;
use PHPUnit\Framework\TestCase;

class RaportNilaiCalculatorTest extends TestCase
{
    private RaportNilaiCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new RaportNilaiCalculator();
    }

    public function test_calculates_nilai_murni_matching_mafatih_formula(): void
    {
        // Formula: PTS 30% + UH1 10% + UH2 10% + UH3 10% + UH4 10% + PAS 30%
        $na = $this->calculator->calculateNilaiMurni(
            pts: 11,
            uh1: 80,
            uh2: 40,
            uh3: 60,
            uh4: 80,
            pas: 5,
        );

        $this->assertSame(30.8, $na);

        $naDecimal = $this->calculator->calculateNilaiMurni(
            pts: 10.5,
            uh1: 80,
            uh2: 40,
            uh3: 60,
            uh4: 80,
            pas: 5,
        );

        $this->assertSame(30.65, $naDecimal);
    }

    public function test_treats_null_components_as_zero(): void
    {
        // PTS = 8, UH1-4 = null, PAS = null => 8 * 0.30 = 2.40
        $na = $this->calculator->calculateNilaiMurni(
            pts: 8,
            uh1: null,
            uh2: null,
            uh3: null,
            uh4: null,
            pas: null,
        );

        $this->assertSame(2.4, $na);
    }

    public function test_remedial_above_or_equal_kkm_caps_nilai_akademik_at_kkm(): void
    {
        $result = $this->calculator->applyRemedialRule(
            nilaiMurni: 45.0,
            nilaiRemedial: 78.0,
            kkm: 60.0,
        );

        $this->assertTrue($result['is_remedial']);
        $this->assertSame(60.0, $result['nilai_akademik']);

        $exactKkm = $this->calculator->applyRemedialRule(
            nilaiMurni: 52.5,
            nilaiRemedial: 60.0,
            kkm: 60.0,
        );

        $this->assertTrue($exactKkm['is_remedial']);
        $this->assertSame(60.0, $exactKkm['nilai_akademik']);
    }

    public function test_remedial_below_kkm_takes_maximum_of_murni_and_remedial(): void
    {
        $improved = $this->calculator->applyRemedialRule(
            nilaiMurni: 45.0,
            nilaiRemedial: 55.0,
            kkm: 60.0,
        );

        $this->assertTrue($improved['is_remedial']);
        $this->assertSame(55.0, $improved['nilai_akademik']);

        $notLowered = $this->calculator->applyRemedialRule(
            nilaiMurni: 45.0,
            nilaiRemedial: 35.0,
            kkm: 60.0,
        );

        $this->assertTrue($notLowered['is_remedial']);
        $this->assertSame(45.0, $notLowered['nilai_akademik']);
    }

    public function test_without_remedial_keeps_nilai_murni(): void
    {
        $result = $this->calculator->applyRemedialRule(
            nilaiMurni: 78.5,
            nilaiRemedial: null,
            kkm: 60.0,
        );

        $this->assertFalse($result['is_remedial']);
        $this->assertSame(78.5, $result['nilai_akademik']);
    }
}
