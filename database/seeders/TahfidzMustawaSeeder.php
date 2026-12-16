<?php

namespace Database\Seeders;

use App\Models\TahfidzMustawa;
use Illuminate\Database\Seeder;

class TahfidzMustawaSeeder extends Seeder
{
    /**
     * Seed master jenjang Mustawa 1-6 dan status Khatam 30 Juz.
     */
    public function run(): void
    {
        $items = [
            [
                'kode' => 'M1',
                'angka_romawi' => 'I',
                'urutan' => 1,
                'nama' => 'Mustawa 1 (Tahsin)',
                'tipe' => 'tahsin',
                'target_juz_min' => 0,
                'target_juz_max' => 0,
                'deskripsi' => 'Kelas Tahsin (penilaian Bacaan Halaman Acak, Halaman Talaqqi, Materi/Hafalan, dan Catatan).',
            ],
            [
                'kode' => 'M2',
                'angka_romawi' => 'II',
                'urutan' => 2,
                'nama' => 'Mustawa 2 (Tahfizh 1–6 Juz)',
                'tipe' => 'tahfizh',
                'target_juz_min' => 1,
                'target_juz_max' => 6,
                'deskripsi' => 'Program Tahfizh target hafalan 1–6 Juz.',
            ],
            [
                'kode' => 'M3',
                'angka_romawi' => 'III',
                'urutan' => 3,
                'nama' => 'Mustawa 3 (Tahfizh 7–12 Juz)',
                'tipe' => 'tahfizh',
                'target_juz_min' => 7,
                'target_juz_max' => 12,
                'deskripsi' => 'Program Tahfizh target hafalan 7–12 Juz.',
            ],
            [
                'kode' => 'M4',
                'angka_romawi' => 'IV',
                'urutan' => 4,
                'nama' => 'Mustawa 4 (Tahfizh 13–18 Juz)',
                'tipe' => 'tahfizh',
                'target_juz_min' => 13,
                'target_juz_max' => 18,
                'deskripsi' => 'Program Tahfizh target hafalan 13–18 Juz.',
            ],
            [
                'kode' => 'M5',
                'angka_romawi' => 'V',
                'urutan' => 5,
                'nama' => 'Mustawa 5 (Tahfizh 19–24 Juz)',
                'tipe' => 'tahfizh',
                'target_juz_min' => 19,
                'target_juz_max' => 24,
                'deskripsi' => 'Program Tahfizh target hafalan 19–24 Juz.',
            ],
            [
                'kode' => 'M6',
                'angka_romawi' => 'VI',
                'urutan' => 6,
                'nama' => 'Mustawa 6 (Tahfizh 25–30 Juz)',
                'tipe' => 'tahfizh',
                'target_juz_min' => 25,
                'target_juz_max' => 30,
                'deskripsi' => 'Program Tahfizh target hafalan 25–30 Juz.',
            ],
            [
                'kode' => 'KHATAM',
                'angka_romawi' => '-',
                'urutan' => 7,
                'nama' => 'Khatam / Pasca-Tahfizh (30 Juz)',
                'tipe' => 'tahfizh',
                'target_juz_min' => 30,
                'target_juz_max' => 30,
                'deskripsi' => 'Santri khatam 30 Juz (fokus Itqoniyyah, Dauriyyah, atau penyempurnaan ujian).',
            ],
        ];

        foreach ($items as $item) {
            TahfidzMustawa::query()->updateOrCreate(
                ['kode' => $item['kode']],
                [
                    'angka_romawi' => $item['angka_romawi'],
                    'urutan' => $item['urutan'],
                    'nama' => $item['nama'],
                    'tipe' => $item['tipe'],
                    'target_juz_min' => $item['target_juz_min'],
                    'target_juz_max' => $item['target_juz_max'],
                    'deskripsi' => $item['deskripsi'],
                    'is_active' => true,
                ]
            );
        }
    }
}
