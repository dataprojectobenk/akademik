// resources/js/Pages/Kbm/Rekap/Index.jsx
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import ZenithShell from '../../../Components/ZenithShell';
import { appUrl } from '../../../lib/url';

export default function KbmRekapIndex({
    semesters = [],
    selectedSemester = null,
    periodeAktif = null,
    kelasOptions = [],
    activeKelasId = null,
    mapelOptions = [],
    activeKmId = 'all',
    mode = 'bulanan',
    bulan = 1,
    tahun = 2026,
    bulanOptions = [],
    santriRows = [],
    jurnalRows = [],
    stats = {
        total_pertemuan: 0,
        total_jp: 0,
        total_santri: 0,
        rata_persen_hadir: 0,
        santri_absen_raport: 0,
    },
    aturan = { jp_per_hari: 6, ambang_jp_tidak_masuk: 4, terlambat_dihitung_hadir: true },
    canSyncRaport = false,
    isPengampuView = false,
}) {
    const { auth } = usePage().props;
    const user = auth?.user;

    const [activeTab, setActiveTab] = useState('absensi');
    const [syncing, setSyncing] = useState(false);

    const navigateFilter = (overrides = {}) => {
        router.get(
            appUrl('/kbm/rekap'),
            {
                semester_id: overrides.semester_id ?? selectedSemester?.id ?? '',
                kelas_id: overrides.kelas_id !== undefined ? overrides.kelas_id : (activeKelasId ?? ''),
                kelas_mata_pelajaran_id:
                    overrides.kelas_mata_pelajaran_id !== undefined ? overrides.kelas_mata_pelajaran_id : activeKmId,
                mode: overrides.mode ?? mode,
                bulan: overrides.bulan ?? bulan,
                tahun: overrides.tahun ?? tahun,
            },
            { preserveState: false, replace: true },
        );
    };

    const handleSyncRaport = () => {
        if (!activeKelasId || !selectedSemester?.id || !canSyncRaport) return;
        setSyncing(true);
        router.post(
            appUrl(`/kbm/rekap/${activeKelasId}/sync-raport`),
            { semester_id: selectedSemester.id },
            { preserveScroll: true, onFinish: () => setSyncing(false) },
        );
    };

    const exportHref = appUrl(
        `/kbm/rekap/export?semester_id=${selectedSemester?.id ?? ''}&kelas_id=${activeKelasId ?? ''}&kelas_mata_pelajaran_id=${activeKmId}&mode=${mode}&bulan=${bulan}&tahun=${tahun}`,
    );

    const filterGridCols = mode === 'bulanan' ? 'grid-cols-2 md:grid-cols-5' : 'grid-cols-2 md:grid-cols-4';

    return (
        <>
            <Head title="Rekap Absensi & Jurnal KBM" />

            <ZenithShell
                activeNav="kbm-rekap"
                user={user}
                periodeLabel={
                    periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum Ada Periode'
                }
            >
                <div className="mx-auto max-w-7xl space-y-2.5">
                    {/* Compact Header + Single-Line Actions */}
                    <div className="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                        <div className="min-w-0">
                            <h1 className="text-base font-bold tracking-tight text-slate-900 sm:text-lg dark:text-white">
                                Rekap Absensi &amp; Jurnal KBM
                            </h1>
                            <p className="text-[11px] text-slate-500 dark:text-gray-400">
                                {isPengampuView ? (
                                    <>Rekap ketidakhadiran santri <strong>per pertemuan</strong> pada mata pelajaran yang Anda ampu.</>
                                ) : (
                                    <>
                                        Standar <strong>{aturan.jp_per_hari} JP/hari</strong> · absen{' '}
                                        <strong>&ge; {aturan.ambang_jp_tidak_masuk} JP</strong> = 1 hari tidak masuk di raport.
                                    </>
                                )}
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center gap-1.5">
                            <Link
                                href={appUrl(`/kbm/jurnal?semester_id=${selectedSemester?.id ?? ''}&kelas_id=${activeKelasId ?? ''}${isPengampuView && activeKmId !== 'all' ? `&kelas_mata_pelajaran_id=${activeKmId}` : ''}`)}
                                className="inline-flex h-8 items-center rounded-lg border border-emerald-600 bg-emerald-50 px-2.5 text-[11px] font-semibold whitespace-nowrap text-emerald-800 hover:bg-emerald-100 dark:border-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300"
                            >
                                + Isi Jurnal
                            </Link>
                            {activeKelasId && (
                                <a
                                    href={exportHref}
                                    className="inline-flex h-8 items-center rounded-lg border border-slate-300 bg-white px-2.5 text-[11px] font-semibold whitespace-nowrap text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200"
                                >
                                    Ekspor Excel
                                </a>
                            )}
                            {!isPengampuView && canSyncRaport && (
                                <button
                                    type="button"
                                    disabled={syncing}
                                    onClick={handleSyncRaport}
                                    className="inline-flex h-8 items-center rounded-lg bg-[#0B1713] px-3 text-[11px] font-semibold whitespace-nowrap text-white hover:bg-[#162C24] disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950"
                                >
                                    {syncing ? 'Menyinkronkan...' : 'Sinkron ke Raport'}
                                </button>
                            )}
                        </div>
                    </div>

                    {/* Compact Filter Strip (2 cols mobile, 1 row HD) */}
                    <section className="rounded-xl border border-slate-200 bg-white p-2.5 dark:border-[#1F2937] dark:bg-[#111827]">
                        <div className={`grid gap-2 ${filterGridCols}`}>
                            <div>
                                <label htmlFor="kr-sem" className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                    Semester
                                </label>
                                <select
                                    id="kr-sem"
                                    value={selectedSemester?.id ? String(selectedSemester.id) : ''}
                                    onChange={(e) => navigateFilter({ semester_id: e.target.value, kelas_id: '', kelas_mata_pelajaran_id: 'all' })}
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
                                <label htmlFor="kr-mode" className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                    Periode
                                </label>
                                <select
                                    id="kr-mode"
                                    value={mode}
                                    onChange={(e) => navigateFilter({ mode: e.target.value })}
                                    className="mt-0.5 h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    <option value="bulanan">Per Bulan</option>
                                    <option value="semester">Satu Semester</option>
                                </select>
                            </div>

                            {mode === 'bulanan' && (
                                <div className="col-span-2 md:col-span-1">
                                    <label htmlFor="kr-bulan" className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                        Bulan
                                    </label>
                                    <select
                                        id="kr-bulan"
                                        value={`${tahun}-${bulan}`}
                                        onChange={(e) => {
                                            const [y, m] = e.target.value.split('-').map(Number);
                                            navigateFilter({ bulan: m, tahun: y });
                                        }}
                                        className="mt-0.5 h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                    >
                                        {bulanOptions.map((opt) => (
                                            <option key={`${opt.tahun}-${opt.bulan}`} value={`${opt.tahun}-${opt.bulan}`}>
                                                {opt.label}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            )}

                            <div>
                                <label htmlFor="kr-kelas" className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                    Rombel
                                </label>
                                <select
                                    id="kr-kelas"
                                    value={activeKelasId ? String(activeKelasId) : ''}
                                    onChange={(e) => navigateFilter({ kelas_id: e.target.value, kelas_mata_pelajaran_id: isPengampuView ? '' : 'all' })}
                                    className="mt-0.5 h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    {kelasOptions.map((k) => (
                                        <option key={k.id} value={String(k.id)}>
                                            {k.nama_kelas} ({k.jenis_kelamin === 'P' ? 'Pi' : 'Pa'})
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label htmlFor="kr-mapel" className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                    {isPengampuView ? 'Mapel Ampu' : 'Mapel'}
                                </label>
                                <select
                                    id="kr-mapel"
                                    value={String(activeKmId)}
                                    onChange={(e) => navigateFilter({ kelas_mata_pelajaran_id: e.target.value })}
                                    className="mt-0.5 h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    {!isPengampuView && <option value="all">Semua Mapel</option>}
                                    {mapelOptions.length === 0 && isPengampuView ? (
                                        <option value="">Tidak ada mapel ampu</option>
                                    ) : (
                                        mapelOptions.map((m) => (
                                            <option key={m.id} value={String(m.id)}>
                                                {m.nama}
                                            </option>
                                        ))
                                    )}
                                </select>
                            </div>
                        </div>
                    </section>

                    {/* Compact Tabs + Inline Stat Pills (No giant KPI boxes) */}
                    <div className="flex flex-col gap-2 border-b border-slate-200 pb-1.5 sm:flex-row sm:items-center sm:justify-between dark:border-[#1F2937]">
                        <div className="flex flex-wrap gap-1">
                            {[
                                { id: 'absensi', label: isPengampuView ? 'Rekap Absensi Mapel' : 'Rekap Kehadiran & Raport' },
                                { id: 'jurnal', label: `Riwayat Jurnal (${jurnalRows.length})` },
                            ].map((tab) => (
                                <button
                                    key={tab.id}
                                    type="button"
                                    onClick={() => setActiveTab(tab.id)}
                                    className={`relative rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors ${
                                        activeTab === tab.id
                                            ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300'
                                            : 'text-slate-500 hover:bg-slate-100 hover:text-slate-800 dark:text-gray-400 dark:hover:bg-gray-800'
                                    }`}
                                >
                                    {tab.label}
                                </button>
                            ))}
                        </div>

                        <div className="flex flex-wrap items-center gap-1.5 text-[11px]">
                            <span className="rounded-md border border-slate-200 bg-white px-2 py-0.5 text-slate-700 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200">
                                Pertemuan: <strong className="font-mono">{stats.total_pertemuan}</strong>
                                {!isPengampuView && (
                                    <>
                                        {' '}
                                        <span className="text-slate-400">({stats.total_jp} JP)</span>
                                    </>
                                )}
                            </span>
                            {!isPengampuView && (
                                <span className="rounded-md border border-amber-200 bg-amber-50 px-2 py-0.5 text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/30 dark:text-amber-300">
                                    Kena Ambang: <strong className="font-mono">{stats.santri_absen_raport}</strong>/{stats.total_santri}
                                </span>
                            )}
                        </div>
                    </div>

                    {activeTab === 'absensi' ? (
                        <section className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                            {santriRows.length === 0 ? (
                                <div className="p-6 text-center text-xs text-slate-500 dark:text-gray-400">
                                    Belum ada santri aktif atau data pertemuan pada filter ini.
                                </div>
                            ) : (
                                <>
                                    <div className="overflow-x-auto">
                                        <table className="w-full border-collapse text-left text-xs">
                                            <thead className="bg-slate-50 dark:bg-[#0B0F17]">
                                                <tr className="border-b border-slate-200 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:border-gray-800 dark:text-gray-400">
                                                    <th className="w-8 px-2 py-2 text-center">No</th>
                                                    <th className="px-2.5 py-2">Santri</th>
                                                    <th title="Sakit" className="w-14 px-1.5 py-2 text-center text-amber-700 sm:w-24 dark:text-amber-300">
                                                        S
                                                    </th>
                                                    <th title="Izin" className="w-14 px-1.5 py-2 text-center text-sky-700 sm:w-24 dark:text-sky-300">
                                                        I
                                                    </th>
                                                    <th title="Alpa / Tanpa Keterangan" className="w-14 px-1.5 py-2 text-center text-rose-700 sm:w-24 dark:text-rose-300">
                                                        A
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                                {santriRows.map((row) => (
                                                    <tr key={row.santri_id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                                        <td className="px-2 py-1.5 text-center font-mono text-[11px] text-slate-400">
                                                            {row.no}
                                                        </td>
                                                        <td className="px-2.5 py-1.5">
                                                            <div className="font-semibold text-slate-900 dark:text-white">{row.nama_lengkap}</div>
                                                            <div className="font-mono text-[10px] text-slate-400">{row.nis}</div>
                                                        </td>
                                                        <td className="px-1.5 py-1.5 text-center font-mono">
                                                            {isPengampuView ? (
                                                                <div className="font-semibold text-amber-700 dark:text-amber-300">
                                                                    {row.sakit_pertemuan ?? 0}
                                                                    {(row.sakit_pending_pertemuan ?? 0) > 0 && (
                                                                        <span
                                                                            title="Menunggu verifikasi Divisi Kesehatan"
                                                                            className="ml-1 rounded bg-amber-100 px-1 text-[9px] font-semibold text-amber-800 dark:bg-amber-950/50 dark:text-amber-300"
                                                                        >
                                                                            +{row.sakit_pending_pertemuan}p
                                                                        </span>
                                                                    )}
                                                                </div>
                                                            ) : (
                                                                <>
                                                                    <div className="font-semibold text-amber-700 dark:text-amber-300">
                                                                        {row.sakit_jp}
                                                                        <span className="ml-0.5 text-[9px] font-normal opacity-75">JP</span>
                                                                        {row.sakit_pending_jp > 0 && (
                                                                            <span
                                                                                title="Menunggu verifikasi Divisi Kesehatan"
                                                                                className="ml-1 rounded bg-amber-100 px-1 text-[9px] font-semibold text-amber-800 dark:bg-amber-950/50 dark:text-amber-300"
                                                                            >
                                                                                +{row.sakit_pending_jp}p
                                                                            </span>
                                                                        )}
                                                                    </div>
                                                                    <div
                                                                        className={`text-[10px] ${
                                                                            row.raport_sakit_hari > 0
                                                                                ? 'font-bold text-amber-800 dark:text-amber-200'
                                                                                : 'text-slate-400'
                                                                        }`}
                                                                    >
                                                                        {row.raport_sakit_hari} hr
                                                                    </div>
                                                                </>
                                                            )}
                                                        </td>
                                                        <td className="px-1.5 py-1.5 text-center font-mono">
                                                            {isPengampuView ? (
                                                                <div className="font-semibold text-sky-700 dark:text-sky-300">
                                                                    {row.izin_pertemuan ?? 0}
                                                                </div>
                                                            ) : (
                                                                <>
                                                                    <div className="font-semibold text-sky-700 dark:text-sky-300">
                                                                        {row.izin_jp}
                                                                        <span className="ml-0.5 text-[9px] font-normal opacity-75">JP</span>
                                                                    </div>
                                                                    <div
                                                                        className={`text-[10px] ${
                                                                            row.raport_izin_hari > 0
                                                                                ? 'font-bold text-sky-800 dark:text-sky-200'
                                                                                : 'text-slate-400'
                                                                        }`}
                                                                    >
                                                                        {row.raport_izin_hari} hr
                                                                    </div>
                                                                </>
                                                            )}
                                                        </td>
                                                        <td className="px-1.5 py-1.5 text-center font-mono">
                                                            {isPengampuView ? (
                                                                <div className="font-semibold text-rose-700 dark:text-rose-300">
                                                                    {row.alpa_pertemuan ?? 0}
                                                                </div>
                                                            ) : (
                                                                <>
                                                                    <div className="font-semibold text-rose-700 dark:text-rose-300">
                                                                        {row.alpa_jp}
                                                                        <span className="ml-0.5 text-[9px] font-normal opacity-75">JP</span>
                                                                    </div>
                                                                    <div
                                                                        className={`text-[10px] ${
                                                                            row.raport_alpa_hari > 0
                                                                                ? 'font-bold text-rose-800 dark:text-rose-200'
                                                                                : 'text-slate-400'
                                                                        }`}
                                                                    >
                                                                        {row.raport_alpa_hari} hr
                                                                    </div>
                                                                </>
                                                            )}
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                    <div className="border-t border-slate-100 bg-slate-50/60 px-3 py-1.5 text-[10px] text-slate-500 dark:border-gray-800 dark:bg-[#0B0F17]/60 dark:text-gray-400">
                                        {isPengampuView ? (
                                            <>Keterangan: <strong>S</strong> = Sakit, <strong>I</strong> = Izin, <strong>A</strong> = Alpa (dihitung berdasarkan jumlah pertemuan mapel).</>
                                        ) : (
                                            <>Keterangan: <strong>S</strong> = Sakit, <strong>I</strong> = Izin, <strong>A</strong> = Alpa. Baris atas: akumulasi JP · Baris bawah: hari raport (&ge; {aturan.ambang_jp_tidak_masuk} JP/hari).</>
                                        )}
                                    </div>
                                </>
                            )}
                        </section>
                    ) : (
                        <section className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                            {jurnalRows.length === 0 ? (
                                <div className="p-6 text-center text-xs text-slate-500 dark:text-gray-400">
                                    Belum ada jurnal pembelajaran pada periode ini.
                                </div>
                            ) : (
                                <div className="divide-y divide-slate-100 dark:divide-gray-800">
                                    {jurnalRows.map((j) => (
                                        <div key={j.id} className="space-y-1 p-3 text-xs">
                                            <div className="flex flex-wrap items-center justify-between gap-1.5">
                                                <div className="flex flex-wrap items-center gap-1.5">
                                                    <span className="font-mono font-bold text-slate-900 dark:text-white">{j.tanggal}</span>
                                                    <span className="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-slate-700 dark:bg-gray-800 dark:text-gray-300">
                                                        JP {j.jam_ke_mulai}–{j.jam_ke_selesai} ({j.jumlah_jp} JP)
                                                    </span>
                                                    <span className="font-semibold text-emerald-700 dark:text-emerald-400">
                                                        {j.mapel_nama} (#{j.pertemuan_ke})
                                                    </span>
                                                    <span className="text-[11px] text-slate-500 dark:text-gray-400">
                                                        · {j.guru_nama}
                                                    </span>
                                                </div>
                                                <span className="font-mono text-[11px] text-slate-600 dark:text-gray-300">
                                                    Hadir: {j.jumlah_hadir}/{j.total_santri_aktif}
                                                </span>
                                            </div>
                                            <p className="text-[11px] text-slate-800 dark:text-gray-200">
                                                <strong className="text-slate-900 dark:text-white">Materi:</strong> {j.materi_diajarkan}
                                            </p>
                                            {j.rencana_pertemuan_berikutnya && (
                                                <p className="text-[11px] text-slate-600 dark:text-gray-400">
                                                    <strong className="text-slate-800 dark:text-gray-200">Rencana:</strong> {j.rencana_pertemuan_berikutnya}
                                                </p>
                                            )}
                                        </div>
                                    ))}
                                </div>
                            )}
                        </section>
                    )}
                </div>
            </ZenithShell>
        </>
    );
}
