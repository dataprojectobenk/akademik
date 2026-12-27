// resources/js/Pages/Dashboard.jsx
import { Head, Link, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import { PengampuMapelSection, WaliKelasSection } from '../Components/Dashboard/AcademicSections';
import { AdminSection, MudirSection } from '../Components/Dashboard/AdminMudirSections';
import { KpiCard, RoleFocusBar } from '../Components/Dashboard/SharedWidgets';
import {
    KesehatanSection,
    MusyrifSection,
    PengampuTahfidzSection,
    PjTahfidzSection,
    SarprasSection,
} from '../Components/Dashboard/TahfidzOpsSections';
import ZenithShell from '../Components/ZenithShell';
import { appUrl } from '../lib/url';

const ROLE_LABELS = {
    super_admin: 'Super Admin / TU',
    mudir: "Mudir Ma'had",
    wali_kelas: 'Wali Kelas',
    ustadz: 'Pengampu Mapel',
    musyrif: 'Musyrif Asrama',
    pengampu_tahfidz: 'Pengampu Tahfidz',
    pj_tahfidz: 'PJ Tahfidz',
    kesehatan: 'PJ Kesehatan / UKS',
    sarpras: 'Divisi Sarpras',
};

const PRIMARY_CTA_BY_ROLE = {
    super_admin: { label: 'Progress E-Rapor', href: '/rapor/progress' },
    mudir: { label: 'Progress E-Rapor', href: '/rapor/progress' },
    wali_kelas: { label: 'Progress E-Rapor', href: '/rapor/progress' },
    ustadz: { label: 'Isi Jurnal & Absensi KBM', href: '/kbm/jurnal' },
    sarpras: { label: 'Kelola Sarpras', href: '/sarpras' },
    pj_tahfidz: { label: 'Progress Rapot Tahfidz', href: '/tahfidz/progress' },
    pengampu_tahfidz: { label: 'Setoran Harian Tahfidz', href: '/tahfidz/setoran' },
    kesehatan: { label: 'Buka Unit Kesehatan (UKS)', href: '/kesehatan' },
    musyrif: { label: 'Pelanggaran & Perizinan', href: '/pelanggaran' },
};

function readStoredFocus(userId, validCodes) {
    if (!userId || typeof window === 'undefined') {
        return 'all';
    }
    try {
        const stored = localStorage.getItem(`zenith-dashboard-focus-${userId}`);
        if (stored && (stored === 'all' || validCodes.includes(stored))) {
            return stored;
        }
    } catch {
        // Abaikan error penyimpanan lokal
    }
    return 'all';
}

export default function Dashboard({
    periodeAktif = null,
    stats = {},
    roleDashboard = null,
}) {
    const { auth } = usePage().props;
    const user = auth?.user;
    const userRole = user?.role ?? 'super_admin';

    const activeSections = roleDashboard?.active_sections ?? [];
    const validCodes = useMemo(() => activeSections.map((s) => s.kode), [activeSections]);
    const isMultiRole = Boolean(roleDashboard?.is_multi_role);
    const urgentTasks = roleDashboard?.urgent_tasks ?? [];
    const sections = roleDashboard?.sections ?? {};

    const [focusRole, setFocusRole] = useState(() => readStoredFocus(user?.id, validCodes));

    useEffect(() => {
        if (focusRole !== 'all' && !validCodes.includes(focusRole)) {
            setFocusRole('all');
        }
    }, [focusRole, validCodes]);

    const handleSelectFocus = (kode) => {
        setFocusRole(kode);
        if (user?.id && typeof window !== 'undefined') {
            try {
                localStorage.setItem(`zenith-dashboard-focus-${user.id}`, kode);
            } catch {
                // Abaikan error penyimpanan lokal
            }
        }
    };

    const roleLabels = Array.isArray(user?.role_labels) && user.role_labels.length > 0
        ? user.role_labels
        : [ROLE_LABELS[userRole] ?? user?.role_label ?? userRole];

    const effectiveCtaRole = focusRole !== 'all' ? focusRole : (activeSections[0]?.kode ?? userRole);
    const primaryCta = PRIMARY_CTA_BY_ROLE[effectiveCtaRole] ?? null;

    const shouldShow = (kode) => Boolean(sections[kode]) && (focusRole === 'all' || focusRole === kode);
    const showRoleHeaders = isMultiRole && focusRole === 'all';
    const hasAnyStandardSection = Object.keys(sections).length > 0;

    return (
        <>
            <Head title="Dashboard" />

            <ZenithShell
                activeNav="overview"
                user={user}
                periodeLabel={
                    periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum Ada Periode'
                }
            >
                <div className="mx-auto max-w-7xl space-y-6">
                    {/* Page Header */}
                    <div className="flex flex-col gap-4 border-b border-slate-200 pb-5 sm:flex-row sm:items-end sm:justify-between dark:border-[#1F2937]">
                        <div>
                            <div className="flex flex-wrap items-center gap-1.5">
                                {roleLabels.map((label) => (
                                    <span
                                        key={label}
                                        className="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300"
                                    >
                                        {label}
                                    </span>
                                ))}
                                {periodeAktif?.titimangsa && (
                                    <span className="text-[11px] text-slate-500 dark:text-gray-400">
                                        · Titimangsa: {periodeAktif.titimangsa}
                                    </span>
                                )}
                                {periodeAktif?.is_locked && (
                                    <span className="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700 dark:bg-amber-950/50 dark:text-amber-300">
                                        Periode Terkunci
                                    </span>
                                )}
                            </div>
                            <h1 className="mt-1.5 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl dark:text-white">
                                Ahlan wa Sahlan, {user?.nama_lengkap}
                            </h1>
                            <p className="mt-1 text-xs text-slate-500 dark:text-gray-400">
                                Ringkasan tugas harian dan pantauan kinerja sesuai amanah pada semester aktif.
                            </p>
                        </div>

                        {primaryCta && (
                            <div className="flex flex-wrap items-center gap-2">
                                <Link
                                    href={appUrl(primaryCta.href)}
                                    className="inline-flex min-h-10 items-center gap-2 rounded-lg bg-[#0B1713] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#162C24] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B1713] dark:bg-emerald-500 dark:text-slate-950 dark:hover:bg-emerald-400"
                                >
                                    <span>{primaryCta.label}</span>
                                    <svg className="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                    </svg>
                                </Link>
                            </div>
                        )}
                    </div>

                    {/* Switcher Fokus Peran (Rangkap Peran) & Strip Tugas Mendesak */}
                    <RoleFocusBar
                        isMultiRole={isMultiRole}
                        activeSections={activeSections}
                        focusRole={focusRole}
                        onSelectFocus={handleSelectFocus}
                        urgentTasks={urgentTasks}
                    />

                    {/* Seksi Dashboard Per Peran */}
                    {hasAnyStandardSection ? (
                        <div className="space-y-8">
                            {shouldShow('super_admin') && (
                                <AdminSection data={sections.super_admin} showRoleHeader={showRoleHeaders} />
                            )}
                            {shouldShow('mudir') && (
                                <MudirSection data={sections.mudir} showRoleHeader={showRoleHeaders} />
                            )}
                            {shouldShow('wali_kelas') && (
                                <WaliKelasSection data={sections.wali_kelas} showRoleHeader={showRoleHeaders} />
                            )}
                            {shouldShow('ustadz') && (
                                <PengampuMapelSection data={sections.ustadz} showRoleHeader={showRoleHeaders} />
                            )}
                            {shouldShow('pj_tahfidz') && (
                                <PjTahfidzSection data={sections.pj_tahfidz} showRoleHeader={showRoleHeaders} />
                            )}
                            {shouldShow('pengampu_tahfidz') && (
                                <PengampuTahfidzSection data={sections.pengampu_tahfidz} showRoleHeader={showRoleHeaders} />
                            )}
                            {shouldShow('kesehatan') && (
                                <KesehatanSection data={sections.kesehatan} showRoleHeader={showRoleHeaders} />
                            )}
                            {shouldShow('sarpras') && (
                                <SarprasSection data={sections.sarpras} showRoleHeader={showRoleHeaders} />
                            )}
                            {shouldShow('musyrif') && (
                                <MusyrifSection data={sections.musyrif} showRoleHeader={showRoleHeaders} />
                            )}
                        </div>
                    ) : (
                        <section aria-label="Ringkasan Umum" className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <KpiCard
                                label="Santri Aktif"
                                value={stats.total_santri_aktif ?? 0}
                                sublabel="Dalam lingkup akses Anda"
                            />
                            <div className="rounded-xl border border-slate-200 bg-white p-5 sm:col-span-2 dark:border-[#1F2937] dark:bg-[#111827]">
                                <p className="text-sm font-bold text-slate-900 dark:text-white">
                                    Akses Modul Tersedia di Sidebar
                                </p>
                                <p className="mt-1 text-xs text-slate-500 dark:text-gray-400">
                                    Silakan pilih modul pada bilah navigasi samping sesuai hak akses yang diberikan kepada peran Anda.
                                </p>
                            </div>
                        </section>
                    )}
                </div>
            </ZenithShell>
        </>
    );
}
