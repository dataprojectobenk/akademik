// resources/js/Components/Dashboard/TahfidzOpsSections.jsx
import { Link } from '@inertiajs/react';
import { appUrl } from '../../lib/url';
import { KpiCard, SectionHeader } from './SharedWidgets';

export function PjTahfidzSection({ data, showRoleHeader = false }) {
    if (!data) {
        return null;
    }

    const { kpis = {}, halaqah_today: halaqahToday = [], mustawa_ringkas: mustawaRingkas = [], sertifikat_draft: sertifikatDraft = 0 } = data;

    return (
        <section aria-label="Dashboard PJ Tahfidz" className="space-y-5">
            {showRoleHeader && (
                <SectionHeader
                    title="Koordinasi Program Al-Qur'an (PJ Tahfidz)"
                    subtitle="Pantau aktivitas setoran harian halaqah, capaian per mustawa, dan progres raport tahfidz."
                    badge="PJ Tahfidz"
                    actionHref="/tahfidz/progress"
                    actionLabel="Progress Rapot Tahfidz"
                />
            )}

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <KpiCard label="Halaqah Aktif" value={kpis.total_halaqah ?? 0} sublabel="Mustawa 1 – Mustawa 6" />
                <KpiCard label="Santri Tahfidz" value={kpis.total_santri ?? 0} sublabel="Tergabung dalam halaqah" />
                <KpiCard label="Setoran Hari Ini" value={kpis.setoran_hari_ini ?? 0} accent="sky" sublabel="Catatan mutaba'ah hari ini" />
                <KpiCard
                    label="Raport Final / Terbit"
                    value={kpis.raport_final ?? 0}
                    accent="emerald"
                    sublabel={`${sertifikatDraft} sertifikat menunggu terbit`}
                />
            </div>

            <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <div className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                    <div className="flex items-center justify-between gap-2">
                        <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                            Aktivitas Setoran Halaqah Hari Ini
                        </h3>
                        <Link
                            href={appUrl('/tahfidz/setoran')}
                            className="text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400"
                        >
                            Mutaba&apos;ah Setoran &rarr;
                        </Link>
                    </div>
                    {halaqahToday.length === 0 ? (
                        <p className="mt-4 text-xs text-slate-500 dark:text-gray-400">Belum ada halaqah aktif.</p>
                    ) : (
                        <ul className="mt-3 divide-y divide-slate-100 text-xs dark:divide-gray-800">
                            {halaqahToday.map((h) => (
                                <li key={h.id} className="flex items-center justify-between gap-2 py-2">
                                    <div className="min-w-0">
                                        <p className="truncate font-semibold text-slate-900 dark:text-white">
                                            [{h.mustawa}] {h.nama_halaqah}
                                        </p>
                                        <p className="truncate text-[11px] text-slate-500 dark:text-gray-400">
                                            {h.muhaffizh} · {h.anggota_count} santri
                                        </p>
                                    </div>
                                    <span
                                        className={`shrink-0 rounded-full px-2.5 py-0.5 font-mono text-[10px] font-semibold ${
                                            h.setoran_today > 0
                                                ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300'
                                                : 'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300'
                                        }`}
                                    >
                                        {h.setoran_today > 0 ? `${h.setoran_today} setoran` : 'Belum input'}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>

                <div className="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                    <div>
                        <div className="flex items-center justify-between gap-2">
                            <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                                Capaian Penilaian per Mustawa
                            </h3>
                            <Link
                                href={appUrl('/tahfidz/progress')}
                                className="text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400"
                            >
                                Detail Progress &rarr;
                            </Link>
                        </div>
                        <div className="mt-3 space-y-2.5">
                            {mustawaRingkas.map((m) => (
                                <div key={m.id} className="space-y-1">
                                    <div className="flex items-center justify-between text-xs">
                                        <span className="font-medium text-slate-700 dark:text-gray-200">
                                            Mustawa {m.angka_romawi} · {m.nama} ({m.halaqah_count} halaqah)
                                        </span>
                                        <span className="font-mono font-semibold text-emerald-700 dark:text-emerald-400">
                                            {m.nilai_filled}/{m.santri_count} ({m.pct}%)
                                        </span>
                                    </div>
                                    <div className="h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-gray-800">
                                        <div className="h-full rounded-full bg-emerald-600 dark:bg-emerald-500" style={{ width: `${m.pct}%` }} />
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>

                    <div className="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-3.5 dark:border-gray-800">
                        <Link href={appUrl('/tahfidz/halaqah')} className="rounded-md border border-slate-200 px-2.5 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-200">
                            Mustawa &amp; Halaqah
                        </Link>
                        <Link href={appUrl('/tahfidz/sertifikasi')} className="rounded-md border border-slate-200 px-2.5 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-200">
                            PTM, PAM &amp; Sertifikat
                        </Link>
                        <Link href={appUrl('/tahfidz/cetak')} className="ml-auto rounded-md bg-slate-900 px-3 py-1 text-[11px] font-semibold text-white dark:bg-emerald-500 dark:text-slate-950">
                            Cetak Raport Tahfidz &rarr;
                        </Link>
                    </div>
                </div>
            </div>
        </section>
    );
}

export function PengampuTahfidzSection({ data, showRoleHeader = false }) {
    if (!data) {
        return null;
    }

    const { kpis = {}, halaqahs = [] } = data;

    return (
        <section aria-label="Dashboard Pengampu Tahfidz" className="space-y-4">
            {showRoleHeader && (
                <SectionHeader
                    title="Halaqah Binaan Saya (Musyrif Tahfidz)"
                    subtitle="Input mutaba'ah setoran harian, absensi halaqah, dan penilaian santri binaan."
                    badge="Pengampu Tahfidz"
                    actionHref="/tahfidz/setoran"
                    actionLabel="Input Setoran Harian"
                />
            )}

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <KpiCard label="Halaqah Binaan" value={kpis.total_halaqah ?? 0} />
                <KpiCard label="Santri Halaqah" value={kpis.total_santri ?? 0} />
                <KpiCard label="Setoran Hari Ini" value={kpis.setoran_hari_ini ?? 0} accent="sky" />
                <KpiCard label="Nilai Akhir Terisi" value={`${kpis.nilai_filled ?? 0}/${kpis.total_santri ?? 0}`} accent="emerald" />
            </div>

            {halaqahs.length > 0 && (
                <div className="grid grid-cols-1 gap-3 md:grid-cols-2">
                    {halaqahs.map((h) => (
                        <div key={h.id} className="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-4 dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="flex items-start justify-between gap-2">
                                <div>
                                    <span className="text-[10px] font-semibold uppercase text-slate-500">{h.mustawa} · {h.gender}</span>
                                    <h3 className="text-sm font-bold text-slate-900 dark:text-white">{h.nama_halaqah}</h3>
                                    <p className="text-xs text-slate-500 dark:text-gray-400">{h.anggota_count} santri · {h.setoran_today} setoran hari ini</p>
                                </div>
                            </div>
                            <div className="mt-3 flex flex-wrap gap-2 border-t border-slate-100 pt-3 dark:border-gray-800">
                                <Link href={appUrl(`/tahfidz/setoran?halaqah_id=${h.id}`)} className="rounded-md bg-slate-900 px-2.5 py-1 text-[11px] font-semibold text-white dark:bg-emerald-500 dark:text-slate-950">
                                    Setoran
                                </Link>
                                <Link href={appUrl(`/tahfidz/absensi?halaqah_id=${h.id}`)} className="rounded-md border border-slate-200 px-2.5 py-1 text-[11px] font-medium text-slate-700 dark:border-gray-700 dark:text-gray-200">
                                    Absensi
                                </Link>
                                <Link href={appUrl(`/tahfidz/penilaian?halaqah_id=${h.id}`)} className="rounded-md border border-slate-200 px-2.5 py-1 text-[11px] font-medium text-slate-700 dark:border-gray-700 dark:text-gray-200">
                                    Penilaian
                                </Link>
                                <Link href={appUrl(`/tahfidz/cetak?halaqah_id=${h.id}`)} className="rounded-md border border-slate-200 px-2.5 py-1 text-[11px] font-medium text-slate-700 dark:border-gray-700 dark:text-gray-200">
                                    Cetak Raport
                                </Link>
                            </div>
                        </div>
                    ))}
                </div>
            )}
        </section>
    );
}

export function SarprasSection({ data, showRoleHeader = false }) {
    if (!data) {
        return null;
    }

    const { kpis = {}, antrean_tiket: tiket = [], antrean_pinjam: pinjam = [], lokasi_ringkas: lokasi = [] } = data;

    return (
        <section aria-label="Dashboard Divisi Sarpras" className="space-y-5">
            {showRoleHeader && (
                <SectionHeader
                    title="Koordinasi Sarana & Prasarana"
                    subtitle="Antrean tiket kerusakan prioritas, persetujuan peminjaman alat, dan kondisi inventaris lokasi."
                    badge="Sarpras"
                    actionHref="/sarpras"
                    actionLabel="Kelola Sarpras"
                />
            )}

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <KpiCard label="Tiket Kerusakan Baru" value={kpis.tiket_baru ?? 0} accent={(kpis.tiket_baru ?? 0) > 0 ? 'rose' : 'emerald'} sublabel="Menunggu tindak lanjut" />
                <KpiCard label="Sedang Ditangani" value={kpis.tiket_diproses ?? 0} accent="amber" sublabel="Diproses / menunggu komponen" />
                <KpiCard label="Peminjaman Aktif" value={kpis.pinjam_aktif ?? 0} accent="sky" sublabel="Menunggu setuju & sedang dipinjam" />
                <KpiCard label="Aset Rusak / Hilang" value={kpis.aset_bermasalah ?? 0} accent={(kpis.aset_bermasalah ?? 0) > 0 ? 'amber' : 'emerald'} sublabel="Butuh perbaikan / penggantian" />
            </div>

            <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <div className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                    <div className="flex items-center justify-between gap-2">
                        <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                            Antrean Tiket Kerusakan Prioritas
                        </h3>
                        <Link href={appUrl('/sarpras')} className="text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                            Buka Tiket &rarr;
                        </Link>
                    </div>
                    {tiket.length === 0 ? (
                        <p className="mt-4 text-xs text-slate-500 dark:text-gray-400">Tidak ada tiket kerusakan terbuka saat ini.</p>
                    ) : (
                        <ul className="mt-3 divide-y divide-slate-100 text-xs dark:divide-gray-800">
                            {tiket.map((t) => (
                                <li key={t.id} className="flex items-start justify-between gap-2 py-2.5">
                                    <div className="min-w-0">
                                        <p className="truncate font-semibold text-slate-900 dark:text-white">
                                            {t.judul}
                                        </p>
                                        <p className="truncate text-[11px] text-slate-500 dark:text-gray-400">
                                            {t.kode_tiket} · {t.lokasi} · Pelapor: {t.pelapor} ({t.tanggal_lapor})
                                        </p>
                                    </div>
                                    <span className={`shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold ${
                                        t.urgensi === 'tinggi'
                                            ? 'bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300'
                                            : 'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300'
                                    }`}>
                                        {t.urgensi_label}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>

                <div className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                    <div className="flex items-center justify-between gap-2">
                        <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                            Peminjaman &amp; Kebutuhan Alat
                        </h3>
                        <Link href={appUrl('/sarpras')} className="text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                            Kelola Pinjaman &rarr;
                        </Link>
                    </div>
                    {pinjam.length === 0 ? (
                        <p className="mt-4 text-xs text-slate-500 dark:text-gray-400">Belum ada permohonan atau peminjaman aktif.</p>
                    ) : (
                        <ul className="mt-3 divide-y divide-slate-100 text-xs dark:divide-gray-800">
                            {pinjam.map((p) => (
                                <li key={p.id} className="flex items-start justify-between gap-2 py-2.5">
                                    <div className="min-w-0">
                                        <p className="truncate font-semibold text-slate-900 dark:text-white">{p.kebutuhan}</p>
                                        <p className="truncate text-[11px] text-slate-500 dark:text-gray-400">
                                            {p.pemohon} · Est. kembali {p.kembali_rencana}
                                        </p>
                                    </div>
                                    <span className={`shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold ${
                                        p.is_overdue
                                            ? 'bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300'
                                            : 'bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300'
                                    }`}>
                                        {p.is_overdue ? 'Terlambat' : p.status_label}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </div>

            {lokasi.length > 0 && (
                <div className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                    <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                        Ringkasan Kondisi Inventaris per Lokasi
                    </h3>
                    <div className="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        {lokasi.map((lok) => (
                            <div key={lok.id} className="flex items-center justify-between rounded-lg border border-slate-100 bg-slate-50/70 px-3.5 py-2.5 text-xs dark:border-gray-800 dark:bg-[#0B0F17]">
                                <div className="min-w-0 pr-2">
                                    <p className="truncate font-semibold text-slate-900 dark:text-white">{lok.nama}</p>
                                    <p className="text-[11px] text-slate-500 dark:text-gray-400">{lok.kode} · {lok.total_aset} aset</p>
                                </div>
                                <span className={`shrink-0 font-mono text-[11px] font-semibold ${lok.rusak_aset > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-emerald-700 dark:text-emerald-400'}`}>
                                    {lok.rusak_aset > 0 ? `${lok.rusak_aset} rusak` : 'Baik semua'}
                                </span>
                            </div>
                        ))}
                    </div>
                </div>
            )}
        </section>
    );
}

export function KesehatanSection({ data, showRoleHeader = false }) {
    if (!data) {
        return null;
    }

    const { kpis = {}, antrean_pending: pending = [], dirawat_aktif: dirawat = [] } = data;

    return (
        <section aria-label="Dashboard PJ Kesehatan UKS" className="space-y-5">
            {showRoleHeader && (
                <SectionHeader
                    title="Unit Kesehatan Santri (Divisi Kesehatan / UKS)"
                    subtitle="Triase cepat laporan sakit mendadak dari kelas KBM dan pemantauan santri dirawat."
                    badge="PJ Kesehatan"
                    actionHref="/kesehatan"
                    actionLabel="Buka Modul Kesehatan"
                />
            )}

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <KpiCard label="Menunggu Pemeriksaan" value={kpis.pending ?? 0} accent={(kpis.pending ?? 0) > 0 ? 'amber' : 'emerald'} sublabel="Laporan dari KBM kelas" />
                <KpiCard label="Sedang Sakit / Dirawat" value={kpis.dirawat ?? 0} accent="sky" sublabel="Aktif tercatat hari ini" />
                <KpiCard label="Riwayat Sembuh" value={kpis.sembuh ?? 0} accent="emerald" sublabel="Pada semester aktif" />
                <KpiCard label="Laporan Ditolak" value={kpis.ditolak ?? 0} sublabel="Bukan indikasi sakit UKS" />
            </div>

            <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <div className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                    <div className="flex items-center justify-between gap-2">
                        <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                            Antrean Pemeriksaan dari Kelas
                        </h3>
                        <Link href={appUrl('/kesehatan')} className="text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                            Verifikasi di UKS &rarr;
                        </Link>
                    </div>
                    {pending.length === 0 ? (
                        <p className="mt-4 text-xs text-slate-500 dark:text-gray-400">Tidak ada laporan sakit menunggu pemeriksaan.</p>
                    ) : (
                        <ul className="mt-3 divide-y divide-slate-100 text-xs dark:divide-gray-800">
                            {pending.map((item) => (
                                <li key={item.id} className="flex items-start justify-between gap-2 py-2.5">
                                    <div className="min-w-0">
                                        <p className="truncate font-semibold text-slate-900 dark:text-white">
                                            {item.santri_nama} <span className="font-normal text-slate-400">({item.kelas})</span>
                                        </p>
                                        <p className="truncate text-[11px] text-slate-500 dark:text-gray-400">
                                            Pelapor: {item.pelapor} · Keluhan: {item.keluhan}
                                        </p>
                                    </div>
                                    <span className="shrink-0 rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700 dark:bg-amber-950/40 dark:text-amber-300">
                                        {item.tanggal}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>

                <div className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                    <div className="flex items-center justify-between gap-2">
                        <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                            Santri Sedang Dirawat / Istirahat Sakit
                        </h3>
                        <Link href={appUrl('/kesehatan')} className="text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                            Kelola Rawat &rarr;
                        </Link>
                    </div>
                    {dirawat.length === 0 ? (
                        <p className="mt-4 text-xs text-slate-500 dark:text-gray-400">Tidak ada santri yang sedang sakit atau dirawat saat ini.</p>
                    ) : (
                        <ul className="mt-3 divide-y divide-slate-100 text-xs dark:divide-gray-800">
                            {dirawat.map((item) => (
                                <li key={item.id} className="flex items-start justify-between gap-2 py-2.5">
                                    <div className="min-w-0">
                                        <p className="truncate font-semibold text-slate-900 dark:text-white">
                                            {item.santri_nama} <span className="font-normal text-slate-400">({item.kelas})</span>
                                        </p>
                                        <p className="truncate text-[11px] text-slate-500 dark:text-gray-400">
                                            Sejak {item.tanggal_mulai} · {item.keluhan}
                                        </p>
                                    </div>
                                    <span className="shrink-0 rounded-full bg-sky-50 px-2 py-0.5 text-[10px] font-semibold text-sky-700 dark:bg-sky-950/40 dark:text-sky-300">
                                        {item.status}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </div>
        </section>
    );
}

export function MusyrifSection({ data, showRoleHeader = false }) {
    if (!data) {
        return null;
    }

    const { kpis = {} } = data;

    return (
        <section aria-label="Dashboard Musyrif Asrama" className="space-y-4">
            {showRoleHeader && (
                <SectionHeader
                    title="Kepengasuhan Asrama (Musyrif)"
                    subtitle="Kontrol izin keluar/pulang pondok, pembinaan kedisiplinan, dan absensi harian asrama."
                    badge="Musyrif Asrama"
                    actionHref="/pelanggaran"
                    actionLabel="Pelanggaran & Perizinan"
                />
            )}

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <KpiCard label="Sedang Izin Keluar" value={kpis.izin_keluar ?? 0} accent="sky" sublabel="Santri di luar pondok" />
                <KpiCard label="Izin Terlambat" value={kpis.izin_terlambat ?? 0} accent={(kpis.izin_terlambat ?? 0) > 0 ? 'rose' : 'emerald'} sublabel="Melewati estimasi kembali" />
                <KpiCard label="Pelanggaran Pembinaan" value={kpis.pelanggaran_aktif ?? 0} accent="amber" sublabel="Tercatat / dalam pembinaan" />
                <KpiCard label="Absensi Harian Hari Ini" value={kpis.sesi_absensi_hari_ini ?? 0} sublabel="Sesi shalat & asrama" />
            </div>

            <div className="flex flex-wrap gap-2">
                <Link href={appUrl('/pelanggaran')} className="rounded-lg bg-[#0B1713] px-3.5 py-2 text-xs font-semibold text-white dark:bg-emerald-500 dark:text-slate-950">
                    Catat Pelanggaran &amp; Izin &rarr;
                </Link>
                <Link href={appUrl('/absensi-harian')} className="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200">
                    Absensi Santri Harian
                </Link>
                <Link href={appUrl('/sarpras')} className="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200">
                    Lapor Kerusakan Sarpras
                </Link>
            </div>
        </section>
    );
}
