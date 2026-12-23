<?php

namespace App\Services\Database;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseBackupService
{
    /**
     * Tabel runtime/sementara yang tidak ditimpa saat ekspor/pulihkan snapshot data.
     */
    private const TRANSIENT_TABLES = [
        'migrations',
        'sessions',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
        'personal_access_tokens',
        'password_reset_tokens',
    ];

    /**
     * Urutan tabel aman untuk pencadangan & pemulihan berelasi.
     */
    private const PREFERRED_TABLE_ORDER = [
        'jabatans',
        'roles',
        'users',
        'role_user',
        'pengaturan_lembagas',
        'tahun_ajarans',
        'semesters',
        'kelas',
        'santris',
        'santri_orang_tuas',
        'kelas_santris',
        'mata_pelajarans',
        'kelas_mata_pelajarans',
        'ekstrakurikulers',
        'aspek_sikap_perilakus',
        'raports',
        'raport_nilais',
        'raport_ekstrakurikulers',
        'raport_sikap_perilakus',
        'raport_prestasis',
    ];

    /**
     * Hasilkan isi cadangan database dalam format SQL (.sql).
     */
    public function generateSqlDump(): string
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $pdo = $connection->getPdo();
        $tables = $this->getDataTables();

        $lines = [
            '-- ============================================================',
            '-- Cadangan Database Sistem Akademik & E-Rapor Pesantren Mafatih',
            '-- Tanggal Ekspor: '.now()->toIso8601String(),
            "-- Driver: {$driver}",
            '-- ============================================================',
            '',
        ];

        if ($driver === 'sqlite') {
            $lines[] = 'PRAGMA foreign_keys = OFF;';
            $lines[] = '';

            $defs = DB::select("SELECT name, sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name");
            $defMap = [];
            foreach ($defs as $d) {
                $defMap[$d->name] = $d->sql;
            }

            foreach ($tables as $table) {
                $lines[] = "-- Tabel: `{$table}`";
                $lines[] = "DROP TABLE IF EXISTS `{$table}`;";
                if (! empty($defMap[$table])) {
                    $lines[] = $defMap[$table].';';
                }
                $lines[] = '';
                $this->appendInsertStatements($lines, $table, $pdo);
            }

            $lines[] = 'PRAGMA foreign_keys = ON;';
        } else {
            $lines[] = 'SET FOREIGN_KEY_CHECKS = 0;';
            $lines[] = "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';";
            $lines[] = 'SET NAMES utf8mb4;';
            $lines[] = '';

            foreach ($tables as $table) {
                $lines[] = "-- Tabel: `{$table}`";
                $lines[] = "DROP TABLE IF EXISTS `{$table}`;";

                $createRes = DB::select("SHOW CREATE TABLE `{$table}`");
                $createSql = ((array) ($createRes[0] ?? []))['Create Table'] ?? null;
                if ($createSql) {
                    $lines[] = $createSql.';';
                }
                $lines[] = '';
                $this->appendInsertStatements($lines, $table, $pdo);
            }

            $lines[] = 'SET FOREIGN_KEY_CHECKS = 1;';
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * Hasilkan cadangan snapshot database dalam format JSON terstruktur (.json).
     */
    public function generateJsonDump(): string
    {
        $tables = $this->getDataTables();
        $payloadTables = [];

        foreach ($tables as $table) {
            $payloadTables[$table] = DB::table($table)
                ->get()
                ->map(static fn (object $row): array => (array) $row)
                ->all();
        }

        $json = json_encode([
            'app' => 'akademik-mafatih',
            'version' => 1,
            'driver' => DB::connection()->getDriverName(),
            'exported_at' => now()->toIso8601String(),
            'tables' => $payloadTables,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return $json === false ? '{}' : $json;
    }

    /**
     * Pulihkan database dari berkas cadangan .sql atau .json secara aman.
     *
     * @return array{format: string, tables_restored: int, rows_restored: int, error: string|null}
     */
    public function restore(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $content = file_get_contents($file->getRealPath());

        if ($content === false || trim($content) === '') {
            return [
                'format' => $ext,
                'tables_restored' => 0,
                'rows_restored' => 0,
                'error' => 'Berkas cadangan kosong atau tidak dapat dibaca.',
            ];
        }

        // Hapus UTF-8 BOM jika ada
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;

        if ($ext === 'json') {
            return $this->restoreFromJson($content);
        }

        if ($ext === 'sql' || $ext === 'txt') {
            return $this->restoreFromSql($content);
        }

        return [
            'format' => $ext,
            'tables_restored' => 0,
            'rows_restored' => 0,
            'error' => 'Format berkas tidak didukung. Gunakan file .sql atau .json hasil ekspor sistem.',
        ];
    }

    /**
     * Ringkasan statistik database untuk ditampilkan pada panel backup.
     *
     * @return array{driver: string, database: string, tables_count: int, total_rows: int}
     */
    public function summary(): array
    {
        $connection = DB::connection();
        $tables = $this->getDataTables();
        $totalRows = 0;

        foreach ($tables as $table) {
            $totalRows += DB::table($table)->count();
        }

        return [
            'driver' => $connection->getDriverName(),
            'database' => (string) $connection->getDatabaseName(),
            'tables_count' => count($tables),
            'total_rows' => $totalRows,
        ];
    }

    /**
     * @return array{format: string, tables_restored: int, rows_restored: int, error: string|null}
     */
    private function restoreFromJson(string $content): array
    {
        try {
            $decoded = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return [
                'format' => 'json',
                'tables_restored' => 0,
                'rows_restored' => 0,
                'error' => 'Format file JSON tidak valid atau rusak.',
            ];
        }

        if (! is_array($decoded) || ($decoded['app'] ?? '') !== 'akademik-mafatih' || ! is_array($decoded['tables'] ?? null)) {
            return [
                'format' => 'json',
                'tables_restored' => 0,
                'rows_restored' => 0,
                'error' => 'Berkas JSON bukan snapshot valid milik Aplikasi Akademik Mafatih.',
            ];
        }

        $allowedTables = $this->getDataTables();
        $incomingTables = $decoded['tables'];
        $targetTables = array_values(array_intersect($allowedTables, array_keys($incomingTables)));

        if ($targetTables === []) {
            return [
                'format' => 'json',
                'tables_restored' => 0,
                'rows_restored' => 0,
                'error' => 'Tidak ada tabel aplikasi yang cocok ditemukan pada berkas cadangan.',
            ];
        }

        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $tablesRestored = 0;
        $rowsRestored = 0;

        $this->setForeignKeyChecks($driver, false);

        try {
            // Hapus isi tabel dalam urutan terbalik untuk menjaga integritas relasi
            foreach (array_reverse($targetTables) as $table) {
                DB::table($table)->delete();
            }

            foreach ($targetTables as $table) {
                $rows = $incomingTables[$table];
                if (! is_array($rows)) {
                    continue;
                }

                $validColumns = array_flip(Schema::getColumnListing($table));
                $cleanRows = [];
                foreach ($rows as $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    $filtered = array_intersect_key($row, $validColumns);
                    if ($filtered !== []) {
                        $cleanRows[] = $filtered;
                    }
                }

                foreach (array_chunk($cleanRows, 200) as $chunk) {
                    DB::table($table)->insert($chunk);
                    $rowsRestored += count($chunk);
                }

                $tablesRestored++;
            }
        } catch (\Throwable $e) {
            return [
                'format' => 'json',
                'tables_restored' => 0,
                'rows_restored' => 0,
                'error' => 'Gagal memulihkan snapshot JSON: '.$e->getMessage(),
            ];
        } finally {
            $this->setForeignKeyChecks($driver, true);
        }

        return [
            'format' => 'json',
            'tables_restored' => $tablesRestored,
            'rows_restored' => $rowsRestored,
            'error' => null,
        ];
    }

    /**
     * @return array{format: string, tables_restored: int, rows_restored: int, error: string|null}
     */
    private function restoreFromSql(string $content): array
    {
        $statements = $this->splitSqlStatements($content);
        if ($statements === []) {
            return [
                'format' => 'sql',
                'tables_restored' => 0,
                'rows_restored' => 0,
                'error' => 'Berkas SQL tidak berisi perintah yang dapat dieksekusi.',
            ];
        }

        // Validasi keamanan dasar agar perintah berbahaya lintas-database ditolak
        foreach ($statements as $stmt) {
            if (preg_match('/^\s*(DROP\s+DATABASE|CREATE\s+DATABASE|GRANT\s+|REVOKE\s+|CREATE\s+USER|ALTER\s+USER)/i', $stmt) === 1) {
                return [
                    'format' => 'sql',
                    'tables_restored' => 0,
                    'rows_restored' => 0,
                    'error' => 'Berkas SQL ditolak karena mengandung perintah administrasi server yang tidak diizinkan.',
                ];
            }
        }

        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $pdo = $connection->getPdo();
        $executed = 0;
        $touchedTables = [];

        $this->setForeignKeyChecks($driver, false);

        try {
            foreach ($statements as $stmt) {
                $trimmed = trim($stmt);
                if ($trimmed === '') {
                    continue;
                }

                // Jangan mengeksekusi pernyataan khusus MySQL pada SQLite
                if ($driver === 'sqlite' && preg_match('/^\s*(SET\s+|LOCK\s+TABLES|UNLOCK\s+TABLES|\/\*!)/i', $trimmed) === 1) {
                    continue;
                }

                // Lewati tabel transient agar sesi admin aktif tidak terputus
                if (preg_match('/^\s*(DROP\s+TABLE|CREATE\s+TABLE|INSERT\s+INTO)\s+(?:IF\s+(?:NOT\s+)?EXISTS\s+)?[`"]?([a-zA-Z0-9_]+)[`"]?/i', $trimmed, $m) === 1) {
                    $tableName = $m[2];
                    if (in_array($tableName, self::TRANSIENT_TABLES, true)) {
                        continue;
                    }
                    $touchedTables[$tableName] = true;
                }

                $pdo->exec($trimmed);
                $executed++;
            }
        } catch (\Throwable $e) {
            return [
                'format' => 'sql',
                'tables_restored' => 0,
                'rows_restored' => 0,
                'error' => 'Gagal mengeksekusi berkas SQL: '.$e->getMessage(),
            ];
        } finally {
            $this->setForeignKeyChecks($driver, true);
        }

        return [
            'format' => 'sql',
            'tables_restored' => count($touchedTables),
            'rows_restored' => $executed,
            'error' => null,
        ];
    }

    /**
     * @return list<string>
     */
    private function getDataTables(): array
    {
        $schema = Schema::getCurrentSchemaName() ?: (DB::connection()->getDatabaseName() ?: null);

        $all = array_map(static function (string $name): string {
            $parts = explode('.', $name);

            return end($parts) ?: $name;
        }, Schema::getTableListing($schema, false));

        $filtered = array_values(array_filter(
            $all,
            static fn (string $t): bool => ! in_array($t, self::TRANSIENT_TABLES, true) && ! str_starts_with($t, 'sqlite_')
        ));

        $ordered = [];
        foreach (self::PREFERRED_TABLE_ORDER as $pref) {
            if (in_array($pref, $filtered, true)) {
                $ordered[] = $pref;
            }
        }
        foreach ($filtered as $extra) {
            if (! in_array($extra, $ordered, true)) {
                $ordered[] = $extra;
            }
        }

        return $ordered;
    }

    /**
     * @param  list<string>  $lines
     */
    private function appendInsertStatements(array &$lines, string $table, \PDO $pdo): void
    {
        $total = DB::table($table)->count();
        if ($total === 0) {
            return;
        }

        $perPage = 200;
        $pages = (int) ceil($total / $perPage);

        for ($page = 1; $page <= $pages; $page++) {
            $rows = DB::table($table)->forPage($page, $perPage)->get();
            if ($rows->isEmpty()) {
                continue;
            }

            $columns = array_keys((array) $rows->first());
            $quotedCols = array_map(static fn (string $c): string => "`{$c}`", $columns);
            $lines[] = "INSERT INTO `{$table}` (".implode(', ', $quotedCols).') VALUES';

            $valueLines = [];
            foreach ($rows as $row) {
                $arr = (array) $row;
                $vals = [];
                foreach ($columns as $col) {
                    $v = $arr[$col] ?? null;
                    if ($v === null) {
                        $vals[] = 'NULL';
                    } elseif (is_int($v) || is_float($v)) {
                        $vals[] = (string) $v;
                    } else {
                        $vals[] = $pdo->quote((string) $v);
                    }
                }
                $valueLines[] = '('.implode(', ', $vals).')';
            }

            $lines[] = implode(",\n", $valueLines).';';
        }

        $lines[] = '';
    }

    private function setForeignKeyChecks(string $driver, bool $enabled): void
    {
        try {
            if ($driver === 'sqlite') {
                DB::statement('PRAGMA foreign_keys = '.($enabled ? 'ON' : 'OFF'));
            } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
                DB::statement('SET FOREIGN_KEY_CHECKS = '.($enabled ? '1' : '0'));
            }
        } catch (\Throwable) {
            // Abaikan bila koneksi sudah tertutup
        }
    }

    /**
     * Pisahkan statement SQL dengan menghormati string literal, komentar --, dan /* ... *\/.
     *
     * @return list<string>
     */
    private function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $current = '';
        $len = strlen($sql);
        $inSingleQuote = false;
        $inDoubleQuote = false;
        $inLineComment = false;
        $inBlockComment = false;

        for ($i = 0; $i < $len; $i++) {
            $char = $sql[$i];
            $next = $i + 1 < $len ? $sql[$i + 1] : '';

            if ($inLineComment) {
                if ($char === "\n") {
                    $inLineComment = false;
                }

                continue;
            }

            if ($inBlockComment) {
                if ($char === '*' && $next === '/') {
                    $inBlockComment = false;
                    $i++;
                }

                continue;
            }

            if (! $inSingleQuote && ! $inDoubleQuote) {
                if ($char === '-' && $next === '-') {
                    $inLineComment = true;
                    $i++;

                    continue;
                }
                if ($char === '#') {
                    $inLineComment = true;

                    continue;
                }
                if ($char === '/' && $next === '*' && ($i + 2 >= $len || $sql[$i + 2] !== '!')) {
                    $inBlockComment = true;
                    $i++;

                    continue;
                }
                if ($char === ';') {
                    $trimmed = trim($current);
                    if ($trimmed !== '') {
                        $statements[] = $trimmed;
                    }
                    $current = '';

                    continue;
                }
            }

            if ($char === "'" && ! $inDoubleQuote) {
                if ($inSingleQuote && $next === "'") {
                    $current .= "''";
                    $i++;

                    continue;
                }
                if (! $this->isEscapedByBackslash($sql, $i)) {
                    $inSingleQuote = ! $inSingleQuote;
                }
            } elseif ($char === '"' && ! $inSingleQuote && ! $this->isEscapedByBackslash($sql, $i)) {
                $inDoubleQuote = ! $inDoubleQuote;
            }

            $current .= $char;
        }

        $tail = trim($current);
        if ($tail !== '') {
            $statements[] = $tail;
        }

        return $statements;
    }

    private function isEscapedByBackslash(string $sql, int $index): bool
    {
        $backslashes = 0;
        for ($j = $index - 1; $j >= 0 && $sql[$j] === '\\'; $j--) {
            $backslashes++;
        }

        return ($backslashes % 2) === 1;
    }
}
