<?php

namespace App\Http\Controllers\Rapor;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Semester;
use App\Services\Raport\RaportSpreadsheetService;
use App\Services\Raport\RaportWorkspaceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class NonAkademikTransferController extends Controller
{
    public function __construct(
        private readonly RaportWorkspaceService $workspace,
        private readonly RaportSpreadsheetService $spreadsheet,
    ) {}

    public function downloadTemplate(Request $request, Kelas $kelas): BinaryFileResponse
    {
        $user = $request->user();
        $this->workspace->authorizeWaliOrAdmin($user, $kelas);

        $period = $this->workspace->resolvePeriod($request);
        $semester = $period['selectedSemester'];
        abort_if(! $semester, 404, 'Periode semester belum tersedia.');

        $path = $this->spreadsheet->generateNonAkademikTemplate($kelas, $semester, $user->id);
        $slug = Str::slug($kelas->nama_kelas);

        return response()
            ->download($path, "template-non-akademik-{$slug}.xlsx", [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    public function importExcel(Request $request, Kelas $kelas): RedirectResponse
    {
        $user = $request->user();
        $this->workspace->authorizeWaliOrAdmin($user, $kelas);

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:10240'],
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
        ]);

        $semester = ! empty($validated['semester_id'])
            ? Semester::query()->findOrFail((int) $validated['semester_id'])
            : ($this->workspace->resolvePeriod($request)['selectedSemester']);

        if (! $semester) {
            return back()->with('error', 'Periode semester aktif belum ditemukan.');
        }

        if ($semester->is_locked) {
            return back()->with('error', 'Semester sudah dikunci sehingga data E-Rapor tidak dapat diimpor.');
        }

        $result = $this->spreadsheet->importNonAkademik(
            file: $request->file('file'),
            kelas: $kelas,
            semester: $semester,
            actingUserId: $user->id,
        );

        if ($result['error'] !== null) {
            return back()->with('error', $result['error']);
        }

        return back()->with(
            'success',
            "Impor Excel Non-Akademik {$kelas->nama_kelas} selesai: {$result['absensi_updated']} absensi/catatan, {$result['sikap_saved']} nilai sikap/perilaku, {$result['ekskul_saved']} ekskul, {$result['prestasi_added']} prestasi."
        );
    }
}
