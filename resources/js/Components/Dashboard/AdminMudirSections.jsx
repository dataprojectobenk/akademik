// resources/js/Components/Dashboard/AdminMudirSections.jsx
import { Link } from '@inertiajs/react';
import { appUrl } from '../../lib/url';
import { KpiCard, SectionHeader } from './SharedWidgets';

export function AdminSection({ data, showRoleHeader = false }) {
    if (!data) {
        return null;
    }

    const { kpis = {}, raport_summary: raport = {}, queues = {} } = data;

    return (
        <section aria-label="Dashboard Admin dan Tata Usaha" className="space-y-5">
            {showRoleHeader && (
                <SectionHeader
                    title="Tata Usaha & Administrasi Sistem"
                    subtitle="Ringkasan kesiapan master data semester aktif dan antrean operasional lintas unit."
                    badge="Admin / TU"
                />
            )}

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <KpiCard
                    label="Santri Aktif"
                    value={kpis.santri_aktif ?? 0}
                    sublabel="Terdaftar pada semester aktif"
                />
                <KpiCard
                    label="Asatidz & Staf"
                    value={kpis.asatidz_aktif ?? 0}
                    sublabel={`${kpis.akun_login ?? 0} memiliki akun login`}
                />
                <KpiCard
                    label="Rombel Aktif"
                    value={kpis.rombel_aktif ?? 0}
                    sublabel="Kelas akademik semester berjalan"
                />
                <KpiCard
                    label="Halaqah Tahfidz"
                    value={kpis.halaqah_aktif ?? 0}
                    sublabel="Kelompok tahsin & tahfizh aktif"
                />
            </div>

            <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                {/* Ringkasan Progress Raport */}
                <div className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                    <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                        Ringkasan Progress Raport Semester Aktif
                    </h3>
                    <p className="mt-0.5 text-xs text-slate-500 dark:text-gray-400">
                        Pantau rincian per rombel atau per halaqah melalui menu Progress khusus.
                    </p>

                    <div className="mt-4 space-y-4">
                        <div className="rounded-lg border border-slate-100 bg-slate-50/70 p-3.5 dark:border-gray-800 dark:bg-[#0B0F17]">
                            <div className="flex items-center justify-between gap-2">
                                <div>
                                    <p className="text-xs font-semibold text-slate-900 dark:text-white">
                                        E-Rapor Akademik
                                    </p>
                                    <p className="text-[11px] text-slate-500 dark:text-gray-400">
                                        {raport.akademik_mapel_selesai ?? 0}/{raport.akademik_mapel_total ?? 0} Mapel tuntas · {raport.akademik_raport_siap ?? 0} Raport final/terbit
                                    </p>
                                </div>
                                <Link
                                    href={appUrl('/rapor/progress')}
                                    className="shrink-0 rounded-md bg-[#0B1713] px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-[#162C24] dark:bg-emerald-500 dark:text-slate-950"
                                >
                                    Progress E-Rapor &rarr;
                                </Link>
                            </div>
                            <div className="mt-2.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-gray-800">
                                <div
                                    className="h-full rounded-full bg-emerald-600 dark:bg-emerald-500"
                                    style={{ width: `${raport.akademik_pct ?? 0}%` }}
                                />
                            </div>
                        </div>

                        <div className="rounded-lg border border-slate-100 bg-slate-50/70 p-3.5 dark:border-gray-800 dark:bg-[#0B0F17]">
                            <div className="flex items-center justify-between gap-2">
                                <div>
                                    <p className="text-xs font-semibold text-slate-900 dark:text-white">
                                        E-Rapor Tahfidz &amp; Tahsin
                                    </p>
                                    <p className="text-[11px] text-slate-500 dark:text-gray-400">
                                        {raport.tahfidz_final ?? 0}/{raport.tahfidz_total ?? 0} Raport tahfidz final/terbit
                                    </p>
                                </div>
                                <Link
                                    href={appUrl('/tahfidz/progress')}
                                    className="shrink-0 rounded-md border border-slate-300 bg-white px-3 py-1.5 text-[11px] font-semibold text-slate-800 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200"
                                >
                                    Progress Tahfidz &rarr;
                                </Link>
                            </div>
                            <div className="mt-2.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-gray-800">
                                <div
                                    className="h-full rounded-full bg-emerald-600 dark:bg-emerald-500"
                                    style={{ width: `${raport.tahfidz_pct ?? 0}%` }}
                                />
                            </div>
                        </div>
                    </div>
                </div>

                {/* Antrean Lintas Operasional & Pintasan TU */}
                <div className="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                    <div>
                        <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                            Antrean Operasional &amp; Administrasi
                        </h3>
                        <p className="mt-0.5 text-xs text-slate-500 dark:text-gray-400">
                            Kondisi layanan harian pondok pada periode berjalan.
                        </p>

                        <div className="mt-4 grid grid-cols-2 gap-3">
                            <Link
                                href={appUrl('/kesehatan')}
                                className="rounded-lg border border-slate-100 p-3 transition-colors hover:border-amber-300 dark:border-gray-800"
                            >
                                <p className="text-[11px] text-slate-500 dark:text-gray-400">UKS Menunggu Cek</p>
                                <p className="mt-1 font-mono text-lg font-bold text-slate-900 dark:text-white">
                                    {queues.uks_pending ?? 0}
                                </p>
                            </Link>
                            <Link
                                href={appUrl('/sarpras')}
                                className="rounded-lg border border-slate-100 p-3 transition-colors hover:border-sky-300 dark:border-gray-800"
                            >
                                <p className="text-[11px] text-slate-500 dark:text-gray-400">Tiket Sarpras Aktif</p>
                                <p className="mt-1 font-mono text-lg font-bold text-slate-900 dark:text-white">
                                    {queues.sarpras_tiket_aktif ?? 0}
                                </p>
                            </Link>
                            <Link
                                href={appUrl('/sarpras')}
                                className="rounded-lg border border-slate-100 p-3 transition-colors hover:border-sky-300 dark:border-gray-800"
                            >
                                <p className="text-[11px] text-slate-500 dark:text-gray-400">Pinjam Alat Menunggu</p>
                                <p className="mt-1 font-mono text-lg font-bold text-slate-900 dark:text-white">
                                    {queues.sarpras_pinjam_menunggu ?? 0}
                                </p>
                            </Link>
                            <Link
                                href={appUrl('/pelanggaran')}
                                className="rounded-lg border border-slate-100 p-3 transition-colors hover:border-rose-300 dark:border-gray-800"
                            >
                                <p className="text-[11px] text-slate-500 dark:text-gray-400">Kasus Pembinaan</p>
                                <p className="mt-1 font-mono text-lg font-bold text-slate-900 dark:text-white">
                                    {queues.pelanggaran_aktif ?? 0}
                                </p>
                            </Link>
                        </div>
                    </div>

                    <div className="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-3.5 dark:border-gray-800">
                        {[
                            { label: 'Manajemen Kelas', href: '/manajemen-kelas' },
                            { label: 'Kurikulum & Periode', href: '/kurikulum' },
                            { label: 'Asatidz & Staf', href: '/asatidz' },
                            { label: 'Impor / Backup', href: '/impor-ekspor' },
                            { label: 'Hak Akses', href: '/jabatan-akses' },
                        ].map((link) => (
                            <Link
                                key={link.href}
                                href={appUrl(link.href)}
                                className="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-100 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-300 dark:hover:bg-gray-800"
                            >
                                {link.label}
                            </Link>
                        ))}
                    </div>
                </div>
            </div>
        </section>
    );
}

export function MudirSection({ data, showRoleHeader = false }) {
    if (!data) {
        return null;
    }

    const { kpis = {}, highlights = {}, sarpras_kritis: sarprasKritis = [] } = data;
    const dirawatList = highlights.santri_dirawat_list ?? [];

    return (
        <section aria-label="Dashboard Eksekutif Mudir Ma'had" className="space-y-5">
            {showRoleHeader && (
                <SectionHeader
                    title="Monitoring Pimpinan Ma'had"
                    subtitle="Pengawasan mutu akademik, tahfidz, kesehatan santri, kepengasuhan, dan urgensi fasilitas."
                    badge="Mudir Ma'had"
                />
            )}

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <KpiCard
                    label="Santri Aktif"
                    value={kpis.santri_aktif ?? 0}
                    sublabel={`${highlights.rombel_count ?? 0} rombel pada periode berjalan`}
                />
                <KpiCard
                    label="Kesiapan E-Rapor"
                    value={`${kpis.akademik_pct ?? 0}%`}
                    progress={kpis.akademik_pct ?? 0}
                    sublabel={`${kpis.akademik_selesai ?? 0}/${kpis.akademik_total ?? 0} mapel · ${kpis.akademik_raport_siap ?? 0} final`}
                />
                <KpiCard
                    label="Kesiapan Rapot Tahfidz"
                    value={`${kpis.tahfidz_pct ?? 0}%`}
                    progress={kpis.tahfidz_pct ?? 0}
                    sublabel={`${kpis.tahfidz_final ?? 0}/${kpis.tahfidz_total ?? 0} raport final/terbit`}
                />
                <KpiCard
                    label="Sedang Sakit / UKS"
                    value={kpis.santri_dirawat ?? 0}
                    accent={(kpis.santri_dirawat ?? 0) > 0 ? 'amber' : 'emerald'}
                    sublabel="Santri dalam perawatan aktif"
                />
            </div>

            <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                {/* Kesiapan Raport & Pintasan Pengesahan */}
                <div className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                    <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                        Kesiapan &amp; Pengesahan E-Rapor
                    </h3>
                    <p className="mt-0.5 text-xs text-slate-500 dark:text-gray-400">
                        Akses cepat menuju menu Progress dan Cetak E-Rapor Akademik maupun Tahfidz.
                    </p>

                    <div className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div className="rounded-lg border border-slate-100 bg-slate-50/70 p-3.5 dark:border-gray-800 dark:bg-[#0B0F17]">
                            <p className="text-xs font-semibold text-slate-900 dark:text-white">Akademik</p>
                            <p className="mt-1 text-[11px] text-slate-500 dark:text-gray-400">
                                {kpis.akademik_selesai ?? 0}/{kpis.akademik_total ?? 0} Mapel selesai input
                            </p>
                            <div className="mt-3 flex flex-wrap gap-2">
                                <Link
                                    href={appUrl('/rapor/progress')}
                                    className="rounded-md bg-[#0B1713] px-2.5 py-1 text-[11px] font-semibold text-white dark:bg-emerald-500 dark:text-slate-950"
                                >
                                    Progress E-Rapor
                                </Link>
                                <Link
                                    href={appUrl('/rapor/cetak')}
                                    className="rounded-md border border-slate-300 px-2.5 py-1 text-[11px] font-medium text-slate-700 dark:border-gray-700 dark:text-gray-200"
                                >
                                    Cetak
                                </Link>
                            </div>
                        </div>

                        <div className="rounded-lg border border-slate-100 bg-slate-50/70 p-3.5 dark:border-gray-800 dark:bg-[#0B0F17]">
                            <p className="text-xs font-semibold text-slate-900 dark:text-white">Tahfidz &amp; Tahsin</p>
                            <p className="mt-1 text-[11px] text-slate-500 dark:text-gray-400">
                                {kpis.tahfidz_final ?? 0}/{kpis.tahfidz_total ?? 0} Raport final/terbit
                            </p>
                            <div className="mt-3 flex flex-wrap gap-2">
                                <Link
                                    href={appUrl('/tahfidz/progress')}
                                    className="rounded-md bg-[#0B1713] px-2.5 py-1 text-[11px] font-semibold text-white dark:bg-emerald-500 dark:text-slate-950"
                                >
                                    Progress Tahfidz
                                </Link>
                                <Link
                                    href={appUrl('/tahfidz/cetak')}
                                    className="rounded-md border border-slate-300 px-2.5 py-1 text-[11px] font-medium text-slate-700 dark:border-gray-700 dark:text-gray-200"
                                >
                                    Cetak
                                </Link>
                            </div>
                        </div>
                    </div>

                    <div className="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-3.5 dark:border-gray-800">
                        <Link
                            href={appUrl('/kbm/rekap/admin')}
                            className="rounded-md border border-slate-200 px-2.5 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-300"
                        >
                            Rekap Absensi KBM Semua &rarr;
                        </Link>
                        <Link
                            href={appUrl('/absensi-harian')}
                            className="rounded-md border border-slate-200 px-2.5 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-300"
                        >
                            Absensi Harian Asrama &rarr;
                        </Link>
                    </div>
                </div>

                {/* Sorotan Kesehatan, Kepengasuhan & Sarpras Kritis */}
                <div className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                    <div className="flex items-center justify-between gap-2">
                        <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                            Sorotan Santri &amp; Fasilitas Pondok
                        </h3>
                        <div className="flex gap-2 text-[11px]">
                            <Link href={appUrl('/kesehatan')} className="font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                                UKS
                            </Link>
                            <Link href={appUrl('/pelanggaran')} className="font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                                Kepengasuhan
                            </Link>
                        </div>
                    </div>

                    <div className="mt-3 grid grid-cols-3 gap-2.5 text-center">
                        <div className="rounded-lg border border-slate-100 p-2.5 dark:border-gray-800">
                            <p className="text-[10px] font-semibold uppercase text-slate-500">Izin Keluar</p>
                            <p className="mt-1 font-mono text-lg font-bold text-slate-900 dark:text-white">{highlights.izin_keluar ?? 0}</p>
                        </div>
                        <div className="rounded-lg border border-slate-100 p-2.5 dark:border-gray-800">
                            <p className="text-[10px] font-semibold uppercase text-slate-500">Terlambat</p>
                            <p className={`mt-1 font-mono text-lg font-bold ${(highlights.izin_terlambat ?? 0) > 0 ? 'text-rose-600' : 'text-slate-900 dark:text-white'}`}>
                                {highlights.izin_terlambat ?? 0}
                            </p>
                        </div>
                        <div className="rounded-lg border border-slate-100 p-2.5 dark:border-gray-800">
                            <p className="text-[10px] font-semibold uppercase text-slate-500">Pembinaan</p>
                            <p className="mt-1 font-mono text-lg font-bold text-slate-900 dark:text-white">{highlights.pelanggaran_aktif ?? 0}</p>
                        </div>
                    </div>

                    {dirawatList.length > 0 && (
                        <div className="mt-3 border-t border-slate-100 pt-3 dark:border-gray-800">
                            <p className="text-[11px] font-semibold text-slate-600 dark:text-gray-300">
                                Santri Dirawat Aktif:
                            </p>
                            <ul className="mt-1.5 space-y-1 text-xs text-slate-600 dark:text-gray-400">
                                {dirawatList.map((row) => (
                                    <li key={row.id} className="flex items-center justify-between gap-2">
                                        <span className="truncate font-medium text-slate-800 dark:text-gray-200">{row.nama}</span>
                                        <span className="shrink-0 text-[11px]">{row.status} ({row.tanggal})</span>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}

                    {sarprasKritis.length > 0 && (
                        <div className="mt-3 border-t border-slate-100 pt-3 dark:border-gray-800">
                            <div className="flex items-center justify-between">
                                <p className="text-[11px] font-semibold text-rose-700 dark:text-rose-400">
                                    Tiket Sarpras Prioritas Tinggi:
                                </p>
                                <Link href={appUrl('/sarpras')} className="text-[11px] font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                                    Lihat &rarr;
                                </Link>
                            </div>
                            <ul className="mt-1.5 space-y-1 text-xs text-slate-600 dark:text-gray-400">
                                {sarprasKritis.map((t) => (
                                    <li key={t.id} className="flex items-center justify-between gap-2">
                                        <span className="truncate font-medium text-slate-800 dark:text-gray-200">
                                            {t.judul} ({t.lokasi})
                                        </span>
                                        <span className="shrink-0 text-[11px]">{t.status}</span>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}
                </div>
            </div>
        </section>
    );
}
