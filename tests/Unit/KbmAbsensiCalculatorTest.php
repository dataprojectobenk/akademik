<?php

namespace Tests\Unit;

use App\Enums\Kbm\StatusAbsensiKbm;
use App\Enums\Kesehatan\StatusVerifikasiKesehatan;
use App\Models\KbmAbsensiKetidakhadiran;
use App\Models\KbmJurnalPertemuan;
use App\Services\Kbm\KbmAbsensiService;
use App\Services\Raport\RaportWorkspaceService;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class KbmAbsensiCalculatorTest extends TestCase
{
    private KbmAbsensiService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new KbmAbsensiService(new RaportWorkspaceService);
    }

    public function test_daily_raport_conversion_counts_days_meeting_four_jp_threshold(): void
    {
        $jurnals = collect([
            // Hari 1: 2 JP Alpa + 2 JP Alpa = 4 JP -> 1 hari Alpa
            $this->makeJurnal('2026-08-10', 2, [
                ['santri_id' => 1, 'status' => StatusAbsensiKbm::Alpa],
            ]),
            $this->makeJurnal('2026-08-10', 2, [
                ['santri_id' => 1, 'status' => StatusAbsensiKbm::Alpa],
            ]),
            // Hari 2: 3 JP Izin (< 4 JP) -> 0 hari tidak masuk raport
            $this->makeJurnal('2026-08-11', 3, [
                ['santri_id' => 1, 'status' => StatusAbsensiKbm::Izin],
            ]),
            // Hari 3: 2 JP Sakit (pending) + 2 JP Izin = hanya 2 JP sah (< 4 JP) -> 0 hari
            $this->makeJurnal('2026-08-12', 2, [
                ['santri_id' => 1, 'status' => StatusAbsensiKbm::Sakit, 'verif' => StatusVerifikasiKesehatan::Pending],
            ]),
            $this->makeJurnal('2026-08-12', 2, [
                ['santri_id' => 1, 'status' => StatusAbsensiKbm::Izin],
            ]),
            // Hari 4: 2 JP Sakit (approved) + 2 JP Izin = 4 JP seri -> prioritas Sakit
            $this->makeJurnal('2026-08-13', 2, [
                ['santri_id' => 1, 'status' => StatusAbsensiKbm::Sakit, 'verif' => StatusVerifikasiKesehatan::Approved],
            ]),
            $this->makeJurnal('2026-08-13', 2, [
                ['santri_id' => 1, 'status' => StatusAbsensiKbm::Izin],
            ]),
            // Hari 5: 4 JP Terlambat -> dihitung hadir jika terlambat_dihitung_hadir = true
            $this->makeJurnal('2026-08-14', 4, [
                ['santri_id' => 1, 'status' => StatusAbsensiKbm::Terlambat],
            ]),
        ]);

        $result = $this->service->calculateDailyRaportAbsences($jurnals, [
            'jp_per_hari' => 6,
            'ambang_jp_tidak_masuk' => 4,
            'terlambat_dihitung_hadir' => true,
        ]);

        $santri = $result[1];
        $this->assertSame(1, $santri['sakit_hari']);
        $this->assertSame(0, $santri['izin_hari']);
        $this->assertSame(1, $santri['alpa_hari']);
        $this->assertSame(2, $santri['total_hari_tidak_masuk']);
        $this->assertSame(2, $santri['sakit_jp']);
        $this->assertSame(2, $santri['sakit_pending_jp']);
        $this->assertSame(7, $santri['izin_jp']);
        $this->assertSame(4, $santri['alpa_jp']);
        $this->assertSame(1, $santri['sakit_pertemuan']);
        $this->assertSame(1, $santri['sakit_pending_pertemuan']);
        $this->assertSame(3, $santri['izin_pertemuan']);
        $this->assertSame(2, $santri['alpa_pertemuan']);
        $this->assertSame(1, $santri['terlambat_count']);
    }

    public function test_tie_breaker_and_terlambat_as_absent_option(): void
    {
        $jurnals = collect([
            // 2 JP Izin + 2 JP Alpa -> seri -> prioritas Izin > Alpa
            $this->makeJurnal('2026-08-15', 2, [
                ['santri_id' => 2, 'status' => StatusAbsensiKbm::Izin],
            ]),
            $this->makeJurnal('2026-08-15', 2, [
                ['santri_id' => 2, 'status' => StatusAbsensiKbm::Alpa],
            ]),
            // 4 JP Terlambat -> dihitung Alpa bila terlambat_dihitung_hadir = false
            $this->makeJurnal('2026-08-16', 4, [
                ['santri_id' => 2, 'status' => StatusAbsensiKbm::Terlambat],
            ]),
        ]);

        $result = $this->service->calculateDailyRaportAbsences($jurnals, [
            'jp_per_hari' => 6,
            'ambang_jp_tidak_masuk' => 4,
            'terlambat_dihitung_hadir' => false,
        ]);

        $santri = $result[2];
        $this->assertSame(0, $santri['sakit_hari']);
        $this->assertSame(1, $santri['izin_hari']);
        $this->assertSame(1, $santri['alpa_hari']);
        $this->assertSame(6, $santri['alpa_jp']);
        $this->assertSame(0, $santri['sakit_pertemuan']);
        $this->assertSame(1, $santri['izin_pertemuan']);
        $this->assertSame(2, $santri['alpa_pertemuan']);
    }

    /**
     * @param  list<array{santri_id: int, status: StatusAbsensiKbm, verif?: StatusVerifikasiKesehatan}>  $items
     */
    private function makeJurnal(string $tanggal, int $jumlahJp, array $items): KbmJurnalPertemuan
    {
        $jurnal = new KbmJurnalPertemuan([
            'tanggal' => $tanggal,
            'jumlah_jp' => $jumlahJp,
        ]);

        $rows = new Collection;
        foreach ($items as $item) {
            $kh = new KbmAbsensiKetidakhadiran([
                'santri_id' => $item['santri_id'],
                'status' => $item['status'],
                'status_verifikasi_kesehatan' => $item['verif'] ?? null,
            ]);
            $rows->push($kh);
        }

        $jurnal->setRelation('ketidakhadirans', $rows);

        return $jurnal;
    }
}
