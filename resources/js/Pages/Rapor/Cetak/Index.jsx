// resources/js/Pages/Rapor/Cetak/Index.jsx
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import RaporPeriodKelasBar from '../../../Components/RaporPeriodKelasBar';
import ZenithShell from '../../../Components/ZenithShell';
import { appUrl } from '../../../lib/url';

const RAPORT_STATUS_BADGE = {
    draft: 'border-slate-200 bg-slate-100 text-slate-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300',
    final: 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
    published: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300',
};

export default function CetakRaportIndex({
    semesters = [],
    selectedSemester = null,
    periodeAktif = null,
    kelasOptions = [],
    activeKelas = null,
    readiness = null,
    raportRows = [],
    canManageKelas = false,
    isSuperAdmin = false,
}) {
    const { auth } = usePage().props;
    const user = auth?.user;
    const [processing, setProcessing] = useState(false);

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

    const handleBatchStatus = (status) => {
        if (!activeKelas || !selectedSemester) {
            return;
        }
        setProcessing(true);
        router.patch(
            appUrl(`/rapor/cetak/${activeKelas.id}/status`),
            { semester_id: selectedSemester.id, status },
            { preserveScroll: true, onFinish: () => setProcessing(false) },
        );
    };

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
                <div className="mx-auto max-w-7xl space-y-4">
                    <div className="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h1 className="text-lg font-bold tracking-tight text-slate-900 sm:text-xl dark:text-white">
                                Finalisasi &amp; Cetak E-Rapor
                            </h1>
                            <p className="mt-0.5 text-xs text-slate-500 dark:text-gray-400">
                                Pantau kesiapan input mapel/sikap, hitung peringkat kelas, finalisasi raport, dan cetak E-Rapor maupun Biodata A4.
                            </p>
                        </div>

                        {activeKelas && (
                            <div className="flex flex-wrap items-center gap-2">
                                {canManageKelas && (
                                    <>
                                        <button
                                            type="button"
                                            disabled={processing}
                                            onClick={handleRecalculate}
                                            className="h-9 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200"
                                        >
                                            Hitung Peringkat
                                        </button>
                                        <button
                                            type="button"
                                            disabled={processing}
                                            onClick={() => handleBatchStatus('final')}
                                            className="h-9 rounded-lg border border-amber-300 bg-amber-50 px-3 text-xs font-semibold text-amber-800 hover:bg-amber-100 disabled:opacity-60 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300"
                                        >
                                            Finalisasi Kelas
                                        </button>
                                        {isSuperAdmin && (
                                            <>
                                                <button
                                                    type="button"
                                                    disabled={processing}
                                                    onClick={() => handleBatchStatus('published')}
                                                    className="h-9 rounded-lg bg-[#0B1713] px-3 text-xs font-semibold text-white hover:bg-[#162C24] disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950"
                                                >
                                                    Publikasikan
                                                </button>
                                                <button
                                                    type="button"
                                                    disabled={processing}
                                                    onClick={() => handleBatchStatus('draft')}
                                                    className="h-9 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-600 hover:bg-slate-50 disabled:opacity-60 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-300"
                                                >
                                                    Buka Draft
                                                </button>
                                            </>
                                        )}
                                    </>
                                )}
                                <Link
                                    href={appUrl(`/rapor/remedial?semester_id=${selectedSemester?.id ?? ''}&kelas_id=${activeKelas.id}`)}
                                    className="inline-flex h-9 items-center rounded-lg border border-rose-300 bg-rose-50 px-3 text-xs font-semibold text-rose-800 hover:bg-rose-100 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300"
                                >
                                    Daftar Remedial
                                </Link>
                                <Link
                                    href={appUrl(`/rapor/cetak/sampul/kelas/${activeKelas.id}`)}
                                    className="inline-flex h-9 items-center rounded-lg border border-purple-600 bg-purple-50 px-3.5 text-xs font-semibold text-purple-800 hover:bg-purple-100 dark:border-purple-700 dark:bg-purple-950/40 dark:text-purple-300"
                                >
                                    Cetak Semua Sampul
                                </Link>
                                <Link
                                    href={appUrl(`/rapor/cetak/kelas/${activeKelas.id}?semester_id=${selectedSemester?.id ?? ''}`)}
                                    className="inline-flex h-9 items-center rounded-lg border border-emerald-600 bg-emerald-50 px-3.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 dark:border-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300"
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
                                        Sikap/Perilaku lengkap: {readiness.non_akademik.sikap_complete}/{readiness.total_santri} · Catatan: {readiness.non_akademik.catatan_filled}/{readiness.total_santri}
                                    </p>
                                </div>
                            )
                        }
                    />

                    {/* Monitoring Progress per Mapel */}
                    {readiness?.mapel_metrics?.length > 0 && (
                        <section className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="border-b border-slate-200 px-4 py-2.5 dark:border-gray-800">
                                <h2 className="text-xs font-bold text-slate-800 dark:text-white">
                                    Progress Input Mata Pelajaran ({activeKelas?.nama_kelas})
                                </h2>
                            </div>
                            <div className="overflow-x-auto">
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
                        </section>
                    )}

                    {/* Daftar Peringkat & Aksi Cetak Santri */}
                    <section className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                        <div className="border-b border-slate-200 px-4 py-2.5 dark:border-gray-800">
                            <h2 className="text-xs font-bold text-slate-800 dark:text-white">
                                Rekap Peringkat &amp; Cetak Per Santri
                            </h2>
                        </div>
                        {raportRows.length === 0 ? (
                            <div className="px-4 py-8 text-center text-xs text-slate-400">
                                Belum ada data santri aktif pada kelas ini.
                            </div>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full border-collapse text-left text-xs">
                                    <thead className="bg-slate-50 dark:bg-[#0B0F17]">
                                        <tr className="border-b border-slate-200 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:border-gray-800 dark:text-gray-400">
                                            <th className="w-10 px-3.5 py-2.5 text-center">No</th>
                                            <th className="px-3.5 py-2.5">Santri</th>
                                            <th className="px-3 py-2.5 text-center">Mapel Terisi</th>
                                            <th className="px-3 py-2.5 text-center">Jumlah Nilai</th>
                                            <th className="px-3 py-2.5 text-center">Rata-rata</th>
                                            <th className="px-3 py-2.5 text-center">Peringkat</th>
                                            <th className="px-3 py-2.5 text-center">Status</th>
                                            <th className="px-3.5 py-2.5 text-right">Cetak</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                        {raportRows.map((r) => (
                                            <tr key={r.raport_id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                                <td className="px-3.5 py-2 text-center font-mono text-slate-400">{r.no}</td>
                                                <td className="px-3.5 py-2">
                                                    <div className="font-semibold text-slate-900 dark:text-white">{r.nama_lengkap}</div>
                                                    <div className="font-mono text-[10px] text-slate-400">{r.nis}</div>
                                                </td>
                                                <td className="px-3 py-2 text-center font-mono">
                                                    {r.filled_mapel_count}/{r.mapel_count} ({r.tuntas_count} tuntas)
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
                                                        {r.status}
                                                    </span>
                                                </td>
                                                <td className="px-3.5 py-2 text-right whitespace-nowrap">
                                                    <div className="inline-flex items-center gap-1.5">
                                                        <Link
                                                            href={appUrl(`/rapor/cetak/sampul/santri/${r.santri_id}`)}
                                                            className="rounded border border-purple-200 bg-purple-50 px-2.5 py-1 text-[11px] font-semibold text-purple-800 hover:bg-purple-100 dark:border-purple-900/60 dark:bg-purple-950/40 dark:text-purple-300"
                                                        >
                                                            Sampul
                                                        </Link>
                                                        <Link
                                                            href={appUrl(`/rapor/cetak/santri/${r.raport_id}`)}
                                                            className="rounded border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-800 hover:bg-emerald-100 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-300"
                                                        >
                                                            Cetak Raport
                                                        </Link>
                                                        <Link
                                                            href={appUrl(`/rapor/cetak/biodata/${r.santri_id}`)}
                                                            className="rounded border border-slate-200 px-2.5 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-300"
                                                        >
                                                            Biodata
                                                        </Link>
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </section>
                </div>
            </ZenithShell>
        </>
    );
}
