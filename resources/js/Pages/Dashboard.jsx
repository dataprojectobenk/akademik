// resources/js/Pages/Dashboard.jsx
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import ZenithShell from '../Components/ZenithShell';
import { appUrl } from '../lib/url';

const ROLE_LABELS = {
    super_admin: 'Super Admin / TU',
    mudir: "Mudir Ma'had",
    wali_kelas: 'Wali Kelas',
    ustadz: 'Ustadz Pengajar',
    musyrif: 'Musyrif Asrama',
    pengampu_tahfidz: 'Pengampu Tahfidz',
    pj_tahfidz: 'PJ Tahfidz',
    kesehatan: 'Divisi Kesehatan / UKS',
    sarpras: 'Divisi / Koordinator Sarpras',
};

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

const ACTIVE_MODULE_META = {
    'leger-nilai': {
        title: 'Leger Nilai Akademik',
        description: 'Pengisian nilai PTS (30%), UH 1–4 (40%), PAS (30%), dan remedial cap KKM per kelas dan mata pelajaran.',
        needsKelasAndMapel: true,
    },
    'leger-minat': {
        title: 'Minat & Ekstrakurikuler',
        description: 'Pencatatan keikutsertaan dan predikat kegiatan ekstrakurikuler santri per rombel.',
        needsKelasAndMapel: false,
    },
    'leger-sp': {
        title: 'Penilaian Sikap & Perilaku',
        description: 'Evaluasi 11 aspek sikap dan 11 aspek perilaku santri oleh wali kelas.',
        needsKelasAndMapel: false,
    },
    'absensi-prestasi': {
        title: 'Absensi Raport & Prestasi',
        description: 'Rekap ketidakhadiran (Sakit, Izin, Alpha) serta catatan prestasi santri selama satu semester.',
        needsKelasAndMapel: false,
    },
    catatan: {
        title: 'Catatan Asatidz',
        description: 'Narasi pembinaan wali kelas dan catatan resmi pada lembar akhir e-rapor.',
        needsKelasAndMapel: false,
    },
    'cetak-raport': {
        title: 'Cetak & Pengesahan E-Rapor',
        description: 'Verifikasi kelengkapan nilai, penetapan peringkat, dan pencetakan rapor resmi santri.',
        needsKelasAndMapel: false,
    },
    'data-santri': {
        title: 'Data Santri & Biodata',
        description: 'Pengelolaan profil santri, NIS/NISN, biodata wali, dan penempatan rombel.',
        needsKelasAndMapel: false,
    },
    kurikulum: {
        title: 'Kurikulum & Pengaturan KKM',
        description: 'Penetapan mata pelajaran pokok/tambahan, bobot nilai, dan KKM standar tiap rombel.',
        needsKelasAndMapel: false,
    },
};

const PESANTREN_MODULES = [
    {
        id: 'akademik-rapor',
        title: 'Akademik & E-Rapor',
        status: 'active',
        statusLabel: 'Fokus Aktif',
        summary: 'Entry leger nilai (PTS, UH, PAS, Remedial), sikap/perilaku, ekskul, dan cetak e-rapor Wustha & Ulya.',
        permissions: ['rapor.nilai', 'rapor.minat', 'rapor.sikap', 'rapor.absensi', 'rapor.catatan', 'rapor.cetak'],
        roles: ['super_admin', 'mudir', 'wali_kelas', 'ustadz'],
    },
    {
        id: 'absensi-harian',
        title: 'Absensi Santri Harian',
        status: 'planned',
        statusLabel: 'Tahap Berikutnya',
        summary: 'Presensi KBM harian, halaqah tahfidz, serta rekap kehadiran shalat berjamaah terintegrasi dengan raport.',
        permissions: ['pesantren.absensi'],
        roles: ['super_admin', 'mudir', 'wali_kelas', 'musyrif'],
    },
    {
        id: 'kepengasuhan-pelanggaran',
        title: 'Catatan Pelanggaran & Izin',
        status: 'planned',
        statusLabel: 'Tahap Berikutnya',
        summary: 'Pencatatan kedisiplinan santri, tindak lanjut pembinaan musyrif, dan riwayat perizinan keluar asrama.',
        permissions: ['pesantren.pelanggaran'],
        roles: ['super_admin', 'mudir', 'wali_kelas', 'musyrif'],
    },
    {
        id: 'koordinasi-sarpras',
        title: 'Koordinasi Sarpras',
        status: 'planned',
        statusLabel: 'Tahap Berikutnya',
        summary: 'Pelaporan kerusakan fasilitas kelas/asrama, inventaris aset lembaga, dan koordinasi tindak lanjut teknisi.',
        permissions: ['pesantren.sarpras'],
        roles: ['super_admin', 'mudir', 'wali_kelas', 'ustadz', 'musyrif'],
    },
];

export default function Dashboard({
    periodeAktif,
    stats,
    asatidzSummary = null,
    kelasList = [],
    mapelProgress = [],
}) {
    const { auth } = usePage().props;
    const user = auth?.user;
    const userRole = user?.role ?? 'super_admin';
    const userPermissions = Array.isArray(user?.permissions) ? user.permissions : null;
    const canEntryNilai = userRole === 'super_admin' || (userPermissions ? userPermissions.includes('rapor.nilai') : ['wali_kelas', 'ustadz'].includes(userRole));
    const canCetakRaport = userRole === 'super_admin' || (userPermissions ? userPermissions.includes('rapor.cetak') : ['mudir', 'wali_kelas'].includes(userRole));
    const hasAcademicAccess = canEntryNilai || canCetakRaport || (userPermissions ? ['rapor.minat', 'rapor.sikap', 'rapor.absensi', 'rapor.catatan'].some((p) => userPermissions.includes(p)) : ['mudir', 'wali_kelas', 'ustadz'].includes(userRole));
    const primaryEntryKelas = kelasList.find((k) => k.can_entry_nilai) ?? kelasList[0] ?? null;

    const [activeNav, setActiveNav] = useState('overview');
    const [filterKelasId, setFilterKelasId] = useState('all');
    const [filterStatus, setFilterStatus] = useState('all');
    const [entryKelasId, setEntryKelasId] = useState(kelasList[0]?.id ?? null);

    const filteredMapel = useMemo(() => {
        return mapelProgress.filter((item) => {
            if (filterKelasId !== 'all' && Number(item.kelas_id) !== Number(filterKelasId)) {
                return false;
            }
            if (filterStatus !== 'all' && item.status_input !== filterStatus) {
                return false;
            }
            return true;
        });
    }, [mapelProgress, filterKelasId, filterStatus]);

    const entryKelasMapels = useMemo(() => {
        if (!entryKelasId) {
            return [];
        }
        return mapelProgress.filter((item) => Number(item.kelas_id) === Number(entryKelasId));
    }, [mapelProgress, entryKelasId]);

    const completionRate =
        stats.total_mapel > 0 ? Math.round((stats.mapel_selesai / stats.total_mapel) * 100) : 0;

    const visibleModules = useMemo(() => {
        const userPermissions = Array.isArray(user?.permissions) ? user.permissions : null;
        return PESANTREN_MODULES.filter((mod) => {
            if (userRole === 'super_admin') {
                return true;
            }
            if (userPermissions) {
                return Array.isArray(mod.permissions) && mod.permissions.some((perm) => userPermissions.includes(perm));
            }
            return mod.roles.includes(userRole);
        });
    }, [user, userRole]);

    const activeModuleMeta = ACTIVE_MODULE_META[activeNav] ?? null;

    const handleOpenEntryContext = (kelasId, targetNav = 'leger-nilai') => {
        const routeMap = {
            'leger-nilai': '/rapor/nilai',
            'leger-minat': '/rapor/minat',
            'leger-sp': '/rapor/sikap',
            'absensi-prestasi': '/rapor/absensi',
            catatan: '/rapor/catatan',
            'cetak-raport': '/rapor/cetak',
        };
        const targetPath = routeMap[targetNav];
        if (targetPath) {
            router.visit(appUrl(`${targetPath}${kelasId ? `?kelas_id=${kelasId}` : ''}`));
            return;
        }
        setEntryKelasId(kelasId);
        setActiveNav(targetNav);
    };

    return (
        <>
            <Head title="Dashboard" />

            <ZenithShell
                activeNav={activeNav}
                onSelectNav={setActiveNav}
                user={user}
                periodeLabel={
                    periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum Ada Periode'
                }
            >
                <div className="mx-auto max-w-7xl space-y-8">
                    {activeNav === 'overview' ? (
                        <>
                            {/* Page Header */}
                            <div className="flex flex-col gap-4 border-b border-slate-200 pb-5 sm:flex-row sm:items-end sm:justify-between dark:border-[#1F2937]">
                                <div>
                                    <p className="text-xs font-medium text-emerald-700 dark:text-emerald-400">
                                        {ROLE_LABELS[userRole] ?? userRole}
                                        {periodeAktif?.titimangsa ? ` · Titimangsa Raport: ${periodeAktif.titimangsa}` : ''}
                                    </p>
                                    <h1 className="mt-1 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl dark:text-white">
                                        Ahlan wa Sahlan, {user?.nama_lengkap}
                                    </h1>
                                    <p className="mt-1 text-xs text-slate-500 dark:text-gray-400">
                                        Ringkasan progres entry e-rapor pada periode aktif serta kesiapan modul manajemen pesantren.
                                    </p>
                                </div>

                                {kelasList.length > 0 && (canEntryNilai || canCetakRaport) && (
                                    <div className="flex flex-wrap items-center gap-2">
                                        <button
                                            type="button"
                                            onClick={() => handleOpenEntryContext(canEntryNilai ? primaryEntryKelas?.id : kelasList[0].id, canEntryNilai ? 'leger-nilai' : 'cetak-raport')}
                                            className="inline-flex min-h-10 items-center gap-2 rounded-lg bg-[#0B1713] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#162C24] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B1713] dark:bg-emerald-500 dark:text-slate-950 dark:hover:bg-emerald-400"
                                        >
                                            <span>{canEntryNilai ? 'Mulai Entry Nilai' : 'Buka Cetak E-Rapor'}</span>
                                            <svg className="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                            </svg>
                                        </button>
                                    </div>
                                )}
                            </div>

                            {/* KPI Summary (Clean Typographic Stats) */}
                            <section aria-label="Ringkasan Statistik E-Rapor" className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                <div className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                                    <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                        Santri Aktif
                                    </p>
                                    <p className="mt-2 font-mono text-2xl font-bold tabular-nums text-slate-900 dark:text-white">
                                        {stats.total_santri_aktif}
                                    </p>
                                    <p className="mt-1 text-xs text-slate-500 dark:text-gray-400">
                                        Terdaftar pada periode berjalan
                                    </p>
                                </div>

                                <div className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                                    <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                        Rombel / Kelas
                                    </p>
                                    <p className="mt-2 font-mono text-2xl font-bold tabular-nums text-slate-900 dark:text-white">
                                        {stats.total_kelas}
                                    </p>
                                    <p className="mt-1 text-xs text-slate-500 dark:text-gray-400">
                                        Dalam lingkup akses Anda
                                    </p>
                                </div>

                                <div className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                                    <div className="flex items-center justify-between">
                                        <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                            Mapel Selesai Input
                                        </p>
                                        <span className="font-mono text-xs font-semibold tabular-nums text-emerald-700 dark:text-emerald-400">
                                            {completionRate}%
                                        </span>
                                    </div>
                                    <p className="mt-2 font-mono text-2xl font-bold tabular-nums text-slate-900 dark:text-white">
                                        {stats.mapel_selesai}
                                        <span className="text-base font-normal text-slate-400 dark:text-gray-500">
                                            {' '}
                                            / {stats.total_mapel}
                                        </span>
                                    </p>
                                    <div className="mt-2.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-gray-800">
                                        <div
                                            className="h-full rounded-full bg-emerald-600 transition-all duration-300 dark:bg-emerald-500"
                                            style={{ width: `${completionRate}%` }}
                                        />
                                    </div>
                                </div>

                                <div className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                                    <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                        Raport Final / Terbit
                                    </p>
                                    <p className="mt-2 font-mono text-2xl font-bold tabular-nums text-slate-900 dark:text-white">
                                        {stats.raport_siap}
                                    </p>
                                    <p className="mt-1 text-xs text-slate-500 dark:text-gray-400">
                                        Siap cetak pada semester ini
                                    </p>
                                </div>
                            </section>

                            {asatidzSummary && (
                                <section
                                    aria-label="Rekap Pengguna dan Asatidz"
                                    className="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between dark:border-[#1F2937] dark:bg-[#111827]"
                                >
                                    <div className="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs">
                                        <span className="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                            Rekap Pengguna &amp; Asatidz
                                        </span>
                                        <span className="text-slate-600 dark:text-gray-300">
                                            Total{' '}
                                            <span className="font-mono font-bold tabular-nums text-slate-900 dark:text-white">
                                                {asatidzSummary.total}
                                            </span>
                                        </span>
                                        <span className="text-slate-600 dark:text-gray-300">
                                            Aktif{' '}
                                            <span className="font-mono font-bold tabular-nums text-emerald-700 dark:text-emerald-400">
                                                {asatidzSummary.aktif}
                                            </span>
                                        </span>
                                        <span className="text-slate-600 dark:text-gray-300">
                                            Akun Login{' '}
                                            <span className="font-mono font-bold tabular-nums text-slate-900 dark:text-white">
                                                {asatidzSummary.dengan_akun}
                                            </span>
                                        </span>
                                        <span className="text-slate-600 dark:text-gray-300">
                                            Pengajar{' '}
                                            <span className="font-mono font-bold tabular-nums text-slate-900 dark:text-white">
                                                {asatidzSummary.pengajar}
                                            </span>
                                        </span>
                                    </div>
                                    {(userRole === 'super_admin' || (Array.isArray(user?.permissions) && user.permissions.includes('asatidz.manage'))) && (
                                        <Link
                                            href={appUrl('/asatidz')}
                                            className="shrink-0 text-xs font-semibold text-emerald-700 hover:text-emerald-800 dark:text-emerald-400 dark:hover:text-emerald-300"
                                        >
                                            Kelola Asatidz &rarr;
                                        </Link>
                                    )}
                                </section>
                            )}

                            {/* Rombel Readiness & Contextual Entry Points */}
                            {hasAcademicAccess && (
                                <section aria-label="Kesiapan Rombel untuk Entry Raport" className="space-y-3">
                                <div className="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <h2 className="text-sm font-bold text-slate-900 dark:text-white">
                                            Rombel Aktif &amp; Akses Entry Data Raport
                                        </h2>
                                        <p className="text-xs text-slate-500 dark:text-gray-400">
                                            Pilih kelas saat hendak masuk ke pengisian nilai atau memfilter progres mata pelajaran.
                                        </p>
                                    </div>
                                    {filterKelasId !== 'all' && (
                                        <button
                                            type="button"
                                            onClick={() => setFilterKelasId('all')}
                                            className="self-start text-xs font-medium text-emerald-700 hover:underline dark:text-emerald-400"
                                        >
                                            Tampilkan semua kelas
                                        </button>
                                    )}
                                </div>

                                {kelasList.length === 0 ? (
                                    <div className="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-center text-xs text-slate-500 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-400">
                                        Belum ada rombel yang terhubung dengan akun atau periode aktif saat ini.
                                    </div>
                                ) : (
                                    <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                                        {kelasList.map((kelas) => {
                                            const isFiltered = filterKelasId === String(kelas.id);
                                            const mapelTotal = kelas.mapel_total ?? 0;
                                            const mapelDone = kelas.mapel_selesai ?? 0;
                                            const kelasPct = mapelTotal > 0 ? Math.round((mapelDone / mapelTotal) * 100) : 0;

                                            return (
                                                <div
                                                    key={kelas.id}
                                                    className={`flex flex-col justify-between rounded-xl border bg-white p-5 transition-colors dark:bg-[#111827] ${
                                                        isFiltered
                                                            ? 'border-emerald-500 ring-1 ring-emerald-500/20 dark:border-emerald-500'
                                                            : 'border-slate-200 dark:border-[#1F2937]'
                                                    }`}
                                                >
                                                    <div>
                                                        <div className="flex items-start justify-between gap-2">
                                                            <div>
                                                                <span className="inline-block rounded bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-slate-600 dark:bg-gray-800 dark:text-gray-300">
                                                                    {kelas.jenjang}
                                                                </span>
                                                                <h3 className="mt-2 text-base font-bold text-slate-900 dark:text-white">
                                                                    Kelas {kelas.nama_kelas}
                                                                </h3>
                                                            </div>
                                                            <span className="font-mono text-xs text-slate-500 tabular-nums dark:text-gray-400">
                                                                KKM {kelas.kkm_default}
                                                            </span>
                                                        </div>

                                                        <p className="mt-1 text-xs text-slate-500 dark:text-gray-400">
                                                            Wali Kelas:{' '}
                                                            <span className="font-medium text-slate-700 dark:text-gray-200">
                                                                {kelas.wali_kelas}
                                                            </span>
                                                        </p>

                                                        <div className="mt-4 flex items-center justify-between text-xs text-slate-500 dark:text-gray-400">
                                                            <span>{kelas.santri_count} Santri</span>
                                                            <span className="font-mono tabular-nums">
                                                                {mapelDone}/{mapelTotal} Mapel ({kelasPct}%)
                                                            </span>
                                                        </div>
                                                    </div>

                                                    <div className="mt-4 flex items-center gap-2 border-t border-slate-100 pt-3.5 dark:border-gray-800">
                                                        {(() => {
                                                            const canEntryKelas = canEntryNilai && (kelas.can_entry_nilai ?? true);
                                                            if (!canEntryKelas && !canCetakRaport) {
                                                                return null;
                                                            }
                                                            return (
                                                                <button
                                                                    type="button"
                                                                    onClick={() => handleOpenEntryContext(kelas.id, canEntryKelas ? 'leger-nilai' : 'cetak-raport')}
                                                                    className="flex-1 rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition-colors hover:bg-slate-800 dark:bg-emerald-500 dark:text-slate-950 dark:hover:bg-emerald-400"
                                                                >
                                                                    {canEntryKelas ? 'Isi Nilai Kelas' : 'Lihat Cetak Raport'}
                                                                </button>
                                                            );
                                                        })()}
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                setFilterKelasId((prev) =>
                                                                    prev === String(kelas.id) ? 'all' : String(kelas.id),
                                                                )
                                                            }
                                                            aria-pressed={isFiltered}
                                                            className={`rounded-lg border px-3 py-2 text-xs font-medium transition-colors ${
                                                                isFiltered
                                                                    ? 'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300'
                                                                    : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-300 dark:hover:bg-gray-800'
                                                            }`}
                                                        >
                                                            {isFiltered ? 'Terfilter' : 'Filter Mapel'}
                                                        </button>
                                                    </div>
                                                </div>
                                            );
                                        })}
                                    </div>
                                )}
                                </section>
                            )}

                            {/* Mapel Progress Table with Local Contextual Filters */}
                            {hasAcademicAccess && (
                                <section className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <h2 className="text-sm font-bold text-slate-900 dark:text-white">
                                            Daftar Mata Pelajaran &amp; Status Input Nilai
                                        </h2>
                                        <p className="text-xs text-slate-500 dark:text-gray-400">
                                            Menampilkan mata pelajaran sesuai peran Anda ({filteredMapel.length} dari {mapelProgress.length} mapel).
                                        </p>
                                    </div>

                                    <div className="flex flex-wrap items-center gap-2">
                                        {kelasList.length > 1 && (
                                            <select
                                                aria-label="Filter mata pelajaran berdasarkan kelas"
                                                value={filterKelasId}
                                                onChange={(e) => setFilterKelasId(e.target.value)}
                                                className="h-8 rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-xs font-medium text-slate-700 focus:border-emerald-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-200"
                                            >
                                                <option value="all">Semua Kelas</option>
                                                {kelasList.map((k) => (
                                                    <option key={k.id} value={String(k.id)}>
                                                        {k.nama_kelas}
                                                    </option>
                                                ))}
                                            </select>
                                        )}

                                        <div role="group" aria-label="Filter status input nilai" className="flex items-center rounded-lg border border-slate-200 bg-slate-50 p-0.5 dark:border-gray-700 dark:bg-[#0B0F17]">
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
                                    aria-labelledby="dashboard-mapel-caption"
                                    className="mt-4 max-h-96 overflow-auto rounded-lg border border-slate-100 dark:border-gray-800"
                                >
                                    <table className="w-full border-collapse text-left text-xs">
                                        <caption id="dashboard-mapel-caption" className="sr-only">
                                            Progress input nilai mata pelajaran pada periode aktif
                                        </caption>
                                        <thead className="sticky top-0 z-10 bg-slate-50 dark:bg-[#0B0F17]">
                                            <tr className="border-b border-slate-200 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:border-gray-800 dark:text-gray-400">
                                                <th scope="col" className="px-3 py-2.5">Kelas</th>
                                                <th scope="col" className="px-3 py-2.5">Mata Pelajaran</th>
                                                <th scope="col" className="px-3 py-2.5">Kategori</th>
                                                <th scope="col" className="px-3 py-2.5">Pengampu</th>
                                                <th scope="col" className="px-3 py-2.5 text-right">KKM</th>
                                                <th scope="col" className="px-3 py-2.5 text-right">Status Input</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100 text-slate-700 dark:divide-gray-800 dark:text-gray-300">
                                            {filteredMapel.length === 0 ? (
                                                <tr>
                                                    <td colSpan={6} className="px-3 py-8 text-center text-slate-400 dark:text-gray-500">
                                                        Tidak ada mata pelajaran yang cocok dengan filter aktif.
                                                    </td>
                                                </tr>
                                            ) : (
                                                filteredMapel.map((item) => {
                                                    const badge = STATUS_LABEL_MAP[item.status_input] ?? STATUS_LABEL_MAP.belum_mulai;
                                                    return (
                                                        <tr key={item.id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                                            <td className="px-3 py-2.5 font-medium whitespace-nowrap">{item.kelas}</td>
                                                            <td className="px-3 py-2.5 font-semibold text-slate-900 dark:text-white">
                                                                {item.nama}
                                                            </td>
                                                            <td className="px-3 py-2.5">{item.kategori}</td>
                                                            <td className="px-3 py-2.5">{item.pengampu}</td>
                                                            <td className="px-3 py-2.5 text-right font-mono tabular-nums">{item.kkm}</td>
                                                            <td className="px-3 py-2.5 text-right whitespace-nowrap">
                                                                <span className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold ${badge.cls}`}>
                                                                    {badge.label}
                                                                </span>
                                                            </td>
                                                        </tr>
                                                    );
                                                })
                                            )}
                                        </tbody>
                                    </table>
                                </div>
                                </section>
                            )}

                            {/* Modular Pesantren Platform Roadmap */}
                            <section aria-label="Ekosistem Modul Sistem Manajemen Pesantren" className="space-y-3">
                                <div>
                                    <h2 className="text-sm font-bold text-slate-900 dark:text-white">
                                        Modul Sistem Manajemen Pesantren
                                    </h2>
                                    <p className="text-xs text-slate-500 dark:text-gray-400">
                                        Arsitektur modular yang disiapkan untuk ekspansi bertahap operasional pesantren.
                                    </p>
                                </div>

                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                    {visibleModules.map((mod) => {
                                        const isReady = mod.status === 'active';
                                        return (
                                            <div
                                                key={mod.id}
                                                className={`flex flex-col justify-between rounded-xl border p-4 ${
                                                    isReady
                                                        ? 'border-emerald-200 bg-emerald-50/40 dark:border-emerald-900/60 dark:bg-emerald-950/20'
                                                        : 'border-slate-200 bg-white/70 dark:border-[#1F2937] dark:bg-[#111827]/60'
                                                }`}
                                            >
                                                <div>
                                                    <div className="flex items-center justify-between gap-2">
                                                        <span
                                                            className={`inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[10px] font-semibold ${
                                                                isReady
                                                                    ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-300'
                                                                    : 'bg-slate-100 text-slate-500 dark:bg-gray-800 dark:text-gray-400'
                                                            }`}
                                                        >
                                                            {isReady && (
                                                                <span className="h-1.5 w-1.5 rounded-full bg-emerald-600 dark:bg-emerald-400" aria-hidden="true" />
                                                            )}
                                                            {mod.statusLabel}
                                                        </span>
                                                    </div>
                                                    <h3 className="mt-3 text-sm font-bold text-slate-900 dark:text-white">
                                                        {mod.title}
                                                    </h3>
                                                    <p className="mt-1.5 text-xs leading-relaxed text-slate-600 dark:text-gray-400">
                                                        {mod.summary}
                                                    </p>
                                                </div>

                                                {isReady && kelasList.length > 0 && (canEntryNilai || canCetakRaport) && (
                                                    <div className="mt-4 pt-3 border-t border-emerald-200/70 dark:border-emerald-900/40">
                                                        <button
                                                            type="button"
                                                            onClick={() => handleOpenEntryContext(kelasList[0].id, canEntryNilai ? 'leger-nilai' : 'cetak-raport')}
                                                            className="text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400"
                                                        >
                                                            {canEntryNilai ? 'Buka Alur Entry Raport →' : 'Buka Cetak E-Rapor →'}
                                                        </button>
                                                    </div>
                                                )}
                                            </div>
                                        );
                                    })}
                                </div>
                            </section>
                        </>
                    ) : (
                        /* Contextual Entry Workspace View (Class Selection at Point of Entry) */
                        <section className="space-y-6">
                            <div className="flex flex-col gap-3 border-b border-slate-200 pb-5 sm:flex-row sm:items-center sm:justify-between dark:border-[#1F2937]">
                                <div>
                                    <button
                                        type="button"
                                        onClick={() => setActiveNav('overview')}
                                        className="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 hover:text-slate-900 dark:text-gray-400 dark:hover:text-white"
                                    >
                                        <svg className="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 19l-7-7 7-7" />
                                        </svg>
                                        <span>Kembali ke Beranda</span>
                                    </button>
                                    <h1 className="mt-2 text-xl font-bold tracking-tight text-slate-900 dark:text-white">
                                        {activeModuleMeta?.title ?? 'Modul Akademik'}
                                    </h1>
                                    <p className="mt-1 text-xs text-slate-500 dark:text-gray-400">
                                        {activeModuleMeta?.description}
                                    </p>
                                </div>
                            </div>

                            <div className="rounded-xl border border-slate-200 bg-white p-5 sm:p-6 dark:border-[#1F2937] dark:bg-[#111827]">
                                <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                                    <div>
                                        <h2 className="text-sm font-bold text-slate-900 dark:text-white">
                                            Langkah 1 — Pilih Kelas / Rombel
                                        </h2>
                                        <p className="mt-0.5 text-xs text-slate-500 dark:text-gray-400">
                                            Pemilihan rombel dilakukan langsung saat akan mengisi data agar konteks kelas selalu jelas.
                                        </p>
                                    </div>

                                    {kelasList.length > 0 && (
                                        <div className="w-full sm:w-64">
                                            <label
                                                htmlFor="entry-kelas-select"
                                                className="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400"
                                            >
                                                Rombel Tujuan
                                            </label>
                                            <select
                                                id="entry-kelas-select"
                                                value={entryKelasId ?? ''}
                                                onChange={(e) => setEntryKelasId(Number(e.target.value))}
                                                className="mt-1.5 h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs font-medium text-slate-900 focus:border-emerald-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                            >
                                                {kelasList.map((k) => (
                                                    <option key={k.id} value={k.id}>
                                                        {k.nama_kelas} ({k.santri_count} santri · KKM {k.kkm_default})
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                    )}
                                </div>

                                {activeModuleMeta?.needsKelasAndMapel && entryKelasMapels.length > 0 && (
                                    <div className="mt-6 border-t border-slate-100 pt-5 dark:border-gray-800">
                                        <h3 className="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                            Langkah 2 — Pilih Mata Pelajaran pada Rombel Terpilih
                                        </h3>
                                        <div className="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                            {entryKelasMapels.map((mapel) => {
                                                const badge = STATUS_LABEL_MAP[mapel.status_input] ?? STATUS_LABEL_MAP.belum_mulai;
                                                return (
                                                    <div
                                                        key={mapel.id}
                                                        className="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50/70 px-3.5 py-3 dark:border-gray-800 dark:bg-[#0B0F17]"
                                                    >
                                                        <div className="min-w-0 pr-2">
                                                            <p className="truncate text-xs font-semibold text-slate-900 dark:text-white">
                                                                {mapel.nama}
                                                            </p>
                                                            <p className="mt-0.5 truncate text-[11px] text-slate-500 dark:text-gray-400">
                                                                {mapel.pengampu} · KKM {mapel.kkm}
                                                            </p>
                                                        </div>
                                                        <span className={`shrink-0 rounded-full border px-2 py-0.5 text-[10px] font-semibold ${badge.cls}`}>
                                                            {badge.label}
                                                        </span>
                                                    </div>
                                                );
                                            })}
                                        </div>
                                    </div>
                                )}

                                <div className="mt-6 rounded-lg border border-emerald-200 bg-emerald-50/60 px-4 py-3 text-xs text-emerald-900 dark:border-emerald-900/60 dark:bg-emerald-950/30 dark:text-emerald-200">
                                    Alur seleksi kelas dan mata pelajaran siap dihubungkan ke form input lengkap (CRUD &amp; Leger) pada tahap implementasi modul entry raport.
                                </div>
                            </div>
                        </section>
                    )}
                </div>
            </ZenithShell>
        </>
    );
}
