<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Santri;
use App\Models\Semester;
use App\Models\User;
use App\Services\Database\DatabaseBackupService;
use App\Services\Kantin\KasaAppsImportService;
use App\Services\Raport\RaportExcelImportService;
use App\Services\Raport\RaportSpreadsheetService;
use App\Services\Spreadsheet\SantriSpreadsheetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DataTransferController extends Controller
{
    public function __construct(
        private readonly SantriSpreadsheetService $spreadsheet,
        private readonly KasaAppsImportService $kantinImporter,
        private readonly RaportExcelImportService $raportImporter,
        private readonly RaportSpreadsheetService $raportSpreadsheet,
        private readonly DatabaseBackupService $databaseBackup,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $isSuperAdmin = (bool) $user?->isSuperAdmin();
        $semesterAktif = Semester::query()->with('tahunAjaran')->where('is_active', true)->first();

        $kelasQuery = Kelas::query()->orderBy('tingkat_kelas')->orderBy('nama_kelas');
        if ($semesterAktif) {
            $kelasQuery->where('tahun_ajaran_id', $semesterAktif->tahun_ajaran_id);
        }

        return Inertia::render('Master/DataTransfer/Index', [
            'kelasOptions' => $kelasQuery->get(['id', 'nama_kelas', 'jenis_kelamin', 'tingkat_kelas']),
            'stats' => [
                'total_santri' => Santri::query()->count(),
                'santri_aktif' => Santri::query()->where('status_santri', 'aktif')->count(),
                'total_asatidz' => User::query()->count(),
            ],
            'isSuperAdmin' => $isSuperAdmin,
            'dbSummary' => $isSuperAdmin ? $this->databaseBackup->summary() : null,
            'periodeAktif' => $semesterAktif ? [
                'id' => $semesterAktif->id,
                'tahun_ajaran' => $semesterAktif->tahunAjaran?->nama ?? '-',
                'semester' => $semesterAktif->nama,
            ] : null,
        ]);
    }

    public function downloadSantriTemplate(): BinaryFileResponse
    {
        $path = $this->spreadsheet->generateTemplateXlsx();

        return response()
            ->download($path, 'template-santri-mafatih.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    public function importSantri(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
            'kelas_id' => ['nullable', 'integer', 'exists:kelas,id'],
        ]);

        $result = $this->spreadsheet->importSantri(
            $request->file('file'),
            ! empty($validated['kelas_id']) ? (int) $validated['kelas_id'] : null
        );

        $msg = "Impor data santri selesai: {$result['created']} baru, {$result['updated']} diperbarui.";
        if ($result['skipped'] !== []) {
            $msg .= ' Dilewati: '.implode('; ', array_slice($result['skipped'], 0, 5));
            if (count($result['skipped']) > 5) {
                $msg .= ' (dan '.(count($result['skipped']) - 5).' baris lainnya)';
            }
        }

        return back()->with('success', $msg);
    }

    public function exportSantri(Request $request): BinaryFileResponse
    {
        $format = $request->input('format') === 'csv' ? 'csv' : 'xlsx';
        $kelasId = $request->filled('kelas_id') && $request->input('kelas_id') !== 'all'
            ? $request->integer('kelas_id')
            : null;
        $status = $request->filled('status_santri') && $request->input('status_santri') !== 'all'
            ? (string) $request->string('status_santri')
            : null;

        $path = $this->spreadsheet->exportSantri($format, $kelasId, $status);
        $filename = 'data-santri-mafatih-'.date('Ymd-His').'.'.$format;
        $contentType = $format === 'csv'
            ? 'text/csv; charset=UTF-8'
            : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

        return response()
            ->download($path, $filename, ['Content-Type' => $contentType])
            ->deleteFileAfterSend(true);
    }

    public function exportAsatidz(): BinaryFileResponse
    {
        $path = $this->spreadsheet->exportAsatidzXlsx();

        return response()
            ->download($path, 'data-asatidz-mafatih-'.date('Ymd-His').'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    public function previewKantin(): JsonResponse
    {
        $preview = $this->kantinImporter->preview('kantin');

        return response()->json($preview, $preview['connected'] ? 200 : 503);
    }

    public function importKantin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'on_duplicate' => ['required', Rule::in(['skip', 'update'])],
            'restore_trashed' => ['boolean'],
            'nis_list' => ['nullable', 'array'],
            'nis_list.*' => ['string', 'max:30'],
            'gender_overrides' => ['nullable', 'array'],
            'gender_overrides.*' => ['string', Rule::in(['L', 'P'])],
        ]);

        $result = $this->kantinImporter->import(
            connection: 'kantin',
            onDuplicate: $validated['on_duplicate'],
            genderOverrides: $validated['gender_overrides'] ?? [],
            onlyNisList: $validated['nis_list'] ?? null,
            restoreTrashed: (bool) ($validated['restore_trashed'] ?? false),
        );

        if ($result['error'] !== null) {
            return back()->with('error', $result['error']);
        }

        $msg = "Impor dari kantin (kasa_apps) selesai: {$result['created']} baru, {$result['updated']} diperbarui, {$result['skipped']} dilewati (anti-duplikasi), {$result['classes_created']} rombel Ikhwan/Akhwat dibuat.";

        return back()->with('success', $msg);
    }

    public function importNilai(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:10240'],
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
        ]);

        $activeSemester = Semester::query()->where('is_active', true)->firstOrFail();
        if (! empty($validated['semester_id']) && (int) $validated['semester_id'] !== (int) $activeSemester->id) {
            return back()->with('error', 'Impor nilai E-Rapor hanya diizinkan pada semester aktif.');
        }

        $file = $request->file('file');
        $result = $this->raportImporter->import(
            filePath: $file->getRealPath(),
            semesterId: $activeSemester->id,
            actingUserId: $request->user()?->id,
        );

        if ($result['error'] !== null) {
            return back()->with('error', $result['error']);
        }

        $msg = "Impor nilai selesai: {$result['sheets_processed']} sheet, {$result['students_matched']} santri cocok, {$result['scores_saved']} nilai mapel tersimpan.";
        if ($result['skipped_students'] !== []) {
            $msg .= ' Santri dilewati: '.implode('; ', array_slice($result['skipped_students'], 0, 5));
        }

        return back()->with('success', $msg);
    }

    public function downloadNilaiMultiTemplate(Request $request): BinaryFileResponse
    {
        $semester = Semester::query()->with('tahunAjaran')->where('is_active', true)->first();
        $kelas = $request->filled('kelas_id')
            ? Kelas::query()->find($request->integer('kelas_id'))
            : ($semester ? Kelas::query()->where('tahun_ajaran_id', $semester->tahun_ajaran_id)->orderBy('tingkat_kelas')->first() : null);

        $path = $this->raportSpreadsheet->generateMultiSheetNilaiExampleTemplate($kelas, $semester);

        return response()
            ->download($path, 'template-rekap-nilai-akademik-mafatih.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    public function downloadNonAkademikTemplate(Request $request): BinaryFileResponse
    {
        $validated = $request->validate([
            'kelas_id' => ['required', 'integer', 'exists:kelas,id'],
        ]);

        $kelas = Kelas::query()->findOrFail((int) $validated['kelas_id']);
        $semester = Semester::query()->where('is_active', true)->firstOrFail();

        $path = $this->raportSpreadsheet->generateNonAkademikTemplate($kelas, $semester, $request->user()?->id);
        $slug = Str::slug($kelas->nama_kelas);

        return response()
            ->download($path, "template-non-akademik-{$slug}.xlsx", [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    public function importNonAkademik(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:10240'],
            'kelas_id' => ['required', 'integer', 'exists:kelas,id'],
        ]);

        $kelas = Kelas::query()->findOrFail((int) $validated['kelas_id']);
        $semester = Semester::query()->where('is_active', true)->first();

        if (! $semester) {
            return back()->with('error', 'Periode semester aktif belum ditemukan.');
        }

        if ($semester->is_locked) {
            return back()->with('error', 'Semester aktif sudah dikunci.');
        }

        $result = $this->raportSpreadsheet->importNonAkademik(
            file: $request->file('file'),
            kelas: $kelas,
            semester: $semester,
            actingUserId: (int) $request->user()?->id,
        );

        if ($result['error'] !== null) {
            return back()->with('error', $result['error']);
        }

        return back()->with(
            'success',
            "Impor Non-Akademik {$kelas->nama_kelas} selesai: {$result['absensi_updated']} absensi/catatan, {$result['sikap_saved']} sikap/perilaku, {$result['ekskul_saved']} ekskul, {$result['prestasi_added']} prestasi."
        );
    }

    public function exportDatabase(Request $request): StreamedResponse
    {
        $format = $request->input('format') === 'json' ? 'json' : 'sql';
        $timestamp = date('Ymd-His');

        if ($format === 'json') {
            $content = $this->databaseBackup->generateJsonDump();
            $filename = "backup-db-akademik-mafatih-{$timestamp}.json";
            $contentType = 'application/json; charset=UTF-8';
        } else {
            $content = $this->databaseBackup->generateSqlDump();
            $filename = "backup-db-akademik-mafatih-{$timestamp}.sql";
            $contentType = 'application/sql; charset=UTF-8';
        }

        return response()->streamDownload(function () use ($content): void {
            echo $content;
        }, $filename, [
            'Content-Type' => $contentType,
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    public function importDatabase(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => [
                'required',
                'file',
                'max:20480',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $ext = strtolower($value->getClientOriginalExtension());
                    if (! in_array($ext, ['sql', 'json'], true)) {
                        $fail('Berkas cadangan harus berekstensi .sql atau .json.');
                    }
                },
            ],
            'confirmation' => ['required', 'string', Rule::in(['PULIHKAN'])],
        ], [
            'confirmation.in' => 'Ketik persis kata PULIHKAN untuk mengonfirmasi pemulihan database.',
        ]);

        $result = $this->databaseBackup->restore($request->file('file'));
        if ($result['error'] !== null) {
            return back()->with('error', $result['error']);
        }

        return back()->with(
            'success',
            "Database berhasil dipulihkan dari berkas {$result['format']} ({$result['tables_restored']} tabel, {$result['rows_restored']} operasi/baris)."
        );
    }
}
