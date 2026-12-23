<?php

namespace App\Services\Spreadsheet;

use App\Models\Kelas;
use App\Models\KelasSantri;
use App\Models\Santri;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Options as XlsxWriterOptions;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

class SantriSpreadsheetService
{
    private const TEMPLATE_HEADERS = [
        'nis',
        'nisn',
        'nama_lengkap',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'pendidikan_sebelumnya',
        'alamat',
        'status_santri',
        'nama_ayah',
        'profesi_ayah',
        'nama_ibu',
        'profesi_ibu',
        'nama_wali',
        'no_hp_orang_tua',
    ];

    /**
     * Hasilkan berkas template Excel (.xlsx) untuk impor data santri.
     */
    public function generateTemplateXlsx(): string
    {
        $path = $this->createTempPath('xlsx');

        $options = new XlsxWriterOptions;
        $options->setColumnWidth(16, 1, 2, 4, 6, 9, 15);
        $options->setColumnWidth(26, 3, 5, 7, 10, 11, 12, 13, 14);
        $options->setColumnWidth(32, 8);

        $writer = new XlsxWriter($options);
        $writer->openToFile($path);

        $headerStyle = new Style(
            fontBold: true,
            fontColor: Color::WHITE,
            backgroundColor: '0B1713',
        );

        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Data Santri');

        $writer->addRow(Row::fromValuesWithStyle(self::TEMPLATE_HEADERS, $headerStyle));
        $writer->addRow(Row::fromValues([
            '2512001',
            '0081234567',
            'Ahmad Salman Dzahaby',
            'L',
            'Purwakarta',
            '2009-05-14',
            'MTs Mafatih',
            'Purwakarta, Jawa Barat',
            'aktif',
            'Budi Santoso',
            'Wiraswasta',
            'Siti Aminah',
            'Ibu Rumah Tangga',
            '',
            '081234567890',
        ]));

        $guideSheet = $writer->addNewSheetAndMakeItCurrent();
        $guideSheet->setName('Panduan Pengisian');

        $writer->addRow(Row::fromValuesWithStyle(['Kolom', 'Keterangan', 'Wajib', 'Contoh'], $headerStyle));
        $guides = [
            ['nis', 'Nomor Induk Santri (unik per santri)', 'Ya', '2512001'],
            ['nisn', 'Nomor Induk Siswa Nasional (unik, simpan sebagai teks)', 'Ya', '0081234567'],
            ['nama_lengkap', 'Nama lengkap santri sesuai akta/ijazah', 'Ya', 'Ahmad Salman Dzahaby'],
            ['jenis_kelamin', 'Isi L (Laki-laki) atau P (Perempuan)', 'Opsional (default L)', 'L'],
            ['tempat_lahir', 'Kota/Kabupaten tempat lahir', 'Opsional', 'Purwakarta'],
            ['tanggal_lahir', 'Format YYYY-MM-DD', 'Opsional', '2009-05-14'],
            ['pendidikan_sebelumnya', 'Asal sekolah sebelumnya', 'Opsional', 'MTs Mafatih'],
            ['alamat', 'Alamat lengkap tempat tinggal santri', 'Opsional', 'Purwakarta, Jawa Barat'],
            ['status_santri', 'aktif, cuti, lulus, pindah, atau keluar', 'Opsional (default aktif)', 'aktif'],
            ['nama_ayah / profesi_ayah', 'Biodata Ayah untuk lembar biodata raport', 'Opsional', 'Budi Santoso'],
            ['nama_ibu / profesi_ibu', 'Biodata Ibu untuk lembar biodata raport', 'Opsional', 'Siti Aminah'],
            ['nama_wali / no_hp_orang_tua', 'Nama wali (jika ada) dan nomor kontak orang tua', 'Opsional', '081234567890'],
        ];
        foreach ($guides as $row) {
            $writer->addRow(Row::fromValues($row));
        }

        $writer->close();

        return $path;
    }

    /**
     * Ekspor data santri ke berkas Excel (.xlsx) atau CSV.
     */
    public function exportSantri(string $format = 'xlsx', ?int $kelasId = null, ?string $status = null): string
    {
        $query = Santri::query()
            ->with([
                'orangTua',
                'kelasSantris' => fn ($q) => $q->where('status', 'aktif')->with('kelas:id,nama_kelas'),
            ])
            ->orderBy('nama_lengkap');

        if ($kelasId !== null && $kelasId > 0) {
            $query->whereHas('kelasSantris', fn ($q) => $q->where('kelas_id', $kelasId)->where('status', 'aktif'));
        }

        if ($status !== null && $status !== '' && $status !== 'all') {
            $query->where('status_santri', $status);
        }

        $santris = $query->get();

        $headers = [
            'nis',
            'nisn',
            'nama_lengkap',
            'jenis_kelamin',
            'kelas_aktif',
            'tempat_lahir',
            'tanggal_lahir',
            'pendidikan_sebelumnya',
            'alamat',
            'status_santri',
            'nama_ayah',
            'profesi_ayah',
            'nama_ibu',
            'profesi_ibu',
            'nama_wali',
            'no_hp_orang_tua',
        ];

        $rows = $santris->map(function (Santri $s): array {
            $kelasAktif = $s->kelasSantris->first()?->kelas?->nama_kelas ?? '';

            return [
                (string) $s->nis,
                (string) ($s->nisn ?? ''),
                (string) $s->nama_lengkap,
                (string) $s->jenis_kelamin,
                (string) $kelasAktif,
                (string) ($s->tempat_lahir ?? ''),
                (string) ($s->tanggal_lahir?->format('Y-m-d') ?? ''),
                (string) ($s->pendidikan_sebelumnya ?? ''),
                (string) ($s->alamat ?? ''),
                (string) $s->status_santri,
                (string) ($s->orangTua?->nama_ayah ?? ''),
                (string) ($s->orangTua?->profesi_ayah ?? ''),
                (string) ($s->orangTua?->nama_ibu ?? ''),
                (string) ($s->orangTua?->profesi_ibu ?? ''),
                (string) ($s->orangTua?->nama_wali ?? ''),
                (string) ($s->orangTua?->no_hp_orang_tua ?? ''),
            ];
        })->all();

        if ($format === 'csv') {
            $path = $this->createTempPath('csv');
            $handle = fopen($path, 'wb');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);
            foreach ($rows as $r) {
                fputcsv($handle, array_map(fn (string $cell): string => $this->sanitizeCsvCell($cell), $r));
            }
            fclose($handle);

            return $path;
        }

        $path = $this->createTempPath('xlsx');
        $options = new XlsxWriterOptions;
        $options->setColumnWidth(16, 1, 2, 4, 5, 7, 10, 16);
        $options->setColumnWidth(26, 3, 6, 8, 11, 12, 13, 14, 15);
        $options->setColumnWidth(32, 9);

        $writer = new XlsxWriter($options);
        $writer->openToFile($path);
        $writer->getCurrentSheet()->setName('Data Santri');

        $headerStyle = new Style(
            fontBold: true,
            fontColor: Color::WHITE,
            backgroundColor: '0B1713',
        );
        $writer->addRow(Row::fromValuesWithStyle($headers, $headerStyle));

        foreach ($rows as $r) {
            $writer->addRow(Row::fromValues($r));
        }

        $writer->close();

        return $path;
    }

    /**
     * Ekspor direktori asatidz & staf ke Excel (.xlsx).
     */
    public function exportAsatidzXlsx(): string
    {
        $path = $this->createTempPath('xlsx');
        $options = new XlsxWriterOptions;
        $options->setColumnWidth(16, 1, 3, 4, 5, 6, 7);
        $options->setColumnWidth(28, 2);

        $writer = new XlsxWriter($options);
        $writer->openToFile($path);
        $writer->getCurrentSheet()->setName('Data Asatidz');

        $headerStyle = new Style(
            fontBold: true,
            fontColor: Color::WHITE,
            backgroundColor: '0B1713',
        );

        $writer->addRow(Row::fromValuesWithStyle([
            'niy',
            'nama_lengkap',
            'jabatan',
            'role',
            'username',
            'no_hp',
            'status',
        ], $headerStyle));

        User::query()->with('assignedRoles:id,kode')->orderBy('nama_lengkap')->get()->each(function (User $u) use ($writer): void {
            $writer->addRow(Row::fromValues([
                (string) ($u->niy ?? ''),
                (string) $u->nama_lengkap,
                (string) $u->jabatan,
                implode(', ', $u->roleCodes()),
                (string) ($u->username ?? ''),
                (string) ($u->no_hp ?? ''),
                $u->is_active ? 'Aktif' : 'Nonaktif',
            ]));
        });

        $writer->close();

        return $path;
    }

    /**
     * Impor data santri dari Excel (.xlsx) atau CSV.
     *
     * @return array{created: int, updated: int, skipped: list<string>}
     */
    public function importSantri(UploadedFile $file, ?int $kelasId = null): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $rawRows = $extension === 'xlsx'
            ? $this->readXlsxRows($file->getRealPath())
            : $this->readCsvRows($file->getRealPath());

        if (count($rawRows) < 2) {
            return ['created' => 0, 'updated' => 0, 'skipped' => ['Berkas tidak memiliki baris data.']];
        }

        $headers = array_map(
            fn ($h) => strtolower(trim(str_replace([' ', '-'], '_', (string) $h))),
            $rawRows[0]
        );

        $kelas = $kelasId ? Kelas::query()->find($kelasId) : null;

        $createdCount = 0;
        $updatedCount = 0;
        $skippedReasons = [];

        DB::transaction(function () use ($rawRows, $headers, $kelas, &$createdCount, &$updatedCount, &$skippedReasons): void {
            for ($i = 1; $i < count($rawRows); $i++) {
                $values = $rawRows[$i];
                if ($this->isRowEmpty($values)) {
                    continue;
                }

                $row = [];
                foreach ($headers as $idx => $key) {
                    if ($key === '') {
                        continue;
                    }
                    $row[$key] = isset($values[$idx]) ? $this->stringifyCell($values[$idx]) : '';
                }

                $lineNumber = $i + 1;
                $nis = trim((string) ($row['nis'] ?? ''));
                $nisn = trim((string) ($row['nisn'] ?? ''));
                $nama = trim((string) ($row['nama_lengkap'] ?? ($row['nama'] ?? '')));

                if ($nis === '' || $nisn === '' || $nama === '') {
                    $skippedReasons[] = "Baris {$lineNumber} (NIS, NISN, atau Nama Lengkap kosong)";

                    continue;
                }

                if (mb_strlen($nis) > 30 || mb_strlen($nisn) > 20 || mb_strlen($nama) > 150) {
                    $skippedReasons[] = "Baris {$lineNumber} (Panjang NIS/NISN/Nama melebihi batas maksimum)";

                    continue;
                }

                $conflictNisn = Santri::withTrashed()
                    ->where('nisn', $nisn)
                    ->where('nis', '!=', $nis)
                    ->exists();

                if ($conflictNisn) {
                    $skippedReasons[] = "Baris {$lineNumber} (NISN {$nisn} sudah dipakai santri lain)";

                    continue;
                }

                $jkRaw = strtoupper((string) ($row['jenis_kelamin'] ?? 'L'));
                $jk = in_array($jkRaw, ['P', 'PEREMPUAN', 'AKHWAT'], true) ? 'P' : 'L';

                if ($kelas && $kelas->jenis_kelamin && $kelas->jenis_kelamin !== $jk) {
                    $label = $kelas->jenis_kelamin === 'P' ? 'Akhwat' : 'Ikhwan';
                    $skippedReasons[] = "Baris {$lineNumber} ({$nama} tidak sesuai kelas {$label} {$kelas->nama_kelas})";

                    continue;
                }

                $statusRaw = strtolower(trim((string) ($row['status_santri'] ?? 'aktif')));
                $status = in_array($statusRaw, ['aktif', 'cuti', 'lulus', 'pindah', 'keluar'], true) ? $statusRaw : 'aktif';

                $existing = Santri::withTrashed()->where('nis', $nis)->first();
                $payload = [
                    'nisn' => $nisn,
                    'nama_lengkap' => $nama,
                    'tempat_lahir' => $this->truncateOrNull($row['tempat_lahir'] ?? null, 100),
                    'tanggal_lahir' => $this->parseDateOrNull($row['tanggal_lahir'] ?? null),
                    'jenis_kelamin' => $jk,
                    'agama' => $this->truncateOrNull($row['agama'] ?? null, 30) ?? 'Islam',
                    'pendidikan_sebelumnya' => $this->truncateOrNull($row['pendidikan_sebelumnya'] ?? null, 150),
                    'alamat' => $this->nullIfEmpty($row['alamat'] ?? null),
                    'status_santri' => $status,
                ];

                if ($kelas) {
                    $payload['jenjang_aktif'] = $kelas->jenjang;
                    $payload['tingkat_kelas_aktif'] = $kelas->tingkat_kelas;
                }

                if ($existing) {
                    if ($existing->trashed()) {
                        $existing->restore();
                    }
                    $existing->update($payload);
                    $santri = $existing;
                    $updatedCount++;
                } else {
                    $santri = Santri::query()->create(['nis' => $nis, ...$payload]);
                    $createdCount++;
                }

                $this->upsertOrangTua($santri, $row);

                if ($kelas) {
                    KelasSantri::query()
                        ->where('santri_id', $santri->id)
                        ->where('kelas_id', '!=', $kelas->id)
                        ->where('status', 'aktif')
                        ->update(['status' => 'naik_kelas']);

                    KelasSantri::query()->updateOrCreate(
                        ['kelas_id' => $kelas->id, 'santri_id' => $santri->id],
                        ['status' => 'aktif']
                    );
                }
            }
        });

        return [
            'created' => $createdCount,
            'updated' => $updatedCount,
            'skipped' => $skippedReasons,
        ];
    }

    /**
     * @return list<list<mixed>>
     */
    private function readXlsxRows(string $filePath): array
    {
        $reader = new XlsxReader;
        $reader->open($filePath);

        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
            break; // First sheet only
        }

        $reader->close();

        return $rows;
    }

    /**
     * @return list<list<string>>
     */
    private function readCsvRows(string $filePath): array
    {
        $content = file_get_contents($filePath);
        if ($content === false || trim($content) === '') {
            return [];
        }

        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        $lines = preg_split('/\r\n|\r|\n/', trim($content)) ?: [];
        if ($lines === []) {
            return [];
        }

        $delimiter = substr_count($lines[0], ';') > substr_count($lines[0], ',') ? ';' : ',';
        $rows = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $rows[] = str_getcsv($line, $delimiter);
        }

        return $rows;
    }

    /**
     * @param  array<mixed>  $values
     */
    private function isRowEmpty(array $values): bool
    {
        foreach ($values as $v) {
            if (trim($this->stringifyCell($v)) !== '') {
                return false;
            }
        }

        return true;
    }

    private function stringifyCell(mixed $value): string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        if ($value === null) {
            return '';
        }

        return trim((string) $value);
    }

    /**
     * @param  array<string, string>  $data
     */
    private function upsertOrangTua(Santri $santri, array $data): void
    {
        $fields = [
            'nama_ayah' => $this->truncateOrNull($data['nama_ayah'] ?? null, 150),
            'profesi_ayah' => $this->truncateOrNull($data['profesi_ayah'] ?? null, 100),
            'alamat_ayah' => $this->nullIfEmpty($data['alamat_ayah'] ?? null),
            'nama_ibu' => $this->truncateOrNull($data['nama_ibu'] ?? null, 150),
            'profesi_ibu' => $this->truncateOrNull($data['profesi_ibu'] ?? null, 100),
            'alamat_ibu' => $this->nullIfEmpty($data['alamat_ibu'] ?? null),
            'nama_wali' => $this->truncateOrNull($data['nama_wali'] ?? null, 150),
            'profesi_wali' => $this->truncateOrNull($data['profesi_wali'] ?? null, 100),
            'alamat_wali' => $this->nullIfEmpty($data['alamat_wali'] ?? null),
            'no_hp_orang_tua' => $this->truncateOrNull($data['no_hp_orang_tua'] ?? null, 20),
        ];

        if (array_filter($fields, fn ($v) => $v !== null) === [] && ! $santri->orangTua()->exists()) {
            return;
        }

        $santri->orangTua()->updateOrCreate(['santri_id' => $santri->id], $fields);
    }

    private function truncateOrNull(mixed $value, int $maxLength): ?string
    {
        $normalized = $this->nullIfEmpty($value);
        if ($normalized === null) {
            return null;
        }

        return mb_substr($normalized, 0, $maxLength);
    }

    private function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && preg_match('/^[\x00-\x20]*[=+\-@]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }

    private function nullIfEmpty(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function parseDateOrNull(mixed $value): ?string
    {
        $raw = $this->nullIfEmpty($value);
        if ($raw === null) {
            return null;
        }
        $ts = strtotime($raw);

        return $ts === false ? null : date('Y-m-d', $ts);
    }

    private function createTempPath(string $extension): string
    {
        $base = tempnam(sys_get_temp_dir(), 'mafatih_');
        $target = $base.'.'.$extension;
        @unlink($base);

        return $target;
    }
}
