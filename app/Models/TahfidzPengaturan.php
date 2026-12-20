<?php

namespace App\Models;

use App\Enums\Tahfidz\PredikatKehadiranHalaqah;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'koordinator_tahfidz_id',
    'kkm_tahsin_default',
    'kkm_tahfizh_default',
    'tahsin_mode_hitung',
    'tahsin_bobot_acak',
    'tahsin_bobot_talaqqi',
    'tahsin_bobot_lainnya',
    'tahfizh_bobot_tasmi',
    'tahfizh_bobot_munaqosyah',
    'pembulatan_nilai',
    'mode_periode_kehadiran',
    'bulan_kehadiran_aktif',
    'sesi_absensi_halaqah',
    'terlambat_dihitung_hadir',
    'ambang_predikat_kehadiran',
    'sertakan_kelas_13_dan_khatam',
    'judul_raport_tahsin',
    'judul_raport_tahfidz',
    'tampilkan_rekap_setoran',
    'tampilkan_riwayat_sertifikat',
    'tampilkan_kehadiran_halaqah',
    'tampilkan_ttd_mudir',
    'tampilkan_ttd_koordinator',
    'updated_by',
])]
class TahfidzPengaturan extends Model
{
    protected $table = 'tahfidz_pengaturans';

    protected function casts(): array
    {
        return [
            'kkm_tahsin_default' => 'decimal:2',
            'kkm_tahfizh_default' => 'decimal:2',
            'tahsin_bobot_acak' => 'integer',
            'tahsin_bobot_talaqqi' => 'integer',
            'tahsin_bobot_lainnya' => 'integer',
            'tahfizh_bobot_tasmi' => 'integer',
            'tahfizh_bobot_munaqosyah' => 'integer',
            'bulan_kehadiran_aktif' => 'array',
            'sesi_absensi_halaqah' => 'array',
            'terlambat_dihitung_hadir' => 'boolean',
            'ambang_predikat_kehadiran' => 'array',
            'sertakan_kelas_13_dan_khatam' => 'boolean',
            'tampilkan_rekap_setoran' => 'boolean',
            'tampilkan_riwayat_sertifikat' => 'boolean',
            'tampilkan_kehadiran_halaqah' => 'boolean',
            'tampilkan_ttd_mudir' => 'boolean',
            'tampilkan_ttd_koordinator' => 'boolean',
        ];
    }

    public function koordinatorTahfidz(): BelongsTo
    {
        return $this->belongsTo(User::class, 'koordinator_tahfidz_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Daftar bulan aktif untuk kehadiran halaqah sesuai kode semester (1=Ganjil, 2=Genap).
     *
     * @return list<int>
     */
    public function resolvedBulanAktif(int $kodeSemester = 1): array
    {
        if (is_array($this->bulan_kehadiran_aktif) && $this->bulan_kehadiran_aktif !== []) {
            $filtered = array_values(array_filter(
                array_unique(array_map('intval', $this->bulan_kehadiran_aktif)),
                static fn (int $b): bool => $kodeSemester === 2 ? ($b >= 1 && $b <= 6) : ($b >= 7 && $b <= 12)
            ));

            if ($filtered !== []) {
                usort($filtered, static function (int $a, int $b): int {
                    $orderA = $a >= 7 ? $a - 6 : $a + 6;
                    $orderB = $b >= 7 ? $b - 6 : $b + 6;

                    return $orderA <=> $orderB;
                });

                return $filtered;
            }
        }

        if ($this->mode_periode_kehadiran === 'triwulan') {
            return $kodeSemester === 2 ? [1, 2, 3] : [7, 8, 9];
        }

        return $kodeSemester === 2 ? [1, 2, 3, 4, 5, 6] : [7, 8, 9, 10, 11, 12];
    }

    /**
     * Daftar sesi absensi harian halaqah yang aktif (default multi-sesi: Ba'da Subuh & Ba'da Ashar).
     *
     * @return list<array{kode: string, label: string}>
     */
    public function resolvedSesiAbsensi(): array
    {
        $raw = $this->sesi_absensi_halaqah;
        if (! is_array($raw) || $raw === []) {
            return self::defaultSesiAbsensi();
        }

        $sesi = [];
        foreach ($raw as $item) {
            if (! is_array($item)) {
                continue;
            }
            $kode = trim((string) ($item['kode'] ?? ''));
            $label = trim((string) ($item['label'] ?? ''));
            if ($kode !== '' && $label !== '') {
                $sesi[] = ['kode' => $kode, 'label' => $label];
            }
        }

        return $sesi !== [] ? $sesi : self::defaultSesiAbsensi();
    }

    /**
     * @return list<array{kode: string, label: string}>
     */
    public static function defaultSesiAbsensi(): array
    {
        return [
            ['kode' => 'subuh', 'label' => "Ba'da Subuh"],
            ['kode' => 'ashar', 'label' => "Ba'da Ashar"],
        ];
    }

    /**
     * Ambang konversi persentase kehadiran & batas Alpa ke predikat A/B/C/D.
     *
     * @return array{
     *     A: array{min_persen: int, max_alpa: ?int},
     *     B: array{min_persen: int, max_alpa: ?int},
     *     C: array{min_persen: int, max_alpa: ?int}
     * }
     */
    public function resolvedAmbangPredikat(): array
    {
        $defaults = self::defaultAmbangPredikat();
        $raw = is_array($this->ambang_predikat_kehadiran) ? $this->ambang_predikat_kehadiran : [];

        $result = [];
        foreach (['A', 'B', 'C'] as $grade) {
            $item = is_array($raw[$grade] ?? null) ? $raw[$grade] : [];
            $minPersen = isset($item['min_persen']) && $item['min_persen'] !== ''
                ? max(0, min(100, (int) $item['min_persen']))
                : $defaults[$grade]['min_persen'];
            $maxAlpa = array_key_exists('max_alpa', $item)
                ? ($item['max_alpa'] === null || $item['max_alpa'] === '' ? null : max(0, (int) $item['max_alpa']))
                : $defaults[$grade]['max_alpa'];

            $result[$grade] = [
                'min_persen' => $minPersen,
                'max_alpa' => $maxAlpa,
            ];
        }

        return $result;
    }

    /**
     * @return array{
     *     A: array{min_persen: int, max_alpa: ?int},
     *     B: array{min_persen: int, max_alpa: ?int},
     *     C: array{min_persen: int, max_alpa: ?int}
     * }
     */
    public static function defaultAmbangPredikat(): array
    {
        return [
            'A' => ['min_persen' => 95, 'max_alpa' => 0],
            'B' => ['min_persen' => 85, 'max_alpa' => 1],
            'C' => ['min_persen' => 75, 'max_alpa' => null],
        ];
    }

    public function tentukanPredikatKehadiran(float $persen, int $jumlahAlpa): PredikatKehadiranHalaqah
    {
        $ambang = $this->resolvedAmbangPredikat();

        foreach (['A' => PredikatKehadiranHalaqah::A, 'B' => PredikatKehadiranHalaqah::B, 'C' => PredikatKehadiranHalaqah::C] as $key => $enum) {
            $rule = $ambang[$key];
            $alpaOk = $rule['max_alpa'] === null || $jumlahAlpa <= $rule['max_alpa'];
            if ($persen >= $rule['min_persen'] && $alpaOk) {
                return $enum;
            }
        }

        return PredikatKehadiranHalaqah::D;
    }
}
