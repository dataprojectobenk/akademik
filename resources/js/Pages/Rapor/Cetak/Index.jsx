// resources/js/Pages/Rapor/Cetak/Index.jsx
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import ModalDialog from '../../../Components/ModalDialog';
import RaporPeriodKelasBar from '../../../Components/RaporPeriodKelasBar';
import ZenithShell from '../../../Components/ZenithShell';
import { appUrl } from '../../../lib/url';

const RAPORT_STATUS_BADGE = {
    draft: 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-800/70 dark:bg-rose-950/40 dark:text-rose-300',
    final: 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
    published: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300',
};

const RAPORT_STATUS_LABEL = {
    draft: 'Draft',
    final: 'Final',
    published: 'Published',
};

export default function CetakRaportIndex({
    semesters = [],
    selectedSemester = null,
    periodeAktif = null,
    kelasOptions = [],
    activeKelas = null,
    readiness = null,
    statusSummary = null,
    raportRows = [],
    canManageKelas = false,
    canPublishOrReopen = false,
    isSuperAdmin = false,
}) {
    const { auth } = usePage().props;
    const user = auth?.user;
    const allowPublishOrReopen = canPublishOrReopen || isSuperAdmin;

    const [processing, setProcessing] = useState(false);
    const [statusFilter, setStatusFilter] = useState('all');
    const [searchQuery, setSearchQuery] = useState('');
    const [selectedIds, setSelectedIds] = useState([]);
    const [confirmBatchStatus, setConfirmBatchStatus] = useState(null);
    const [showMapelProgress, setShowMapelProgress] = useState(false);

    const summary = useMemo(() => {
        if (statusSummary) {
            return statusSummary;
        }
        return {
            total: raportRows.length,
            draft: raportRows.filter((r) => r.status === 'draft').length,
            final: raportRows.filter((r) => r.status === 'final').length,
            published: raportRows.filter((r) => r.status === 'published').length,
        };
    }, [statusSummary, raportRows]);

    useEffect(() => {
        setSelectedIds([]);
        setStatusFilter('all');
        setSearchQuery('');
    }, [activeKelas?.id, selectedSemester?.id]);

    const filteredRows = useMemo(() => {
        const keyword = searchQuery.trim().toLowerCase();
        return raportRows.filter((row) => {
            if (statusFilter !== 'all' && row.status !== statusFilter) {
                return false;
            }
            if (keyword !== '') {
                const matchNama = String(row.nama_lengkap ?? '').toLowerCase().includes(keyword);
                const matchNis = String(row.nis ?? '').toLowerCase().includes(keyword);
                return matchNama || matchNis;
            }
            return true;
        });
    }, [raportRows, statusFilter, searchQuery]);

    const visibleIds = useMemo(() => filteredRows.map((r) => r.raport_id), [filteredRows]);
    const allVisibleSelected = visibleIds.length > 0 && visibleIds.every((id) => selectedIds.includes(id));

    const toggleSelectRow = (raportId) => {
        setSelectedIds((prev) =>
            prev.includes(raportId) ? prev.filter((id) => id !== raportId) : [...prev, raportId],
        );
    };

    const toggleSelectAllVisible = () => {
        if (allVisibleSelected) {
            setSelectedIds((prev) => prev.filter((id) => !visibleIds.includes(id)));
        } else {
            setSelectedIds((prev) => Array.from(new Set([...prev, ...visibleIds])));
        }
    };

    const handleRecalculate = () => {
        if (!activeKelas || !selectedSemester) {
            return;
        }
        setProcessing(true);
        router.post(
            appUrl(`/rapor/cetak/${activeKelas.id}/recalculate`),
            { semester_id: selectedSemester.id },
            { preserveScroll: true, onFinish: () => setProcessing(false) },
        );
    };

    const handleBatchStatus = (status, onlyFinal = false) => {
        if (!activeKelas || !selectedSemester) {
            return;
        }
        setProcessing(true);
        router.patch(
            appUrl(`/rapor/cetak/${activeKelas.id}/status`),
            {
                semester_id: selectedSemester.id,
                status,
                only_final: onlyFinal,
            },
            {
                preserveScroll: true,
                onFinish: () => {
                    setProcessing(false);
                    setConfirmBatchStatus(null);
                    setSelectedIds([]);
                },
            },
        );
    };

    const handleSingleStatus = (raportId, status) => {
        setProcessing(true);
        router.patch(
            appUrl(`/rapor/cetak/santri/${raportId}/status`),
            { status },
            {
                preserveScroll: true,
                onFinish: () => setProcessing(false),
            },
        );
    };

    const handleSelectedStatus = (status) => {
        if (!activeKelas || !selectedSemester || selectedIds.length === 0) {
            return;
        }
        setProcessing(true);
        router.patch(
            appUrl(`/rapor/cetak/${activeKelas.id}/status-selected`),
            {
                semester_id: selectedSemester.id,
                status,
                raport_ids: selectedIds,
            },
            {
                preserveScroll: true,
                onFinish: () => {
                    setProcessing(false);
                    setSelectedIds([]);
                },
            },
        );
    };

    const batchModalMeta = useMemo(() => {
        if (confirmBatchStatus === 'final') {
            return {
                title: `Finalisasi Seluruh Raport ${activeKelas?.nama_kelas ?? ''}`,
                subtitle: 'Nilai dan peringkat akan dihitung ulang, lalu seluruh raport kelas ini ditandai Final.',
            };
        }
        if (confirmBatchStatus === 'published') {
            return {
                title: `Publikasikan Raport ${activeKelas?.nama_kelas ?? ''}`,
                subtitle: 'Raport berstatus Published dapat langsung dilihat oleh wali santri di Portal Wali.',
            };
        }
        if (confirmBatchStatus === 'draft') {
            return {
                title: `Buka Draft Seluruh Raport ${activeKelas?.nama_kelas ?? ''}`,
                subtitle: 'Seluruh raport kelas ini akan kembali ke Draft dan tertahan dari Portal Wali.',
            };
        }
        return null;
    }, [confirmBatchStatus, activeKelas?.nama_kelas]);

    return (
        <>
            <Head title="Cetak & Finalisasi E-Rapor" />

            <ZenithShell
                activeNav="cetak-raport"
                user={user}
                periodeLabel={
                    periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum Ada Periode'
                }
            >
                <div className="mx-auto max-w-7xl space-y-3 sm:space-y-4">
                    <div className="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h1 className="text-lg font-bold tracking-tight text-slate-900 sm:text-xl dark:text-white">
                                Finalisasi &amp; Cetak E-Rapor
                            </h1>
                            <p className="mt-0.5 text-xs text-slate-500 dark:text-gray-400">
                                Atur status publikasi per santri (tahan ke Draft bagi yang belum menunaikan infaq), hitung peringkat kelas, dan cetak E-Rapor A4.
                            </p>
                        </div>

                        {activeKelas && (
                            <div className="flex flex-wrap items-center gap-1.5 sm:gap-2">
                                {canManageKelas && (
                                    <>
                                        <button
                                            type="button"
                                            disabled={processing}
                                            onClick={handleRecalculate}
                                            className="h-8 rounded-lg border border-slate-300 bg-white px-2.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60 sm:h-9 sm:px-3 sm:text-xs dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200"
                                        >
                                            Hitung Peringkat
                                        </button>
                                        <button
                                            type="button"
                                            disabled={processing}
                                            onClick={() => setConfirmBatchStatus('final')}
                                            className="h-8 rounded-lg border border-amber-300 bg-amber-50 px-2.5 text-[11px] font-semibold text-amber-800 hover:bg-amber-100 disabled:opacity-60 sm:h-9 sm:px-3 sm:text-xs dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300"
                                        >
                                            Finalisasi Kelas
                                        </button>
                                        {allowPublishOrReopen && (
                                            <>
                                                <button
                                                    type="button"
                                                    disabled={processing}
                                                    onClick={() => setConfirmBatchStatus('published')}
                                                    className="h-8 rounded-lg bg-[#0B1713] px-2.5 text-[11px] font-semibold text-white hover:bg-[#162C24] disabled:opacity-60 sm:h-9 sm:px-3 sm:text-xs dark:bg-emerald-500 dark:text-slate-950"
                                                >
                                                    Publikasikan
                                                </button>
                                                <button
                                                    type="button"
                                                    disabled={processing}
                                                    onClick={() => setConfirmBatchStatus('draft')}
                                                    className="h-8 rounded-lg border border-slate-300 bg-white px-2.5 text-[11px] font-semibold text-slate-600 hover:bg-slate-50 disabled:opacity-60 sm:h-9 sm:px-3 sm:text-xs dark:border-gray-700 dark:bg-[#111827] dark:text-gray-300"
                                                >
                                                    Buka Draft Kelas
                                                </button>
                                            </>
                                        )}
                                    </>
                                )}
                                <Link
                                    href={appUrl(`/rapor/remedial?semester_id=${selectedSemester?.id ?? ''}&kelas_id=${activeKelas.id}`)}
                                    className="inline-flex h-8 items-center rounded-lg border border-rose-300 bg-rose-50 px-2.5 text-[11px] font-semibold text-rose-800 hover:bg-rose-100 sm:h-9 sm:px-3 sm:text-xs dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300"
                                >
                                    Daftar Remedial
                                </Link>
                                <Link
                                    href={appUrl(`/rapor/cetak/sampul/kelas/${activeKelas.id}`)}
                                    className="inline-flex h-8 items-center rounded-lg border border-purple-600 bg-purple-50 px-2.5 text-[11px] font-semibold text-purple-800 hover:bg-purple-100 sm:h-9 sm:px-3.5 sm:text-xs dark:border-purple-700 dark:bg-purple-950/40 dark:text-purple-300"
                                >
                                    Cetak Sampul
                                </Link>
                                <Link
                                    href={appUrl(`/rapor/cetak/kelas/${activeKelas.id}?semester_id=${selectedSemester?.id ?? ''}`)}
                                    className="inline-flex h-8 items-center rounded-lg border border-emerald-600 bg-emerald-50 px-2.5 text-[11px] font-semibold text-emerald-800 hover:bg-emerald-100 sm:h-9 sm:px-3.5 sm:text-xs dark:border-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300"
                                >
                                    Cetak Semua Raport
                                </Link>
                            </div>
                        )}
                    </div>

                    <RaporPeriodKelasBar
                        basePath="/rapor/cetak"
                        semesters={semesters}
                        selectedSemester={selectedSemester}
                        kelasOptions={kelasOptions}
                        activeKelasId={activeKelas?.id}
                        extraContent={
                            readiness && (
                                <div className="flex flex-col justify-center rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 dark:border-gray-800 dark:bg-[#0B0F17]">
                                    <div className="flex items-center justify-between text-[11px] font-semibold text-slate-600 dark:text-gray-300">
                                        <span>Kesiapan Cetak Kelas</span>
                                        <span className="font-mono text-emerald-700 dark:text-emerald-400">
                                            {readiness.readiness_percent}%
                                        </span>
                                    </div>
                                    <div className="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-gray-800">
                                        <div
                                            className="h-full rounded-full bg-emerald-600 dark:bg-emerald-400"
                                            style={{ width: `${readiness.readiness_percent}%` }}
                                        />
                                    </div>
                                    <p className="mt-1 text-[10px] text-slate-500 dark:text-gray-400">
                                        Sikap lengkap: {readiness.non_akademik.sikap_complete}/{readiness.total_santri} · Catatan: {readiness.non_akademik.catatan_filled}/{readiness.total_santri}
                                    </p>
                                </div>
                            )
                        }
                    />

                    {/* KPI Status Strip */}
                    {activeKelas && (
                        <div className="grid grid-cols-4 gap-1.5 sm:gap-3">
                            <button
                                type="button"
                                onClick={() => setStatusFilter('all')}
                                className={`rounded-lg border px-2.5 py-2 text-left transition-colors sm:p-3 ${
                                    statusFilter === 'all'
                                        ? 'border-slate-900 bg-slate-50 dark:border-emerald-500 dark:bg-[#0B0F17]'
                                        : 'border-slate-200 bg-white hover:bg-slate-50 dark:border-[#1F2937] dark:bg-[#111827]'
                                }`}
                            >
                                <div className="truncate text-[10px] font-medium text-slate-500 sm:text-[11px] dark:text-gray-400">
                                    Total Santri
                                </div>
                                <div className="mt-0.5 font-mono text-base font-bold text-slate-900 sm:mt-1 sm:text-xl dark:text-white">
                                    {summary.total}
                                </div>
                            </button>

                            <button
                                type="button"
                                onClick={() => setStatusFilter('draft')}
                                className={`rounded-lg border px-2.5 py-2 text-left transition-colors sm:p-3 ${
                                    statusFilter === 'draft'
                                        ? 'border-rose-500 bg-rose-50/70 dark:border-rose-500 dark:bg-rose-950/30'
                                        : 'border-slate-200 bg-white hover:bg-slate-50 dark:border-[#1F2937] dark:bg-[#111827]'
                                }`}
                            >
                                <div className="truncate text-[10px] font-medium text-rose-600 sm:text-[11px] dark:text-rose-400">
                                    Draft (Ditahan)
                                </div>
                                <div className="mt-0.5 font-mono text-base font-bold text-rose-600 sm:mt-1 sm:text-xl dark:text-rose-400">
                                    {summary.draft}
                                </div>
                            </button>

                            <button
                                type="button"
                                onClick={() => setStatusFilter('final')}
                                className={`rounded-lg border px-2.5 py-2 text-left transition-colors sm:p-3 ${
                                    statusFilter === 'final'
                                        ? 'border-amber-500 bg-amber-50/70 dark:border-amber-500 dark:bg-amber-950/30'
                                        : 'border-slate-200 bg-white hover:bg-slate-50 dark:border-[#1F2937] dark:bg-[#111827]'
                                }`}
                            >
                                <div className="truncate text-[10px] font-medium text-amber-600 sm:text-[11px] dark:text-amber-400">
                                    Final
                                </div>
                                <div className="mt-0.5 font-mono text-base font-bold text-amber-600 sm:mt-1 sm:text-xl dark:text-amber-400">
                                    {summary.final}
                                </div>
                            </button>

                            <button
                                type="button"
                                onClick={() => setStatusFilter('published')}
                                className={`rounded-lg border px-2.5 py-2 text-left transition-colors sm:p-3 ${
                                    statusFilter === 'published'
                                        ? 'border-emerald-600 bg-emerald-50/70 dark:border-emerald-500 dark:bg-emerald-950/30'
                                        : 'border-slate-200 bg-white hover:bg-slate-50 dark:border-[#1F2937] dark:bg-[#111827]'
                                }`}
                            >
                                <div className="truncate text-[10px] font-medium text-emerald-700 sm:text-[11px] dark:text-emerald-400">
                                    Published
                                </div>
                                <div className="mt-0.5 font-mono text-base font-bold text-emerald-600 sm:mt-1 sm:text-xl dark:text-emerald-400">
                                    {summary.published}
                                </div>
                            </button>
                        </div>
                    )}

                    {/* Monitoring Progress per Mapel (Collapsible) */}
                    {readiness?.mapel_metrics?.length > 0 && (
                        <section className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                            <button
                                type="button"
                                onClick={() => setShowMapelProgress((prev) => !prev)}
                                className="flex w-full items-center justify-between px-4 py-2.5 text-left hover:bg-slate-50/70 dark:hover:bg-gray-800/30"
                            >
                                <div className="flex items-center gap-2">
                                    <h2 className="text-xs font-bold text-slate-800 dark:text-white">
                                        Progress Input Mata Pelajaran ({activeKelas?.nama_kelas})
                                    </h2>
                                    <span className="rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[10px] font-semibold text-slate-600 dark:bg-gray-800 dark:text-gray-300">
                                        {readiness.mapel_metrics.length} mapel
                                    </span>
                                </div>
                                <span className="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">
                                    {showMapelProgress ? 'Sembunyikan' : 'Tampilkan'}
                                </span>
                            </button>
                            {showMapelProgress && (
                                <div className="overflow-x-auto border-t border-slate-200 dark:border-gray-800">
                                    <table className="w-full border-collapse text-left text-xs">
                                        <thead className="bg-slate-50 dark:bg-[#0B0F17]">
                                            <tr className="border-b border-slate-200 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:border-gray-800 dark:text-gray-400">
                                                <th className="px-3.5 py-2">Mapel</th>
                                                <th className="px-3 py-2">Pengampu</th>
                                                <th className="px-3 py-2 text-center">PTS</th>
                                                <th className="px-3 py-2 text-center">UH</th>
                                                <th className="px-3 py-2 text-center">PAS</th>
                                                <th className="px-3 py-2 text-center">Perlu Rem</th>
                                                <th className="px-3 py-2 text-center">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                            {readiness.mapel_metrics.map((m) => (
                                                <tr key={m.id}>
                                                    <td className="px-3.5 py-2 font-medium text-slate-900 dark:text-white">{m.nama}</td>
                                                    <td className="px-3 py-2 text-slate-500 dark:text-gray-400">{m.pengampu}</td>
                                                    <td className="px-3 py-2 text-center font-mono">{m.pts_filled}/{m.total_santri}</td>
                                                    <td className="px-3 py-2 text-center font-mono">{m.uh_filled}/{m.total_santri}</td>
                                                    <td className="px-3 py-2 text-center font-mono">{m.pas_filled}/{m.total_santri}</td>
                                                    <td className="px-3 py-2 text-center font-mono">
                                                        <span className={m.remedial_pending > 0 ? 'font-bold text-rose-600 dark:text-rose-400' : 'text-slate-400'}>
                                                            {m.remedial_pending}
                                                        </span>
                                                    </td>
                                                    <td className="px-3 py-2 text-center text-[11px] font-semibold uppercase text-slate-600 dark:text-gray-300">
                                                        {m.status_input.replace('_', ' ')}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </section>
                    )}

                    {/* Filter, Pencarian, & Multi-Select Bar */}
                    {activeKelas && raportRows.length > 0 && (
                        <div className="space-y-2">
                            <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <div className="flex flex-wrap items-center gap-1.5">
                                    {[
                                        { key: 'all', label: `Semua (${summary.total})` },
                                        { key: 'draft', label: `Draft / Ditahan (${summary.draft})` },
                                        { key: 'final', label: `Final (${summary.final})` },
                                        { key: 'published', label: `Published (${summary.published})` },
                                    ].map((tab) => (
                                        <button
                                            key={tab.key}
                                            type="button"
                                            onClick={() => setStatusFilter(tab.key)}
                                            className={`rounded-lg px-2.5 py-1.5 text-[11px] font-semibold transition-colors ${
                                                statusFilter === tab.key
                                                    ? 'bg-[#0B1713] text-white dark:bg-emerald-500 dark:text-slate-950'
                                                    : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-300'
                                            }`}
                                        >
                                            {tab.label}
                                        </button>
                                    ))}
                                </div>

                                <div className="w-full sm:w-64">
                                    <input
                                        type="search"
                                        value={searchQuery}
                                        onChange={(e) => setSearchQuery(e.target.value)}
                                        placeholder="Cari nama atau NIS santri..."
                                        className="h-8 w-full rounded-lg border border-slate-200 bg-white px-3 text-xs text-slate-800 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none dark:border-gray-700 dark:bg-[#111827] dark:text-white"
                                    />
                                </div>
                            </div>

                            {canManageKelas && selectedIds.length > 0 && (
                                <div className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-emerald-200 bg-emerald-50/80 px-3.5 py-2 dark:border-emerald-800/60 dark:bg-emerald-950/30">
                                    <span className="text-xs font-semibold text-emerald-900 dark:text-emerald-200">
                                        {selectedIds.length} santri dipilih
                                    </span>
                                    <div className="flex flex-wrap items-center gap-1.5">
                                        <button
                                            type="button"
                                            disabled={processing}
                                            onClick={() => handleSelectedStatus('final')}
                                            className="rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-800 hover:bg-amber-100 disabled:opacity-60"
                                        >
                                            Finalisasi Terpilih
                                        </button>
                                        {allowPublishOrReopen && (
                                            <>
                                                <button
                                                    type="button"
                                                    disabled={processing}
                                                    onClick={() => handleSelectedStatus('published')}
                                                    className="rounded-lg bg-[#0B1713] px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-[#162C24] disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950"
                                                >
                                                    Publikasikan Terpilih
                                                </button>
                                                <button
                                                    type="button"
                                                    disabled={processing}
                                                    onClick={() => handleSelectedStatus('draft')}
                                                    className="rounded-lg border border-rose-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-rose-700 hover:bg-rose-50 disabled:opacity-60 dark:border-rose-800 dark:bg-[#111827] dark:text-rose-300"
                                                >
                                                    Buka Draft Terpilih
                                                </button>
                                            </>
                                        )}
                                        <button
                                            type="button"
                                            onClick={() => setSelectedIds([])}
                                            className="rounded-lg px-2 py-1 text-[11px] font-medium text-slate-600 hover:text-slate-900 dark:text-gray-300"
                                        >
                                            Batal
                                        </button>
                                    </div>
                                </div>
                            )}
                        </div>
                    )}

                    {/* Daftar Peringkat & Kontrol Status Per Santri */}
                    {raportRows.length === 0 ? (
                        <div className="rounded-xl border border-slate-200 bg-white px-4 py-8 text-center text-xs text-slate-400 dark:border-[#1F2937] dark:bg-[#111827]">
                            Belum ada data santri aktif pada kelas ini.
                        </div>
                    ) : filteredRows.length === 0 ? (
                        <div className="rounded-xl border border-slate-200 bg-white px-4 py-8 text-center text-xs text-slate-400 dark:border-[#1F2937] dark:bg-[#111827]">
                            Tidak ada santri yang sesuai dengan filter atau kata kunci pencarian.
                        </div>
                    ) : (
                        <>
                            {/* Mobile Cards (< md) */}
                            <div className="space-y-2 md:hidden">
                                {canManageKelas && (
                                    <label className="flex items-center gap-2 px-1 text-xs font-medium text-slate-600 dark:text-gray-300">
                                        <input
                                            type="checkbox"
                                            checked={allVisibleSelected}
                                            onChange={toggleSelectAllVisible}
                                            className="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                        />
                                        <span>Pilih semua santri ditampilkan ({filteredRows.length})</span>
                                    </label>
                                )}

                                {filteredRows.map((r) => {
                                    const isChecked = selectedIds.includes(r.raport_id);
                                    return (
                                        <div
                                            key={r.raport_id}
                                            className={`rounded-xl border bg-white p-3 dark:bg-[#111827] ${
                                                isChecked
                                                    ? 'border-emerald-400 ring-1 ring-emerald-200 dark:border-emerald-700 dark:ring-emerald-900/50'
                                                    : 'border-slate-200 dark:border-[#1F2937]'
                                            }`}
                                        >
                                            <div className="flex items-start justify-between gap-2">
                                                <div className="flex min-w-0 items-start gap-2.5">
                                                    {canManageKelas && (
                                                        <input
                                                            type="checkbox"
                                                            checked={isChecked}
                                                            onChange={() => toggleSelectRow(r.raport_id)}
                                                            aria-label={`Pilih ${r.nama_lengkap}`}
                                                            className="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                                        />
                                                    )}
                                                    <div className="min-w-0">
                                                        <div className="truncate text-xs font-semibold text-slate-900 dark:text-white">
                                                            {r.no}. {r.nama_lengkap}
                                                        </div>
                                                        <div className="font-mono text-[10px] text-slate-400">
                                                            NIS {r.nis} · Mapel {r.filled_mapel_count}/{r.mapel_count}
                                                        </div>
                                                    </div>
                                                </div>
                                                <span className={`inline-flex shrink-0 rounded-full border px-2 py-0.5 text-[10px] font-semibold uppercase ${RAPORT_STATUS_BADGE[r.status] ?? RAPORT_STATUS_BADGE.draft}`}>
                                                    {RAPORT_STATUS_LABEL[r.status] ?? r.status}
                                                </span>
                                            </div>

                                            <div className="mt-2 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600 dark:text-gray-300">
                                                <span>
                                                    Rata-rata:{' '}
                                                    <strong className="font-mono text-slate-900 dark:text-white">
                                                        {r.rata_rata_nilai !== null ? r.rata_rata_nilai.toFixed(2) : '-'}
                                                    </strong>
                                                </span>
                                                <span>
                                                    Peringkat:{' '}
                                                    <strong className="font-mono text-emerald-700 dark:text-emerald-400">
                                                        {r.peringkat ?? '-'}
                                                    </strong>
                                                </span>
                                            </div>

                                            <div className="mt-2.5 flex flex-wrap items-center justify-between gap-1.5 border-t border-slate-100 pt-2 dark:border-gray-800">
                                                <div className="flex flex-wrap items-center gap-1.5">
                                                    {canManageKelas && r.status === 'draft' && (
                                                        <button
                                                            type="button"
                                                            disabled={processing}
                                                            onClick={() => handleSingleStatus(r.raport_id, 'final')}
                                                            className="rounded border border-amber-300 bg-amber-50 px-2 py-1 text-[11px] font-semibold text-amber-800 hover:bg-amber-100 disabled:opacity-60"
                                                        >
                                                            Final
                                                        </button>
                                                    )}
                                                    {canManageKelas && allowPublishOrReopen && r.status !== 'published' && (
                                                        <button
                                                            type="button"
                                                            disabled={processing}
                                                            onClick={() => handleSingleStatus(r.raport_id, 'published')}
                                                            className="rounded bg-[#0B1713] px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-[#162C24] disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950"
                                                        >
                                                            Publish
                                                        </button>
                                                    )}
                                                    {canManageKelas && allowPublishOrReopen && r.status !== 'draft' && (
                                                        <button
                                                            type="button"
                                                            disabled={processing}
                                                            onClick={() => handleSingleStatus(r.raport_id, 'draft')}
                                                            className="rounded border border-rose-300 bg-rose-50 px-2 py-1 text-[11px] font-semibold text-rose-700 hover:bg-rose-100 disabled:opacity-60 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300"
                                                        >
                                                            Buka Draft
                                                        </button>
                                                    )}
                                                </div>

                                                <div className="flex items-center gap-1.5">
                                                    <Link
                                                        href={appUrl(`/rapor/cetak/sampul/santri/${r.santri_id}`)}
                                                        className="rounded border border-purple-200 bg-purple-50 px-2 py-1 text-[11px] font-semibold text-purple-800"
                                                    >
                                                        Sampul
                                                    </Link>
                                                    <Link
                                                        href={appUrl(`/rapor/cetak/santri/${r.raport_id}`)}
                                                        className="rounded border border-emerald-200 bg-emerald-50 px-2 py-1 text-[11px] font-semibold text-emerald-800"
                                                    >
                                                        Raport
                                                    </Link>
                                                    <Link
                                                        href={appUrl(`/rapor/cetak/biodata/${r.santri_id}`)}
                                                        className="rounded border border-slate-200 px-2 py-1 text-[11px] font-medium text-slate-700 dark:border-gray-700 dark:text-gray-300"
                                                    >
                                                        Biodata
                                                    </Link>
                                                </div>
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>

                            {/* Desktop Table (>= md) */}
                            <section className="hidden overflow-hidden rounded-xl border border-slate-200 bg-white md:block dark:border-[#1F2937] dark:bg-[#111827]">
                                <div className="flex items-center justify-between border-b border-slate-200 px-4 py-2.5 dark:border-gray-800">
                                    <h2 className="text-xs font-bold text-slate-800 dark:text-white">
                                        Rekap Peringkat, Status Portal Wali &amp; Cetak Per Santri
                                    </h2>
                                    <span className="text-[11px] text-slate-500 dark:text-gray-400">
                                        Santri berstatus <strong className="text-rose-600 dark:text-rose-400">Draft</strong> tidak dapat melihat raport di Portal Wali.
                                    </span>
                                </div>
                                <div className="overflow-x-auto">
                                    <table className="w-full border-collapse text-left text-xs">
                                        <thead className="bg-slate-50 dark:bg-[#0B0F17]">
                                            <tr className="border-b border-slate-200 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:border-gray-800 dark:text-gray-400">
                                                {canManageKelas && (
                                                    <th className="w-10 px-3 py-2.5 text-center">
                                                        <input
                                                            type="checkbox"
                                                            checked={allVisibleSelected}
                                                            onChange={toggleSelectAllVisible}
                                                            aria-label="Pilih semua santri"
                                                            className="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                                        />
                                                    </th>
                                                )}
                                                <th className="w-10 px-2.5 py-2.5 text-center">No</th>
                                                <th className="px-3.5 py-2.5">Santri</th>
                                                <th className="px-3 py-2.5 text-center">Mapel Terisi</th>
                                                <th className="px-3 py-2.5 text-center">Jumlah</th>
                                                <th className="px-3 py-2.5 text-center">Rata-rata</th>
                                                <th className="px-3 py-2.5 text-center">Rank</th>
                                                <th className="px-3 py-2.5 text-center">Status</th>
                                                <th className="px-3.5 py-2.5 text-right">Status &amp; Cetak</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                            {filteredRows.map((r) => {
                                                const isChecked = selectedIds.includes(r.raport_id);
                                                return (
                                                    <tr
                                                        key={r.raport_id}
                                                        className={`hover:bg-slate-50/70 dark:hover:bg-gray-800/40 ${
                                                            isChecked ? 'bg-emerald-50/40 dark:bg-emerald-950/20' : ''
                                                        }`}
                                                    >
                                                        {canManageKelas && (
                                                            <td className="px-3 py-2 text-center">
                                                                <input
                                                                    type="checkbox"
                                                                    checked={isChecked}
                                                                    onChange={() => toggleSelectRow(r.raport_id)}
                                                                    aria-label={`Pilih ${r.nama_lengkap}`}
                                                                    className="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                                                />
                                                            </td>
                                                        )}
                                                        <td className="px-2.5 py-2 text-center font-mono text-slate-400">{r.no}</td>
                                                        <td className="px-3.5 py-2">
                                                            <div className="font-semibold text-slate-900 dark:text-white">{r.nama_lengkap}</div>
                                                            <div className="font-mono text-[10px] text-slate-400">{r.nis}</div>
                                                        </td>
                                                        <td className="px-3 py-2 text-center font-mono">
                                                            {r.filled_mapel_count}/{r.mapel_count} ({r.tuntas_count})
                                                        </td>
                                                        <td className="px-3 py-2 text-center font-mono font-semibold">
                                                            {r.jumlah_nilai !== null ? r.jumlah_nilai.toFixed(2) : '-'}
                                                        </td>
                                                        <td className="px-3 py-2 text-center font-mono">
                                                            {r.rata_rata_nilai !== null ? r.rata_rata_nilai.toFixed(2) : '-'}
                                                        </td>
                                                        <td className="px-3 py-2 text-center font-mono font-bold text-emerald-700 dark:text-emerald-400">
                                                            {r.peringkat ?? '-'}
                                                        </td>
                                                        <td className="px-3 py-2 text-center">
                                                            <span className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold uppercase ${RAPORT_STATUS_BADGE[r.status] ?? RAPORT_STATUS_BADGE.draft}`}>
                                                                {RAPORT_STATUS_LABEL[r.status] ?? r.status}
                                                            </span>
                                                        </td>
                                                        <td className="px-3.5 py-2 text-right whitespace-nowrap">
                                                            <div className="inline-flex items-center gap-1.5">
                                                                {canManageKelas && r.status === 'draft' && (
                                                                    <button
                                                                        type="button"
                                                                        disabled={processing}
                                                                        onClick={() => handleSingleStatus(r.raport_id, 'final')}
                                                                        className="rounded border border-amber-300 bg-amber-50 px-2 py-1 text-[11px] font-semibold text-amber-800 hover:bg-amber-100 disabled:opacity-60 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300"
                                                                    >
                                                                        Final
                                                                    </button>
                                                                )}
                                                                {canManageKelas && allowPublishOrReopen && r.status !== 'published' && (
                                                                    <button
                                                                        type="button"
                                                                        disabled={processing}
                                                                        onClick={() => handleSingleStatus(r.raport_id, 'published')}
                                                                        className="rounded bg-[#0B1713] px-2 py-1 text-[11px] font-semibold text-white hover:bg-[#162C24] disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950"
                                                                    >
                                                                        Publish
                                                                    </button>
                                                                )}
                                                                {canManageKelas && allowPublishOrReopen && r.status !== 'draft' && (
                                                                    <button
                                                                        type="button"
                                                                        disabled={processing}
                                                                        onClick={() => handleSingleStatus(r.raport_id, 'draft')}
                                                                        title="Kembalikan ke Draft untuk menahan akses raport santri ini di Portal Wali"
                                                                        className="rounded border border-rose-300 bg-rose-50 px-2 py-1 text-[11px] font-semibold text-rose-700 hover:bg-rose-100 disabled:opacity-60 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300"
                                                                    >
                                                                        Buka Draft
                                                                    </button>
                                                                )}

                                                                {canManageKelas && (
                                                                    <span className="mx-0.5 h-4 w-px bg-slate-200 dark:bg-gray-700" aria-hidden="true" />
                                                                )}

                                                                <Link
                                                                    href={appUrl(`/rapor/cetak/sampul/santri/${r.santri_id}`)}
                                                                    className="rounded border border-purple-200 bg-purple-50 px-2 py-1 text-[11px] font-semibold text-purple-800 hover:bg-purple-100 dark:border-purple-900/60 dark:bg-purple-950/40 dark:text-purple-300"
                                                                >
                                                                    Sampul
                                                                </Link>
                                                                <Link
                                                                    href={appUrl(`/rapor/cetak/santri/${r.raport_id}`)}
                                                                    className="rounded border border-emerald-200 bg-emerald-50 px-2 py-1 text-[11px] font-semibold text-emerald-800 hover:bg-emerald-100 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-300"
                                                                >
                                                                    Raport
                                                                </Link>
                                                                <Link
                                                                    href={appUrl(`/rapor/cetak/biodata/${r.santri_id}`)}
                                                                    className="rounded border border-slate-200 px-2 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-300"
                                                                >
                                                                    Biodata
                                                                </Link>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                );
                                            })}
                                        </tbody>
                                    </table>
                                </div>
                            </section>
                        </>
                    )}
                </div>
            </ZenithShell>

            {/* Modal Konfirmasi Aksi Batch Kelas */}
            <ModalDialog
                open={confirmBatchStatus !== null}
                onClose={() => !processing && setConfirmBatchStatus(null)}
                title={batchModalMeta?.title ?? 'Konfirmasi Perubahan Status'}
                subtitle={batchModalMeta?.subtitle ?? null}
                titleId="modal-batch-raport-status"
                maxWidthClass="max-w-lg"
            >
                {confirmBatchStatus === 'published' && (
                    <div className="space-y-4 text-xs text-slate-600 dark:text-gray-300">
                        {summary.draft > 0 ? (
                            <div className="rounded-lg border border-amber-200 bg-amber-50 p-3 text-amber-900 dark:border-amber-800/70 dark:bg-amber-950/30 dark:text-amber-200">
                                Terdapat <strong>{summary.draft} santri</strong> berstatus <strong>Draft</strong> dan{' '}
                                <strong>{summary.final} santri</strong> berstatus <strong>Final</strong> pada kelas ini.
                                Pilih <em>Publikasikan Yang Final Saja</em> agar santri yang sedang ditahan di Draft (mis. belum menunaikan infaq) tetap tidak dapat melihat raportnya.
                            </div>
                        ) : (
                            <p>
                                Seluruh <strong>{summary.total} santri</strong> pada kelas ini akan dipublikasikan dan dapat langsung melihat raport di Portal Wali.
                            </p>
                        )}

                        <div className="flex flex-wrap justify-end gap-2 pt-2">
                            <button
                                type="button"
                                disabled={processing}
                                onClick={() => setConfirmBatchStatus(null)}
                                className="rounded-lg border border-slate-300 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-200"
                            >
                                Batal
                            </button>
                            {summary.draft > 0 && summary.final > 0 && (
                                <button
                                    type="button"
                                    disabled={processing}
                                    onClick={() => handleBatchStatus('published', true)}
                                    className="rounded-lg bg-[#0B1713] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#162C24] disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950"
                                >
                                    Publikasikan Yang Final Saja ({summary.final})
                                </button>
                            )}
                            <button
                                type="button"
                                disabled={processing}
                                onClick={() => handleBatchStatus('published', false)}
                                className={
                                    summary.draft > 0 && summary.final > 0
                                        ? 'rounded-lg border border-emerald-600 bg-emerald-50 px-3.5 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 disabled:opacity-60 dark:border-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300'
                                        : 'rounded-lg bg-[#0B1713] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#162C24] disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950'
                                }
                            >
                                Publikasikan Semua ({summary.total})
                            </button>
                        </div>
                    </div>
                )}

                {confirmBatchStatus === 'final' && (
                    <div className="space-y-4 text-xs text-slate-600 dark:text-gray-300">
                        <p>
                            Lanjutkan finalisasi seluruh <strong>{summary.total} santri</strong> pada kelas{' '}
                            <strong>{activeKelas?.nama_kelas}</strong>?
                        </p>
                        <div className="flex justify-end gap-2 pt-2">
                            <button
                                type="button"
                                disabled={processing}
                                onClick={() => setConfirmBatchStatus(null)}
                                className="rounded-lg border border-slate-300 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-200"
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                disabled={processing}
                                onClick={() => handleBatchStatus('final', false)}
                                className="rounded-lg bg-amber-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-amber-700 disabled:opacity-60"
                            >
                                Ya, Finalisasi Kelas
                            </button>
                        </div>
                    </div>
                )}

                {confirmBatchStatus === 'draft' && (
                    <div className="space-y-4 text-xs text-slate-600 dark:text-gray-300">
                        <p>
                            Seluruh <strong>{summary.total} santri</strong> pada kelas{' '}
                            <strong>{activeKelas?.nama_kelas}</strong> akan dikembalikan ke status <strong>Draft</strong> dan tidak dapat melihat E-Rapor di Portal Wali sampai dipublikasikan kembali.
                        </p>
                        <div className="flex justify-end gap-2 pt-2">
                            <button
                                type="button"
                                disabled={processing}
                                onClick={() => setConfirmBatchStatus(null)}
                                className="rounded-lg border border-slate-300 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-200"
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                disabled={processing}
                                onClick={() => handleBatchStatus('draft', false)}
                                className="rounded-lg bg-rose-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-rose-700 disabled:opacity-60"
                            >
                                Ya, Buka Draft Semua
                            </button>
                        </div>
                    </div>
                )}
            </ModalDialog>
        </>
    );
}
