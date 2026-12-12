<?php

namespace App\Console\Commands;

use App\Services\Kantin\KasaAppsImportService;
use Illuminate\Console\Command;

class ImportSantriFromKantinCommand extends Command
{
    protected $signature = 'kantin:import-santri
        {--connection=kantin : Nama koneksi database sumber kasa_apps}
        {--on-duplicate=skip : Perlakuan duplikat NIS (skip|update)}
        {--restore-trashed : Pulihkan santri yang berstatus arsip bila cocok NIS}
        {--dry-run : Tampilkan ringkasan tanpa menyimpan perubahan}';

    protected $description = 'Impor data santri dari aplikasi kantin (kasa_apps) tanpa duplikasi dan memisahkan kelas Ikhwan/Akhwat';

    public function handle(KasaAppsImportService $importer): int
    {
        $connection = (string) $this->option('connection');
        $onDuplicate = $this->option('on-duplicate') === 'update' ? 'update' : 'skip';
        $restoreTrashed = (bool) $this->option('restore-trashed');

        if ($this->option('dry-run')) {
            $preview = $importer->preview($connection);
            if (! $preview['connected']) {
                $this->error($preview['error'] ?? 'Gagal terhubung ke database kantin.');

                return self::FAILURE;
            }

            $s = $preview['summary'];
            $this->info("Koneksi '{$connection}' OK. Total sumber: {$preview['total_source']}, non-santri dilewati: {$preview['skipped_non_student']}.");
            $this->line("Siap impor baru: {$s['ready_new']} | Duplikat NIS: {$s['duplicate_nis']} | Duplikat Nama: {$s['duplicate_name']}");
            $this->line("Ikhwan (L): {$s['ikhwan']} | Akhwat (P): {$s['akhwat']}");

            return self::SUCCESS;
        }

        $result = $importer->import(
            connection: $connection,
            onDuplicate: $onDuplicate,
            restoreTrashed: $restoreTrashed,
        );

        if ($result['error'] !== null) {
            $this->error($result['error']);

            return self::FAILURE;
        }

        $this->info(
            "Impor selesai: {$result['created']} santri baru, {$result['updated']} diperbarui, {$result['skipped']} dilewati (anti-duplikasi), {$result['classes_created']} rombel baru dibuat."
        );

        return self::SUCCESS;
    }
}
