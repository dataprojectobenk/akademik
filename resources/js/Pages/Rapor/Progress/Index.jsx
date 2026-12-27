// resources/js/Pages/Rapor/Progress/Index.jsx
import { Head, Link, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import ZenithShell from '../../../Components/ZenithShell';
import { appUrl } from '../../../lib/url';

const STATUS_BADGE = {
    belum_mulai: {
        label: 'Belum Mulai',
        cls: 'border-slate-200 bg-slate-100 text-slate-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300',
    },
    proses: {
        label: 'Proses',
        cls: 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
    },
    selesai: {
        label: 'Selesai',
        cls: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300',
    },
    terkunci: {
        label: 'Terkunci',
        cls: 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300',
    },
};

export default function ProgressRaporIndex({
    periodeAktif = null,
    scopeLabel = "Seluruh Rombel Ma'had",
    stats = {},
    kelasList = [],
    mapelProgress = [],
    permissions = {},
}) {
    const { auth } = usePage().props;
    const user = auth?.user;

    const [filterKelasId, setFilterKelasId] = useState('all');
    const [filterStatus, setFilterStatus] = useState('all');
    const [searchQuery, setSearchQuery] = useState('');

    const mapelRate = stats.total_mapel > 0
        ? Math.round((stats.mapel_selesai / stats.total_mapel) * 100)
        : 0;

    const filteredMapel = useMemo(() => {
        const q = searchQuery.trim().toLowerCase();
        return mapelProgress.filter((item) => {
            if (filterKelasId !== 'all' && Number(item.kelas_id) !== Number(filterKelasId)) {
                return false;
            }
            if (filterStatus === 'selesai' && !['selesai', 'terkunci'].includes(item.status_input)) {
                return false;
            }
            if (filterStatus !== 'all' && filterStatus !== 'selesai' && item.status_input !== filterStatus) {
                return false;
            }
            if (q) {
                const hay = `${item.kelas} ${item.nama} ${item.pengampu}`.toLowerCase();
                if (!hay.includes(q)) {
                    return false;
                }
            }
            return true;
        });
    }, [mapelProgress, filterKelasId, filterStatus, searchQuery]);

    return (
        <>
            <Head title="Progress E-Rapor" />

            <ZenithShell
                activeNav="rapor-progress"
                user={user}
                periodeLabel={
                    periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum Ada Periode'
                }
                searchQuery={searchQuery}
                onSearchChange={setSearchQuery}
            >
                <div className="mx-auto max-w-7xl space-y-6">
                    {/* Header */}
                    <div className="flex flex-col gap-4 border-b border-slate-200 pb-5 sm:flex-row sm:items-end sm:justify-between dark:border-[#1F2937]">
                        <div>
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
                                    {scopeLabel}
                                </span>
                                {periodeAktif?.is_locked && (
                                    <span className="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700 dark:bg-amber-950/50 dark:text-amber-300">
                                        Periode Terkunci
                                    </span>
                                )}
                            </div>
                            <h1 className="mt-1.5 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl dark:text-white">
                                Progress E-Rapor Akademik
                            </h1>
                            <p className="mt-1 text-xs text-slate-500 dark:text-gray-400">
                                Pemantauan ketuntasan nilai mata pelajaran, sikap &amp; perilaku, ekskul, catatan asatidz, dan kesiapan cetak rapor.
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            {permissions.can_cetak && (
                                <Link
                                    href={appUrl('/rapor/cetak')}
                                    className="inline-flex min-h-9 items-center gap-1.5 rounded-lg bg-[#0B1713] px-3.5 text-xs font-semibold text-white transition-colors hover:bg-[#162C24] dark:bg-emerald-500 dark:text-slate-950 dark:hover:bg-emerald-400"
                                >
                                    <span>Buka Cetak E-Rapor</span>
                                </Link>
                            )}
                            <Link
                                href={appUrl('/dashboard')}
                                className="inline-flex min-h-9 items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200 dark:hover:bg-gray-800"
                            >
                                Kembali ke Beranda
                            </Link>
                        </div>
                    </div>

                    {/* KPI Summary */}
                    <section aria-label="Ringkasan Progress E-Rapor" className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                            <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                Rombel &amp; Santri
                            </p>
                            <p className="mt-2 font-mono text-2xl font-bold tabular-nums text-slate-900 dark:text-white">
                                {stats.total_kelas ?? 0}{' '}
                                <span className="text-sm font-normal text-slate-400 dark:text-gray-500">
                                    Rombel · {stats.total_santri ?? 0} Santri
                                </span>
                            </p>
                            <p className="mt-1 text-xs text-slate-500 dark:text-gray-400">
                                Dalam cakupan pemantauan Anda
                            </p>
                        </div>

                        <div className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="flex items-center justify-between">
                                <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                    Mapel Selesai Input
                                </p>
                                <span className="font-mono text-xs font-bold text-emerald-700 dark:text-emerald-400">
                                    {mapelRate}%
                                </span>
                            </div>
                            <p className="mt-2 font-mono text-2xl font-bold tabular-nums text-slate-900 dark:text-white">
                                {stats.mapel_selesai ?? 0}
                                <span className="text-base font-normal text-slate-400 dark:text-gray-500">
                                    {' '}/ {stats.total_mapel ?? 0}
                                </span>
                            </p>
                            <div className="mt-2.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-gray-800">
                                <div
                                    className="h-full rounded-full bg-emerald-600 transition-all duration-300 dark:bg-emerald-500"
                                    style={{ width: `${mapelRate}%` }}
                                />
                            </div>
                        </div>

                        <div className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                            <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                Rata-rata Kesiapan
                            </p>
                            <p className="mt-2 font-mono text-2xl font-bold tabular-nums text-slate-900 dark:text-white">
                                {stats.rata_rata_kesiapan ?? 0}%
                            </p>
                            <p className="mt-1 text-xs text-slate-500 dark:text-gray-400">
                                Gabungan nilai mapel, sikap &amp; catatan
                            </p>
                        </div>

                        <div className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                            <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                Raport Final / Terbit
                            </p>
                            <p className="mt-2 font-mono text-2xl font-bold tabular-nums text-slate-900 dark:text-white">
                                {(stats.raport_final ?? 0) + (stats.raport_published ?? 0)}
                                <span className="text-sm font-normal text-slate-400 dark:text-gray-500">
                                    {' '}({stats.raport_published ?? 0} terbit)
                                </span>
                            </p>
                            <p className="mt-1 text-xs text-slate-500 dark:text-gray-400">
                                Dari {stats.total_santri ?? 0} raport santri
                            </p>
                        </div>
                    </section>

                    {/* Kesiapan per Rombel */}
                    <section aria-label="Kesiapan per Rombel" className="space-y-3">
                        <div className="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h2 className="text-sm font-bold text-slate-900 dark:text-white">
                                    Kesiapan Kelengkapan E-Rapor per Rombel
                                </h2>
                                <p className="text-xs text-slate-500 dark:text-gray-400">
                                    Klik tombol filter kelas untuk menyoroti daftar mata pelajaran pada rombel tertentu.
                                </p>
                            </div>
                            {filterKelasId !== 'all' && (
                                <button
                                    type="button"
                                    onClick={() => setFilterKelasId('all')}
                                    className="self-start text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400"
                                >
                                    Tampilkan Semua Rombel
                                </button>
                            )}
                        </div>

                        {kelasList.length === 0 ? (
                            <div className="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-center text-xs text-slate-500 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-400">
                                Belum ada rombel aktif dalam cakupan akses Anda pada periode ini.
                            </div>
                        ) : (
                            <>
                                {/* Mobile Cards */}
                                <div className="grid grid-cols-1 gap-3 md:hidden">
                                    {kelasList.map((kelas) => {
                                        const isSelected = filterKelasId === String(kelas.id);
                                        return (
                                            <div
                                                key={kelas.id}
                                                className={`rounded-xl border bg-white p-4 dark:bg-[#111827] ${
                                                    isSelected
                                                        ? 'border-emerald-500 ring-1 ring-emerald-500/20'
                                                        : 'border-slate-200 dark:border-[#1F2937]'
                                                }`}
                                            >
                                                <div className="flex items-start justify-between gap-2">
                                                    <div>
                                                        <span className="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-slate-600 dark:bg-gray-800 dark:text-gray-300">
                                                            {kelas.jenjang}
                                                        </span>
                                                        <h3 className="mt-1 text-sm font-bold text-slate-900 dark:text-white">
                                                            {kelas.nama_kelas}
                                                        </h3>
                                                        <p className="text-xs text-slate-500 dark:text-gray-400">
                                                            Wali: {kelas.wali_kelas} · {kelas.santri_count} santri
                                                        </p>
                                                    </div>
                                                    <span className="font-mono text-sm font-bold text-emerald-700 dark:text-emerald-400">
                                                        {kelas.readiness_percent}%
                                                    </span>
                                                </div>

                                                <div className="mt-3 grid grid-cols-2 gap-2 text-[11px] text-slate-600 dark:text-gray-300">
                                                    <div>Mapel: <span className="font-mono font-semibold">{kelas.mapel_selesai}/{kelas.mapel_total}</span></div>
                                                    <div>Sikap: <span className="font-mono font-semibold">{kelas.sikap_complete}/{kelas.santri_count}</span></div>
                                                    <div>Ekskul: <span className="font-mono font-semibold">{kelas.ekskul_filled}/{kelas.santri_count}</span></div>
                                                    <div>Catatan: <span className="font-mono font-semibold">{kelas.catatan_filled}/{kelas.santri_count}</span></div>
                                                </div>

                                                <div className="mt-3 flex items-center gap-2 border-t border-slate-100 pt-3 dark:border-gray-800">
                                                    <button
                                                        type="button"
                                                        onClick={() => setFilterKelasId((prev) => (prev === String(kelas.id) ? 'all' : String(kelas.id)))}
                                                        className="flex-1 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 dark:border-gray-700 dark:text-gray-200"
                                                    >
                                                        {isSelected ? 'Reset Filter' : 'Filter Mapel'}
                                                    </button>
                                                    {permissions.can_cetak && (
                                                        <Link
                                                            href={appUrl(`/rapor/cetak?kelas_id=${kelas.id}`)}
                                                            className="flex-1 rounded-lg bg-slate-900 px-3 py-1.5 text-center text-xs font-semibold text-white dark:bg-emerald-500 dark:text-slate-950"
                                                        >
                                                            Cetak
                                                        </Link>
                                                    )}
                                                </div>
                                            </div>
                                        );
                                    })}
                                </div>

                                {/* Desktop / HD+ Table */}
                                <div className="hidden overflow-hidden rounded-xl border border-slate-200 bg-white md:block dark:border-[#1F2937] dark:bg-[#111827]">
                                    <div className="overflow-x-auto">
                                        <table className="w-full border-collapse text-left text-xs">
                                            <thead className="bg-slate-50 dark:bg-[#0B0F17]">
                                                <tr className="border-b border-slate-200 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:border-gray-800 dark:text-gray-400">
                                                    <th scope="col" className="px-4 py-3">Rombel &amp; Wali Kelas</th>
                                                    <th scope="col" className="px-3 py-3 text-right">Santri</th>
                                                    <th scope="col" className="px-3 py-3 text-right">Mapel Tuntas</th>
                                                    <th scope="col" className="px-3 py-3 text-right">Sikap</th>
                                                    <th scope="col" className="px-3 py-3 text-right">Ekskul</th>
                                                    <th scope="col" className="px-3 py-3 text-right">Catatan</th>
                                                    <th scope="col" className="px-3 py-3 text-right">Final / Terbit</th>
                                                    <th scope="col" className="px-3 py-3 text-right">Kesiapan</th>
                                                    <th scope="col" className="px-4 py-3 text-right">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-slate-100 text-slate-700 dark:divide-gray-800 dark:text-gray-300">
                                                {kelasList.map((kelas) => {
                                                    const isSelected = filterKelasId === String(kelas.id);
                                                    return (
                                                        <tr
                                                            key={kelas.id}
                                                            className={isSelected ? 'bg-emerald-50/40 dark:bg-emerald-950/20' : 'hover:bg-slate-50/70 dark:hover:bg-gray-800/40'}
                                                        >
                                                            <td className="px-4 py-3">
                                                                <div className="flex items-center gap-2">
                                                                    <span className="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase text-slate-600 dark:bg-gray-800 dark:text-gray-300">
                                                                        {kelas.jenjang}
                                                                    </span>
                                                                    <span className="font-semibold text-slate-900 dark:text-white">
                                                                        {kelas.nama_kelas}
                                                                    </span>
                                                                </div>
                                                                <p className="mt-0.5 text-[11px] text-slate-500 dark:text-gray-400">
                                                                    {kelas.wali_kelas}
                                                                </p>
                                                            </td>
                                                            <td className="px-3 py-3 text-right font-mono tabular-nums">{kelas.santri_count}</td>
                                                            <td className="px-3 py-3 text-right font-mono tabular-nums">
                                                                {kelas.mapel_selesai}/{kelas.mapel_total}
                                                            </td>
                                                            <td className="px-3 py-3 text-right font-mono tabular-nums">
                                                                {kelas.sikap_complete}/{kelas.santri_count}
                                                            </td>
                                                            <td className="px-3 py-3 text-right font-mono tabular-nums">
                                                                {kelas.ekskul_filled}/{kelas.santri_count}
                                                            </td>
                                                            <td className="px-3 py-3 text-right font-mono tabular-nums">
                                                                {kelas.catatan_filled}/{kelas.santri_count}
                                                            </td>
                                                            <td className="px-3 py-3 text-right font-mono tabular-nums">
                                                                <span className="text-emerald-700 dark:text-emerald-400">
                                                                    {kelas.final_count + kelas.published_count}
                                                                </span>
                                                                /{kelas.santri_count}
                                                            </td>
                                                            <td className="px-3 py-3 text-right font-mono font-bold tabular-nums text-slate-900 dark:text-white">
                                                                {kelas.readiness_percent}%
                                                            </td>
                                                            <td className="px-4 py-3 text-right whitespace-nowrap">
                                                                <div className="inline-flex items-center gap-1.5">
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => setFilterKelasId((prev) => (prev === String(kelas.id) ? 'all' : String(kelas.id)))}
                                                                        className={`rounded-md border px-2.5 py-1 text-[11px] font-medium ${
                                                                            isSelected
                                                                                ? 'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300'
                                                                                : 'border-slate-200 text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800'
                                                                        }`}
                                                                    >
                                                                        {isSelected ? 'Terfilter' : 'Filter'}
                                                                    </button>
                                                                    {permissions.can_cetak && (
                                                                        <Link
                                                                            href={appUrl(`/rapor/cetak?kelas_id=${kelas.id}`)}
                                                                            className="rounded-md bg-slate-900 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-slate-800 dark:bg-emerald-500 dark:text-slate-950 dark:hover:bg-emerald-400"
                                                                        >
                                                                            Cetak
                                                                        </Link>
                                                                    )}
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    );
                                                })}
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </>
                        )}
                    </section>

                    {/* Daftar Progres Mata Pelajaran */}
                    <section className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                        <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h2 className="text-sm font-bold text-slate-900 dark:text-white">
                                    Progres Input Nilai per Mata Pelajaran
                                </h2>
                                <p className="text-xs text-slate-500 dark:text-gray-400">
                                    Menampilkan {filteredMapel.length} dari {mapelProgress.length} mata pelajaran pada periode aktif.
                                </p>
                            </div>

                            <div className="flex flex-wrap items-center gap-2">
                                <input
                                    type="search"
                                    value={searchQuery}
                                    onChange={(e) => setSearchQuery(e.target.value)}
                                    placeholder="Cari mapel / pengampu..."
                                    aria-label="Cari mata pelajaran atau pengampu"
                                    className="h-8 rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-xs text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-200"
                                />

                                {kelasList.length > 1 && (
                                    <select
                                        aria-label="Filter mata pelajaran berdasarkan kelas"
                                        value={filterKelasId}
                                        onChange={(e) => setFilterKelasId(e.target.value)}
                                        className="h-8 rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-xs font-medium text-slate-700 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-200"
                                    >
                                        <option value="all">Semua Kelas</option>
                                        {kelasList.map((k) => (
                                            <option key={k.id} value={String(k.id)}>
                                                {k.nama_kelas}
                                            </option>
                                        ))}
                                    </select>
                                )}

                                <div
                                    role="group"
                                    aria-label="Filter status input nilai"
                                    className="flex items-center rounded-lg border border-slate-200 bg-slate-50 p-0.5 dark:border-gray-700 dark:bg-[#0B0F17]"
                                >
                                    {[
                                        { id: 'all', label: 'Semua' },
                                        { id: 'belum_mulai', label: 'Belum' },
                                        { id: 'proses', label: 'Proses' },
                                        { id: 'selesai', label: 'Selesai' },
                                    ].map((tab) => (
                                        <button
                                            key={tab.id}
                                            type="button"
                                            onClick={() => setFilterStatus(tab.id)}
                                            aria-pressed={filterStatus === tab.id}
                                            className={`rounded-md px-2.5 py-1 text-[11px] font-medium transition-colors ${
                                                filterStatus === tab.id
                                                    ? 'bg-white text-slate-900 shadow-xs dark:bg-[#1F2937] dark:text-white'
                                                    : 'text-slate-500 hover:text-slate-800 dark:text-gray-400 dark:hover:text-gray-200'
                                            }`}
                                        >
                                            {tab.label}
                                        </button>
                                    ))}
                                </div>
                            </div>
                        </div>

                        <div
                            tabIndex={0}
                            role="region"
                            aria-labelledby="progress-rapor-mapel-caption"
                            className="mt-4 max-h-112 overflow-auto rounded-lg border border-slate-100 dark:border-gray-800"
                        >
                            <table className="w-full border-collapse text-left text-xs">
                                <caption id="progress-rapor-mapel-caption" className="sr-only">
                                    Progres pengisian nilai mata pelajaran e-rapor
                                </caption>
                                <thead className="sticky top-0 z-10 bg-slate-50 dark:bg-[#0B0F17]">
                                    <tr className="border-b border-slate-200 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:border-gray-800 dark:text-gray-400">
                                        <th scope="col" className="px-3 py-2.5">Kelas</th>
                                        <th scope="col" className="px-3 py-2.5">Mata Pelajaran</th>
                                        <th scope="col" className="px-3 py-2.5">Pengampu</th>
                                        <th scope="col" className="px-3 py-2.5 text-right">KKM</th>
                                        <th scope="col" className="px-3 py-2.5 text-right">Nilai Terisi</th>
                                        <th scope="col" className="px-3 py-2.5 text-right">Remedial</th>
                                        <th scope="col" className="px-3 py-2.5 text-right">Status</th>
                                        {permissions.can_entry_nilai && (
                                            <th scope="col" className="px-3 py-2.5 text-right">Aksi</th>
                                        )}
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100 text-slate-700 dark:divide-gray-800 dark:text-gray-300">
                                    {filteredMapel.length === 0 ? (
                                        <tr>
                                            <td
                                                colSpan={permissions.can_entry_nilai ? 8 : 7}
                                                className="px-3 py-8 text-center text-slate-400 dark:text-gray-500"
                                            >
                                                Tidak ada mata pelajaran yang cocok dengan filter aktif.
                                            </td>
                                        </tr>
                                    ) : (
                                        filteredMapel.map((item) => {
                                            const badge = STATUS_BADGE[item.status_input] ?? STATUS_BADGE.belum_mulai;
                                            return (
                                                <tr key={item.id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                                    <td className="px-3 py-2.5 font-medium whitespace-nowrap">{item.kelas}</td>
                                                    <td className="px-3 py-2.5">
                                                        <span className="font-semibold text-slate-900 dark:text-white">{item.nama}</span>
                                                        <span className="ml-1.5 text-[10px] text-slate-400">({item.kategori})</span>
                                                    </td>
                                                    <td className="px-3 py-2.5">{item.pengampu}</td>
                                                    <td className="px-3 py-2.5 text-right font-mono tabular-nums">{item.kkm}</td>
                                                    <td className="px-3 py-2.5 text-right font-mono tabular-nums">
                                                        {item.na_filled}/{item.total_santri}
                                                    </td>
                                                    <td className="px-3 py-2.5 text-right font-mono tabular-nums">
                                                        {item.remedial_pending > 0 ? (
                                                            <span className="font-semibold text-amber-700 dark:text-amber-400">
                                                                {item.remedial_pending}
                                                            </span>
                                                        ) : (
                                                            '0'
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-2.5 text-right whitespace-nowrap">
                                                        <span className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold ${badge.cls}`}>
                                                            {badge.label}
                                                        </span>
                                                    </td>
                                                    {permissions.can_entry_nilai && (
                                                        <td className="px-3 py-2.5 text-right whitespace-nowrap">
                                                            <Link
                                                                href={appUrl(`/rapor/nilai?kelas_id=${item.kelas_id}`)}
                                                                className="text-[11px] font-semibold text-emerald-700 hover:underline dark:text-emerald-400"
                                                            >
                                                                Leger &rarr;
                                                            </Link>
                                                        </td>
                                                    )}
                                                </tr>
                                            );
                                        })
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>
            </ZenithShell>
        </>
    );
}
