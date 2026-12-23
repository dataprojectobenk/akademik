// resources/js/Pages/Kbm/RiwayatJurnal/Index.jsx
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import ZenithShell from '../../../Components/ZenithShell';
import { appUrl } from '../../../lib/url';

const STATUS_BADGE_MAP = {
    terlaksana: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300',
    tugas_mandiri: 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300',
    digabung: 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
};

const ABSEN_CHIP_MAP = {
    sakit: 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
    izin: 'bg-sky-50 text-sky-800 border-sky-200 dark:bg-sky-950/40 dark:text-sky-300 dark:border-sky-800/60',
    alpa: 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
    terlambat: 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700',
};

export default function RiwayatJurnalIndex({
    selectedSemester = null,
    periodeAktif = null,
    kelasOptions = [],
    activeKelasId = 'all',
    mapelOptions = [],
    activeKmId = 'all',
    mode = 'bulanan',
    bulan = 1,
    tahun = 2026,
    bulanOptions = [],
    search = '',
    jurnals = { data: [], links: [], total: 0, from: 0, to: 0, last_page: 1 },
    canFillJurnal = false,
}) {
    const { auth } = usePage().props;
    const user = auth?.user;
    const [searchText, setSearchText] = useState(search ?? '');

    const navigateFilter = (overrides = {}) => {
        const params = {
            mode: overrides.mode ?? mode,
            bulan: overrides.bulan ?? bulan,
            tahun: overrides.tahun ?? tahun,
            kelas_id: overrides.kelas_id !== undefined ? overrides.kelas_id : activeKelasId,
            kelas_mata_pelajaran_id: overrides.kelas_mata_pelajaran_id !== undefined ? overrides.kelas_mata_pelajaran_id : activeKmId,
        };

        const qVal = overrides.q !== undefined ? overrides.q : searchText;
        if (String(qVal).trim() !== '') {
            params.q = String(qVal).trim();
        }

        router.get(appUrl('/kbm/riwayat-jurnal'), params, {
            preserveState: true,
            replace: true,
        });
    };

    const rows = jurnals?.data ?? [];

    return (
        <>
            <Head title="Riwayat Jurnal Pembelajaran" />

            <ZenithShell
                activeNav="kbm-riwayat-jurnal"
                user={user}
                periodeLabel={
                    periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum Ada Periode'
                }
            >
                <div className="mx-auto max-w-7xl space-y-3">
                    {/* Compact Header */}
                    <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-2">
                                <h1 className="text-base font-bold tracking-tight text-slate-900 sm:text-lg dark:text-white">
                                    Riwayat Jurnal Pembelajaran
                                </h1>
                                <span className="rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[10px] font-semibold text-slate-600 dark:bg-gray-800 dark:text-gray-300">
                                    {jurnals?.total ?? 0} jurnal
                                </span>
                            </div>
                            <p className="mt-0.5 text-[11px] text-slate-500 dark:text-gray-400">
                                Catatan materi yang telah diajarkan, rencana pertemuan berikutnya, serta ringkasan kehadiran tiap sesi.
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center gap-1.5">
                            {canFillJurnal && (
                                <Link
                                    href={appUrl('/kbm/jurnal')}
                                    className="inline-flex h-8 items-center rounded-lg bg-[#0B1713] px-3 text-[11px] font-semibold whitespace-nowrap text-white hover:bg-[#162C24] dark:bg-emerald-500 dark:text-slate-950 dark:hover:bg-emerald-400"
                                >
                                    + Isi Jurnal Baru
                                </Link>
                            )}
                            <Link
                                href={appUrl('/kbm/rekap')}
                                className="inline-flex h-8 items-center rounded-lg border border-slate-300 bg-white px-2.5 text-[11px] font-semibold whitespace-nowrap text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200"
                            >
                                Rekap Absensi &rarr;
                            </Link>
                        </div>
                    </div>

                    {/* Compact Filter Card */}
                    <section className="rounded-xl border border-slate-200 bg-white p-2.5 dark:border-[#1F2937] dark:bg-[#111827]">
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                navigateFilter();
                            }}
                            className="grid grid-cols-2 gap-2 md:grid-cols-6"
                        >
                            <div>
                                <label htmlFor="rj-mode" className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                    Periode
                                </label>
                                <select
                                    id="rj-mode"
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
                                    <label htmlFor="rj-bulan" className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                        Bulan
                                    </label>
                                    <select
                                        id="rj-bulan"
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
                                <label htmlFor="rj-kelas" className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                    Rombel
                                </label>
                                <select
                                    id="rj-kelas"
                                    value={String(activeKelasId)}
                                    onChange={(e) => navigateFilter({ kelas_id: e.target.value, kelas_mata_pelajaran_id: 'all' })}
                                    className="mt-0.5 h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    <option value="all">Semua Rombel</option>
                                    {kelasOptions.map((k) => (
                                        <option key={k.id} value={String(k.id)}>
                                            {k.nama_kelas} ({k.jenis_kelamin === 'P' ? 'Pi' : 'Pa'})
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label htmlFor="rj-mapel" className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                    Mapel
                                </label>
                                <select
                                    id="rj-mapel"
                                    value={String(activeKmId)}
                                    onChange={(e) => navigateFilter({ kelas_mata_pelajaran_id: e.target.value })}
                                    className="mt-0.5 h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    <option value="all">Semua Mapel</option>
                                    {mapelOptions.map((m) => (
                                        <option key={m.id} value={String(m.id)}>
                                            {m.label}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div className={mode === 'bulanan' ? 'col-span-2' : 'col-span-2 md:col-span-3'}>
                                <label htmlFor="rj-search" className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                    Cari Materi / Rencana
                                </label>
                                <div className="mt-0.5 flex gap-1.5">
                                    <input
                                        id="rj-search"
                                        type="search"
                                        value={searchText}
                                        onChange={(e) => setSearchText(e.target.value)}
                                        placeholder="Kata kunci materi atau rencana..."
                                        className="h-8 flex-1 rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-900 placeholder:text-slate-400 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                    />
                                    <button
                                        type="submit"
                                        className="h-8 shrink-0 rounded-lg bg-slate-900 px-3 text-xs font-semibold text-white hover:bg-slate-800 dark:bg-emerald-500 dark:text-slate-950"
                                    >
                                        Cari
                                    </button>
                                </div>
                            </div>
                        </form>
                    </section>

                    {rows.length === 0 ? (
                        <div className="rounded-xl border border-slate-200 bg-white p-8 text-center text-xs text-slate-500 dark:border-[#1F2937] dark:bg-[#111827] dark:text-gray-400">
                            Belum ada catatan jurnal pembelajaran yang sesuai dengan filter periode ini.
                        </div>
                    ) : (
                        <>
                            {/* Mobile: Card View (< md) */}
                            <div className="space-y-2.5 md:hidden">
                                {rows.map((j) => (
                                    <article
                                        key={j.id}
                                        className="space-y-2 rounded-xl border border-slate-200 bg-white p-3 text-xs dark:border-[#1F2937] dark:bg-[#111827]"
                                    >
                                        <div className="flex items-start justify-between gap-2">
                                            <div className="min-w-0">
                                                <div className="flex flex-wrap items-center gap-1.5">
                                                    <span className="font-mono text-[11px] font-bold text-slate-900 dark:text-white">
                                                        {j.tanggal_label}
                                                    </span>
                                                    <span className="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-slate-700 dark:bg-gray-800 dark:text-gray-300">
                                                        Pert. #{j.pertemuan_ke} · JP {j.jam_ke_mulai}–{j.jam_ke_selesai}
                                                    </span>
                                                </div>
                                                <div className="mt-1 font-semibold text-emerald-700 dark:text-emerald-400">
                                                    {j.mapel_nama}{' '}
                                                    <span className="font-normal text-slate-500 dark:text-gray-400">
                                                        · {j.kelas_nama}
                                                    </span>
                                                </div>
                                            </div>
                                            <span
                                                className={`shrink-0 rounded-full border px-2 py-0.5 text-[10px] font-semibold ${
                                                    STATUS_BADGE_MAP[j.status_pertemuan] ?? 'border-slate-200 bg-slate-50 text-slate-700'
                                                }`}
                                            >
                                                {j.status_label}
                                            </span>
                                        </div>

                                        <div className="space-y-1 rounded-lg bg-slate-50/80 p-2 dark:bg-[#0B0F17]">
                                            <p className="text-[11px] leading-relaxed text-slate-800 dark:text-gray-200">
                                                <strong className="text-slate-900 dark:text-white">Materi:</strong> {j.materi_diajarkan}
                                            </p>
                                            {j.rencana_pertemuan_berikutnya && (
                                                <p className="text-[11px] leading-relaxed text-slate-600 dark:text-gray-400">
                                                    <strong className="text-slate-800 dark:text-gray-200">Rencana:</strong> {j.rencana_pertemuan_berikutnya}
                                                </p>
                                            )}
                                        </div>

                                        <div className="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                                            <div className="flex flex-wrap items-center gap-1">
                                                <span className="font-mono text-[11px] font-semibold text-slate-700 dark:text-gray-300">
                                                    Hadir {j.jumlah_hadir}/{j.total_santri_aktif}
                                                </span>
                                                {j.ketidakhadiran_list?.slice(0, 3).map((kh) => (
                                                    <span
                                                        key={kh.santri_id}
                                                        className={`rounded border px-1.5 py-0.5 text-[10px] ${
                                                            ABSEN_CHIP_MAP[kh.status] ?? 'border-slate-200 bg-slate-50 text-slate-700'
                                                        }`}
                                                    >
                                                        {kh.nama_lengkap.split(' ')[0]} ({kh.status_label})
                                                    </span>
                                                ))}
                                                {(j.ketidakhadiran_list?.length ?? 0) > 3 && (
                                                    <span className="text-[10px] text-slate-400">
                                                        +{j.ketidakhadiran_list.length - 3} lainnya
                                                    </span>
                                                )}
                                            </div>

                                            {j.can_edit && (
                                                <Link
                                                    href={appUrl(
                                                        `/kbm/jurnal?kelas_id=${j.kelas_id}&kelas_mata_pelajaran_id=${j.kelas_mata_pelajaran_id}&edit_jurnal_id=${j.id}`,
                                                    )}
                                                    className="rounded border border-slate-200 px-2 py-0.5 text-[11px] font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-300"
                                                >
                                                    Edit
                                                </Link>
                                            )}
                                        </div>
                                    </article>
                                ))}
                            </div>

                            {/* HD Desktop+: Table View (>= md) */}
                            <section className="hidden overflow-hidden rounded-xl border border-slate-200 bg-white md:block dark:border-[#1F2937] dark:bg-[#111827]">
                                <div className="overflow-x-auto">
                                    <table className="w-full border-collapse text-left text-xs">
                                        <thead className="bg-slate-50 dark:bg-[#0B0F17]">
                                            <tr className="border-b border-slate-200 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:border-gray-800 dark:text-gray-400">
                                                <th className="px-3.5 py-2.5 whitespace-nowrap">Tanggal &amp; JP</th>
                                                <th className="px-3.5 py-2.5 whitespace-nowrap">Mapel &amp; Rombel</th>
                                                <th className="px-3.5 py-2.5">Materi Diajarkan</th>
                                                <th className="px-3.5 py-2.5">Rencana Pertemuan Berikutnya</th>
                                                <th className="px-3.5 py-2.5 whitespace-nowrap">Kehadiran</th>
                                                <th className="px-3.5 py-2.5 text-right whitespace-nowrap">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100 text-slate-700 dark:divide-gray-800 dark:text-gray-300">
                                            {rows.map((j) => (
                                                <tr key={j.id} className="align-top hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                                    <td className="px-3.5 py-2.5 whitespace-nowrap">
                                                        <div className="font-mono font-bold text-slate-900 dark:text-white">
                                                            {j.tanggal_label}
                                                        </div>
                                                        <div className="mt-0.5 font-mono text-[11px] text-slate-500 dark:text-gray-400">
                                                            Pert. #{j.pertemuan_ke} · JP {j.jam_ke_mulai}–{j.jam_ke_selesai} ({j.jumlah_jp} JP)
                                                        </div>
                                                        <span
                                                            className={`mt-1 inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold ${
                                                                STATUS_BADGE_MAP[j.status_pertemuan] ?? 'border-slate-200 bg-slate-50 text-slate-700'
                                                            }`}
                                                        >
                                                            {j.status_label}
                                                        </span>
                                                    </td>
                                                    <td className="px-3.5 py-2.5 whitespace-nowrap">
                                                        <div className="font-semibold text-emerald-700 dark:text-emerald-400">
                                                            {j.mapel_nama}
                                                        </div>
                                                        <div className="mt-0.5 text-[11px] font-medium text-slate-700 dark:text-gray-300">
                                                            {j.kelas_nama}
                                                        </div>
                                                        <div className="mt-0.5 text-[10px] text-slate-400 dark:text-gray-500">
                                                            {j.guru_nama}
                                                        </div>
                                                    </td>
                                                    <td className="max-w-xs px-3.5 py-2.5 leading-relaxed text-slate-800 dark:text-gray-200">
                                                        {j.materi_diajarkan}
                                                    </td>
                                                    <td className="max-w-xs px-3.5 py-2.5 leading-relaxed text-slate-600 dark:text-gray-400">
                                                        {j.rencana_pertemuan_berikutnya || '-'}
                                                    </td>
                                                    <td className="px-3.5 py-2.5">
                                                        <div className="font-mono font-semibold whitespace-nowrap text-slate-800 dark:text-gray-200">
                                                            {j.jumlah_hadir}/{j.total_santri_aktif} Hadir
                                                        </div>
                                                        {j.ketidakhadiran_list?.length > 0 ? (
                                                            <div className="mt-1 flex flex-wrap gap-1">
                                                                {j.ketidakhadiran_list.map((kh) => (
                                                                    <span
                                                                        key={kh.santri_id}
                                                                        className={`rounded border px-1.5 py-0.5 text-[10px] ${
                                                                            ABSEN_CHIP_MAP[kh.status] ?? 'border-slate-200 bg-slate-50 text-slate-700'
                                                                        }`}
                                                                    >
                                                                        {kh.nama_lengkap} ({kh.status_label})
                                                                    </span>
                                                                ))}
                                                            </div>
                                                        ) : (
                                                            <div className="mt-0.5 text-[10px] text-emerald-600 dark:text-emerald-400">
                                                                Nihil tidak hadir
                                                            </div>
                                                        )}
                                                    </td>
                                                    <td className="px-3.5 py-2.5 text-right whitespace-nowrap">
                                                        {j.can_edit ? (
                                                            <Link
                                                                href={appUrl(
                                                                    `/kbm/jurnal?kelas_id=${j.kelas_id}&kelas_mata_pelajaran_id=${j.kelas_mata_pelajaran_id}&edit_jurnal_id=${j.id}`,
                                                                )}
                                                                className="inline-flex rounded border border-slate-200 px-2.5 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
                                                            >
                                                                Edit
                                                            </Link>
                                                        ) : (
                                                            <span className="text-[11px] text-slate-400">-</span>
                                                        )}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </section>

                            {/* Compact Pagination */}
                            {jurnals?.last_page > 1 && (
                                <nav aria-label="Navigasi halaman riwayat jurnal" className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-[11px] text-slate-500 dark:border-[#1F2937] dark:bg-[#111827] dark:text-gray-400">
                                    <span>
                                        Menampilkan <strong className="font-mono text-slate-700 dark:text-gray-200">{jurnals.from ?? 0}</strong>–
                                        <strong className="font-mono text-slate-700 dark:text-gray-200">{jurnals.to ?? 0}</strong> dari{' '}
                                        <strong className="font-mono text-slate-700 dark:text-gray-200">{jurnals.total ?? 0}</strong> jurnal
                                    </span>
                                    <div className="flex flex-wrap items-center gap-1">
                                        {jurnals.links.map((link, idx) => (
                                            <button
                                                key={idx}
                                                type="button"
                                                disabled={!link.url || link.active}
                                                onClick={() => link.url && router.visit(link.url, { preserveState: true, preserveScroll: true })}
                                                dangerouslySetInnerHTML={{ __html: link.label }}
                                                className={`min-h-7 rounded border px-2 text-[11px] transition-colors ${
                                                    link.active
                                                        ? 'border-emerald-600 bg-emerald-600 font-semibold text-white'
                                                        : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 disabled:opacity-40 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-300'
                                                }`}
                                            />
                                        ))}
                                    </div>
                                </nav>
                            )}
                        </>
                    )}
                </div>
            </ZenithShell>
        </>
    );
}
