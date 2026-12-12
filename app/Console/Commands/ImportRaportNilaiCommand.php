<?php

namespace App\Console\Commands;

use App\Services\Raport\RaportExcelImportService;
use Illuminate\Console\Command;

class ImportRaportNilaiCommand extends Command
{
    protected $signature = 'rapor:import-nilai
        {file : Path absolut atau relatif menuju berkas Excel (.xlsx)}
        {--semester-id= : ID semester tujuan (default semester aktif)}';

    protected $description = 'Impor nilai akademik (PTS, UH 1-4, PAS) multi-sheet dari berkas Excel ke E-Rapor';

    public function handle(RaportExcelImportService $importer): int
    {
        $file = (string) $this->argument('file');
        $semesterOption = $this->option('semester-id');
        $semesterId = $semesterOption !== null && $semesterOption !== '' ? (int) $semesterOption : null;

        $result = $importer->import($file, $semesterId);

        if ($result['error'] !== null) {
            $this->error($result['error']);

            return self::FAILURE;
        }

        $this->info(
            "Impor nilai selesai: {$result['sheets_processed']} sheet diproses, {$result['students_matched']} kolom santri cocok, {$result['scores_saved']} nilai mapel tersimpan, {$result['mapels_created']} mapel baru dibuat."
        );

        if ($result['skipped_sheets'] !== []) {
            $this->warn('Sheet dilewati: '.implode(', ', $result['skipped_sheets']));
        }
        if ($result['skipped_students'] !== []) {
            $this->warn('Santri tidak ditemukan di rombel: '.implode('; ', $result['skipped_students']));
        }

        return self::SUCCESS;
    }
}
