// resources/js/Pages/Tahfidz/Progress/Index.jsx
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
        label: 'Berjalan',
        cls: 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
    },
    siap_final: {
        label: 'Siap Final',
        cls: 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300',
    },
    selesai: {
        label: 'Final / Terbit',
        cls: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300',
    },
};

export default function TahfidzProgressIndex({
    periodeAktif = null,
    stats = {},
    mustawaSummary = [],
    halaqahProgress = [],
    permissions = {},
}) {
    const { auth } = usePage().props;
    const user = auth?.user;

    const [filterMustawaId, setFilterMustawaId] = useState('all');
    const [filterGender, setFilterGender] = useState('all');
    const [filterStatus, setFilterStatus] = useState('all');
    const [searchQuery, setSearchQuery] = useState('');

    const filteredHalaqah = useMemo(() => {
        const q = searchQuery.trim().toLowerCase();
        return halaqahProgress.filter((item) => {
            if (filterMustawaId !== 'all' && Number(item.mustawa_id) !== Number(filterMustawaId)) {
                return false;
            }
            if (filterGender !== 'all' && item.jenis_kelamin !== filterGender) {
                return false;
            }
            if (filterStatus !== 'all' && item.status_kesiapan !== filterStatus) {
                return false;
            }
            if (q) {
                const hay = `${item.nama_halaqah} ${item.muhaffizh_nama} ${item.mustawa_nama}`.toLowerCase();
                if (!hay.includes(q)) {
                    return false;
                }
            }
            return true;
        });
    }, [halaqahProgress, filterMustawaId, filterGender, filterStatus, searchQuery]);

    const finalPublishedTotal = (stats.raport_final ?? 0) + (stats.raport_published ?? 0);

    return (
        <>
            <Head title="Progress Rapot Tahfidz" />

            <ZenithShell
                activeNav="tahfidz-progress"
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
                                    Monitoring Program Al-Qur&apos;an
                                </span>
                                {periodeAktif?.is_locked && (
                                    <span className="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700 dark:bg-amber-950/50 dark:text-amber-300">
                                        Periode Terkunci
                                    </span>
                                )}
                            </div>
                            <h1 className="mt-1.5 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl dark:text-white">
                                Progress Rapot Tahfidz &amp; Tahsin
                            </h1>
                            <p className="mt-1 text-xs text-slate-500 dark:text-gray-400">
                                Rekap keaktifan setoran, ketuntasan penilaian Mustawa 1–6, kehadiran bulanan, dan status finalisasi raport halaqah.
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            {permissions.can_cetak && (
                                <Link
                                    href={appUrl('/tahfidz/cetak')}
                                    className="inline-flex min-h-9 items-center rounded-lg bg-[#0B1713] px-3.5 text-xs font-semibold text-white transition-colors hover:bg-[#162C24] dark:bg-emerald-500 dark:text-slate-950 dark:hover:bg-emerald-400"
                                >
                                    Cetak Raport Tahfidz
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
                    <section aria-label="Ringkasan Progress Tahfidz" className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                            <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                Halaqah &amp; Santri
                            </p>
                            <p className="mt-2 font-mono text-2xl font-bold tabular-nums text-slate-900 dark:text-white">
                                {stats.total_halaqah ?? 0}{' '}
                                <span className="text-sm font-normal text-slate-400 dark:text-gray-500">
                                    Halaqah · {stats.total_santri ?? 0} Santri
                                </span>
                            </p>
                            <p className="mt-1 text-xs text-slate-500 dark:text-gray-400">
                                Aktif pada periode berjalan
                            </p>
                        </div>

                        <div className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="flex items-center justify-between">
                                <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                    Nilai Akhir Terisi
                                </p>
                                <span className="font-mono text-xs font-bold text-emerald-700 dark:text-emerald-400">
                                    {stats.overall_readiness ?? 0}%
                                </span>
                            </div>
                            <p className="mt-2 font-mono text-2xl font-bold tabular-nums text-slate-900 dark:text-white">
                                {stats.nilai_filled ?? 0}
                                <span className="text-base font-normal text-slate-400 dark:text-gray-500">
                                    {' '}/ {stats.total_santri ?? 0}
                                </span>
                            </p>
                            <div className="mt-2.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-gray-800">
                                <div
                                    className="h-full rounded-full bg-emerald-600 transition-all duration-300 dark:bg-emerald-500"
                                    style={{ width: `${stats.overall_readiness ?? 0}%` }}
                                />
                            </div>
                        </div>

                        <div className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                            <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                Raport Final / Terbit
                            </p>
                            <p className="mt-2 font-mono text-2xl font-bold tabular-nums text-slate-900 dark:text-white">
                                {finalPublishedTotal}
                                <span className="text-sm font-normal text-slate-400 dark:text-gray-500">
                                    {' '}({stats.raport_published ?? 0} terbit)
                                </span>
                            </p>
                            <p className="mt-1 text-xs text-slate-500 dark:text-gray-400">
                                Draft tersisa: {stats.raport_draft ?? 0} santri
                            </p>
                        </div>

                        <div className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                            <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                Sertifikat Juz (PTM/PAM)
                            </p>
                            <p className="mt-2 font-mono text-2xl font-bold tabular-nums text-slate-900 dark:text-white">
                                {stats.sertifikat_terbit ?? 0}{' '}
                                <span className="text-sm font-normal text-slate-400 dark:text-gray-500">
                                    Terbit
                                </span>
                            </p>
                            <p className="mt-1 text-xs text-slate-500 dark:text-gray-400">
                                Menunggu terbit: {stats.sertifikat_draft ?? 0} pengajuan
                            </p>
                        </div>
                    </section>

                    {/* Ringkasan per Mustawa */}
                    {mustawaSummary.length > 0 && (
                        <section aria-label="Ringkasan per Mustawa" className="space-y-3">
                            <div className="flex items-center justify-between">
                                <h2 className="text-sm font-bold text-slate-900 dark:text-white">
                                    Ringkasan Capaian per Mustawa
                                </h2>
                                {filterMustawaId !== 'all' && (
                                    <button
                                        type="button"
                                        onClick={() => setFilterMustawaId('all')}
                                        className="text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400"
                                    >
                                        Tampilkan Semua Mustawa
                                    </button>
                                )}
                            </div>

                            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                {mustawaSummary.map((m) => {
                                    const active = filterMustawaId === String(m.id);
                                    return (
                                        <button
                                            key={m.id}
                                            type="button"
                                            onClick={() => setFilterMustawaId((prev) => (prev === String(m.id) ? 'all' : String(m.id)))}
                                            className={`rounded-xl border bg-white p-4 text-left transition-colors dark:bg-[#111827] ${
                                                active
                                                    ? 'border-emerald-500 ring-1 ring-emerald-500/20'
                                                    : 'border-slate-200 hover:border-slate-300 dark:border-[#1F2937] dark:hover:border-gray-700'
                                            }`}
                                        >
                                            <div className="flex items-center justify-between gap-2">
                                                <span className="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-bold uppercase text-slate-700 dark:bg-gray-800 dark:text-gray-200">
                                                    Mustawa {m.angka_romawi} · {m.tipe === 'tahsin' ? 'Tahsin' : 'Tahfizh'}
                                                </span>
                                                <span className="font-mono text-xs font-bold text-emerald-700 dark:text-emerald-400">
                                                    {m.readiness_percent}%
                                                </span>
                                            </div>
                                            <p className="mt-2 text-sm font-bold text-slate-900 dark:text-white">
                                                {m.nama}
                                            </p>
                                            <div className="mt-2 flex items-center justify-between text-[11px] text-slate-500 dark:text-gray-400">
                                                <span>{m.halaqah_count} Halaqah · {m.santri_count} Santri</span>
                                                <span className="font-mono">{m.final_published_count} Final</span>
                                            </div>
                                        </button>
                                    );
                                })}
                            </div>
                        </section>
                    )}

                    {/* Daftar Progres per Halaqah */}
                    <section className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                        <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                            <div>
                                <h2 className="text-sm font-bold text-slate-900 dark:text-white">
                                    Progres Penilaian &amp; Raport per Halaqah
                                </h2>
                                <p className="text-xs text-slate-500 dark:text-gray-400">
                                    Menampilkan {filteredHalaqah.length} dari {halaqahProgress.length} halaqah.
                                </p>
                            </div>

                            <div className="flex flex-wrap items-center gap-2">
                                <input
                                    type="search"
                                    value={searchQuery}
                                    onChange={(e) => setSearchQuery(e.target.value)}
                                    placeholder="Cari halaqah / muhaffizh..."
                                    aria-label="Cari halaqah atau muhaffizh"
                                    className="h-8 rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-xs text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-200"
                                />

                                <select
                                    aria-label="Filter gender halaqah"
                                    value={filterGender}
                                    onChange={(e) => setFilterGender(e.target.value)}
                                    className="h-8 rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-xs font-medium text-slate-700 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-200"
                                >
                                    <option value="all">Banin &amp; Banat</option>
                                    <option value="L">Banin (Putra)</option>
                                    <option value="P">Banat (Putri)</option>
                                </select>

                                <select
                                    aria-label="Filter status kesiapan halaqah"
                                    value={filterStatus}
                                    onChange={(e) => setFilterStatus(e.target.value)}
                                    className="h-8 rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-xs font-medium text-slate-700 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-200"
                                >
                                    <option value="all">Semua Status</option>
                                    <option value="belum_mulai">Belum Mulai</option>
                                    <option value="proses">Berjalan</option>
                                    <option value="siap_final">Siap Final</option>
                                    <option value="selesai">Final / Terbit</option>
                                </select>
                            </div>
                        </div>

                        {/* Mobile Cards */}
                        <div className="mt-4 grid grid-cols-1 gap-3 md:hidden">
                            {filteredHalaqah.length === 0 ? (
                                <p className="py-6 text-center text-xs text-slate-400 dark:text-gray-500">
                                    Tidak ada halaqah yang cocok dengan filter aktif.
                                </p>
                            ) : (
                                filteredHalaqah.map((item) => {
                                    const badge = STATUS_BADGE[item.status_kesiapan] ?? STATUS_BADGE.belum_mulai;
                                    return (
                                        <div key={item.id} className="rounded-lg border border-slate-200 p-4 dark:border-gray-800">
                                            <div className="flex items-start justify-between gap-2">
                                                <div>
                                                    <span className="text-[10px] font-semibold uppercase text-slate-500">
                                                        Mustawa {item.mustawa_romawi} · {item.gender_label}
                                                    </span>
                                                    <h3 className="text-sm font-bold text-slate-900 dark:text-white">{item.nama_halaqah}</h3>
                                                    <p className="text-xs text-slate-500 dark:text-gray-400">{item.muhaffizh_nama}</p>
                                                </div>
                                                <span className={`rounded-full border px-2 py-0.5 text-[10px] font-semibold ${badge.cls}`}>
                                                    {badge.label}
                                                </span>
                                            </div>
                                            <div className="mt-3 grid grid-cols-2 gap-2 text-[11px] text-slate-600 dark:text-gray-300">
                                                <div>Santri: <span className="font-mono font-semibold">{item.santri_count}</span></div>
                                                <div>Setoran: <span className="font-mono font-semibold">{item.total_setoran}</span></div>
                                                <div>Nilai: <span className="font-mono font-semibold">{item.nilai_filled}/{item.santri_count}</span></div>
                                                <div>Final/Terbit: <span className="font-mono font-semibold">{item.final_count + item.published_count}/{item.santri_count}</span></div>
                                            </div>
                                            <div className="mt-3 flex items-center gap-2 border-t border-slate-100 pt-2.5 dark:border-gray-800">
                                                {permissions.can_nilai && (
                                                    <Link
                                                        href={appUrl(`/tahfidz/penilaian?halaqah_id=${item.id}`)}
                                                        className="flex-1 rounded-md border border-slate-200 py-1.5 text-center text-xs font-medium text-slate-700 dark:border-gray-700 dark:text-gray-200"
                                                    >
                                                        Penilaian
                                                    </Link>
                                                )}
                                                {permissions.can_cetak && (
                                                    <Link
                                                        href={appUrl(`/tahfidz/cetak?halaqah_id=${item.id}`)}
                                                        className="flex-1 rounded-md bg-slate-900 py-1.5 text-center text-xs font-semibold text-white dark:bg-emerald-500 dark:text-slate-950"
                                                    >
                                                        Cetak
                                                    </Link>
                                                )}
                                            </div>
                                        </div>
                                    );
                                })
                            )}
                        </div>

                        {/* Desktop / HD+ Table */}
                        <div
                            tabIndex={0}
                            role="region"
                            aria-labelledby="tahfidz-progress-table-caption"
                            className="mt-4 hidden max-h-112 overflow-auto rounded-lg border border-slate-100 md:block dark:border-gray-800"
                        >
                            <table className="w-full border-collapse text-left text-xs">
                                <caption id="tahfidz-progress-table-caption" className="sr-only">
                                    Progres pengisian penilaian dan raport tahfidz per halaqah
                                </caption>
                                <thead className="sticky top-0 z-10 bg-slate-50 dark:bg-[#0B0F17]">
                                    <tr className="border-b border-slate-200 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:border-gray-800 dark:text-gray-400">
                                        <th scope="col" className="px-3 py-2.5">Mustawa</th>
                                        <th scope="col" className="px-3 py-2.5">Halaqah</th>
                                        <th scope="col" className="px-3 py-2.5">Muhaffizh / Musyrifah</th>
                                        <th scope="col" className="px-3 py-2.5 text-right">Santri</th>
                                        <th scope="col" className="px-3 py-2.5 text-right">Setoran</th>
                                        <th scope="col" className="px-3 py-2.5 text-right">Nilai</th>
                                        <th scope="col" className="px-3 py-2.5 text-right">Kehadiran</th>
                                        <th scope="col" className="px-3 py-2.5 text-right">Final / Terbit</th>
                                        <th scope="col" className="px-3 py-2.5 text-right">Status</th>
                                        {(permissions.can_nilai || permissions.can_cetak) && (
                                            <th scope="col" className="px-3 py-2.5 text-right">Aksi</th>
                                        )}
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100 text-slate-700 dark:divide-gray-800 dark:text-gray-300">
                                    {filteredHalaqah.length === 0 ? (
                                        <tr>
                                            <td
                                                colSpan={permissions.can_nilai || permissions.can_cetak ? 10 : 9}
                                                className="px-3 py-8 text-center text-slate-400 dark:text-gray-500"
                                            >
                                                Tidak ada halaqah yang cocok dengan filter aktif.
                                            </td>
                                        </tr>
                                    ) : (
                                        filteredHalaqah.map((item) => {
                                            const badge = STATUS_BADGE[item.status_kesiapan] ?? STATUS_BADGE.belum_mulai;
                                            return (
                                                <tr key={item.id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                                    <td className="px-3 py-2.5 whitespace-nowrap">
                                                        <span className="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-slate-700 dark:bg-gray-800 dark:text-gray-300">
                                                            {item.mustawa_romawi}
                                                        </span>
                                                    </td>
                                                    <td className="px-3 py-2.5">
                                                        <span className="font-semibold text-slate-900 dark:text-white">{item.nama_halaqah}</span>
                                                        <span className="ml-1.5 text-[10px] text-slate-400">({item.gender_label})</span>
                                                    </td>
                                                    <td className="px-3 py-2.5">{item.muhaffizh_nama}</td>
                                                    <td className="px-3 py-2.5 text-right font-mono tabular-nums">{item.santri_count}</td>
                                                    <td className="px-3 py-2.5 text-right font-mono tabular-nums">
                                                        {item.total_setoran}
                                                    </td>
                                                    <td className="px-3 py-2.5 text-right font-mono tabular-nums">
                                                        {item.nilai_filled}/{item.santri_count}
                                                    </td>
                                                    <td className="px-3 py-2.5 text-right font-mono tabular-nums">
                                                        {item.kehadiran_filled}/{item.santri_count}
                                                    </td>
                                                    <td className="px-3 py-2.5 text-right font-mono tabular-nums">
                                                        <span className="text-emerald-700 dark:text-emerald-400">
                                                            {item.final_count + item.published_count}
                                                        </span>
                                                        /{item.santri_count}
                                                    </td>
                                                    <td className="px-3 py-2.5 text-right whitespace-nowrap">
                                                        <span className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold ${badge.cls}`}>
                                                            {badge.label}
                                                        </span>
                                                    </td>
                                                    {(permissions.can_nilai || permissions.can_cetak) && (
                                                        <td className="px-3 py-2.5 text-right whitespace-nowrap">
                                                            <div className="inline-flex items-center gap-2">
                                                                {permissions.can_nilai && (
                                                                    <Link
                                                                        href={appUrl(`/tahfidz/penilaian?halaqah_id=${item.id}`)}
                                                                        className="text-[11px] font-medium text-slate-600 hover:text-slate-900 dark:text-gray-300 dark:hover:text-white"
                                                                    >
                                                                        Nilai
                                                                    </Link>
                                                                )}
                                                                {permissions.can_cetak && (
                                                                    <Link
                                                                        href={appUrl(`/tahfidz/cetak?halaqah_id=${item.id}`)}
                                                                        className="text-[11px] font-semibold text-emerald-700 hover:underline dark:text-emerald-400"
                                                                    >
                                                                        Cetak &rarr;
                                                                    </Link>
                                                                )}
                                                            </div>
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
