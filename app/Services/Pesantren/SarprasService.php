<?php

namespace App\Services\Pesantren;

use App\Enums\Pesantren\JenisPeminjamanSarpras;
use App\Enums\Pesantren\KategoriBarangSarpras;
use App\Enums\Pesantren\KategoriLokasiSarpras;
use App\Enums\Pesantren\KondisiSarpras;
use App\Enums\Pesantren\StatusLaporanSarpras;
use App\Enums\Pesantren\StatusPeminjamanSarpras;
use App\Enums\Pesantren\UrgensiLaporanSarpras;
use App\Models\SarprasInventaris;
use App\Models\SarprasLaporan;
use App\Models\SarprasLokasi;
use App\Models\SarprasPeminjaman;
use App\Models\Semester;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options as XlsxWriterOptions;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

class SarprasService
{
    public function generateKodeTiket(): string
    {
        $prefix = 'SRP-'.now()->format('Ym').'-';
        $latest = SarprasLaporan::query()
            ->where('kode_tiket', 'like', "{$prefix}%")
            ->orderByDesc('kode_tiket')
            ->value('kode_tiket');

        $nextNumber = $latest ? ((int) substr((string) $latest, -4)) + 1 : 1;

        return $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    public function generateKodePeminjaman(): string
    {
        $prefix = 'PJM-'.now()->format('Ym').'-';
        $latest = SarprasPeminjaman::query()
            ->where('kode_peminjaman', 'like', "{$prefix}%")
            ->orderByDesc('kode_peminjaman')
            ->value('kode_peminjaman');

        $nextNumber = $latest ? ((int) substr((string) $latest, -4)) + 1 : 1;

        return $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    public function generateKodeInventaris(SarprasLokasi $lokasi): string
    {
        $base = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $lokasi->kode) ?: 'LOC');
        $prefix = "INV-{$base}-";
        $latest = SarprasInventaris::query()
            ->where('kode_inventaris', 'like', "{$prefix}%")
            ->orderByDesc('kode_inventaris')
            ->value('kode_inventaris');

        $nextNumber = $latest ? ((int) substr((string) $latest, -3)) + 1 : 1;

        return $prefix.str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
    }

    public function isPeminjamanOverdue(SarprasPeminjaman $pjm, ?CarbonInterface $today = null): bool
    {
        if ($pjm->status !== StatusPeminjamanSarpras::Dipinjam || ! $pjm->tanggal_kembali_rencana) {
            return false;
        }

        $ref = ($today ?? now())->copy()->startOfDay();

        return $ref->greaterThan($pjm->tanggal_kembali_rencana->copy()->startOfDay());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordLaporan(array $data, int $actorId): SarprasLaporan
    {
        return DB::transaction(function () use ($data, $actorId): SarprasLaporan {
            $laporan = SarprasLaporan::query()->create([
                'kode_tiket' => $this->generateKodeTiket(),
                'semester_id' => (int) $data['semester_id'],
                'lokasi_id' => (int) $data['lokasi_id'],
                'inventaris_id' => ! empty($data['inventaris_id']) ? (int) $data['inventaris_id'] : null,
                'pelapor_id' => $actorId,
                'urgensi' => $data['urgensi'] ?? UrgensiLaporanSarpras::Sedang->value,
                'judul' => trim((string) $data['judul']),
                'uraian' => trim((string) $data['uraian']),
                'jumlah_terdampak' => max(1, (int) ($data['jumlah_terdampak'] ?? 1)),
                'status' => StatusLaporanSarpras::Dilaporkan->value,
                'tanggal_lapor' => $data['tanggal_lapor'] ?? now()->toDateString(),
            ]);

            if (! empty($data['tandai_aset_rusak']) && $laporan->inventaris_id) {
                $targetKondisi = ($data['urgensi'] ?? '') === UrgensiLaporanSarpras::Tinggi->value
                    ? KondisiSarpras::RusakBerat->value
                    : KondisiSarpras::RusakRingan->value;

                SarprasInventaris::query()
                    ->where('id', $laporan->inventaris_id)
                    ->where('kondisi', KondisiSarpras::Baik->value)
                    ->update(['kondisi' => $targetKondisi]);
            }

            return $laporan;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function handleLaporan(SarprasLaporan $laporan, array $data, int $actorId): SarprasLaporan
    {
        return DB::transaction(function () use ($laporan, $data, $actorId): SarprasLaporan {
            $status = (string) $data['status'];
            $isFinished = $status === StatusLaporanSarpras::Selesai->value;
            $isRejected = $status === StatusLaporanSarpras::Ditolak->value;

            $laporan->update([
                'status' => $status,
                'petugas_id' => $actorId,
                'tindakan_perbaikan' => array_key_exists('tindakan_perbaikan', $data)
                    ? (trim((string) ($data['tindakan_perbaikan'] ?? '')) ?: null)
                    : $laporan->tindakan_perbaikan,
                'catatan_penolakan' => $isRejected
                    ? (trim((string) ($data['catatan_penolakan'] ?? '')) ?: null)
                    : null,
                'tanggal_selesai' => $isFinished
                    ? ($data['tanggal_selesai'] ?? now()->toDateString())
                    : null,
            ]);

            if ($laporan->inventaris_id) {
                if ($isFinished && ! empty($data['pulihkan_kondisi_aset'])) {
                    SarprasInventaris::query()
                        ->where('id', $laporan->inventaris_id)
                        ->update(['kondisi' => KondisiSarpras::Baik->value]);
                } elseif (! empty($data['kondisi_aset'])) {
                    SarprasInventaris::query()
                        ->where('id', $laporan->inventaris_id)
                        ->update(['kondisi' => (string) $data['kondisi_aset']]);
                }
            }

            return $laporan->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordPeminjaman(array $data, int $actorId): SarprasPeminjaman
    {
        $inventaris = ! empty($data['inventaris_id'])
            ? SarprasInventaris::query()->find((int) $data['inventaris_id'])
            : null;

        $namaKebutuhan = trim((string) ($data['nama_kebutuhan'] ?? ''));
        if ($namaKebutuhan === '' && $inventaris) {
            $namaKebutuhan = $inventaris->nama_barang;
        }

        return SarprasPeminjaman::query()->create([
            'kode_peminjaman' => $this->generateKodePeminjaman(),
            'semester_id' => (int) $data['semester_id'],
            'lokasi_id' => ! empty($data['lokasi_id']) ? (int) $data['lokasi_id'] : $inventaris?->lokasi_id,
            'inventaris_id' => $inventaris?->id,
            'pemohon_id' => $actorId,
            'jenis' => $data['jenis'] ?? JenisPeminjamanSarpras::PeminjamanAset->value,
            'nama_kebutuhan' => $namaKebutuhan,
            'jumlah' => max(1, (int) ($data['jumlah'] ?? 1)),
            'keperluan' => trim((string) $data['keperluan']),
            'tanggal_pakai' => $data['tanggal_pakai'],
            'tanggal_kembali_rencana' => $data['tanggal_kembali_rencana'] ?? null,
            'status' => StatusPeminjamanSarpras::Menunggu->value,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function handlePeminjaman(SarprasPeminjaman $peminjaman, array $data, int $actorId): SarprasPeminjaman
    {
        $status = (string) $data['status'];

        $peminjaman->update([
            'status' => $status,
            'disetujui_oleh' => $actorId,
            'catatan_petugas' => array_key_exists('catatan_petugas', $data)
                ? (trim((string) ($data['catatan_petugas'] ?? '')) ?: null)
                : $peminjaman->catatan_petugas,
            'tanggal_kembali_aktual' => $status === StatusPeminjamanSarpras::Dikembalikan->value
                ? ($data['tanggal_kembali_aktual'] ?? now()->toDateString())
                : ($status === StatusPeminjamanSarpras::Dipinjam->value ? null : $peminjaman->tanggal_kembali_aktual),
        ]);

        return $peminjaman->fresh();
    }

    /**
     * Buat workbook Excel (.xlsx) rekap laporan kerusakan, peminjaman, dan inventaris.
     *
     * @param  list<array<string, mixed>>  $laporanRows
     * @param  list<array<string, mixed>>  $peminjamanRows
     * @param  list<array<string, mixed>>  $inventarisRows
     */
    public function generateWorkbook(
        Semester $semester,
        array $laporanRows,
        array $peminjamanRows,
        array $inventarisRows,
    ): string {
        $base = tempnam(sys_get_temp_dir(), 'mafatih_sarpras_');
        $path = $base.'.xlsx';
        @unlink($base);

        $options = new XlsxWriterOptions;
        $options->setColumnWidth(6, 1);
        $options->setColumnWidth(16, 2, 3, 4);
        $options->setColumnWidth(26, 5, 6);
        $options->setColumnWidth(22, 7, 8, 9, 10);

        $writer = new XlsxWriter($options);
        $writer->openToFile($path);

        $headerStyle = new Style(
            fontBold: true,
            fontColor: Color::WHITE,
            backgroundColor: '0B1713',
        );

        // Sheet 1: Laporan Kerusakan
        $sheet1 = $writer->getCurrentSheet();
        $sheet1->setName('Laporan Kerusakan');
        $writer->addRow(Row::fromValuesWithStyle([
            'No',
            'Kode Tiket',
            'Tgl Lapor',
            'Lokasi',
            'Barang / Aset',
            'Urgensi',
            'Status',
            'Pelapor',
            'Judul & Uraian',
            'Tindakan / Catatan',
            'Tgl Selesai',
        ], $headerStyle));

        foreach ($laporanRows as $idx => $r) {
            $writer->addRow(Row::fromValues([
                $idx + 1,
                (string) $r['kode_tiket'],
                (string) $r['tanggal_lapor'],
                (string) $r['lokasi_nama'],
                (string) ($r['inventaris_nama'] ?: '-'),
                (string) $r['urgensi_label'],
                (string) $r['status_label'],
                (string) $r['pelapor_nama'],
                "{$r['judul']} — {$r['uraian']}",
                (string) ($r['tindakan_perbaikan'] ?: ($r['catatan_penolakan'] ?: '-')),
                (string) ($r['tanggal_selesai'] ?: '-'),
            ]));
        }

        // Sheet 2: Peminjaman & Kebutuhan
        $sheet2 = $writer->addNewSheetAndMakeItCurrent();
        $sheet2->setName('Peminjaman & Kebutuhan');
        $writer->addRow(Row::fromValuesWithStyle([
            'No',
            'Kode',
            'Jenis',
            'Kebutuhan / Alat',
            'Jumlah',
            'Lokasi',
            'Pemohon',
            'Tgl Pakai',
            'Est. Kembali',
            'Status',
            'Keterangan / Catatan',
        ], $headerStyle));

        foreach ($peminjamanRows as $idx => $p) {
            $writer->addRow(Row::fromValues([
                $idx + 1,
                (string) $p['kode_peminjaman'],
                (string) $p['jenis_label'],
                (string) $p['nama_kebutuhan'],
                (int) $p['jumlah'],
                (string) ($p['lokasi_nama'] ?: '-'),
                (string) $p['pemohon_nama'],
                (string) $p['tanggal_pakai'],
                (string) ($p['tanggal_kembali_rencana'] ?: '-'),
                (string) ($p['is_overdue'] ? "{$p['status_label']} (Terlambat)" : $p['status_label']),
                (string) ($p['catatan_petugas'] ?: $p['keperluan']),
            ]));
        }

        // Sheet 3: Inventaris Aset
        $sheet3 = $writer->addNewSheetAndMakeItCurrent();
        $sheet3->setName('Inventaris Aset');
        $writer->addRow(Row::fromValuesWithStyle([
            'No',
            'Kode Aset',
            'Lokasi',
            'Kategori Lokasi',
            'Nama Barang',
            'Kategori Barang',
            'Jumlah',
            'Satuan',
            'Kondisi',
            'Catatan',
        ], $headerStyle));

        foreach ($inventarisRows as $idx => $inv) {
            $writer->addRow(Row::fromValues([
                $idx + 1,
                (string) $inv['kode_inventaris'],
                (string) $inv['lokasi_nama'],
                (string) $inv['lokasi_kategori_label'],
                (string) $inv['nama_barang'],
                (string) $inv['kategori_barang_label'],
                (int) $inv['jumlah'],
                (string) $inv['satuan'],
                (string) $inv['kondisi_label'],
                (string) ($inv['catatan'] ?: '-'),
            ]));
        }

        $writer->close();

        return $path;
    }

    /**
     * @return array<string, mixed>
     */
    public function serializeLokasi(SarprasLokasi $lokasi): array
    {
        $kat = $lokasi->kategori instanceof KategoriLokasiSarpras
            ? $lokasi->kategori
            : KategoriLokasiSarpras::tryFrom((string) $lokasi->kategori);

        return [
            'id' => $lokasi->id,
            'kode' => $lokasi->kode,
            'nama' => $lokasi->nama,
            'kategori' => $kat?->value ?? (string) $lokasi->kategori,
            'kategori_label' => $kat?->label() ?? (string) $lokasi->kategori,
            'kelas_id' => $lokasi->kelas_id,
            'kelas_nama' => $lokasi->kelas?->nama_kelas,
            'penanggung_jawab_id' => $lokasi->penanggung_jawab_id,
            'penanggung_jawab_nama' => $lokasi->penanggungJawab?->nama_lengkap,
            'keterangan' => $lokasi->keterangan,
            'is_active' => (bool) $lokasi->is_active,
            'inventaris_count' => (int) ($lokasi->inventaris_count ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function serializeInventaris(SarprasInventaris $item): array
    {
        $katBarang = $item->kategori_barang instanceof KategoriBarangSarpras
            ? $item->kategori_barang
            : KategoriBarangSarpras::tryFrom((string) $item->kategori_barang);

        $kondisi = $item->kondisi instanceof KondisiSarpras
            ? $item->kondisi
            : KondisiSarpras::tryFrom((string) $item->kondisi);

        $katLokasi = $item->lokasi?->kategori instanceof KategoriLokasiSarpras
            ? $item->lokasi->kategori
            : KategoriLokasiSarpras::tryFrom((string) ($item->lokasi?->kategori ?? 'umum'));

        return [
            'id' => $item->id,
            'lokasi_id' => $item->lokasi_id,
            'lokasi_nama' => $item->lokasi?->nama ?? '-',
            'lokasi_kode' => $item->lokasi?->kode ?? '-',
            'lokasi_kategori_label' => $katLokasi?->label() ?? '-',
            'kode_inventaris' => $item->kode_inventaris,
            'nama_barang' => $item->nama_barang,
            'kategori_barang' => $katBarang?->value ?? (string) $item->kategori_barang,
            'kategori_barang_label' => $katBarang?->label() ?? (string) $item->kategori_barang,
            'jumlah' => (int) $item->jumlah,
            'satuan' => $item->satuan,
            'kondisi' => $kondisi?->value ?? (string) $item->kondisi,
            'kondisi_label' => $kondisi?->label() ?? (string) $item->kondisi,
            'catatan' => $item->catatan,
            'is_active' => (bool) $item->is_active,
        ];
    }
}
