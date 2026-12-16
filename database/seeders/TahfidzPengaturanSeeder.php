<?php

namespace Database\Seeders;

use App\Models\TahfidzPengaturan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class TahfidzPengaturanSeeder extends Seeder
{
    /**
     * Seed konfigurasi default modul Tahfidz & Tahsin.
     */
    public function run(): void
    {
        if (TahfidzPengaturan::query()->exists()) {
            return;
        }

        $payload = [
            'kkm_tahsin_default' => 70.00,
            'kkm_tahfizh_default' => 70.00,
            'tahsin_mode_hitung' => 'rata_rata',
            'tahsin_bobot_acak' => 34,
            'tahsin_bobot_talaqqi' => 33,
            'tahsin_bobot_lainnya' => 33,
            'tahfizh_bobot_tasmi' => 50,
            'tahfizh_bobot_munaqosyah' => 50,
            'pembulatan_nilai' => 'round_integer',
            'mode_periode_kehadiran' => 'semester',
            'bulan_kehadiran_aktif' => null,
            'sertakan_kelas_13_dan_khatam' => true,
            'judul_raport_tahsin' => 'LAPORAN HASIL BELAJAR TAHSIN AL-QURAN',
            'judul_raport_tahfidz' => 'LAPORAN HASIL BELAJAR TAHFIDZ AL-QURAN',
            'tampilkan_rekap_setoran' => true,
            'tampilkan_riwayat_sertifikat' => true,
            'tampilkan_kehadiran_halaqah' => true,
            'tampilkan_ttd_mudir' => true,
            'tampilkan_ttd_koordinator' => false,
        ];

        if (Schema::hasColumn('tahfidz_pengaturans', 'sesi_absensi_halaqah')) {
            $payload['sesi_absensi_halaqah'] = TahfidzPengaturan::defaultSesiAbsensi();
            $payload['terlambat_dihitung_hadir'] = true;
            $payload['ambang_predikat_kehadiran'] = TahfidzPengaturan::defaultAmbangPredikat();
        }

        TahfidzPengaturan::query()->create($payload);
    }
}
