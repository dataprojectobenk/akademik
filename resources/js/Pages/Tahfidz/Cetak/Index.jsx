// resources/js/Pages/Tahfidz/Cetak/Index.jsx
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import ModalDialog from '../../../Components/ModalDialog';
import ZenithShell from '../../../Components/ZenithShell';
import { appUrl } from '../../../lib/url';

const STATUS_BADGE = {
    draft: 'border-slate-200 bg-slate-100 text-slate-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300',
    final: 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
    published: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300',
};

const SERTIFIKAT_BADGE = {
    draft: 'border-slate-200 bg-slate-100 text-slate-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300',
    terbit: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300',
    remedial: 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
};

export default function TahfidzCetakIndex({
    semesters = [],
    selectedSemester = null,
    halaqahOptions = [],
    activeHalaqah = null,
    readiness = null,
    raportRows = [],
    sertifikatRows = [],
    canManageHalaqah = false,
    canPublishOrReopen = false,
    periodeAktif = null,
}) {
    const { auth } = usePage().props;
    const user = auth?.user;
    const [processing, setProcessing] = useState(false);
    const [confirmBatchStatus, setConfirmBatchStatus] = useState(null);

    const navigateFilters = (overrides = {}) => {
        const params = {
            semester_id: overrides.semester_id ?? selectedSemester?.id ?? '',
            halaqah_id: overrides.halaqah_id ?? activeHalaqah?.id ?? '',
        };
        const clean = {};
        Object.entries(params).forEach(([k, v]) => {
            if (v !== '' && v !== null && v !== undefined) {
                clean[k] = v;
            }
        });
        router.get(appUrl('/tahfidz/cetak'), clean, {
            preserveState: true,
            replace: true,
        });
    };

    const handleRecalculate = () => {
        if (!activeHalaqah || !selectedSemester) return;
        setProcessing(true);
        router.post(
            appUrl(`/tahfidz/cetak/${activeHalaqah.id}/recalculate`),
            { semester_id: selectedSemester.id },
            { preserveScroll: true, onFinish: () => setProcessing(false) },
        );
    };

    const handleBatchStatus = (status) => {
        if (!activeHalaqah || !selectedSemester) return;
        setProcessing(true);
        router.patch(
            appUrl(`/tahfidz/cetak/${activeHalaqah.id}/status`),
            { semester_id: selectedSemester.id, status },
            {
                preserveScroll: true,
                onFinish: () => {
                    setProcessing(false);
                    setConfirmBatchStatus(null);
                },
            },
        );
    };

    const handleSingleStatus = (raportId, status) => {
        setProcessing(true);
        router.patch(
            appUrl(`/tahfidz/cetak/santri/${raportId}/status`),
            { status },
            { preserveScroll: true, onFinish: () => setProcessing(false) },
        );
    };

    return (
        <>
            <Head title="Cetak & Finalisasi Raport Tahfidz" />

            <ZenithShell
                activeNav="tahfidz-cetak"
                user={user}
                periodeLabel={periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum diatur'}
            >
                <div className="mx-auto max-w-7xl space-y-2.5 sm:space-y-4">
                    {/* Header */}
                    <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div className="min-w-0">
                            <h1 className="text-base font-bold tracking-tight text-slate-900 sm:text-xl dark:text-white">
                                Finalisasi &amp; Cetak Raport Tahfidz
                            </h1>
                            <p className="mt-0.5 hidden text-xs text-slate-500 sm:block dark:text-gray-400">
                                Hitung ulang rekap hafalan, finalisasi/publikasi status raport ke Portal Wali, serta cetak E-Rapor A4 &amp; Sertifikat Juz.
                            </p>
                        </div>

                        {activeHalaqah && (
                            <div className="flex flex-wrap items-center gap-1.5 sm:gap-2">
                                {canManageHalaqah && (
                                    <>
                                        <button
                                            type="button"
                                            disabled={processing}
                                            onClick={handleRecalculate}
                                            className="h-8 rounded-lg border border-slate-300 bg-white px-2.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60 sm:h-9 sm:px-3 sm:text-xs dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200"
                                        >
                                            Hitung Ulang
                                        </button>
                                        <button
                                            type="button"
                                            disabled={processing}
                                            onClick={() => setConfirmBatchStatus('final')}
                                            className="h-8 rounded-lg border border-amber-300 bg-amber-50 px-2.5 text-[11px] font-semibold text-amber-800 hover:bg-amber-100 disabled:opacity-60 sm:h-9 sm:px-3 sm:text-xs dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300"
                                        >
                                            Finalisasi
                                        </button>
                                        {canPublishOrReopen && (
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
                                                    Buka Draft
                                                </button>
                                            </>
                                        )}
                                    </>
                                )}
                                {raportRows.length > 0 && (
                                    <Link
                                        href={appUrl(`/tahfidz/cetak/halaqah/${activeHalaqah.id}?semester_id=${selectedSemester?.id ?? ''}`)}
                                        className="inline-flex h-8 items-center rounded-lg border border-emerald-600 bg-emerald-50 px-3 text-[11px] font-semibold text-emerald-800 hover:bg-emerald-100 sm:h-9 sm:px-3.5 sm:text-xs dark:border-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300"
                                    >
                                        Cetak Semua Raport
                                    </Link>
                                )}
                            </div>
                        )}
                    </div>

                    {/* Period & Halaqah Selector */}
                    <div className="rounded-lg border border-slate-200 bg-white p-2.5 sm:p-3 dark:border-[#1F2937] dark:bg-[#111827]">
                        <div className="grid grid-cols-2 gap-2 sm:grid-cols-3 sm:gap-2.5">
                            <div>
                                <label className="block text-[10px] font-medium text-slate-500 sm:text-[11px] dark:text-gray-400">
                                    Periode Semester
                                </label>
                                <select
                                    value={selectedSemester?.id ? String(selectedSemester.id) : ''}
                                    onChange={(e) => navigateFilters({ semester_id: e.target.value, halaqah_id: '' })}
                                    className="mt-0.5 h-8 w-full min-w-0 rounded-lg border border-slate-200 bg-white px-2 text-[11px] font-medium text-slate-800 sm:mt-1 sm:h-9 sm:px-2.5 sm:text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    {semesters.map((s) => (
                                        <option key={s.id} value={String(s.id)}>
                                            {s.nama} · {s.tahun_ajaran} {s.is_active ? '(Aktif)' : ''}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label className="block text-[10px] font-medium text-slate-500 sm:text-[11px] dark:text-gray-400">
                                    Kelompok Halaqah
                                </label>
                                <select
                                    value={activeHalaqah?.id ? String(activeHalaqah.id) : ''}
                                    onChange={(e) => navigateFilters({ halaqah_id: e.target.value })}
                                    className="mt-0.5 h-8 w-full min-w-0 rounded-lg border border-slate-200 bg-white px-2 text-[11px] font-medium text-slate-800 sm:mt-1 sm:h-9 sm:px-2.5 sm:text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    {halaqahOptions.length === 0 ? (
                                        <option value="">-- Belum ada halaqah --</option>
                                    ) : (
                                        halaqahOptions.map((h) => (
                                            <option key={h.id} value={String(h.id)}>
                                                {h.nama_halaqah} ({h.mustawa_romawi} · {h.anggota_count} santri)
                                            </option>
                                        ))
                                    )}
                                </select>
                            </div>

                            {readiness && (
                                <div className="col-span-2 flex flex-col justify-center rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 sm:col-span-1 sm:py-2 dark:border-gray-800 dark:bg-[#0B0F17]">
                                    <div className="flex items-center justify-between text-[11px] font-semibold text-slate-600 dark:text-gray-300">
                                        <span>Kesiapan Nilai Halaqah</span>
                                        <span className="font-mono text-emerald-700 dark:text-emerald-400">
                                            {readiness.readiness_percent}%
                                        </span>
                                    </div>
                                    <div className="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-gray-800">
                                        <div
                                            className="h-full rounded-full bg-emerald-600 dark:bg-emerald-400"
                                            style={{ width: `${readiness.readiness_percent}%` }}
                                        />
                                    </div>
                                </div>
                            )}
                        </div>
                    </div>

                    {/* KPI Strip 1 baris 4 kolom */}
                    {readiness && (
                        <div className="grid grid-cols-4 gap-1.5 sm:gap-3">
                            <div className="rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-center sm:p-3 sm:text-left dark:border-[#1F2937] dark:bg-[#111827]">
                                <div className="truncate text-[10px] font-medium text-slate-500 sm:text-[11px] dark:text-gray-400">Santri</div>
                                <div className="mt-0.5 font-mono text-base font-bold text-slate-900 sm:mt-1 sm:text-xl dark:text-white">
                                    {readiness.total_santri}
                                </div>
                            </div>
                            <div className="rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-center sm:p-3 sm:text-left dark:border-[#1F2937] dark:bg-[#111827]">
                                <div className="truncate text-[10px] font-medium text-slate-500 sm:text-[11px] dark:text-gray-400">Dinilai</div>
                                <div className="mt-0.5 font-mono text-base font-bold text-sky-600 sm:mt-1 sm:text-xl">
                                    {readiness.nilai_filled}
                                </div>
                            </div>
                            <div className="rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-center sm:p-3 sm:text-left dark:border-[#1F2937] dark:bg-[#111827]">
                                <div className="truncate text-[10px] font-medium text-slate-500 sm:text-[11px] dark:text-gray-400">Final</div>
                                <div className="mt-0.5 font-mono text-base font-bold text-amber-600 sm:mt-1 sm:text-xl">
                                    {readiness.final_count}
                                </div>
                            </div>
                            <div className="rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-center sm:p-3 sm:text-left dark:border-[#1F2937] dark:bg-[#111827]">
                                <div className="truncate text-[10px] font-medium text-slate-500 sm:text-[11px] dark:text-gray-400">Published</div>
                                <div className="mt-0.5 font-mono text-base font-bold text-emerald-600 sm:mt-1 sm:text-xl">
                                    {readiness.published_count}
                                </div>
                            </div>
                        </div>
                    )}

                    {/* Daftar Raport Santri */}
                    {!activeHalaqah || raportRows.length === 0 ? (
                        <div className="rounded-lg border border-dashed border-slate-300 bg-white p-8 text-center text-xs text-slate-500 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-400">
                            Belum ada santri aktif pada halaqah ini.
                        </div>
                    ) : (
                        <>
                            {/* Mobile Cards (< md) */}
                            <div className="space-y-2 md:hidden">
                                {raportRows.map((r) => (
                                    <div key={r.raport_id} className="rounded-lg border border-slate-200 bg-white p-2.5 dark:border-[#1F2937] dark:bg-[#111827]">
                                        <div className="flex items-start justify-between gap-2">
                                            <div className="min-w-0">
                                                <div className="truncate text-xs font-semibold text-slate-900 dark:text-white">
                                                    {r.no}. {r.nama_lengkap}
                                                </div>
                                                <div className="font-mono text-[10px] text-slate-400">
                                                    NIS {r.nis} · {r.kelas_label}
                                                </div>
                                            </div>
                                            <span className={`inline-flex shrink-0 rounded-full border px-2 py-0.5 text-[10px] font-semibold uppercase ${STATUS_BADGE[r.status] ?? STATUS_BADGE.draft}`}>
                                                {r.status}
                                            </span>
                                        </div>

                                        <div className="mt-2 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600 dark:text-gray-300">
                                            <span>
                                                NA: <strong className="font-mono text-slate-900 dark:text-white">{r.nilai_akhir ?? '-'}</strong>
                                                {r.predikat_akhir ? ` (${r.predikat_akhir})` : ''}
                                            </span>
                                            <span className="font-mono text-[10px]">
                                                Hadir {r.kehadiran_filled}/{r.kehadiran_total} bln
                                            </span>
                                        </div>

                                        <div className="mt-2 flex flex-wrap justify-end gap-1.5 border-t border-slate-100 pt-2 dark:border-gray-800">
                                            {canManageHalaqah && r.status === 'draft' && (
                                                <button
                                                    type="button"
                                                    disabled={processing}
                                                    onClick={() => handleSingleStatus(r.raport_id, 'final')}
                                                    className="rounded border border-amber-300 bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-800"
                                                >
                                                    Finalisasi
                                                </button>
                                            )}
                                            {canManageHalaqah && canPublishOrReopen && r.status !== 'published' && (
                                                <button
                                                    type="button"
                                                    disabled={processing}
                                                    onClick={() => handleSingleStatus(r.raport_id, 'published')}
                                                    className="rounded bg-[#0B1713] px-2.5 py-1 text-[11px] font-semibold text-white dark:bg-emerald-500 dark:text-slate-950"
                                                >
                                                    Publish
                                                </button>
                                            )}
                                            {canManageHalaqah && canPublishOrReopen && r.status !== 'draft' && (
                                                <button
                                                    type="button"
                                                    disabled={processing}
                                                    onClick={() => handleSingleStatus(r.raport_id, 'draft')}
                                                    className="rounded border border-slate-200 px-2.5 py-1 text-[11px] font-medium text-slate-600 dark:border-gray-700 dark:text-gray-300"
                                                >
                                                    Draft
                                                </button>
                                            )}
                                            <Link
                                                href={appUrl(`/tahfidz/cetak/santri/${r.raport_id}`)}
                                                className="rounded border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-800"
                                            >
                                                Cetak Raport
                                            </Link>
                                        </div>
                                    </div>
                                ))}
                            </div>

                            {/* Desktop Table (>= md) */}
                            <section className="hidden overflow-hidden rounded-lg border border-slate-200 bg-white md:block dark:border-[#1F2937] dark:bg-[#111827]">
                                <div className="border-b border-slate-200 px-4 py-2.5 dark:border-gray-800">
                                    <h2 className="text-xs font-bold text-slate-800 dark:text-white">
                                        Daftar E-Rapor Santri — {activeHalaqah.nama_halaqah} ({activeHalaqah.mustawa_nama})
                                    </h2>
                                </div>
                                <div className="overflow-x-auto">
                                    <table className="w-full text-left text-xs">
                                        <thead className="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#0B0F17] dark:text-gray-400">
                                            <tr className="border-b border-slate-200 dark:border-gray-800">
                                                <th className="w-10 px-3 py-2.5 text-center">No</th>
                                                <th className="px-3.5 py-2.5">Santri / NIS</th>
                                                <th className="px-3 py-2.5">Kelas</th>
                                                <th className="px-3 py-2.5 text-center">Setoran (Z/D)</th>
                                                <th className="px-3 py-2.5 text-center">NA &amp; Predikat</th>
                                                <th className="px-3 py-2.5 text-center">Kehadiran</th>
                                                <th className="px-3 py-2.5 text-center">Status</th>
                                                <th className="px-3.5 py-2.5 text-right">Aksi &amp; Cetak</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                            {raportRows.map((r) => (
                                                <tr key={r.raport_id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/30">
                                                    <td className="px-3 py-2 text-center font-mono text-slate-400">{r.no}</td>
                                                    <td className="px-3.5 py-2">
                                                        <div className="font-semibold text-slate-900 dark:text-white">{r.nama_lengkap}</div>
                                                        <div className="font-mono text-[10px] text-slate-400">NIS {r.nis}</div>
                                                    </td>
                                                    <td className="px-3 py-2 text-slate-600 dark:text-gray-300">{r.kelas_label}</td>
                                                    <td className="px-3 py-2 text-center font-mono">
                                                        <span className="text-emerald-600">{r.total_ziyadah}</span> /{' '}
                                                        <span className="text-sky-600">{r.total_dauriyyah}</span> hal
                                                    </td>
                                                    <td className="px-3 py-2 text-center">
                                                        <span className="font-mono font-bold text-slate-900 dark:text-white">
                                                            {r.nilai_akhir ?? '-'}
                                                        </span>
                                                        {r.predikat_akhir && (
                                                            <span className="ml-1 text-[11px] text-slate-500">({r.predikat_akhir})</span>
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-2 text-center font-mono">
                                                        {r.kehadiran_filled}/{r.kehadiran_total} bln
                                                    </td>
                                                    <td className="px-3 py-2 text-center">
                                                        <span className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold uppercase ${STATUS_BADGE[r.status] ?? STATUS_BADGE.draft}`}>
                                                            {r.status}
                                                        </span>
                                                    </td>
                                                    <td className="px-3.5 py-2 text-right whitespace-nowrap">
                                                        <div className="inline-flex items-center gap-1.5">
                                                            {canManageHalaqah && r.status === 'draft' && (
                                                                <button
                                                                    type="button"
                                                                    disabled={processing}
                                                                    onClick={() => handleSingleStatus(r.raport_id, 'final')}
                                                                    className="rounded border border-amber-300 bg-amber-50 px-2 py-1 text-[11px] font-semibold text-amber-800 hover:bg-amber-100"
                                                                >
                                                                    Final
                                                                </button>
                                                            )}
                                                            {canManageHalaqah && canPublishOrReopen && r.status !== 'published' && (
                                                                <button
                                                                    type="button"
                                                                    disabled={processing}
                                                                    onClick={() => handleSingleStatus(r.raport_id, 'published')}
                                                                    className="rounded bg-[#0B1713] px-2 py-1 text-[11px] font-semibold text-white hover:bg-[#162C24] dark:bg-emerald-500 dark:text-slate-950"
                                                                >
                                                                    Publish
                                                                </button>
                                                            )}
                                                            {canManageHalaqah && canPublishOrReopen && r.status !== 'draft' && (
                                                                <button
                                                                    type="button"
                                                                    disabled={processing}
                                                                    onClick={() => handleSingleStatus(r.raport_id, 'draft')}
                                                                    className="rounded border border-slate-200 px-2 py-1 text-[11px] font-medium text-slate-600 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-300"
                                                                >
                                                                    Draft
                                                                </button>
                                                            )}
                                                            <Link
                                                                href={appUrl(`/tahfidz/cetak/santri/${r.raport_id}`)}
                                                                className="rounded border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-800 hover:bg-emerald-100 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-300"
                                                            >
                                                                Cetak Raport
                                                            </Link>
                                                        </div>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </section>
                        </>
                    )}

                    {/* Sertifikat PTM / PAM Terkait Halaqah */}
                    {sertifikatRows.length > 0 && (
                        <section className="overflow-hidden rounded-lg border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="border-b border-slate-200 px-4 py-2.5 dark:border-gray-800">
                                <h2 className="text-xs font-bold text-slate-800 dark:text-white">
                                    Cetak Sertifikat Kelulusan Juz (PTM / PAM)
                                </h2>
                            </div>
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-xs">
                                    <thead className="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#0B0F17] dark:text-gray-400">
                                        <tr className="border-b border-slate-200 dark:border-gray-800">
                                            <th className="px-3.5 py-2">Santri</th>
                                            <th className="px-3 py-2">Ujian</th>
                                            <th className="px-3 py-2">Paket Juz</th>
                                            <th className="px-3 py-2 text-center">Nilai Akhir</th>
                                            <th className="px-3 py-2">No. Sertifikat</th>
                                            <th className="px-3 py-2 text-center">Status</th>
                                            <th className="px-3.5 py-2 text-right">Cetak</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                        {sertifikatRows.map((sf) => (
                                            <tr key={sf.id}>
                                                <td className="px-3.5 py-2">
                                                    <div className="font-semibold text-slate-900 dark:text-white">{sf.santri_nama}</div>
                                                    <div className="font-mono text-[10px] text-slate-400">NIS {sf.santri_nis}</div>
                                                </td>
                                                <td className="px-3 py-2 font-semibold">{sf.jenis_ujian}</td>
                                                <td className="px-3 py-2 font-mono">Juz {sf.paket_juz}</td>
                                                <td className="px-3 py-2 text-center font-mono font-bold">{sf.nilai_akhir ?? '-'}</td>
                                                <td className="px-3 py-2 font-mono">{sf.no_sertifikat}</td>
                                                <td className="px-3 py-2 text-center">
                                                    <span className={`inline-flex rounded border px-2 py-0.5 text-[10px] font-semibold capitalize ${SERTIFIKAT_BADGE[sf.status] ?? SERTIFIKAT_BADGE.draft}`}>
                                                        {sf.status}
                                                    </span>
                                                </td>
                                                <td className="px-3.5 py-2 text-right">
                                                    <Link
                                                        href={appUrl(`/tahfidz/cetak/sertifikat/${sf.id}`)}
                                                        className="inline-flex rounded border border-sky-200 bg-sky-50 px-2.5 py-1 text-[11px] font-semibold text-sky-800 hover:bg-sky-100 dark:border-sky-900/60 dark:bg-sky-950/40 dark:text-sky-300"
                                                    >
                                                        Cetak Sertifikat
                                                    </Link>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    )}
                </div>
            </ZenithShell>

            <ModalDialog
                open={Boolean(confirmBatchStatus)}
                onClose={() => !processing && setConfirmBatchStatus(null)}
                title={
                    confirmBatchStatus === 'published'
                        ? 'Publikasikan Raport Halaqah?'
                        : confirmBatchStatus === 'final'
                          ? 'Finalisasi Raport Halaqah?'
                          : 'Kembalikan ke Status Draft?'
                }
                maxWidthClass="max-w-md"
            >
                <div className="space-y-4">
                    <p className="text-xs text-slate-600 dark:text-gray-300">
                        {confirmBatchStatus === 'published'
                            ? `Publikasikan seluruh raport santri di ${activeHalaqah?.nama_halaqah ?? 'halaqah ini'}? Raport yang dipublikasikan akan tampil di Portal Wali.`
                            : confirmBatchStatus === 'final'
                              ? `Finalisasi seluruh raport draft di ${activeHalaqah?.nama_halaqah ?? 'halaqah ini'}? Nilai dan absensi santri akan dikunci dari perubahan pengampu (raport yang sudah published tetap dipertahankan).`
                              : `Kembalikan seluruh raport di ${activeHalaqah?.nama_halaqah ?? 'halaqah ini'} menjadi Draft agar dapat diedit kembali?`}
                    </p>
                    <div className="flex justify-end gap-2">
                        <button
                            type="button"
                            disabled={processing}
                            onClick={() => setConfirmBatchStatus(null)}
                            className="h-8 rounded border border-slate-200 px-3 text-xs font-medium text-slate-700 dark:border-gray-700 dark:text-gray-200"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            disabled={processing}
                            onClick={() => handleBatchStatus(confirmBatchStatus)}
                            className="h-8 rounded bg-[#0B1713] px-3.5 text-xs font-semibold text-white hover:bg-[#162C24] disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950"
                        >
                            {processing ? 'Memproses...' : 'Ya, Lanjutkan'}
                        </button>
                    </div>
                </div>
            </ModalDialog>
        </>
    );
}
