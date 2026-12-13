// resources/js/Pages/Rapor/Remedial/Index.jsx
import { Head, Link, router, usePage } from '@inertiajs/react';
import ZenithShell from '../../../Components/ZenithShell';
import { appUrl } from '../../../lib/url';

const CELL_BG_STYLE = {
    perlu_remedial: 'bg-rose-100 dark:bg-rose-950',
    remedial_kurang: 'bg-amber-100 dark:bg-amber-950',
    tuntas_remedial: 'bg-emerald-50 dark:bg-emerald-950',
    tuntas: 'bg-white dark:bg-[#111827]',
    empty: 'bg-white dark:bg-[#111827]',
};

const CELL_BADGE_STYLE = {
    perlu_remedial:
        'border-rose-300 bg-rose-50 text-rose-800 dark:border-rose-800 dark:bg-rose-900 dark:text-rose-200',
    remedial_kurang:
        'border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-900 dark:text-amber-200',
    tuntas_remedial:
        'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-900 dark:text-emerald-200',
    tuntas:
        'border-slate-200 bg-slate-100 text-slate-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300',
    empty: 'border-transparent text-slate-400 dark:text-gray-600',
};

function buildRemedialQuery({ semester_id, kelas_id, filter }) {
    const params = new URLSearchParams();
    if (semester_id) params.set('semester_id', String(semester_id));
    if (kelas_id) params.set('kelas_id', String(kelas_id));
    if (filter) params.set('filter', filter);
    return params.toString();
}

function formatScore(val) {
    if (val === null || val === undefined || val === '') return '-';
    const num = Number(val);
    if (Number.isNaN(num)) return '-';
    return Number.isInteger(num) ? num : Number(num.toFixed(2));
}

export default function RemedialIndex({
    semesters = [],
    selectedSemester = null,
    periodeAktif = null,
    kelasOptions = [],
    activeKelas = null,
    statusFilter = 'belum_tuntas',
    summary = { total_santri: 0, total_mapel_terdampak: 0, total_entri: 0 },
    mapelColumns = [],
    matrixRows = [],
}) {
    const { auth } = usePage().props;
    const user = auth?.user;
    const kelasValue = activeKelas?.id ? String(activeKelas.id) : 'all';

    const navigateFilter = (overrides) => {
        const next = {
            semester_id: overrides.semester_id ?? selectedSemester?.id ?? '',
            kelas_id: overrides.kelas_id !== undefined ? overrides.kelas_id : kelasValue,
            filter: overrides.filter ?? statusFilter,
        };

        router.get(appUrl('/rapor/remedial'), next, {
            preserveState: false,
            replace: true,
        });
    };

    const exportHref = appUrl(
        `/rapor/remedial/export?${buildRemedialQuery({
            semester_id: selectedSemester?.id ?? '',
            kelas_id: kelasValue,
            filter: statusFilter,
        })}`,
    );

    return (
        <>
            <Head title="Daftar Santri Remedial" />

            <ZenithShell
                activeNav="rekap-remedial"
                user={user}
                periodeLabel={
                    periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum Ada Periode'
                }
            >
                <div className="mx-auto max-w-7xl space-y-3">
                    {/* Header Ringkas HD + Statistik Inline + Ekspor Excel */}
                    <div className="flex flex-col gap-2 lg:flex-row lg:items-center lg:justify-between">
                        <div className="min-w-0">
                            <h1 className="text-lg font-bold tracking-tight text-slate-900 dark:text-white">
                                Daftar Santri Remedial
                            </h1>
                            <p className="text-xs text-slate-500 dark:text-gray-400">
                                Matriks nilai akhir dan keterangan remedial santri di seluruh mata pelajaran.
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <div className="flex flex-wrap items-center gap-1.5 text-[11px]">
                                <span className="rounded-lg border border-slate-200 bg-white px-2.5 py-1 font-medium text-slate-700 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200">
                                    Santri: <strong className="font-mono">{summary.total_santri}</strong>
                                </span>
                                <span className="rounded-lg border border-slate-200 bg-white px-2.5 py-1 font-medium text-slate-700 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200">
                                    Mapel: <strong className="font-mono">{summary.total_mapel_terdampak}</strong>
                                </span>
                                <span className="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 font-medium text-rose-800 dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-300">
                                    Kasus: <strong className="font-mono">{summary.total_entri}</strong>
                                </span>
                            </div>

                            <a
                                href={exportHref}
                                className="inline-flex h-8 items-center gap-1.5 rounded-lg bg-[#0B1713] px-3 text-xs font-semibold text-white hover:bg-[#162C24] dark:bg-emerald-500 dark:text-slate-950"
                            >
                                Ekspor Excel (.xlsx)
                            </a>
                        </div>
                    </div>

                    {/* Filter Bar 3 Kolom (Tanpa Filter Mapel) */}
                    <section className="rounded-xl border border-slate-200 bg-white p-2.5 dark:border-[#1F2937] dark:bg-[#111827]">
                        <div className="grid grid-cols-1 gap-2 sm:grid-cols-3">
                            <div>
                                <label
                                    htmlFor="rem-sem"
                                    className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400"
                                >
                                    Periode Semester
                                </label>
                                <select
                                    id="rem-sem"
                                    value={selectedSemester?.id ? String(selectedSemester.id) : ''}
                                    onChange={(e) =>
                                        navigateFilter({
                                            semester_id: e.target.value,
                                            kelas_id: '',
                                        })
                                    }
                                    className="mt-0.5 h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    {semesters.map((s) => (
                                        <option key={s.id} value={String(s.id)}>
                                            {s.tahun_ajaran} · {s.nama} {s.is_active ? '(Aktif)' : ''}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label
                                    htmlFor="rem-kelas"
                                    className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400"
                                >
                                    Rombel / Kelas
                                </label>
                                <select
                                    id="rem-kelas"
                                    value={kelasValue}
                                    onChange={(e) =>
                                        navigateFilter({
                                            kelas_id: e.target.value,
                                        })
                                    }
                                    className="mt-0.5 h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    {kelasOptions.map((k) => (
                                        <option key={k.id} value={String(k.id)}>
                                            {k.nama_kelas} ({k.jenis_kelamin === 'P' ? 'Akhwat' : 'Ikhwan'})
                                        </option>
                                    ))}
                                    {kelasOptions.length > 1 && (
                                        <option value="all">Semua Kelas ({kelasOptions.length})</option>
                                    )}
                                </select>
                            </div>

                            <div>
                                <label
                                    htmlFor="rem-status"
                                    className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400"
                                >
                                    Kategori Filter
                                </label>
                                <select
                                    id="rem-status"
                                    value={statusFilter}
                                    onChange={(e) => navigateFilter({ filter: e.target.value })}
                                    className="mt-0.5 h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    <option value="belum_tuntas">Remedial (Nilai &lt; KKM)</option>
                                    <option value="sudah_remedial">Sudah Input Remedial</option>
                                    <option value="semua">Semua Terdampak (Belum Tuntas + Remedial)</option>
                                </select>
                            </div>
                        </div>
                    </section>

                    {/* Tabel Matriks Mapel (Header Merge 2 Kolom per Mapel: Nilai & Keterangan, Tanpa Kolom Kelas) */}
                    <section className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                        {matrixRows.length === 0 ? (
                            <div className="p-8 text-center">
                                <p className="text-sm font-semibold text-slate-700 dark:text-gray-200">
                                    Tidak ada data santri pada kategori remedial ini.
                                </p>
                                <p className="mt-1 text-xs text-slate-500 dark:text-gray-400">
                                    Semua santri pada rombel ini sudah tuntas atau coba ubah filter Kelas / Kategori di atas.
                                </p>
                            </div>
                        ) : (
                            <>
                                {/* Tabel Desktop / HD */}
                                <div className="hidden overflow-x-auto md:block">
                                    <table className="w-full border-separate border-spacing-0 text-left text-xs">
                                        <thead className="bg-slate-50 text-[11px] uppercase tracking-wider text-slate-600 dark:bg-[#0B0F17] dark:text-gray-300">
                                            <tr>
                                                <th
                                                    rowSpan={2}
                                                    className="sticky left-0 z-30 min-w-[220px] border-b border-r border-slate-200 bg-slate-50 px-3 py-2 font-bold shadow-[2px_0_4px_-2px_rgba(15,23,42,0.08)] dark:border-gray-800 dark:bg-[#0B0F17]"
                                                >
                                                    <div className="flex items-center gap-2.5">
                                                        <span className="w-6 text-center">No</span>
                                                        <span>Santri</span>
                                                    </div>
                                                </th>
                                                {mapelColumns.map((col) => (
                                                    <th
                                                        key={col.id}
                                                        colSpan={2}
                                                        className="border-b border-r border-slate-200 bg-slate-50 px-2 py-1.5 text-center font-bold text-slate-800 last:border-r-0 dark:border-gray-800 dark:bg-[#0B0F17] dark:text-gray-100"
                                                    >
                                                        {col.nama}
                                                    </th>
                                                ))}
                                            </tr>
                                            <tr>
                                                {mapelColumns.flatMap((col) => [
                                                    <th
                                                        key={`${col.id}-sub-n`}
                                                        className="w-14 border-b border-r border-slate-200 bg-slate-50 px-1.5 py-1 text-center text-[10px] font-semibold dark:border-gray-800 dark:bg-[#0B0F17]"
                                                    >
                                                        Nilai
                                                    </th>,
                                                    <th
                                                        key={`${col.id}-sub-k`}
                                                        className="w-24 border-b border-r border-slate-200 bg-slate-50 px-1.5 py-1 text-center text-[10px] font-semibold last:border-r-0 dark:border-gray-800 dark:bg-[#0B0F17]"
                                                    >
                                                        Ket
                                                    </th>,
                                                ])}
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {matrixRows.map((row) => (
                                                <tr key={row.santri_id} className="group">
                                                    <td className="sticky left-0 z-20 border-b border-r border-slate-200 bg-white px-3 py-2 shadow-[2px_0_4px_-2px_rgba(15,23,42,0.08)] group-hover:bg-slate-50 group-last:border-b-0 dark:border-gray-800 dark:bg-[#111827] dark:group-hover:bg-[#161F2E]">
                                                        <div className="flex items-start gap-2.5">
                                                            <span className="w-6 shrink-0 pt-0.5 text-center font-mono text-slate-500">
                                                                {row.no}
                                                            </span>
                                                            <div className="min-w-0">
                                                                <p className="font-semibold text-slate-900 dark:text-white">
                                                                    {row.nama_lengkap}
                                                                </p>
                                                                <p className="font-mono text-[10px] text-slate-500">
                                                                    NIS {row.nis}
                                                                    {!activeKelas && row.kelas ? ` · ${row.kelas}` : ''}
                                                                </p>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    {mapelColumns.flatMap((col) => {
                                                        const cell = row.cells?.[String(col.id)] ?? {
                                                            nilai_akhir: null,
                                                            keterangan: '-',
                                                            status_key: 'empty',
                                                            leger_url: null,
                                                        };

                                                        const cellBg =
                                                            CELL_BG_STYLE[cell.status_key] ?? 'bg-white dark:bg-[#111827]';

                                                        return [
                                                            <td
                                                                key={`${row.santri_id}-${col.id}-val`}
                                                                className={`border-b border-r border-slate-100 px-2 py-2 text-center font-mono font-semibold group-last:border-b-0 dark:border-gray-800/70 ${cellBg} ${
                                                                    cell.status_key === 'perlu_remedial'
                                                                        ? 'text-rose-800 dark:text-rose-200'
                                                                        : 'text-slate-800 dark:text-gray-200'
                                                                }`}
                                                            >
                                                                {formatScore(cell.nilai_akhir)}
                                                            </td>,
                                                            <td
                                                                key={`${row.santri_id}-${col.id}-ket`}
                                                                className={`border-b border-r border-slate-100 px-1.5 py-1.5 text-center last:border-r-0 group-last:border-b-0 dark:border-gray-800/70 ${cellBg}`}
                                                            >
                                                                {cell.leger_url ? (
                                                                    <Link
                                                                        href={appUrl(cell.leger_url)}
                                                                        title="Klik untuk edit di Leger Nilai"
                                                                        className={`inline-block rounded-full border px-1.5 py-0.5 text-[10px] font-semibold whitespace-nowrap hover:opacity-80 ${
                                                                            CELL_BADGE_STYLE[cell.status_key] ??
                                                                            CELL_BADGE_STYLE.empty
                                                                        }`}
                                                                    >
                                                                        {cell.keterangan}
                                                                    </Link>
                                                                ) : (
                                                                    <span className="text-[11px] text-slate-400">
                                                                        {cell.keterangan}
                                                                    </span>
                                                                )}
                                                            </td>,
                                                        ];
                                                    })}
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>

                                {/* Kartu Mobile */}
                                <div className="divide-y divide-slate-100 md:hidden dark:divide-gray-800">
                                    {matrixRows.map((row) => (
                                        <div key={row.santri_id} className="space-y-2 p-3 text-xs">
                                            <div className="flex items-start justify-between gap-2">
                                                <div>
                                                    <p className="font-semibold text-slate-900 dark:text-white">
                                                        {row.no}. {row.nama_lengkap}
                                                    </p>
                                                    <p className="font-mono text-[11px] text-slate-500">
                                                        NIS {row.nis}
                                                        {!activeKelas && row.kelas ? ` · ${row.kelas}` : ''}
                                                    </p>
                                                </div>
                                                <span className="shrink-0 rounded-full bg-rose-50 px-2 py-0.5 font-mono text-[10px] font-bold text-rose-700 dark:bg-rose-950/40 dark:text-rose-300">
                                                    {row.remedial_count} rem
                                                </span>
                                            </div>
                                            <div className="grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                                                {mapelColumns.map((col) => {
                                                    const cell = row.cells?.[String(col.id)];
                                                    if (!cell || cell.status_key === 'empty') return null;

                                                    return (
                                                        <div
                                                            key={`${row.santri_id}-${col.id}-m`}
                                                            className={`flex items-center justify-between rounded-lg border border-slate-200 px-2.5 py-1.5 dark:border-gray-800 ${
                                                                CELL_BG_STYLE[cell.status_key] ?? ''
                                                            }`}
                                                        >
                                                            <span className="truncate font-medium text-slate-800 dark:text-gray-200">
                                                                {col.nama}
                                                            </span>
                                                            <div className="flex items-center gap-1.5 shrink-0">
                                                                <span className="font-mono font-bold text-slate-900 dark:text-white">
                                                                    {formatScore(cell.nilai_akhir)}
                                                                </span>
                                                                <span
                                                                    className={`rounded-full border px-1.5 py-0.5 text-[10px] font-semibold ${
                                                                        CELL_BADGE_STYLE[cell.status_key] ??
                                                                        CELL_BADGE_STYLE.empty
                                                                    }`}
                                                                >
                                                                    {cell.keterangan}
                                                                </span>
                                                            </div>
                                                        </div>
                                                    );
                                                })}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </>
                        )}
                    </section>
                </div>
            </ZenithShell>
        </>
    );
}
