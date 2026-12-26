<?php

namespace App\Services\Pesantren;

use App\Enums\Pesantren\JenisPerizinan;
use App\Enums\Pesantren\StatusPelanggaran;
use App\Enums\Pesantren\StatusPerizinan;
use App\Enums\Pesantren\TingkatPelanggaran;
use App\Models\PesantrenPelanggaran;
use App\Models\PesantrenPelanggaranKategori;
use App\Models\PesantrenPerizinan;
use App\Models\Semester;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options as XlsxWriterOptions;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

class PelanggaranPerizinanService
{
    /**
     * Hitung deadline pengembalian perizinan berdasarkan estimasi_kembali dan jam_estimasi_kembali.
     */
    public function resolveDeadline(PesantrenPerizinan $izin): Carbon
    {
        $dateStr = $izin->estimasi_kembali instanceof CarbonInterface
            ? $izin->estimasi_kembali->format('Y-m-d')
            : (string) $izin->estimasi_kembali;

        $timeStr = trim((string) ($izin->jam_estimasi_kembali ?? ''));
        if ($timeStr !== '' && preg_match('/^\d{1,2}:\d{2}$/', $timeStr) === 1) {
            return Carbon::parse("{$dateStr} {$timeStr}:00");
        }

        return Carbon::parse("{$dateStr} 23:59:59");
    }

    public function isCurrentlyOverdue(PesantrenPerizinan $izin, ?CarbonInterface $now = null): bool
    {
        if ($izin->status !== StatusPerizinan::Keluar) {
            return false;
        }

        $ref = $now ?? now();

        return $ref->greaterThan($this->resolveDeadline($izin));
    }

    /**
     * Susun ringkasan akumulasi poin pelanggaran per santri.
     *
     * @param  Collection<int, PesantrenPelanggaran>  $pelanggarans
     * @return list<array<string, mixed>>
     */
    public function buildPoinSummary(Collection $pelanggarans): array
    {
        $grouped = [];

        foreach ($pelanggarans as $p) {
            $santri = $p->santri;
            if (! $santri) {
                continue;
            }

            $sid = (int) $santri->id;
            $kelasNama = $santri->kelasSantris?->first()?->kelas?->nama_kelas ?? '-';

            if (! isset($grouped[$sid])) {
                $grouped[$sid] = [
                    'santri_id' => $sid,
                    'nis' => $santri->nis,
                    'nama_lengkap' => $santri->nama_lengkap,
                    'kelas_nama' => $kelasNama,
                    'total_kasus' => 0,
                    'total_poin' => 0,
                    'ringan_count' => 0,
                    'sedang_count' => 0,
                    'berat_count' => 0,
                    'aktif_pembinaan' => 0,
                ];
            }

            $grouped[$sid]['total_kasus']++;
            $grouped[$sid]['total_poin'] += (int) $p->poin;

            $tingkat = $p->tingkat instanceof TingkatPelanggaran
                ? $p->tingkat->value
                : (string) $p->tingkat;

            if ($tingkat === TingkatPelanggaran::Berat->value) {
                $grouped[$sid]['berat_count']++;
            } elseif ($tingkat === TingkatPelanggaran::Sedang->value) {
                $grouped[$sid]['sedang_count']++;
            } else {
                $grouped[$sid]['ringan_count']++;
            }

            $status = $p->status instanceof StatusPelanggaran
                ? $p->status->value
                : (string) $p->status;

            if ($status !== StatusPelanggaran::Selesai->value) {
                $grouped[$sid]['aktif_pembinaan']++;
            }
        }

        usort($grouped, static fn (array $a, array $b): int => [$b['total_poin'], $b['total_kasus']] <=> [$a['total_poin'], $a['total_kasus']]);

        return array_values($grouped);
    }

    /**
     * Catat pelanggaran santri baru.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordPelanggaran(array $data, int $actorId): PesantrenPelanggaran
    {
        $kategori = ! empty($data['kategori_id'])
            ? PesantrenPelanggaranKategori::query()->find((int) $data['kategori_id'])
            : null;

        $tingkat = (string) ($data['tingkat'] ?? $kategori?->tingkat?->value ?? TingkatPelanggaran::Ringan->value);
        $poin = isset($data['poin']) && $data['poin'] !== ''
            ? (int) $data['poin']
            : (int) ($kategori?->poin ?? 5);

        $tindakan = trim((string) ($data['tindakan_pembinaan'] ?? '')) ?: $kategori?->tindakan_bawaan;
        $status = (string) ($data['status'] ?? StatusPelanggaran::Tercatat->value);

        return PesantrenPelanggaran::query()->create([
            'semester_id' => (int) $data['semester_id'],
            'santri_id' => (int) $data['santri_id'],
            'kategori_id' => $kategori?->id,
            'tanggal' => $data['tanggal'],
            'tingkat' => $tingkat,
            'poin' => max(0, $poin),
            'uraian' => trim((string) $data['uraian']),
            'tindakan_pembinaan' => $tindakan,
            'status' => $status,
            'dicatat_oleh' => $actorId,
            'diselesaikan_oleh' => $status === StatusPelanggaran::Selesai->value ? $actorId : null,
            'selesai_at' => $status === StatusPelanggaran::Selesai->value ? now() : null,
        ]);
    }

    /**
     * Perbarui progres pembinaan / penyelesaian kasus pelanggaran.
     */
    public function updatePelanggaranStatus(
        PesantrenPelanggaran $pelanggaran,
        string $status,
        ?string $tindakanPembinaan,
        ?string $catatanPenyelesaian,
        int $actorId,
    ): PesantrenPelanggaran {
        $isDone = $status === StatusPelanggaran::Selesai->value;

        $pelanggaran->update([
            'status' => $status,
            'tindakan_pembinaan' => trim((string) $tindakanPembinaan) ?: $pelanggaran->tindakan_pembinaan,
            'catatan_penyelesaian' => trim((string) $catatanPenyelesaian) ?: $pelanggaran->catatan_penyelesaian,
            'diselesaikan_oleh' => $isDone ? $actorId : null,
            'selesai_at' => $isDone ? now() : null,
        ]);

        return $pelanggaran->fresh();
    }

    /**
     * Catat perizinan keluar / pulang santri.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordPerizinan(array $data, int $actorId): PesantrenPerizinan
    {
        $tanggalKeluar = Carbon::parse((string) $data['tanggal_keluar']);
        $estimasiKembali = Carbon::parse((string) $data['estimasi_kembali']);

        if ($estimasiKembali->lt($tanggalKeluar)) {
            throw ValidationException::withMessages([
                'estimasi_kembali' => 'Tanggal estimasi kembali tidak boleh lebih awal dari tanggal keluar.',
            ]);
        }

        $status = (string) ($data['status'] ?? StatusPerizinan::Keluar->value);
        $approvedDirectly = in_array($status, [StatusPerizinan::Disetujui->value, StatusPerizinan::Keluar->value], true);

        return PesantrenPerizinan::query()->create([
            'semester_id' => (int) $data['semester_id'],
            'santri_id' => (int) $data['santri_id'],
            'jenis_izin' => (string) $data['jenis_izin'],
            'keperluan' => trim((string) $data['keperluan']),
            'penjemput' => trim((string) ($data['penjemput'] ?? '')) ?: null,
            'no_hp_penjemput' => trim((string) ($data['no_hp_penjemput'] ?? '')) ?: null,
            'tanggal_keluar' => $tanggalKeluar->format('Y-m-d'),
            'jam_keluar' => trim((string) ($data['jam_keluar'] ?? '')) ?: null,
            'estimasi_kembali' => $estimasiKembali->format('Y-m-d'),
            'jam_estimasi_kembali' => trim((string) ($data['jam_estimasi_kembali'] ?? '')) ?: null,
            'status' => $status,
            'catatan' => trim((string) ($data['catatan'] ?? '')) ?: null,
            'diajukan_oleh' => $actorId,
            'disetujui_oleh' => $approvedDirectly ? $actorId : null,
        ]);
    }

    /**
     * Verifikasi pengajuan izin (disetujui, keluar, atau ditolak).
     */
    public function verifyPerizinan(
        PesantrenPerizinan $izin,
        string $status,
        ?string $catatan,
        int $actorId,
    ): PesantrenPerizinan {
        $izin->update([
            'status' => $status,
            'catatan' => trim((string) $catatan) ?: $izin->catatan,
            'disetujui_oleh' => $actorId,
        ]);

        return $izin->fresh();
    }

    /**
     * Catat santri telah kembali ke pondok dan deteksi otomatis keterlambatan terhadap estimasi.
     */
    public function markPerizinanReturned(
        PesantrenPerizinan $izin,
        string $waktuKembaliAktual,
        ?string $catatan,
        int $actorId,
    ): PesantrenPerizinan {
        $actual = Carbon::parse($waktuKembaliAktual);
        $deadline = $this->resolveDeadline($izin);

        $status = $actual->greaterThan($deadline)
            ? StatusPerizinan::Terlambat
            : StatusPerizinan::Kembali;

        $izin->update([
            'status' => $status->value,
            'tanggal_kembali_aktual' => $actual,
            'catatan' => trim((string) $catatan) ?: $izin->catatan,
            'dicatat_kembali_oleh' => $actorId,
        ]);

        return $izin->fresh();
    }

    /**
     * Buat workbook Excel (.xlsx) rekap pelanggaran, poin, dan perizinan.
     *
     * @param  list<array<string, mixed>>  $pelanggaranRows
     * @param  list<array<string, mixed>>  $poinRows
     * @param  list<array<string, mixed>>  $perizinanRows
     */
    public function generateWorkbook(
        Semester $semester,
        array $pelanggaranRows,
        array $poinRows,
        array $perizinanRows,
    ): string {
        $base = tempnam(sys_get_temp_dir(), 'mafatih_pesantren_');
        $path = $base.'.xlsx';
        @unlink($base);

        $options = new XlsxWriterOptions;
        $options->setColumnWidth(6, 1);
        $options->setColumnWidth(14, 2);
        $options->setColumnWidth(26, 3);
        $options->setColumnWidth(18, 4, 5, 6, 7, 8, 9);

        $writer = new XlsxWriter($options);
        $writer->openToFile($path);

        $headerStyle = new Style(
            fontBold: true,
            fontColor: Color::WHITE,
            backgroundColor: '0B1713',
        );

        // Sheet 1: Catatan Pelanggaran
        $sheet1 = $writer->getCurrentSheet();
        $sheet1->setName('Catatan Pelanggaran');
        $writer->addRow(Row::fromValuesWithStyle([
            'No',
            'Tanggal',
            'NIS',
            'Nama Santri',
            'Kelas',
            'Kategori',
            'Tingkat',
            'Poin',
            'Status',
            'Uraian Kejadian',
            'Tindakan Pembinaan',
        ], $headerStyle));

        foreach ($pelanggaranRows as $idx => $r) {
            $writer->addRow(Row::fromValues([
                $idx + 1,
                (string) $r['tanggal'],
                (string) $r['nis'],
                (string) $r['nama_lengkap'],
                (string) $r['kelas_nama'],
                (string) $r['kategori_nama'],
                (string) $r['tingkat_label'],
                (int) $r['poin'],
                (string) $r['status_label'],
                (string) $r['uraian'],
                (string) ($r['tindakan_pembinaan'] ?? '-'),
            ]));
        }

        // Sheet 2: Akumulasi Poin Santri
        $sheet2 = $writer->addNewSheetAndMakeItCurrent();
        $sheet2->setName('Akumulasi Poin');
        $writer->addRow(Row::fromValuesWithStyle([
            'No',
            'NIS',
            'Nama Santri',
            'Kelas',
            'Total Kasus',
            'Ringan',
            'Sedang',
            'Berat',
            'Total Poin',
            'Dalam Pembinaan',
        ], $headerStyle));

        foreach ($poinRows as $idx => $p) {
            $writer->addRow(Row::fromValues([
                $idx + 1,
                (string) $p['nis'],
                (string) $p['nama_lengkap'],
                (string) $p['kelas_nama'],
                (int) $p['total_kasus'],
                (int) $p['ringan_count'],
                (int) $p['sedang_count'],
                (int) $p['berat_count'],
                (int) $p['total_poin'],
                (int) $p['aktif_pembinaan'],
            ]));
        }

        // Sheet 3: Perizinan Santri
        $sheet3 = $writer->addNewSheetAndMakeItCurrent();
        $sheet3->setName('Perizinan Santri');
        $writer->addRow(Row::fromValuesWithStyle([
            'No',
            'NIS',
            'Nama Santri',
            'Kelas',
            'Jenis Izin',
            'Keperluan',
            'Keluar',
            'Estimasi Kembali',
            'Kembali Aktual',
            'Status',
            'Penjemput',
        ], $headerStyle));

        foreach ($perizinanRows as $idx => $i) {
            $writer->addRow(Row::fromValues([
                $idx + 1,
                (string) $i['nis'],
                (string) $i['nama_lengkap'],
                (string) $i['kelas_nama'],
                (string) $i['jenis_izin_label'],
                (string) $i['keperluan'],
                (string) ($i['tanggal_keluar'].($i['jam_keluar'] ? ' '.$i['jam_keluar'] : '')),
                (string) ($i['estimasi_kembali'].($i['jam_estimasi_kembali'] ? ' '.$i['jam_estimasi_kembali'] : '')),
                (string) ($i['tanggal_kembali_aktual_label'] ?? '-'),
                (string) $i['status_label'],
                (string) ($i['penjemput'] ?? '-'),
            ]));
        }

        $sheet4 = $writer->addNewSheetAndMakeItCurrent();
        $sheet4->setName('Info Periode');
        $writer->addRow(Row::fromValuesWithStyle(['Parameter', 'Nilai'], $headerStyle));
        $writer->addRow(Row::fromValues(['Semester', "{$semester->nama} ({$semester->tahunAjaran?->nama})"]));
        $writer->addRow(Row::fromValues(['Total Kasus Pelanggaran', count($pelanggaranRows)]));
        $writer->addRow(Row::fromValues(['Total Catatan Perizinan', count($perizinanRows)]));
        $writer->addRow(Row::fromValues(['Jenis Izin', implode(', ', array_map(fn (JenisPerizinan $j) => $j->label(), JenisPerizinan::cases()))]));

        $writer->close();

        return $path;
    }
}
