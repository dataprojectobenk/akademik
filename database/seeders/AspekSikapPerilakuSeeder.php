<?php

namespace Database\Seeders;

use App\Models\AspekSikapPerilaku;
use Illuminate\Database\Seeder;

class AspekSikapPerilakuSeeder extends Seeder
{
    /**
     * Seed 11 indikator Sikap dan 11 indikator Perilaku sesuai template DATA RAPORT.
     */
    public function run(): void
    {
        $sikapItems = [
            'Ketaatan kepada Allah dan Rasul',
            'Bersyukur kepada Allah',
            'Bersabar',
            'Ketaatan kepada Orang Tua',
            'Ketaatan kepada Guru',
            'Kedisplinan',
            'Kejujuran',
            'Amanah',
            'Kesungguhan',
            'Kemandirian',
            'Kesopanan',
        ];

        $perilakuItems = [
            'Beribadah',
            'Birrul Walidain',
            'Berbicara',
            'Berpakaian',
            'Kebersihan',
            'Kerajinan',
            'Kerapihan',
            'Kerjasama',
            "Amar Ma'ruf Nahi Munkar",
            'Kepemimpinan',
            'Pola Makan dan Minum',
        ];

        foreach ($sikapItems as $index => $nama) {
            AspekSikapPerilaku::query()->updateOrCreate(
                ['kategori' => 'sikap', 'nama' => $nama],
                ['urutan' => $index + 1, 'is_active' => true]
            );
        }

        foreach ($perilakuItems as $index => $nama) {
            AspekSikapPerilaku::query()->updateOrCreate(
                ['kategori' => 'perilaku', 'nama' => $nama],
                ['urutan' => $index + 1, 'is_active' => true]
            );
        }
    }
}
