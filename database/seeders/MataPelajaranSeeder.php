<?php

namespace Database\Seeders;

use App\Models\Ekstrakurikuler;
use App\Models\MataPelajaran;
use Illuminate\Database\Seeder;

class MataPelajaranSeeder extends Seeder
{
    /**
     * Seed mata pelajaran pokok (pondok), tambahan, dan ekstrakurikuler sesuai template DATA RAPORT.
     */
    public function run(): void
    {
        $mapelPokok = [
            ['kode' => 'TRK', 'nama' => 'Tarikh'],
            ['kode' => 'NHW', 'nama' => 'Nahwu'],
            ['kode' => 'HDT', 'nama' => 'Hadits'],
            ['kode' => 'ARB', 'nama' => 'Bahasa Arab'],
            ['kode' => 'SRF', 'nama' => 'Sharaf'],
            ['kode' => 'BLG', 'nama' => 'Ilmu Balaghoh'],
            ['kode' => 'FKH', 'nama' => 'Fikih Kontemporer'],
            ['kode' => 'TFS', 'nama' => 'Tafsir'],
            ['kode' => 'ULQ', 'nama' => "Ulumul Qur'an"],
        ];

        $mapelTambahan = [
            ['kode' => 'BIN', 'nama' => 'Bahasa Indonesia'],
            ['kode' => 'BIG', 'nama' => 'Bahasa Inggris'],
            ['kode' => 'MTK', 'nama' => 'Matematika'],
            ['kode' => 'SNS', 'nama' => 'Sains'],
        ];

        foreach ($mapelPokok as $item) {
            MataPelajaran::query()->updateOrCreate(
                ['kode' => $item['kode']],
                ['nama' => $item['nama'], 'kategori' => 'pokok', 'is_active' => true]
            );
        }

        foreach ($mapelTambahan as $item) {
            MataPelajaran::query()->updateOrCreate(
                ['kode' => $item['kode']],
                ['nama' => $item['nama'], 'kategori' => 'tambahan', 'is_active' => true]
            );
        }

        Ekstrakurikuler::query()->updateOrCreate(
            ['nama' => 'Pencak Silat Perisai Diri'],
            ['is_active' => true]
        );
    }
}
