// resources/js/Components/Dashboard/AcademicSections.jsx
import { Link } from '@inertiajs/react';
import { appUrl } from '../../lib/url';
import { KpiCard, SectionHeader } from './SharedWidgets';

const STATUS_LABEL_MAP = {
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

export function WaliKelasSection({ data, showRoleHeader = false }) {
    if (!data) {
        return null;
    }

    const {
        has_kelas: hasKelas = false,
        kelas_cards: kelasCards = [],
        pending_mapels: pendingMapels = [],
        pending_mapels_total: pendingTotal = 0,
        kondisi_santri: kondisi = {},
    } = data;

    const sakitList = kondisi.sakit_aktif ?? [];
    const izinList = kondisi.izin_keluar ?? [];

    return (
        <section aria-label="Dashboard Wali Kelas" className="space-y-5">
            {showRoleHeader && (
                <SectionHeader
                    title="Pembinaan Rombel (Wali Kelas)"
                    subtitle="Checklist kelengkapan raport rombel binaan, pantauan pengisian nilai pengampu, dan kondisi santri."
                    badge="Wali Kelas"
                    actionHref="/rapor/progress"
                    actionLabel="Progress E-Rapor"
                />
            )}

            {!hasKelas ? (
                <div className="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-center text-xs text-slate-500 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-400">
                    Akun Anda belum ditetapkan sebagai wali kelas pada rombel di semester aktif.
                </div>
            ) : (
                <>
                    <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                        {kelasCards.map((kelas) => (
                            <div
                                key={kelas.id}
                                className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]"
                            >
                                <div className="flex items-start justify-between gap-3">
                                    <div>
                                        <span className="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-slate-600 dark:bg-gray-800 dark:text-gray-300">
                                            {kelas.jenjang} · KKM {kelas.kkm_default}
                                        </span>
                                        <h3 className="mt-1.5 text-base font-bold text-slate-900 dark:text-white">
                                            Rombel {kelas.nama_kelas}
                                        </h3>
                                        <p className="text-xs text-slate-500 dark:text-gray-400">
                                            {kelas.santri_count} Santri aktif · {kelas.raport_final}/{kelas.santri_count} Raport final
                                        </p>
                                    </div>
                                    <div className="text-right">
                                        <span className="font-mono text-xl font-bold text-emerald-700 dark:text-emerald-400">
                                            {kelas.readiness_percent}%
                                        </span>
                                        <p className="text-[10px] text-slate-400">Kesiapan Rapor</p>
                                    </div>
                                </div>

                                {/* Checklist 5 Pilar Raport */}
                                <div className="mt-4 grid grid-cols-2 gap-2 text-xs sm:grid-cols-4">
                                    <Link
                                        href={appUrl(`/rapor/progress`)}
                                        className="rounded-lg border border-slate-100 bg-slate-50/80 p-2.5 hover:border-emerald-300 dark:border-gray-800 dark:bg-[#0B0F17]"
                                    >
                                        <p className="text-[10px] text-slate-500 dark:text-gray-400">Nilai Mapel</p>
                                        <p className="mt-0.5 font-mono font-bold text-slate-900 dark:text-white">
                                            {kelas.mapel_selesai}/{kelas.mapel_total}
                                        </p>
                                    </Link>
                                    <Link
                                        href={appUrl(`/rapor/sikap?kelas_id=${kelas.id}`)}
                                        className="rounded-lg border border-slate-100 bg-slate-50/80 p-2.5 hover:border-emerald-300 dark:border-gray-800 dark:bg-[#0B0F17]"
                                    >
                                        <p className="text-[10px] text-slate-500 dark:text-gray-400">Sikap &amp; Perilaku</p>
                                        <p className="mt-0.5 font-mono font-bold text-slate-900 dark:text-white">
                                            {kelas.sikap_complete}/{kelas.santri_count}
                                        </p>
                                    </Link>
                                    <Link
                                        href={appUrl(`/rapor/minat?kelas_id=${kelas.id}`)}
                                        className="rounded-lg border border-slate-100 bg-slate-50/80 p-2.5 hover:border-emerald-300 dark:border-gray-800 dark:bg-[#0B0F17]"
                                    >
                                        <p className="text-[10px] text-slate-500 dark:text-gray-400">Minat &amp; Ekskul</p>
                                        <p className="mt-0.5 font-mono font-bold text-slate-900 dark:text-white">
                                            {kelas.ekskul_filled}/{kelas.santri_count}
                                        </p>
                                    </Link>
                                    <Link
                                        href={appUrl(`/rapor/catatan?kelas_id=${kelas.id}`)}
                                        className="rounded-lg border border-slate-100 bg-slate-50/80 p-2.5 hover:border-emerald-300 dark:border-gray-800 dark:bg-[#0B0F17]"
                                    >
                                        <p className="text-[10px] text-slate-500 dark:text-gray-400">Catatan Asatidz</p>
                                        <p className="mt-0.5 font-mono font-bold text-slate-900 dark:text-white">
                                            {kelas.catatan_filled}/{kelas.santri_count}
                                        </p>
                                    </Link>
                                </div>

                                <div className="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3 dark:border-gray-800">
                                    <Link
                                        href={appUrl(`/rapor/absensi?kelas_id=${kelas.id}`)}
                                        className="rounded-md border border-slate-200 px-2.5 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-200"
                                    >
                                        Absensi &amp; Prestasi
                                    </Link>
                                    <Link
                                        href={appUrl(`/kbm/rekap/wali?kelas_id=${kelas.id}`)}
                                        className="rounded-md border border-slate-200 px-2.5 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-200"
                                    >
                                        Rekap Absensi KBM
                                    </Link>
                                    <Link
                                        href={appUrl(`/rapor/cetak?kelas_id=${kelas.id}`)}
                                        className="ml-auto rounded-md bg-slate-900 px-3 py-1 text-[11px] font-semibold text-white hover:bg-slate-800 dark:bg-emerald-500 dark:text-slate-950"
                                    >
                                        Cetak E-Rapor &rarr;
                                    </Link>
                                </div>
                            </div>
                        ))}
                    </div>

                    <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                        {/* Mapel Kelas Binaan Belum Selesai */}
                        <div className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="flex items-center justify-between gap-2">
                                <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                                    Mapel Kelas Binaan Belum Selesai ({pendingTotal})
                                </h3>
                                <Link
                                    href={appUrl('/rapor/progress')}
                                    className="text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400"
                                >
                                    Progress E-Rapor &rarr;
                                </Link>
                            </div>
                            {pendingMapels.length === 0 ? (
                                <p className="mt-4 text-xs text-emerald-700 dark:text-emerald-400">
                                    Seluruh mata pelajaran di rombel binaan telah selesai diinput.
                                </p>
                            ) : (
                                <ul className="mt-3 divide-y divide-slate-100 text-xs dark:divide-gray-800">
                                    {pendingMapels.map((m) => {
                                        const badge = STATUS_LABEL_MAP[m.status_input] ?? STATUS_LABEL_MAP.belum_mulai;
                                        return (
                                            <li key={m.id} className="flex items-center justify-between gap-2 py-2">
                                                <div className="min-w-0">
                                                    <p className="truncate font-semibold text-slate-900 dark:text-white">
                                                        {m.kelas} · {m.nama}
                                                    </p>
                                                    <p className="truncate text-[11px] text-slate-500 dark:text-gray-400">
                                                        Pengampu: {m.pengampu}
                                                    </p>
                                                </div>
                                                <span className={`shrink-0 rounded-full border px-2 py-0.5 text-[10px] font-semibold ${badge.cls}`}>
                                                    {badge.label}
                                                </span>
                                            </li>
                                        );
                                    })}
                                </ul>
                            )}
                        </div>

                        {/* Kondisi Santri Binaan */}
                        <div className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="flex items-center justify-between gap-2">
                                <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                                    Kondisi Santri Rombel Hari Ini
                                </h3>
                                <span className="font-mono text-[11px] text-slate-500 dark:text-gray-400">
                                    Pembinaan Pelanggaran: {kondisi.pelanggaran_aktif ?? 0}
                                </span>
                            </div>

                            <div className="mt-3 space-y-3 text-xs">
                                <div>
                                    <p className="text-[11px] font-semibold text-amber-700 dark:text-amber-400">
                                        Sedang Sakit / Dirawat UKS ({sakitList.length})
                                    </p>
                                    {sakitList.length === 0 ? (
                                        <p className="mt-0.5 text-slate-400 dark:text-gray-500">Tidak ada santri binaan dirawat.</p>
                                    ) : (
                                        <ul className="mt-1 space-y-1">
                                            {sakitList.map((s) => (
                                                <li key={s.id} className="flex justify-between text-slate-700 dark:text-gray-300">
                                                    <span className="font-medium">{s.santri_nama}</span>
                                                    <span className="text-[11px] text-slate-500">{s.status} ({s.tanggal})</span>
                                                </li>
                                            ))}
                                        </ul>
                                    )}
                                </div>

                                <div className="border-t border-slate-100 pt-2.5 dark:border-gray-800">
                                    <p className="text-[11px] font-semibold text-sky-700 dark:text-sky-400">
                                        Izin Keluar / Terlambat ({izinList.length})
                                    </p>
                                    {izinList.length === 0 ? (
                                        <p className="mt-0.5 text-slate-400 dark:text-gray-500">Semua santri binaan berada di pondok.</p>
                                    ) : (
                                        <ul className="mt-1 space-y-1">
                                            {izinList.map((iz) => (
                                                <li key={iz.id} className="flex justify-between text-slate-700 dark:text-gray-300">
                                                    <span className="font-medium">{iz.santri_nama}</span>
                                                    <span className="text-[11px] text-slate-500">{iz.status}</span>
                                                </li>
                                            ))}
                                        </ul>
                                    )}
                                </div>
                            </div>
                        </div>
                    </div>
                </>
            )}
        </section>
    );
}

export function PengampuMapelSection({ data, showRoleHeader = false }) {
    if (!data) {
        return null;
    }

    const { kpis = {}, mapels = [], santri_berhalangan: berhalangan = [] } = data;

    return (
        <section aria-label="Dashboard Pengampu Mata Pelajaran" className="space-y-5">
            {showRoleHeader && (
                <SectionHeader
                    title="Pengajaran KBM & Penilaian Mapel Saya"
                    subtitle="Kelola jurnal pertemuan KBM dan lengkapi nilai hanya untuk mata pelajaran yang Anda ampu."
                    badge="Pengampu Mapel"
                    actionHref="/kbm/jurnal"
                    actionLabel="Isi Jurnal & Absensi"
                />
            )}

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <KpiCard
                    label="Mapel Diampu"
                    value={kpis.total_mapel ?? 0}
                    sublabel="Pada semester aktif"
                />
                <KpiCard
                    label="Jurnal KBM Bulan Ini"
                    value={kpis.jurnal_bulan_ini ?? 0}
                    sublabel="Pertemuan tercatat"
                />
                <KpiCard
                    label="Nilai Mapel Selesai"
                    value={`${kpis.mapel_selesai ?? 0}/${kpis.total_mapel ?? 0}`}
                    accent={(kpis.mapel_selesai ?? 0) === (kpis.total_mapel ?? 0) && (kpis.total_mapel ?? 0) > 0 ? 'emerald' : 'amber'}
                    sublabel="Status selesai / terkunci"
                />
                <KpiCard
                    label="Remedial Tertunda"
                    value={kpis.remedial_pending ?? 0}
                    accent={(kpis.remedial_pending ?? 0) > 0 ? 'amber' : 'emerald'}
                    sublabel="Santri di bawah KKM"
                />
            </div>

            {berhalangan.length > 0 && (
                <div className="rounded-xl border border-amber-200 bg-amber-50/50 p-4 dark:border-amber-900/50 dark:bg-amber-950/20">
                    <p className="text-xs font-bold text-amber-900 dark:text-amber-200">
                        Info Santri Sakit UKS &amp; Izin Belum Kembali di Kelas yang Anda Ajar:
                    </p>
                    <div className="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        {berhalangan.map((item) => {
                            const badgeCls =
                                item.jenis === 'Sakit UKS'
                                    ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200'
                                    : item.is_overdue
                                      ? 'bg-rose-100 text-rose-800 dark:bg-rose-900/60 dark:text-rose-200'
                                      : 'bg-sky-100 text-sky-800 dark:bg-sky-900/60 dark:text-sky-200';

                            return (
                                <div
                                    key={item.id}
                                    className="flex items-center justify-between rounded-lg border border-amber-200/70 bg-white px-3 py-2 text-xs dark:border-amber-900/40 dark:bg-[#111827]"
                                >
                                    <div className="min-w-0 pr-2">
                                        <p className="truncate font-semibold text-slate-900 dark:text-white">{item.santri_nama}</p>
                                        <p className="truncate text-[11px] text-slate-500 dark:text-gray-400">
                                            Kelas {item.kelas} · {item.keterangan}
                                        </p>
                                    </div>
                                    <span className={`shrink-0 rounded px-2 py-0.5 text-[10px] font-semibold ${badgeCls}`}>
                                        {item.jenis}
                                    </span>
                                </div>
                            );
                        })}
                    </div>
                </div>
            )}

            <div className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                            Daftar Mata Pelajaran yang Saya Ampu
                        </h3>
                        <p className="text-xs text-slate-500 dark:text-gray-400">
                            Klik langsung untuk mengisi Leger Nilai UH, PTS, PAS, dan Remedial.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2 text-xs">
                        <Link
                            href={appUrl('/kbm/riwayat-jurnal')}
                            className="rounded-md border border-slate-200 px-2.5 py-1 font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-200"
                        >
                            Riwayat Jurnal
                        </Link>
                        <Link
                            href={appUrl('/kbm/rekap/pengampu')}
                            className="rounded-md border border-slate-200 px-2.5 py-1 font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-200"
                        >
                            Rekap Absensi Pengampu
                        </Link>
                        <Link
                            href={appUrl('/rapor/remedial')}
                            className="rounded-md border border-slate-200 px-2.5 py-1 font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-200"
                        >
                            Daftar Remedial
                        </Link>
                    </div>
                </div>

                {mapels.length === 0 ? (
                    <p className="mt-4 rounded-lg border border-dashed border-slate-200 p-6 text-center text-xs text-slate-500 dark:border-gray-800 dark:text-gray-400">
                        Belum ada mata pelajaran yang ditugaskan kepada Anda pada semester aktif.
                    </p>
                ) : (
                    <div className="mt-4 overflow-x-auto rounded-lg border border-slate-100 dark:border-gray-800">
                        <table className="w-full border-collapse text-left text-xs">
                            <thead className="bg-slate-50 dark:bg-[#0B0F17]">
                                <tr className="border-b border-slate-200 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:border-gray-800 dark:text-gray-400">
                                    <th scope="col" className="px-3 py-2.5">Kelas</th>
                                    <th scope="col" className="px-3 py-2.5">Mata Pelajaran</th>
                                    <th scope="col" className="px-3 py-2.5 text-right">KKM</th>
                                    <th scope="col" className="px-3 py-2.5 text-right">Status Nilai</th>
                                    <th scope="col" className="px-3 py-2.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 text-slate-700 dark:divide-gray-800 dark:text-gray-300">
                                {mapels.map((m) => {
                                    const badge = STATUS_LABEL_MAP[m.status_input] ?? STATUS_LABEL_MAP.belum_mulai;
                                    return (
                                        <tr key={m.id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                            <td className="px-3 py-2.5 font-medium whitespace-nowrap">{m.kelas}</td>
                                            <td className="px-3 py-2.5 font-semibold text-slate-900 dark:text-white">
                                                {m.nama}
                                                <span className="ml-1.5 text-[10px] font-normal text-slate-400">({m.kategori})</span>
                                            </td>
                                            <td className="px-3 py-2.5 text-right font-mono tabular-nums">{m.kkm}</td>
                                            <td className="px-3 py-2.5 text-right whitespace-nowrap">
                                                <span className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold ${badge.cls}`}>
                                                    {badge.label}
                                                </span>
                                            </td>
                                            <td className="px-3 py-2.5 text-right whitespace-nowrap">
                                                <Link
                                                    href={appUrl(`/rapor/nilai?kelas_id=${m.kelas_id}`)}
                                                    className="font-semibold text-emerald-700 hover:underline dark:text-emerald-400"
                                                >
                                                    Isi Nilai &rarr;
                                                </Link>
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </section>
    );
}
