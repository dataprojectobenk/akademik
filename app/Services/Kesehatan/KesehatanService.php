<?php

namespace App\Services\Kesehatan;

use App\Enums\Kbm\StatusAbsensiKbm;
use App\Enums\Kesehatan\StatusPerawatanKesehatan;
use App\Enums\Kesehatan\StatusVerifikasiKesehatan;
use App\Models\KbmAbsensiKetidakhadiran;
use App\Models\KbmJurnalPertemuan;
use App\Models\KesehatanPerawatan;
use App\Models\PengaturanLembaga;
use App\Models\Santri;
use App\Models\Semester;
use Illuminate\Support\Facades\DB;

class KesehatanService
{
    /**
     * Catat santri sakit/dirawat langsung oleh Divisi Kesehatan (otomatis berstatus approved).
     *
     * @param  array{
     *     tanggal_mulai: string,
     *     tanggal_selesai?: ?string,
     *     status_perawatan: string,
     *     keluhan_awal?: ?string,
     *     tindakan_medis?: ?string,
     *     catatan_verifikasi?: ?string
     * }  $data
     */
    public function createDirectRecord(
        Santri $santri,
        Semester $semester,
        array $data,
        int $actorId,
    ): KesehatanPerawatan {
        return DB::transaction(function () use ($santri, $semester, $data, $actorId): KesehatanPerawatan {
            $tanggalMulai = (string) $data['tanggal_mulai'];
            $tanggalSelesai = ! empty($data['tanggal_selesai']) ? (string) $data['tanggal_selesai'] : null;

            $perawatan = KesehatanPerawatan::query()->create([
                'semester_id' => $semester->id,
                'santri_id' => $santri->id,
                'tanggal_mulai' => $tanggalMulai,
                'tanggal_selesai' => $tanggalSelesai,
                'status_perawatan' => $data['status_perawatan'],
                'keluhan_awal' => $this->nullIfEmpty($data['keluhan_awal'] ?? null),
                'tindakan_medis' => $this->nullIfEmpty($data['tindakan_medis'] ?? null),
                'sumber' => 'divisi_kesehatan',
                'status_verifikasi' => StatusVerifikasiKesehatan::Approved->value,
                'dilaporkan_oleh' => $actorId,
                'diverifikasi_oleh' => $actorId,
                'verified_at' => now(),
                'catatan_verifikasi' => $this->nullIfEmpty($data['catatan_verifikasi'] ?? null),
            ]);

            // Promosikan entri absensi sakit yang masih pending dalam rentang tanggal ini
            $this->approvePendingKbmRowsForPerawatan($perawatan, $actorId);

            return $perawatan->fresh(['santri', 'pelapor', 'verifikator']);
        });
    }

    /**
     * Verifikasi laporan sakit dari kelas (Approve atau Reject oleh Divisi Kesehatan).
     *
     * @param  array{
     *     decision: string,
     *     status_perawatan?: ?string,
     *     tanggal_selesai?: ?string,
     *     tindakan_medis?: ?string,
     *     tindak_lanjut_ditolak?: ?string,
     *     catatan_verifikasi?: ?string
     * }  $data
     */
    public function verifyClassReport(
        KesehatanPerawatan $perawatan,
        array $data,
        int $actorId,
    ): KesehatanPerawatan {
        return DB::transaction(function () use ($perawatan, $data, $actorId): KesehatanPerawatan {
            $decision = $data['decision'];

            if ($decision === StatusVerifikasiKesehatan::Approved->value) {
                $statusPerawatan = $data['status_perawatan'] ?: StatusPerawatanKesehatan::DirawatUks->value;
                $tanggalSelesai = ! empty($data['tanggal_selesai']) ? (string) $data['tanggal_selesai'] : null;

                $perawatan->update([
                    'status_verifikasi' => StatusVerifikasiKesehatan::Approved->value,
                    'status_perawatan' => $statusPerawatan,
                    'tanggal_selesai' => $tanggalSelesai,
                    'tindakan_medis' => $this->nullIfEmpty($data['tindakan_medis'] ?? $perawatan->tindakan_medis),
                    'catatan_verifikasi' => $this->nullIfEmpty($data['catatan_verifikasi'] ?? null),
                    'diverifikasi_oleh' => $actorId,
                    'verified_at' => now(),
                ]);

                $this->approvePendingKbmRowsForPerawatan($perawatan, $actorId);

                return $perawatan->fresh(['santri', 'pelapor', 'verifikator']);
            }

            $tindakLanjut = $data['tindak_lanjut_ditolak'] ?: 'hadir';

            $perawatan->update([
                'status_verifikasi' => StatusVerifikasiKesehatan::Rejected->value,
                'status_perawatan' => StatusPerawatanKesehatan::Sembuh->value,
                'tanggal_selesai' => $perawatan->tanggal_mulai->format('Y-m-d'),
                'tindak_lanjut_ditolak' => $tindakLanjut,
                'catatan_verifikasi' => $this->nullIfEmpty($data['catatan_verifikasi'] ?? null),
                'diverifikasi_oleh' => $actorId,
                'verified_at' => now(),
            ]);

            $affectedRows = KbmAbsensiKetidakhadiran::query()
                ->where('kesehatan_perawatan_id', $perawatan->id)
                ->where('status', StatusAbsensiKbm::Sakit->value)
                ->where('status_verifikasi_kesehatan', StatusVerifikasiKesehatan::Pending->value)
                ->get();

            $jurnalIds = $affectedRows->pluck('kbm_jurnal_pertemuan_id')->unique()->values()->all();

            if ($tindakLanjut === 'hadir') {
                KbmAbsensiKetidakhadiran::query()
                    ->whereIn('id', $affectedRows->pluck('id')->all() ?: [0])
                    ->delete();
            } else {
                KbmAbsensiKetidakhadiran::query()
                    ->whereIn('id', $affectedRows->pluck('id')->all() ?: [0])
                    ->update([
                        'status' => $tindakLanjut,
                        'status_verifikasi_kesehatan' => StatusVerifikasiKesehatan::Rejected->value,
                        'updated_by' => $actorId,
                    ]);
            }

            if ($jurnalIds !== []) {
                $terlambatDihitungHadir = (bool) (PengaturanLembaga::query()->value('kbm_terlambat_dihitung_hadir') ?? true);
                $jurnals = KbmJurnalPertemuan::query()->whereIn('id', $jurnalIds)->get();
                foreach ($jurnals as $jurnal) {
                    $this->recalculateJurnalCounters($jurnal, $terlambatDihitungHadir);
                }
            }

            return $perawatan->fresh(['santri', 'pelapor', 'verifikator']);
        });
    }

    /**
     * Tandai santri telah sembuh dan selesai perawatan.
     */
    public function markRecovered(
        KesehatanPerawatan $perawatan,
        string $tanggalSelesai,
        ?string $tindakanMedis,
        int $actorId,
    ): KesehatanPerawatan {
        $perawatan->update([
            'status_perawatan' => StatusPerawatanKesehatan::Sembuh->value,
            'tanggal_selesai' => $tanggalSelesai,
            'tindakan_medis' => $this->nullIfEmpty($tindakanMedis) ?? $perawatan->tindakan_medis,
            'diverifikasi_oleh' => $perawatan->diverifikasi_oleh ?? $actorId,
            'verified_at' => $perawatan->verified_at ?? now(),
        ]);

        return $perawatan->fresh(['santri', 'pelapor', 'verifikator']);
    }

    public function recalculateJurnalCounters(KbmJurnalPertemuan $jurnal, bool $terlambatDihitungHadir = true): void
    {
        $rows = $jurnal->ketidakhadirans()->get();
        $terlambat = 0;
        $tidakHadir = 0;

        foreach ($rows as $row) {
            $status = $row->status instanceof StatusAbsensiKbm
                ? $row->status
                : StatusAbsensiKbm::tryFrom((string) $row->status);

            if (! $status) {
                continue;
            }

            if ($status === StatusAbsensiKbm::Terlambat) {
                $terlambat++;
            }
            if ($status->isKetidakhadiran($terlambatDihitungHadir)) {
                $tidakHadir++;
            }
        }

        $hadir = max(0, (int) $jurnal->total_santri_aktif - $tidakHadir);

        $jurnal->update([
            'jumlah_tidak_hadir' => $tidakHadir,
            'jumlah_terlambat' => $terlambat,
            'jumlah_hadir' => $hadir,
        ]);
    }

    private function approvePendingKbmRowsForPerawatan(KesehatanPerawatan $perawatan, int $actorId): void
    {
        $tanggalMulai = $perawatan->tanggal_mulai->format('Y-m-d');
        $tanggalSelesai = $perawatan->tanggal_selesai?->format('Y-m-d');

        // Tandai tiket pending milik santri pada rentang yang sama menjadi approved
        if ($perawatan->sumber === 'divisi_kesehatan') {
            $overlappingPendingIds = KesehatanPerawatan::query()
                ->where('id', '!=', $perawatan->id)
                ->where('santri_id', $perawatan->santri_id)
                ->where('status_verifikasi', StatusVerifikasiKesehatan::Pending->value)
                ->whereDate('tanggal_mulai', '>=', $tanggalMulai)
                ->when($tanggalSelesai !== null, fn ($q) => $q->whereDate('tanggal_mulai', '<=', $tanggalSelesai))
                ->pluck('id')
                ->all();

            if ($overlappingPendingIds !== []) {
                KesehatanPerawatan::query()
                    ->whereIn('id', $overlappingPendingIds)
                    ->update([
                        'status_verifikasi' => StatusVerifikasiKesehatan::Approved->value,
                        'status_perawatan' => $perawatan->status_perawatan instanceof StatusPerawatanKesehatan
                            ? $perawatan->status_perawatan->value
                            : (string) $perawatan->status_perawatan,
                        'tanggal_selesai' => $tanggalSelesai,
                        'diverifikasi_oleh' => $actorId,
                        'verified_at' => now(),
                        'catatan_verifikasi' => 'Disetujui otomatis oleh pencatatan Divisi Kesehatan.',
                    ]);
            }
        }

        KbmAbsensiKetidakhadiran::query()
            ->where('santri_id', $perawatan->santri_id)
            ->where('status', StatusAbsensiKbm::Sakit->value)
            ->where('status_verifikasi_kesehatan', StatusVerifikasiKesehatan::Pending->value)
            ->whereHas('jurnal', function ($q) use ($tanggalMulai, $tanggalSelesai): void {
                $q->whereDate('tanggal', '>=', $tanggalMulai);
                if ($tanggalSelesai !== null) {
                    $q->whereDate('tanggal', '<=', $tanggalSelesai);
                }
            })
            ->update([
                'status_verifikasi_kesehatan' => StatusVerifikasiKesehatan::Approved->value,
                'kesehatan_perawatan_id' => $perawatan->id,
                'updated_by' => $actorId,
            ]);
    }

    private function nullIfEmpty(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }
}
