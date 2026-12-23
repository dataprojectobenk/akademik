// resources/js/Pages/Kbm/Rekap/Index.jsx
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import ZenithShell from '../../../Components/ZenithShell';
import { appUrl } from '../../../lib/url';

const SCOPE_META = {
    pengampu: {
        title: 'Rekap Absensi Pengampu Mapel',
        navId: 'kbm-rekap-pengampu',
        routePath: '/kbm/rekap/pengampu',
    },
    wali: {
        title: 'Rekap Absensi Wali Kelas',
        navId: 'kbm-rekap-wali',
        routePath: '/kbm/rekap/wali',
    },
    admin: {
        title: 'Rekap Absensi Semua Santri',
        navId: 'kbm-rekap-admin',
        routePath: '/kbm/rekap/admin',
    },
};

export default function KbmRekapIndex({
    selectedSemester = null,
    periodeAktif = null,
    rekapScope = 'pengampu',
    kelasOptions = [],
    activeKelasId = null,
    activeKelasLabel = null,
    mapelOptions = [],
    activeKmId = '',
    mode = 'bulanan',
    bulan = 1,
    tahun = 2026,
    bulanOptions = [],
    santriRows = [],
    stats = {
        total_pertemuan: 0,
        total_jp: 0,
        total_santri: 0,
        rata_persen_hadir: 0,
        santri_absen_raport: 0,
    },
    aturan = { jp_per_hari: 6, ambang_jp_tidak_masuk: 4, terlambat_dihitung_hadir: true },
    canSyncRaport = false,
    canFillJurnal = false,
    isPengampuView = false,
}) {
    const { auth } = usePage().props;
    const user = auth?.user;

    const [syncing, setSyncing] = useState(false);

    const meta = SCOPE_META[rekapScope] ?? SCOPE_META.pengampu;

    const navigateFilter = (overrides = {}) => {
        const params = {
            mode: overrides.mode ?? mode,
            bulan: overrides.bulan ?? bulan,
            tahun: overrides.tahun ?? tahun,
        };

        const nextKelas = overrides.kelas_id !== undefined ? overrides.kelas_id : (activeKelasId ?? '');
        if (nextKelas !== '' && nextKelas !== null) {
            params.kelas_id = nextKelas;
        }

        if (rekapScope === 'pengampu') {
            const nextKm = overrides.kelas_mata_pelajaran_id !== undefined ? overrides.kelas_mata_pelajaran_id : activeKmId;
            if (nextKm !== '' && nextKm !== null) {
                params.kelas_mata_pelajaran_id = nextKm;
            }
        }

        router.get(appUrl(meta.routePath), params, {
            preserveState: false,
            replace: true,
        });
    };

    const handleSyncRaport = () => {
        if (!activeKelasId || activeKelasId === 'all' || !selectedSemester?.id || !canSyncRaport) return;
        setSyncing(true);
        router.post(
            appUrl(`/kbm/rekap/${activeKelasId}/sync-raport`),
            { semester_id: selectedSemester.id },
            { preserveScroll: true, onFinish: () => setSyncing(false) },
        );
    };

    const exportHref = appUrl(
        `/kbm/rekap/export?scope=${rekapScope}&semester_id=${selectedSemester?.id ?? ''}&kelas_id=${activeKelasId ?? ''}&kelas_mata_pelajaran_id=${activeKmId ?? ''}&mode=${mode}&bulan=${bulan}&tahun=${tahun}`,
    );

    const showWaliKelasDropdown = rekapScope === 'wali' && kelasOptions.length > 1;
    const isAdminAllClasses = rekapScope === 'admin' && activeKelasId === 'all';

    // Hitung jumlah kolom filter untuk layout responsif yang rapi
    const getFilterGridClass = () => {
        if (rekapScope === 'pengampu') {
            return mode === 'bulanan' ? 'grid-cols-2 md:grid-cols-4' : 'grid-cols-2 md:grid-cols-3';
        }
        if (rekapScope === 'wali') {
            if (showWaliKelasDropdown) {
                return mode === 'bulanan' ? 'grid-cols-2 md:grid-cols-3' : 'grid-cols-2';
            }
            return mode === 'bulanan' ? 'grid-cols-2' : 'grid-cols-1 sm:grid-cols-2';
        }
        return mode === 'bulanan' ? 'grid-cols-2 md:grid-cols-3' : 'grid-cols-2';
    };

    return (
        <>
            <Head title={meta.title} />

            <ZenithShell
                activeNav={meta.navId}
                user={user}
                periodeLabel={
                    periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum Ada Periode'
                }
            >
                <div className="mx-auto max-w-7xl space-y-2.5">
                    {/* Compact Header + Actions */}
                    <div className="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                        <div className="min-w-0">
                            <h1 className="text-base font-bold tracking-tight text-slate-900 sm:text-lg dark:text-white">
                                {meta.title}
                            </h1>
                            <p className="mt-0.5 text-[11px] text-slate-500 dark:text-gray-400">
                                {rekapScope === 'pengampu' && (
                                    <>Rekap ketidakhadiran santri <strong>per pertemuan</strong> pada mata pelajaran yang Anda ampu.</>
                                )}
                                {rekapScope === 'wali' && (
                                    <>
                                        Rekap rombel binaan <strong>{activeKelasLabel ?? '-'}</strong> · standar{' '}
                                        <strong>{aturan.jp_per_hari} JP/hari</strong>, absen{' '}
                                        <strong>&ge; {aturan.ambang_jp_tidak_masuk} JP</strong> = 1 hari raport.
                                    </>
                                )}
                                {rekapScope === 'admin' && (
                                    <>
                                        Rekap kehadiran seluruh santri · standar <strong>{aturan.jp_per_hari} JP/hari</strong>, absen{' '}
                                        <strong>&ge; {aturan.ambang_jp_tidak_masuk} JP</strong> = 1 hari raport.
                                    </>
                                )}
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center gap-1.5">
                            {canFillJurnal && rekapScope === 'pengampu' && (
                                <Link
                                    href={appUrl(
                                        `/kbm/jurnal?kelas_id=${activeKelasId && activeKelasId !== 'all' ? activeKelasId : ''}${activeKmId ? `&kelas_mata_pelajaran_id=${activeKmId}` : ''}`,
                                    )}
                                    className="inline-flex h-8 items-center rounded-lg border border-emerald-600 bg-emerald-50 px-2.5 text-[11px] font-semibold whitespace-nowrap text-emerald-800 hover:bg-emerald-100 dark:border-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300"
                                >
                                    + Isi Jurnal
                                </Link>
                            )}
                            <Link
                                href={appUrl(
                                    `/kbm/riwayat-jurnal?mode=${mode}&bulan=${bulan}&tahun=${tahun}${activeKelasId ? `&kelas_id=${activeKelasId}` : ''}${rekapScope === 'pengampu' && activeKmId ? `&kelas_mata_pelajaran_id=${activeKmId}` : ''}`,
                                )}
                                className="inline-flex h-8 items-center rounded-lg border border-slate-300 bg-white px-2.5 text-[11px] font-semibold whitespace-nowrap text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200"
                            >
                                Riwayat Jurnal
                            </Link>
                            {selectedSemester && (activeKelasId || santriRows.length > 0) && (
                                <a
                                    href={exportHref}
                                    className="inline-flex h-8 items-center rounded-lg border border-slate-300 bg-white px-2.5 text-[11px] font-semibold whitespace-nowrap text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200"
                                >
                                    Ekspor Excel
                                </a>
                            )}
                            {!isPengampuView && canSyncRaport && activeKelasId && activeKelasId !== 'all' && (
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

                    {/* Role-Specific Filter Strip (Semester otomatis aktif saat ini) */}
                    <section className="rounded-xl border border-slate-200 bg-white p-2.5 dark:border-[#1F2937] dark:bg-[#111827]">
                        <div className={`grid gap-2 ${getFilterGridClass()}`}>
                            {/* Admin: Kelas Filter ("Semua Kelas" + per kelas) */}
                            {rekapScope === 'admin' && (
                                <div>
                                    <label htmlFor="kr-kelas-admin" className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                        Kelas / Rombel
                                    </label>
                                    <select
                                        id="kr-kelas-admin"
                                        value={activeKelasId ? String(activeKelasId) : 'all'}
                                        onChange={(e) => navigateFilter({ kelas_id: e.target.value })}
                                        className="mt-0.5 h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                    >
                                        <option value="all">Semua Kelas</option>
                                        {kelasOptions.map((k) => (
                                            <option key={k.id} value={String(k.id)}>
                                                {k.nama_kelas} ({k.jenis_kelamin === 'P' ? 'Pi' : 'Pa'})
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            )}

                            {/* Wali Kelas: tampilkan dropdown Rombel HANYA jika mengampu > 1 kelas */}
                            {showWaliKelasDropdown && (
                                <div>
                                    <label htmlFor="kr-kelas-wali" className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                        Kelas Binaan
                                    </label>
                                    <select
                                        id="kr-kelas-wali"
                                        value={activeKelasId ? String(activeKelasId) : ''}
                                        onChange={(e) => navigateFilter({ kelas_id: e.target.value })}
                                        className="mt-0.5 h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                    >
                                        {kelasOptions.map((k) => (
                                            <option key={k.id} value={String(k.id)}>
                                                {k.nama_kelas} ({k.jenis_kelamin === 'P' ? 'Pi' : 'Pa'})
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            )}

                            {/* Periode (Bulanan / Satu Semester) untuk semua peran */}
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
                                <div>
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

                            {/* Pengampu Mapel: Rombel + Mapel yang diampu saja */}
                            {rekapScope === 'pengampu' && (
                                <>
                                    <div>
                                        <label htmlFor="kr-kelas-pengampu" className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                            Rombel
                                        </label>
                                        <select
                                            id="kr-kelas-pengampu"
                                            value={activeKelasId ? String(activeKelasId) : ''}
                                            onChange={(e) => navigateFilter({ kelas_id: e.target.value, kelas_mata_pelajaran_id: '' })}
                                            className="mt-0.5 h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                        >
                                            {kelasOptions.length === 0 ? (
                                                <option value="">Tidak ada rombel</option>
                                            ) : (
                                                kelasOptions.map((k) => (
                                                    <option key={k.id} value={String(k.id)}>
                                                        {k.nama_kelas} ({k.jenis_kelamin === 'P' ? 'Pi' : 'Pa'})
                                                    </option>
                                                ))
                                            )}
                                        </select>
                                    </div>

                                    <div>
                                        <label htmlFor="kr-mapel" className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                            Mapel
                                        </label>
                                        <select
                                            id="kr-mapel"
                                            value={String(activeKmId)}
                                            onChange={(e) => navigateFilter({ kelas_mata_pelajaran_id: e.target.value })}
                                            className="mt-0.5 h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                        >
                                            {mapelOptions.length === 0 ? (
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
                                </>
                            )}
                        </div>
                    </section>

                    {/* Inline Stat Pills */}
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

                    <section className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                            {santriRows.length === 0 ? (
                                <div className="p-6 text-center text-xs text-slate-500 dark:text-gray-400">
                                    {rekapScope === 'wali' && kelasOptions.length === 0
                                        ? 'Anda belum ditetapkan sebagai Wali Kelas pada semester aktif saat ini.'
                                        : rekapScope === 'pengampu' && kelasOptions.length === 0
                                            ? 'Anda belum diplot sebagai pengampu mata pelajaran pada semester aktif saat ini.'
                                            : 'Belum ada santri aktif atau data pertemuan pada filter ini.'}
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
                                                    <tr key={`${row.kelas_id ?? 'k'}-${row.santri_id}`} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                                        <td className="px-2 py-1.5 text-center font-mono text-[11px] text-slate-400">
                                                            {row.no}
                                                        </td>
                                                        <td className="px-2.5 py-1.5">
                                                            <div className="font-semibold text-slate-900 dark:text-white">{row.nama_lengkap}</div>
                                                            <div className="font-mono text-[10px] text-slate-400">
                                                                {row.nis}
                                                                {isAdminAllClasses && row.kelas_nama ? ` · ${row.kelas_nama}` : ''}
                                                            </div>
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
                </div>
            </ZenithShell>
        </>
    );
}
