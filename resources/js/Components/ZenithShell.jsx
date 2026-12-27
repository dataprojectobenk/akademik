// resources/js/Components/ZenithShell.jsx
import { router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { appUrl, assetUrl } from '../lib/url';

export const NAV_GROUPS = [
    {
        id: 'ringkasan',
        label: 'Ringkasan',
        roles: ['super_admin', 'mudir', 'wali_kelas', 'ustadz', 'musyrif', 'pengampu_tahfidz', 'pj_tahfidz', 'kesehatan', 'sarpras'],
        items: [
            {
                id: 'overview',
                label: 'Beranda',
                href: '/dashboard',
                icon: 'grid',
                permissions: ['dashboard.view'],
                roles: ['super_admin', 'mudir', 'wali_kelas', 'ustadz', 'musyrif', 'pengampu_tahfidz', 'pj_tahfidz', 'kesehatan', 'sarpras'],
            },
        ],
    },
    {
        id: 'kbm-aktivitas',
        label: 'Jurnal & Absensi KBM',
        badge: 'Aktif',
        roles: ['super_admin', 'mudir', 'wali_kelas', 'ustadz'],
        items: [
            { id: 'kbm-jurnal', label: 'Isi Jurnal & Absensi', href: '/kbm/jurnal', icon: 'note', permissions: ['kbm.jurnal'], roles: ['super_admin', 'mudir', 'wali_kelas', 'ustadz'] },
            { id: 'kbm-riwayat-jurnal', label: 'Riwayat Jurnal', href: '/kbm/riwayat-jurnal', icon: 'book', permissions: ['kbm.jurnal', 'kbm.rekap.pengampu', 'kbm.rekap.wali', 'kbm.rekap.admin'], roles: ['super_admin', 'mudir', 'wali_kelas', 'ustadz'] },
            { id: 'kbm-rekap-pengampu', label: 'Rekap Absensi Pengampu', href: '/kbm/rekap/pengampu', icon: 'check', permissions: ['kbm.rekap.pengampu'], roles: ['super_admin', 'mudir', 'wali_kelas', 'ustadz'] },
            { id: 'kbm-rekap-wali', label: 'Rekap Absensi Wali', href: '/kbm/rekap/wali', icon: 'check', permissions: ['kbm.rekap.wali'], roles: ['super_admin', 'wali_kelas'] },
            { id: 'kbm-rekap-admin', label: 'Rekap Absensi Semua', href: '/kbm/rekap/admin', icon: 'check', permissions: ['kbm.rekap.admin'], roles: ['super_admin', 'mudir'] },
        ],
    },
    {
        id: 'akademik-rapor',
        label: 'Penilaian & E-Rapor',
        roles: ['super_admin', 'mudir', 'wali_kelas', 'ustadz'],
        items: [
            { id: 'rapor-progress', label: 'Progress E-Rapor', href: '/rapor/progress', icon: 'progress', permissions: ['rapor.progress'], roles: ['super_admin', 'mudir', 'wali_kelas'] },
            { id: 'leger-nilai', label: 'Leger Nilai Akademik', href: '/rapor/nilai', icon: 'table', permissions: ['rapor.nilai'], roles: ['super_admin', 'mudir', 'wali_kelas', 'ustadz'] },
            { id: 'leger-minat', label: 'Minat & Ekskul', href: '/rapor/minat', icon: 'award', permissions: ['rapor.minat'], roles: ['super_admin', 'mudir', 'wali_kelas', 'ustadz'] },
            { id: 'leger-sp', label: 'Sikap & Perilaku', href: '/rapor/sikap', icon: 'shield', permissions: ['rapor.sikap'], roles: ['super_admin', 'mudir', 'wali_kelas'] },
            { id: 'absensi-prestasi', label: 'Absensi & Prestasi', href: '/rapor/absensi', icon: 'calendar', permissions: ['rapor.absensi'], roles: ['super_admin', 'mudir', 'wali_kelas'] },
            { id: 'catatan', label: 'Catatan Asatidz', href: '/rapor/catatan', icon: 'note', permissions: ['rapor.catatan'], roles: ['super_admin', 'mudir', 'wali_kelas'] },
            { id: 'rekap-remedial', label: 'Daftar Remedial', href: '/rapor/remedial', icon: 'alert', permissions: ['rapor.nilai', 'rapor.cetak'], roles: ['super_admin', 'mudir', 'wali_kelas', 'ustadz'] },
            { id: 'cetak-raport', label: 'Cetak E-Rapor', href: '/rapor/cetak', icon: 'printer', permissions: ['rapor.cetak', 'rapor.publish'], roles: ['super_admin', 'mudir', 'wali_kelas'] },
        ],
    },
    {
        id: 'tahfidz-quran',
        label: 'Tahfidz & Tahsin',
        badge: 'Baru',
        roles: ['super_admin', 'mudir', 'pengampu_tahfidz', 'pj_tahfidz'],
        items: [
            { id: 'tahfidz-progress', label: 'Progress Rapot Tahfidz', href: '/tahfidz/progress', icon: 'progress', permissions: ['tahfidz.progress'], roles: ['super_admin', 'mudir', 'pj_tahfidz'] },
            { id: 'tahfidz-halaqah', label: 'Mustawa & Halaqah', href: '/tahfidz/halaqah', icon: 'layers', permissions: ['tahfidz.halaqah.manage'], roles: ['super_admin', 'pj_tahfidz'] },
            { id: 'tahfidz-pengaturan', label: 'Pengaturan Tahfidz', href: '/tahfidz/pengaturan', icon: 'book', permissions: ['tahfidz.halaqah.manage'], roles: ['super_admin', 'pj_tahfidz'] },
            { id: 'tahfidz-setoran', label: 'Setoran & Kehadiran', href: '/tahfidz/setoran', icon: 'clock', permissions: ['tahfidz.setoran'], roles: ['super_admin', 'pj_tahfidz', 'pengampu_tahfidz'] },
            { id: 'tahfidz-absensi', label: 'Absensi Halaqah', href: '/tahfidz/absensi', icon: 'check', permissions: ['tahfidz.setoran'], roles: ['pengampu_tahfidz'], hiddenForRoles: ['super_admin', 'mudir', 'pj_tahfidz'], hiddenWithPermissions: ['tahfidz.halaqah.manage'] },
            { id: 'tahfidz-penilaian', label: 'Penilaian Mustawa', href: '/tahfidz/penilaian', icon: 'table', permissions: ['tahfidz.nilai'], roles: ['super_admin', 'pj_tahfidz', 'pengampu_tahfidz'] },
            { id: 'tahfidz-sertifikat', label: 'PTM, PAM & Sertifikat', href: '/tahfidz/sertifikasi', icon: 'award', permissions: ['tahfidz.nilai'], roles: ['super_admin', 'pj_tahfidz', 'pengampu_tahfidz'] },
            { id: 'tahfidz-cetak', label: 'Cetak Raport Tahfidz', href: '/tahfidz/cetak', icon: 'printer', permissions: ['tahfidz.cetak'], roles: ['super_admin', 'mudir', 'pj_tahfidz', 'pengampu_tahfidz'] },
        ],
    },
    {
        id: 'master-data',
        label: 'Master & Kurikulum',
        roles: ['super_admin', 'mudir', 'wali_kelas', 'musyrif', 'pengampu_tahfidz', 'pj_tahfidz', 'kesehatan'],
        items: [
            { id: 'data-santri', label: 'Data Santri & Biodata', href: '/santri', icon: 'users', permissions: ['santri.view', 'santri.manage'], roles: ['super_admin', 'mudir', 'wali_kelas', 'musyrif', 'pengampu_tahfidz', 'pj_tahfidz', 'kesehatan'] },
            { id: 'asatidz', label: 'Pengguna & Asatidz', href: '/asatidz', icon: 'user-check', permissions: ['asatidz.view', 'asatidz.manage'], roles: ['super_admin'] },
            { id: 'jabatan-akses', label: 'Jabatan & Hak Akses', href: '/jabatan-akses', icon: 'key', permissions: ['asatidz.manage'], roles: ['super_admin'], rolesOnly: ['super_admin'] },
            { id: 'rombel', label: 'Rombel & Wali Kelas', href: '/rombel', icon: 'layers', permissions: ['kurikulum.manage'], roles: ['super_admin'] },
            { id: 'manajemen-kelas', label: 'Manajemen Kelas', href: '/manajemen-kelas', icon: 'transfer', permissions: ['kurikulum.manage'], roles: ['super_admin'] },
            { id: 'kurikulum', label: 'Kurikulum & KKM', href: '/kurikulum', icon: 'book', permissions: ['kurikulum.manage'], roles: ['super_admin'] },
            { id: 'impor-ekspor', label: 'Impor & Ekspor Data', href: '/impor-ekspor', icon: 'transfer', permissions: ['data_transfer.manage'], roles: ['super_admin'] },
        ],
    },
    {
        id: 'pesantren-ops',
        label: 'Manajemen Pesantren',
        roles: ['super_admin', 'mudir', 'wali_kelas', 'ustadz', 'musyrif', 'kesehatan', 'sarpras'],
        items: [
            {
                id: 'kesehatan-uks',
                label: 'Unit Kesehatan (UKS)',
                href: '/kesehatan',
                icon: 'heart',
                permissions: ['kesehatan.view', 'kesehatan.manage'],
                roles: ['super_admin', 'mudir', 'kesehatan'],
            },
            {
                id: 'absensi-harian',
                label: 'Absensi Santri Harian',
                href: '/absensi-harian',
                icon: 'clock',
                permissions: ['pesantren.absensi'],
                roles: ['super_admin', 'mudir', 'wali_kelas', 'musyrif'],
            },
            {
                id: 'pelanggaran',
                label: 'Pelanggaran & Perizinan',
                href: '/pelanggaran',
                icon: 'alert',
                permissions: ['pesantren.pelanggaran'],
                roles: ['super_admin', 'mudir', 'wali_kelas', 'musyrif'],
            },
            {
                id: 'sarpras',
                label: 'Koordinasi Sarpras',
                href: '/sarpras',
                icon: 'building',
                permissions: ['pesantren.sarpras', 'pesantren.sarpras.manage'],
                roles: ['super_admin', 'mudir', 'wali_kelas', 'ustadz', 'musyrif', 'sarpras'],
            },
        ],
    },
];

function NavIcon({ name }) {
    const common = 'h-4 w-4 shrink-0';
    switch (name) {
        case 'grid':
            return (
                <svg className={common} fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.7} d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                </svg>
            );
        case 'table':
            return (
                <svg className={common} fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.7} d="M3 10h18M3 14h18M10 3v18M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z" />
                </svg>
            );
        case 'award':
            return (
                <svg className={common} fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.7} d="M12 15l-3.5 2 .9-3.9L6.4 10l4-.3L12 6l1.6 3.7 4 .3-3 3.1.9 3.9L12 15z" />
                </svg>
            );
        case 'shield':
            return (
                <svg className={common} fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.7} d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
            );
        case 'calendar':
            return (
                <svg className={common} fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.7} d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            );
        case 'note':
            return (
                <svg className={common} fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.7} d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
            );
        case 'users':
            return (
                <svg className={common} fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.7} d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
            );
        case 'user-check':
            return (
                <svg className={common} fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.7} d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
            );
        case 'key':
            return (
                <svg className={common} fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.7} d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                </svg>
            );
        case 'layers':
            return (
                <svg className={common} fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.7} d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
            );
        case 'book':
            return (
                <svg className={common} fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.7} d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                </svg>
            );
        case 'transfer':
            return (
                <svg className={common} fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.7} d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4" />
                </svg>
            );
        case 'clock':
            return (
                <svg className={common} fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.7} d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            );
        case 'check':
            return (
                <svg className={common} fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.7} d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            );
        case 'alert':
            return (
                <svg className={common} fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.7} d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            );
        case 'building':
            return (
                <svg className={common} fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.7} d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
            );
        case 'heart':
            return (
                <svg className={common} fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.7} d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                </svg>
            );
        case 'progress':
            return (
                <svg className={common} fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.7} d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
            );
        case 'printer':
        default:
            return (
                <svg className={common} fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.7} d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
            );
    }
}

function getSystemScheme() {
    if (typeof window === 'undefined' || !window.matchMedia) {
        return 'light';
    }
    return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
}

function readStoredScheme() {
    try {
        const value = localStorage.getItem('color-scheme');
        return value === 'light' || value === 'dark' ? value : null;
    } catch {
        return null;
    }
}

function readStoredSidebarCollapsed() {
    try {
        return localStorage.getItem('zenith-sidebar-collapsed') === 'true';
    } catch {
        return false;
    }
}

function writeStoredSidebarCollapsed(collapsed) {
    try {
        localStorage.setItem('zenith-sidebar-collapsed', collapsed ? 'true' : 'false');
    } catch {
        // Ignore storage errors
    }
}

function applyScheme(storedScheme) {
    const effective = storedScheme ?? getSystemScheme();
    const meta = document.querySelector('meta[name="color-scheme"]');
    if (meta) {
        meta.content = storedScheme ?? 'light dark';
    }
    document.documentElement.classList.toggle('dark', effective === 'dark');
    return effective;
}

function getInitials(name) {
    if (!name) {
        return 'MA';
    }
    const parts = String(name).trim().split(/\s+/);
    if (parts.length === 1) {
        return parts[0].slice(0, 2).toUpperCase();
    }
    return `${parts[0][0]}${parts[1][0]}`.toUpperCase();
}

export default function ZenithShell({
    activeNav,
    onSelectNav = null,
    disableRouteNavigation = false,
    selectedKelas = null,
    onChangeKelas = null,
    kelasOptions = [],
    searchQuery = '',
    onSearchChange = null,
    user = null,
    periodeLabel = 'Ganjil · 2025/2026',
    children,
}) {
    const page = usePage();
    const flash = page.props?.flash ?? {};
    const resolvedUser = user ?? (disableRouteNavigation ? null : page.props?.auth?.user ?? null);
    const [sidebarCollapsed, setSidebarCollapsed] = useState(() => readStoredSidebarCollapsed());
    const [mobileDrawerOpen, setMobileDrawerOpen] = useState(false);
    const [kelasDropdownOpen, setKelasDropdownOpen] = useState(false);
    const [isNavigating, setIsNavigating] = useState(false);
    const [renderedScheme, setRenderedScheme] = useState(() => {
        if (typeof document === 'undefined') {
            return 'light';
        }
        return document.documentElement.classList.contains('dark') ? 'dark' : 'light';
    });

    const searchInputRef = useRef(null);
    const dropdownRef = useRef(null);

    const userRole = resolvedUser?.role ?? 'super_admin';
    const userRoles = Array.isArray(resolvedUser?.roles) && resolvedUser.roles.length > 0 ? resolvedUser.roles : [userRole];
    const userPermissions = Array.isArray(resolvedUser?.permissions) ? resolvedUser.permissions : null;
    const userInitials = getInitials(resolvedUser?.nama_lengkap ?? 'Tata Usaha');

    const canSeeItem = (item) => {
        if (Array.isArray(item.rolesOnly) && !item.rolesOnly.some((r) => userRoles.includes(r))) {
            return false;
        }
        if (Array.isArray(item.hiddenForRoles) && userRoles.every((r) => item.hiddenForRoles.includes(r))) {
            return false;
        }
        if (
            userPermissions
            && Array.isArray(item.hiddenWithPermissions)
            && !userRoles.includes('pengampu_tahfidz')
            && item.hiddenWithPermissions.some((perm) => userPermissions.includes(perm))
        ) {
            return false;
        }
        if (userRoles.includes('super_admin')) {
            return true;
        }
        if (userPermissions) {
            return Array.isArray(item.permissions) && item.permissions.some((perm) => userPermissions.includes(perm));
        }
        return item.roles.some((r) => userRoles.includes(r));
    };

    const visibleGroups = NAV_GROUPS.map((group) => ({
        ...group,
        items: group.items.filter(canSeeItem),
    })).filter((group) => group.items.length > 0);

    useEffect(() => {
        setRenderedScheme(applyScheme(readStoredScheme()));

        const media = window.matchMedia('(prefers-color-scheme: dark)');
        const onSystemChange = () => {
            setRenderedScheme(applyScheme(readStoredScheme()));
        };
        const onStorage = (event) => {
            if (event.key === 'color-scheme') {
                setRenderedScheme(applyScheme(readStoredScheme()));
            }
        };

        media.addEventListener('change', onSystemChange);
        window.addEventListener('storage', onStorage);
        return () => {
            media.removeEventListener('change', onSystemChange);
            window.removeEventListener('storage', onStorage);
        };
    }, []);

    useEffect(() => {
        let showTimer = null;
        const removeStart = router.on('start', () => {
            window.clearTimeout(showTimer);
            showTimer = window.setTimeout(() => setIsNavigating(true), 180);
        });
        const stopLoading = () => {
            window.clearTimeout(showTimer);
            setIsNavigating(false);
        };
        const removeFinish = router.on('finish', stopLoading);
        const removeError = router.on('error', stopLoading);

        return () => {
            window.clearTimeout(showTimer);
            removeStart();
            removeFinish();
            removeError();
        };
    }, []);

    useEffect(() => {
        const handleKeyDown = (event) => {
            if (onSearchChange && (event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                searchInputRef.current?.focus();
            } else if (event.key === 'Escape') {
                setKelasDropdownOpen(false);
                setMobileDrawerOpen(false);
            }
        };

        const handleOutsideClick = (event) => {
            if (dropdownRef.current && !dropdownRef.current.contains(event.target)) {
                setKelasDropdownOpen(false);
            }
        };

        window.addEventListener('keydown', handleKeyDown);
        document.addEventListener('mousedown', handleOutsideClick);
        return () => {
            window.removeEventListener('keydown', handleKeyDown);
            document.removeEventListener('mousedown', handleOutsideClick);
        };
    }, [onSearchChange]);

    const handleToggleTheme = () => {
        const target = renderedScheme === 'dark' ? 'light' : 'dark';
        const system = getSystemScheme();
        try {
            if (target === system) {
                localStorage.removeItem('color-scheme');
            } else {
                localStorage.setItem('color-scheme', target);
            }
        } catch {
            // Ignore storage errors
        }
        setRenderedScheme(applyScheme(target === system ? null : target));
    };

    const handleToggleSidebarCollapsed = () => {
        setSidebarCollapsed((prev) => {
            const next = !prev;
            writeStoredSidebarCollapsed(next);
            return next;
        });
    };

    const handleLogout = () => {
        router.post(appUrl('/logout'));
    };

    const renderSidebarContent = (isCompact) => (
        <div className="flex h-full flex-col justify-between py-3">
            <div
                className={`flex-1 overflow-y-auto overflow-x-hidden zenith-sidebar-scroll ${
                    isCompact ? 'zenith-sidebar-scroll-compact space-y-2 px-1.5' : 'space-y-4 px-3'
                }`}
            >
                {visibleGroups.map((group, groupIdx) => (
                    <div
                        key={group.id}
                        className={isCompact && groupIdx > 0 ? 'border-t border-slate-100 pt-2 dark:border-gray-800/80' : ''}
                    >
                        {!isCompact && (
                            <div className="flex items-center justify-between px-3">
                                <p className="text-[10px] font-semibold uppercase tracking-wider text-slate-400 dark:text-gray-500">
                                    {group.label}
                                </p>
                                {group.badge && (
                                    <span className="rounded bg-emerald-50 px-1.5 py-0.5 text-[9px] font-semibold uppercase tracking-wide text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
                                        {group.badge}
                                    </span>
                                )}
                            </div>
                        )}
                        <nav aria-label={group.label} className={isCompact ? 'space-y-1' : 'mt-1.5 space-y-0.5'}>
                            {group.items.map((item) => {
                                const isActive = activeNav === item.id;
                                const isPlanned = Boolean(item.planned);

                                if (isPlanned) {
                                    return (
                                        <div
                                            key={item.id}
                                            aria-disabled="true"
                                            title={isCompact ? `${item.label} (Tahap Lanjut)` : 'Modul disiapkan untuk tahap pengembangan berikutnya'}
                                            className={`flex w-full cursor-not-allowed items-center rounded-lg text-xs text-slate-400/90 dark:text-gray-600 ${
                                                isCompact ? 'justify-center px-0 py-2' : 'justify-between px-3 py-2 text-left'
                                            }`}
                                        >
                                            <span className={isCompact ? 'flex items-center justify-center' : 'flex items-center gap-3 overflow-hidden'}>
                                                <NavIcon name={item.icon} />
                                                {!isCompact && <span className="truncate">{item.label}</span>}
                                            </span>
                                            {!isCompact && (
                                                <span className="ml-2 shrink-0 rounded border border-slate-200 px-1.5 py-0.5 text-[9px] font-medium text-slate-400 dark:border-gray-800 dark:text-gray-500">
                                                    Segera
                                                </span>
                                            )}
                                        </div>
                                    );
                                }

                                return (
                                    <button
                                        key={item.id}
                                        type="button"
                                        onClick={() => {
                                            setMobileDrawerOpen(false);
                                            if (!disableRouteNavigation && item.href) {
                                                router.visit(appUrl(item.href));
                                                return;
                                            }
                                            onSelectNav?.(item.id);
                                        }}
                                        aria-current={isActive ? 'page' : undefined}
                                        aria-label={isCompact ? item.label : undefined}
                                        title={isCompact ? item.label : undefined}
                                        className={`relative flex w-full items-center rounded-lg text-xs transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 ${
                                            isCompact ? 'justify-center px-0 py-2' : 'justify-between px-3 py-2 text-left'
                                        } ${
                                            isActive
                                                ? isCompact
                                                    ? 'bg-emerald-50 font-semibold text-emerald-700 ring-1 ring-emerald-200/80 dark:bg-emerald-950/50 dark:text-emerald-300 dark:ring-emerald-800/60'
                                                    : 'bg-emerald-50/90 font-semibold text-emerald-800 before:absolute before:inset-y-1.5 before:left-0 before:w-0.5 before:rounded-full before:bg-emerald-600 dark:bg-emerald-950/45 dark:text-emerald-300 dark:before:bg-emerald-400'
                                                : 'font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-100'
                                        }`}
                                    >
                                        <span className={isCompact ? 'flex items-center justify-center' : 'flex items-center gap-3 overflow-hidden'}>
                                            <NavIcon name={item.icon} />
                                            {!isCompact && <span className="truncate">{item.label}</span>}
                                        </span>
                                    </button>
                                );
                            })}
                        </nav>
                    </div>
                ))}
            </div>

            <div className={`border-t border-slate-200 pt-3 dark:border-[#1F2937] ${isCompact ? 'px-1.5' : 'px-3'}`}>
                {isCompact ? (
                    <div className="flex flex-col items-center gap-2">
                        <div
                            title={resolvedUser?.nama_lengkap ?? 'Tata Usaha'}
                            className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#0B1713] text-xs font-bold text-white dark:bg-emerald-500 dark:text-slate-950"
                        >
                            {userInitials}
                        </div>
                        <button
                            type="button"
                            onClick={handleToggleSidebarCollapsed}
                            aria-label="Perluas sidebar"
                            title="Perluas sidebar"
                            className="hidden h-8 w-8 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-700 lg:inline-flex dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-200"
                        >
                            <svg className="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.8} d="M13 5l7 7-7 7M5 5l7 7-7 7" />
                            </svg>
                        </button>
                        {resolvedUser && (
                            <button
                                type="button"
                                onClick={handleLogout}
                                aria-label="Keluar dari sistem"
                                title="Keluar"
                                className="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/40 dark:hover:text-rose-400"
                            >
                                <svg className="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.8} d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                </svg>
                            </button>
                        )}
                    </div>
                ) : (
                    <div className="flex items-center justify-between gap-2">
                        <div className="flex items-center gap-2.5 overflow-hidden">
                            <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#0B1713] text-xs font-bold text-white dark:bg-emerald-500 dark:text-slate-950">
                                {userInitials}
                            </div>
                            <div className="min-w-0">
                                <p className="truncate text-xs font-semibold text-slate-800 dark:text-gray-200">
                                    {resolvedUser?.nama_lengkap ?? 'Tata Usaha'}
                                </p>
                                <p className="truncate text-[10px] uppercase text-slate-400 dark:text-gray-500">
                                    {resolvedUser?.role_label ?? resolvedUser?.role?.replace('_', ' ') ?? 'super admin'}
                                </p>
                            </div>
                        </div>
                        <div className="flex items-center gap-1">
                            <button
                                type="button"
                                onClick={handleToggleSidebarCollapsed}
                                aria-label="Perkecil sidebar"
                                title="Perkecil sidebar"
                                className="hidden rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 lg:inline-flex dark:hover:bg-gray-800 dark:hover:text-gray-200"
                            >
                                <svg className="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.8} d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
                                </svg>
                            </button>
                            {resolvedUser && (
                                <button
                                    type="button"
                                    onClick={handleLogout}
                                    aria-label="Keluar dari sistem"
                                    title="Keluar"
                                    className="rounded-lg p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/40 dark:hover:text-rose-400"
                                >
                                    <svg className="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.8} d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                    </svg>
                                </button>
                            )}
                        </div>
                    </div>
                )}
            </div>
        </div>
    );

    return (
        <div className="flex min-h-screen flex-col bg-[#F8FAFC] text-[#334155] dark:bg-[#0B0F17] dark:text-[#D1D5DB]">
            {/* Compact Top Navigation Bar */}
            <header className="sticky top-0 z-30 flex h-16 w-full items-center justify-between border-b border-slate-200 bg-white px-4 sm:px-6 dark:border-[#1F2937] dark:bg-[#111827]">
                <div className="flex items-center gap-3 sm:gap-4">
                    <button
                        type="button"
                        onClick={() => setMobileDrawerOpen((prev) => !prev)}
                        aria-label="Buka menu navigasi"
                        aria-expanded={mobileDrawerOpen}
                        className="rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden dark:text-gray-400 dark:hover:bg-gray-800"
                    >
                        <svg className="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.8} d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <div className="flex items-center gap-3">
                        <img
                            src={assetUrl('/images/logo-mafatih-mark.svg')}
                            alt="Logo Pesantren Mafatih"
                            width="24"
                            height="32"
                            className="h-8 w-auto shrink-0 object-contain dark:hidden"
                        />
                        <img
                            src={assetUrl('/images/logo-mafatih-mark-white.png')}
                            alt="Logo Pesantren Mafatih"
                            width="24"
                            height="32"
                            className="hidden h-8 w-auto shrink-0 object-contain dark:block"
                        />
                        <div className="hidden sm:block">
                            <span className="block text-sm font-bold tracking-tight text-slate-900 dark:text-white">
                                Ma&apos;had Mafatih
                            </span>
                            <span className="block text-[10px] text-slate-500 dark:text-gray-400">
                                Sistem Manajemen &amp; Akademik
                            </span>
                        </div>
                    </div>

                    {onSearchChange && (
                        <div className="relative hidden w-64 md:block lg:w-80">
                            <span className="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                <svg className="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </span>
                            <input
                                ref={searchInputRef}
                                type="search"
                                value={searchQuery}
                                onChange={(event) => onSearchChange(event.target.value)}
                                placeholder="Cari santri, NIS, atau mapel..."
                                aria-label="Cari santri atau mata pelajaran"
                                className="h-9 w-full rounded-lg border border-slate-200 bg-slate-50 pl-9 pr-14 text-xs text-slate-900 placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:outline-none dark:border-[#1F2937] dark:bg-[#0B0F17] dark:text-gray-100 dark:focus:border-emerald-500"
                            />
                            <kbd className="pointer-events-none absolute inset-y-0 right-0 my-auto mr-2.5 flex h-5 items-center rounded border border-slate-200 bg-white px-1.5 font-mono text-[10px] font-medium text-slate-400 dark:border-gray-800 dark:bg-gray-900">
                                Ctrl+K
                            </kbd>
                        </div>
                    )}
                </div>

                <div className="flex items-center gap-2 sm:gap-3">
                    <div className="inline-flex items-center gap-1.5 rounded-full border border-emerald-200/80 bg-emerald-50/70 px-2 py-0.5 text-[10px] font-medium whitespace-nowrap text-emerald-800 sm:px-2.5 sm:py-1 sm:text-xs dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-300">
                        <span className="h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-600 dark:bg-emerald-400" aria-hidden="true" />
                        <span>{periodeLabel}</span>
                    </div>

                    {kelasOptions.length > 0 && selectedKelas && onChangeKelas && (
                        <div className="relative" ref={dropdownRef}>
                            <button
                                type="button"
                                onClick={() => setKelasDropdownOpen((prev) => !prev)}
                                aria-expanded={kelasDropdownOpen}
                                aria-label="Pilih kelas aktif"
                                className="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-[#1F2937] dark:bg-[#111827] dark:text-gray-200 dark:hover:bg-[#1F2937]"
                            >
                                <span className="flex h-5 w-5 items-center justify-center rounded bg-slate-100 text-[10px] font-bold text-slate-700 dark:bg-gray-800 dark:text-gray-300">
                                    {selectedKelas.code}
                                </span>
                                <span className="hidden sm:inline">{selectedKelas.name}</span>
                                <svg className="h-3 w-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            {kelasDropdownOpen && (
                                <div className="absolute right-0 mt-2 w-52 rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg dark:border-[#1F2937] dark:bg-[#111827]">
                                    <p className="px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400 dark:text-gray-500">
                                        Pilih Rombel
                                    </p>
                                    {kelasOptions.map((kelas) => (
                                        <button
                                            key={kelas.id}
                                            type="button"
                                            onClick={() => {
                                                onChangeKelas(kelas.id);
                                                setKelasDropdownOpen(false);
                                            }}
                                            className={`mt-0.5 flex w-full items-center justify-between rounded-lg px-2.5 py-2 text-left text-xs transition-colors ${
                                                kelas.id === selectedKelas.id
                                                    ? 'bg-emerald-50 font-semibold text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300'
                                                    : 'text-slate-700 hover:bg-slate-100 dark:text-gray-300 dark:hover:bg-gray-800'
                                            }`}
                                        >
                                            <span>{kelas.name}</span>
                                            <span className="text-[10px] text-slate-400">{kelas.santriCount} santri</span>
                                        </button>
                                    ))}
                                </div>
                            )}
                        </div>
                    )}

                    <button
                        type="button"
                        onClick={handleToggleTheme}
                        aria-label={renderedScheme === 'dark' ? 'Beralih ke mode terang' : 'Beralih ke mode gelap'}
                        title={renderedScheme === 'dark' ? 'Mode Terang' : 'Mode Gelap'}
                        className="rounded-lg p-2 text-slate-500 hover:bg-slate-100 dark:text-gray-400 dark:hover:bg-gray-800"
                    >
                        {renderedScheme === 'dark' ? (
                            <svg className="h-4 w-4 text-amber-400" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                <path d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z" />
                            </svg>
                        ) : (
                            <svg className="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.8} d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                            </svg>
                        )}
                    </button>

                    {sidebarCollapsed && (
                        <button
                            type="button"
                            onClick={handleToggleSidebarCollapsed}
                            aria-label="Perluas sidebar"
                            title="Perluas sidebar"
                            className="hidden rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:inline-flex dark:text-gray-400 dark:hover:bg-gray-800"
                        >
                            <svg className="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.8} d="M13 5l7 7-7 7M5 5l7 7-7 7" />
                            </svg>
                        </button>
                    )}

                    <div className="hidden items-center gap-2 border-l border-slate-200 pl-3 sm:flex dark:border-[#1F2937]">
                        <div className="flex h-7 w-7 items-center justify-center rounded-full bg-[#0B1713] text-[10px] font-bold text-white dark:bg-emerald-500 dark:text-slate-950">
                            {userInitials}
                        </div>
                        <span className="max-w-28 truncate text-xs font-semibold text-slate-800 dark:text-gray-200">
                            {resolvedUser?.username ?? 'Admin'}
                        </span>
                    </div>
                </div>
            </header>

            <div className="flex flex-1">
                <aside
                    aria-label="Menu navigasi utama"
                    className={`hidden shrink-0 border-r border-slate-200 bg-white transition-all duration-200 lg:block dark:border-[#1F2937] dark:bg-[#111827] ${
                        sidebarCollapsed ? 'w-16' : 'w-64'
                    }`}
                >
                    <div className="sticky top-16 h-[calc(100vh-4rem)]">{renderSidebarContent(sidebarCollapsed)}</div>
                </aside>

                {mobileDrawerOpen && (
                    <div className="fixed inset-0 z-40 flex lg:hidden">
                        <div
                            className="fixed inset-0 bg-slate-950/50 backdrop-blur-xs"
                            onClick={() => setMobileDrawerOpen(false)}
                            aria-hidden="true"
                        />
                        <aside
                            aria-label="Menu navigasi mobile"
                            className="relative z-50 flex w-68 flex-col border-r border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]"
                        >
                            {renderSidebarContent(false)}
                        </aside>
                    </div>
                )}

                <main className="min-w-0 flex-1 p-4 sm:p-6 lg:p-8">
                    {(flash.success || flash.error) && (
                        <div className="mx-auto mb-5 max-w-7xl space-y-2">
                            {flash.success && (
                                <div
                                    role="status"
                                    aria-live="polite"
                                    className="flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/90 px-4 py-3 text-xs font-medium text-emerald-900 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-200"
                                >
                                    <svg className="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>{flash.success}</span>
                                </div>
                            )}
                            {flash.error && (
                                <div
                                    role="alert"
                                    aria-live="assertive"
                                    className="flex items-center gap-2.5 rounded-xl border border-rose-200 bg-rose-50/90 px-4 py-3 text-xs font-medium text-rose-900 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-200"
                                >
                                    <svg className="h-4 w-4 shrink-0 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>{flash.error}</span>
                                </div>
                            )}
                        </div>
                    )}
                    {children}
                </main>
            </div>
            {isNavigating && (
                <div
                    role="status"
                    aria-live="polite"
                    className="pointer-events-none fixed right-4 bottom-4 z-50 inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/95 px-3.5 py-2 text-xs font-medium text-slate-700 shadow-lg backdrop-blur-xs dark:border-gray-700 dark:bg-[#111827]/95 dark:text-gray-200"
                >
                    <svg className="h-3.5 w-3.5 animate-spin text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                        <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                    </svg>
                    <span>Memuat data...</span>
                </div>
            )}
        </div>
    );
}
