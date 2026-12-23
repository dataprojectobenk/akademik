// resources/js/Pages/Master/Asatidz/Index.jsx
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useMemo, useRef, useState } from 'react';
import {
    FieldError,
    FormErrorAlert,
    fieldBorderClass,
    scrollToFirstFormError,
} from '../../../Components/FormErrorFeedback';
import ModalDialog from '../../../Components/ModalDialog';
import ZenithShell from '../../../Components/ZenithShell';
import { appUrl } from '../../../lib/url';

const ROLE_LABELS = {
    super_admin: 'Super Admin / TU',
    mudir: "Mudir Ma'had",
    wali_kelas: 'Wali Kelas',
    ustadz: 'Ustadz Pengajar',
    musyrif: 'Musyrif Asrama',
    pengampu_tahfidz: 'Musyrif Tahfidz',
    pj_tahfidz: 'PJ Tahfidz',
    kesehatan: 'Divisi Kesehatan / UKS',
};

const EMPTY_FORM = {
    nama_lengkap: '',
    niy: '',
    no_hp: '',
    roles: ['ustadz'],
    primary_role: 'ustadz',
    is_pengajar: true,
    is_active: true,
    username: '',
    password: '',
};

const ASATIDZ_FIELD_IDS = {
    nama_lengkap: 'af-nama',
    niy: 'af-niy',
    no_hp: 'af-hp',
    roles: 'af-roles',
    role: 'af-roles',
    primary_role: 'af-primary-role',
    username: 'af-username',
    password: 'af-password',
};

function randomThreeDigits() {
    return Math.floor(100 + Math.random() * 900);
}

function buildDefaultUsername(fullName, existingUsernames = [], preferredDigits = null) {
    const basePart = String(fullName ?? '')
        .split(',')[0]
        .replace(/^(ustadz|ust\.?|kh\.?|dr\.?|h\.?|hj\.?)\s+/i, '')
        .toLowerCase()
        .replace(/[^a-z0-9]/g, '')
        .slice(0, 18);

    const slug = basePart || 'user';
    const taken = new Set((existingUsernames ?? []).map((u) => String(u).toLowerCase()));

    if (preferredDigits !== null) {
        const preferredCandidate = `${slug}${preferredDigits}`;
        if (!taken.has(preferredCandidate)) {
            return preferredCandidate;
        }
    }

    for (let attempt = 0; attempt < 30; attempt++) {
        const candidate = `${slug}${randomThreeDigits()}`;
        if (!taken.has(candidate)) {
            return candidate;
        }
    }

    return `${slug}${Date.now().toString().slice(-4)}`;
}

export default function AsatidzIndex({
    asatidzList,
    summary = {},
    roleOptions = [],
    canManage = false,
    filters = {},
    periodeAktif = null,
    defaultCredentials = { password: '', existing_usernames: [] },
}) {
    const { auth } = usePage().props;
    const currentUser = auth?.user;
    const defaultPassword = defaultCredentials?.password ?? '';
    const existingUsernames = defaultCredentials?.existing_usernames ?? [];

    const [searchText, setSearchText] = useState(filters.q ?? '');
    const [roleFilter, setRoleFilter] = useState(filters.role ?? 'all');
    const [statusFilter, setStatusFilter] = useState(filters.status ?? 'all');
    const [perPage, setPerPage] = useState(String(filters.per_page ?? 15));

    const [modalOpen, setModalOpen] = useState(false);
    const [editingItem, setEditingItem] = useState(null);
    const [togglingId, setTogglingId] = useState(null);
    const [usernameTouched, setUsernameTouched] = useState(false);
    const [showPassword, setShowPassword] = useState(false);
    const defaultDigitsRef = useRef(randomThreeDigits());
    const asatidzFormRef = useRef(null);

    const form = useForm(EMPTY_FORM);

    const roleLabelMap = useMemo(() => {
        const map = { ...ROLE_LABELS };
        for (const opt of roleOptions) {
            map[opt.kode] = opt.nama;
        }
        return map;
    }, [roleOptions]);

    const currentUserRoles = Array.isArray(currentUser?.roles) && currentUser.roles.length > 0
        ? currentUser.roles
        : [currentUser?.role].filter(Boolean);
    const isSuperAdmin = currentUserRoles.includes('super_admin');

    const selectableRoles = useMemo(() => {
        const selected = Array.isArray(form.data.roles) ? form.data.roles : [];
        const base = roleOptions.length === 0
            ? Object.entries(ROLE_LABELS).map(([kode, nama]) => ({ kode, nama, deskripsi: '', is_active: true }))
            : roleOptions.filter((opt) => opt.is_active || selected.includes(opt.kode));

        return isSuperAdmin ? base : base.filter((opt) => opt.kode !== 'super_admin');
    }, [roleOptions, form.data.roles, isSuperAdmin]);

    const applyFilters = (overrides = {}) => {
        const next = {
            q: overrides.q ?? searchText,
            role: overrides.role ?? roleFilter,
            status: overrides.status ?? statusFilter,
            per_page: overrides.per_page ?? perPage,
        };
        const params = {};
        if (next.q.trim() !== '') {
            params.q = next.q.trim();
        }
        if (next.role !== 'all') {
            params.role = next.role;
        }
        if (next.status !== 'all') {
            params.status = next.status;
        }
        if (String(next.per_page) !== '15') {
            params.per_page = next.per_page;
        }

        router.get(appUrl('/asatidz'), params, {
            preserveState: true,
            replace: true,
        });
    };

    const openCreate = () => {
        setEditingItem(null);
        defaultDigitsRef.current = randomThreeDigits();
        setUsernameTouched(false);
        setShowPassword(false);
        form.clearErrors();
        form.setData({
            ...EMPTY_FORM,
            password: defaultPassword,
        });
        setModalOpen(true);
    };

    const openEdit = (item) => {
        setEditingItem(item);
        defaultDigitsRef.current = randomThreeDigits();
        setUsernameTouched(Boolean(item.username));
        setShowPassword(false);
        form.clearErrors();
        const itemRoles = Array.isArray(item.roles) && item.roles.length > 0
            ? item.roles
            : [item.role ?? 'ustadz'];
        form.setData({
            nama_lengkap: item.nama_lengkap ?? '',
            niy: item.niy ?? '',
            no_hp: item.no_hp ?? '',
            roles: itemRoles,
            primary_role: item.role && itemRoles.includes(item.role) ? item.role : itemRoles[0],
            is_pengajar: Boolean(item.is_pengajar),
            is_active: Boolean(item.is_active),
            username: item.username ?? '',
            password: '',
        });
        setModalOpen(true);
    };

    const toggleFormRole = (kode) => {
        form.setData((prev) => {
            const current = Array.isArray(prev.roles) ? prev.roles : [];
            const exists = current.includes(kode);
            const nextRoles = exists ? current.filter((r) => r !== kode) : [...current, kode];
            const nextPrimary = nextRoles.includes(prev.primary_role) ? prev.primary_role : (nextRoles[0] ?? '');
            return {
                ...prev,
                roles: nextRoles,
                primary_role: nextPrimary,
            };
        });
    };

    const handleNamaChange = (nextName) => {
        if (!editingItem && !usernameTouched) {
            const generated = nextName.trim() === ''
                ? ''
                : buildDefaultUsername(nextName, existingUsernames, defaultDigitsRef.current);
            form.setData((prev) => ({
                ...prev,
                nama_lengkap: nextName,
                username: generated,
            }));
            return;
        }
        form.setData('nama_lengkap', nextName);
    };

    const handleRegenerateCredentials = () => {
        const nextDigits = randomThreeDigits();
        defaultDigitsRef.current = nextDigits;
        const generated = buildDefaultUsername(form.data.nama_lengkap, existingUsernames, nextDigits);
        setUsernameTouched(false);
        form.setData((prev) => ({
            ...prev,
            username: generated,
            password: !editingItem?.has_password && prev.password === '' ? defaultPassword : prev.password,
        }));
    };

    const handleClearLogin = () => {
        setUsernameTouched(true);
        form.setData((prev) => ({
            ...prev,
            username: '',
            password: editingItem ? '' : prev.password,
        }));
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        const options = {
            onSuccess: () => setModalOpen(false),
            onError: (errors) => scrollToFirstFormError(errors, asatidzFormRef, ASATIDZ_FIELD_IDS),
        };
        if (editingItem) {
            form.put(appUrl(`/asatidz/${editingItem.id}`), options);
        } else {
            form.post(appUrl('/asatidz'), options);
        }
    };

    const handleToggleActive = (item) => {
        if (togglingId !== null) {
            return;
        }
        router.patch(
            appUrl(`/asatidz/${item.id}/toggle-active`),
            {},
            {
                onStart: () => setTogglingId(item.id),
                onFinish: () => setTogglingId(null),
            },
        );
    };

    const hasActiveFilter = searchText.trim() !== '' || roleFilter !== 'all' || statusFilter !== 'all';

    return (
        <>
            <Head title="Pengguna & Asatidz" />

            <ZenithShell
                activeNav="asatidz"
                user={currentUser}
                periodeLabel={
                    periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum Ada Periode'
                }
            >
                <div className="mx-auto max-w-7xl space-y-4">
                    {/* Compact Page Header */}
                    <div className="flex items-center justify-between gap-2">
                        <div className="min-w-0">
                            <div className="flex items-center gap-2">
                                <h1 className="truncate text-lg font-bold tracking-tight text-slate-900 sm:text-xl dark:text-white">
                                    Pengguna &amp; Asatidz
                                </h1>
                                <span className="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold tabular-nums text-slate-600 dark:bg-gray-800 dark:text-gray-300">
                                    {summary.total ?? 0}
                                </span>
                            </div>
                            <p className="mt-0.5 hidden text-xs text-slate-500 sm:block dark:text-gray-400">
                                Ustadz pengampu, wali kelas, mudir, dan staf TU. Username &amp; kata sandi opsional hingga diberi akses login.
                            </p>
                        </div>

                        {canManage && (
                            <div className="flex shrink-0 items-center gap-2">
                                {isSuperAdmin && (
                                    <Link
                                        href={appUrl('/jabatan-akses')}
                                        className="inline-flex h-9 items-center rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold whitespace-nowrap text-slate-700 hover:bg-slate-50 sm:px-3 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200 dark:hover:bg-gray-800"
                                    >
                                        <span className="sm:hidden">Akses</span>
                                        <span className="hidden sm:inline">Jabatan &amp; Akses</span>
                                    </Link>
                                )}
                                <button
                                    type="button"
                                    onClick={openCreate}
                                    className="inline-flex h-9 shrink-0 items-center rounded-lg bg-[#0B1713] px-3 text-xs font-semibold whitespace-nowrap text-white transition-colors hover:bg-[#162C24] sm:px-3.5 dark:bg-emerald-500 dark:text-slate-950 dark:hover:bg-emerald-400"
                                >
                                    <span className="sm:hidden">+ Tambah</span>
                                    <span className="hidden sm:inline">+ Tambah Asatidz / Staf</span>
                                </button>
                            </div>
                        )}
                    </div>

                    {/* Unified Card: Compact Toolbar + Mobile List / Desktop Table + Pagination */}
                    <section className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                        {/* Compact Integrated Filter Toolbar */}
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                applyFilters();
                            }}
                            aria-label="Filter Pengguna dan Asatidz"
                            className="flex flex-col gap-2 border-b border-slate-200 bg-slate-50/60 p-3 sm:flex-row sm:items-center dark:border-[#1F2937] dark:bg-[#0B0F17]/60"
                        >
                            <div className="flex flex-1 items-center gap-2">
                                <div className="relative flex-1">
                                    <label htmlFor="asatidz-search" className="sr-only">
                                        Cari nama, NIY, atau username
                                    </label>
                                    <svg
                                        className="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-400"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                        aria-hidden="true"
                                    >
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                    <input
                                        id="asatidz-search"
                                        type="search"
                                        value={searchText}
                                        onChange={(e) => setSearchText(e.target.value)}
                                        placeholder="Cari nama, NIY, atau username..."
                                        className="h-9 w-full rounded-lg border border-slate-300 bg-white pr-3 pl-8 text-xs text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-emerald-600 dark:border-gray-700 dark:bg-[#111827] dark:text-white"
                                    />
                                </div>
                                <button
                                    type="submit"
                                    className="h-9 shrink-0 rounded-lg bg-slate-900 px-3 text-xs font-semibold text-white hover:bg-slate-800 sm:hidden dark:bg-emerald-500 dark:text-slate-950"
                                >
                                    Cari
                                </button>
                            </div>

                            <div className="grid grid-cols-2 gap-2 sm:flex sm:items-center">
                                <select
                                    aria-label="Filter peran pengguna"
                                    value={roleFilter}
                                    onChange={(e) => {
                                        setRoleFilter(e.target.value);
                                        applyFilters({ role: e.target.value });
                                    }}
                                    className="h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 focus:border-emerald-600 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-emerald-600 sm:w-40 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200"
                                >
                                    <option value="all">Semua Peran</option>
                                    {Object.entries(roleLabelMap).map(([k, label]) => (
                                        <option key={k} value={k}>
                                            {label}
                                        </option>
                                    ))}
                                </select>

                                <select
                                    aria-label="Filter status akun"
                                    value={statusFilter}
                                    onChange={(e) => {
                                        setStatusFilter(e.target.value);
                                        applyFilters({ status: e.target.value });
                                    }}
                                    className="h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 focus:border-emerald-600 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-emerald-600 sm:w-40 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200"
                                >
                                    <option value="all">Semua Status</option>
                                    <option value="active">Aktif</option>
                                    <option value="inactive">Nonaktif</option>
                                    <option value="with_login">Punya Username Login</option>
                                    <option value="no_login">Tanpa Akun Login</option>
                                </select>

                                <button
                                    type="submit"
                                    className="hidden h-9 shrink-0 rounded-lg bg-slate-900 px-3.5 text-xs font-semibold text-white hover:bg-slate-800 sm:inline-flex sm:items-center dark:bg-emerald-500 dark:text-slate-950 dark:hover:bg-emerald-400"
                                >
                                    Cari
                                </button>

                                {hasActiveFilter && (
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setSearchText('');
                                            setRoleFilter('all');
                                            setStatusFilter('all');
                                            applyFilters({ q: '', role: 'all', status: 'all' });
                                        }}
                                        className="col-span-2 h-8 rounded-lg px-2.5 text-xs font-medium text-slate-500 hover:bg-slate-200/60 hover:text-slate-800 sm:h-9 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-200"
                                    >
                                        Reset
                                    </button>
                                )}
                            </div>
                        </form>

                        {/* Empty State */}
                        {asatidzList.data.length === 0 ? (
                            <div className="px-4 py-10 text-center text-xs text-slate-400 dark:text-gray-500">
                                Tidak ada data pengguna atau asatidz yang sesuai filter.
                            </div>
                        ) : (
                            <>
                                {/* Mobile Compact List (< md) */}
                                <ul className="divide-y divide-slate-100 md:hidden dark:divide-gray-800">
                                    {asatidzList.data.map((item) => {
                                        const isSelf = currentUser?.id === item.id;
                                        const isToggling = togglingId === item.id;
                                        const itemRoles = Array.isArray(item.roles) && item.roles.length > 0 ? item.roles : [item.role].filter(Boolean);
                                        const itemIsSuperAdmin = itemRoles.includes('super_admin');
                                        return (
                                            <li key={item.id} className="px-3.5 py-3">
                                                <div className="flex items-start justify-between gap-2">
                                                    <div className="min-w-0">
                                                        <div className="flex flex-wrap items-center gap-1.5">
                                                            <span className="truncate text-xs font-semibold text-slate-900 dark:text-white">
                                                                {item.nama_lengkap}
                                                            </span>
                                                            {isSelf && (
                                                                <span className="rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-medium text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                                                    Anda
                                                                </span>
                                                            )}
                                                        </div>
                                                        <div className="mt-1 flex flex-wrap items-center gap-1">
                                                            <span className="font-mono text-[11px] text-slate-500 dark:text-gray-400">
                                                                {item.niy ?? '-'}
                                                            </span>
                                                            {itemRoles.map((kode) => (
                                                                <span
                                                                    key={kode}
                                                                    className="rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-[10px] font-medium text-slate-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
                                                                >
                                                                    {roleLabelMap[kode] ?? kode}
                                                                </span>
                                                            ))}
                                                        </div>
                                                        <p className="mt-1 font-mono text-[11px] text-slate-400 dark:text-gray-500">
                                                            {item.username ? `@${item.username}` : 'Tanpa login'} · {item.kelas_wali_count} wali · {item.mapel_ampu_count} mapel
                                                        </p>
                                                    </div>

                                                    <div className="flex shrink-0 flex-col items-end gap-1.5">
                                                        <span
                                                            className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold ${
                                                                item.is_active
                                                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300'
                                                                    : 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300'
                                                            }`}
                                                        >
                                                            {item.is_active ? 'Aktif' : 'Nonaktif'}
                                                        </span>
                                                        {canManage && (isSuperAdmin || !itemIsSuperAdmin) && (
                                                            <div className="flex items-center gap-1">
                                                                <button
                                                                    type="button"
                                                                    onClick={() => openEdit(item)}
                                                                    className="rounded border border-slate-200 px-2 py-0.5 text-[11px] font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-300"
                                                                >
                                                                    Edit
                                                                </button>
                                                                {!isSelf && (
                                                                    <button
                                                                        type="button"
                                                                        disabled={isToggling}
                                                                        onClick={() => handleToggleActive(item)}
                                                                        className="rounded border border-slate-200 px-2 py-0.5 text-[11px] font-medium text-slate-600 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-60 dark:border-gray-700 dark:text-gray-400"
                                                                    >
                                                                        {isToggling ? '...' : item.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                                                                    </button>
                                                                )}
                                                            </div>
                                                        )}
                                                    </div>
                                                </div>
                                            </li>
                                        );
                                    })}
                                </ul>

                                {/* Desktop Compact Table (>= md) */}
                                <div
                                    tabIndex={0}
                                    role="region"
                                    aria-labelledby="asatidz-table-caption"
                                    className="hidden overflow-x-auto md:block"
                                >
                                    <table className="w-full border-collapse text-left text-xs">
                                        <caption id="asatidz-table-caption" className="sr-only">
                                            Daftar pengguna internal dan dewan asatidz
                                        </caption>
                                        <thead className="bg-slate-50 dark:bg-[#0B0F17]">
                                            <tr className="border-b border-slate-200 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:border-gray-800 dark:text-gray-400">
                                                <th scope="col" className="px-3.5 py-2 whitespace-nowrap">NIY</th>
                                                <th scope="col" className="px-3.5 py-2">Nama Lengkap</th>
                                                <th scope="col" className="px-3.5 py-2">Amanah / Jabatan &amp; Akses</th>
                                                <th scope="col" className="px-3.5 py-2 whitespace-nowrap">Username</th>
                                                <th scope="col" className="px-3.5 py-2 text-center whitespace-nowrap">Beban</th>
                                                <th scope="col" className="px-3.5 py-2 whitespace-nowrap">Status</th>
                                                {canManage && <th scope="col" className="px-3.5 py-2 text-right whitespace-nowrap">Aksi</th>}
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100 text-slate-700 dark:divide-gray-800 dark:text-gray-300">
                                            {asatidzList.data.map((item) => {
                                                const isSelf = currentUser?.id === item.id;
                                                const isToggling = togglingId === item.id;
                                                const itemRoles = Array.isArray(item.roles) && item.roles.length > 0 ? item.roles : [item.role].filter(Boolean);
                                                const itemIsSuperAdmin = itemRoles.includes('super_admin');
                                                return (
                                                    <tr key={item.id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                                        <td className="px-3.5 py-2 font-mono tabular-nums whitespace-nowrap text-slate-600 dark:text-gray-300">
                                                            {item.niy ?? '-'}
                                                        </td>
                                                        <td className="px-3.5 py-2">
                                                            <div className="flex flex-wrap items-center gap-1.5 font-semibold text-slate-900 dark:text-white">
                                                                <span>{item.nama_lengkap}</span>
                                                                {isSelf && (
                                                                    <span className="rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-medium text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                                                        Anda
                                                                    </span>
                                                                )}
                                                            </div>
                                                            {item.no_hp && (
                                                                <div className="font-mono text-[10px] text-slate-400 dark:text-gray-500">
                                                                    {item.no_hp}
                                                                </div>
                                                            )}
                                                        </td>
                                                        <td className="px-3.5 py-2">
                                                            <div className="flex flex-wrap items-center gap-1">
                                                                {itemRoles.map((kode) => (
                                                                    <span
                                                                        key={kode}
                                                                        className={`inline-flex items-center rounded-md border px-2 py-0.5 text-[11px] font-medium ${
                                                                            kode === item.role
                                                                                ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-800/70 dark:bg-emerald-950/40 dark:text-emerald-300'
                                                                                : 'border-slate-200 bg-slate-50 text-slate-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300'
                                                                        }`}
                                                                    >
                                                                        {roleLabelMap[kode] ?? kode}
                                                                    </span>
                                                                ))}
                                                            </div>
                                                            {item.is_pengajar && (
                                                                <div className="mt-0.5 text-[10px] text-slate-400 dark:text-gray-500">
                                                                    Dapat diplot sebagai Pengampu Mapel
                                                                </div>
                                                            )}
                                                        </td>
                                                        <td className="px-3.5 py-2 font-mono whitespace-nowrap">
                                                            {item.username ? (
                                                                <span className="rounded bg-slate-100 px-2 py-0.5 text-slate-800 dark:bg-gray-800 dark:text-gray-200">
                                                                    {item.username}
                                                                </span>
                                                            ) : (
                                                                <span className="font-sans text-[11px] text-slate-400 dark:text-gray-500">
                                                                    Tanpa login
                                                                </span>
                                                            )}
                                                        </td>
                                                        <td className="px-3.5 py-2 text-center font-mono text-[11px] whitespace-nowrap text-slate-500 dark:text-gray-400">
                                                            {item.kelas_wali_count} wali · {item.mapel_ampu_count} mapel
                                                        </td>
                                                        <td className="px-3.5 py-2 whitespace-nowrap">
                                                            <span
                                                                className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold ${
                                                                    item.is_active
                                                                        ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300'
                                                                        : 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300'
                                                                }`}
                                                            >
                                                                {item.is_active ? 'Aktif' : 'Nonaktif'}
                                                            </span>
                                                        </td>
                                                        {canManage && (
                                                            <td className="px-3.5 py-2 text-right whitespace-nowrap">
                                                                {(isSuperAdmin || !itemIsSuperAdmin) && (
                                                                    <div className="inline-flex items-center gap-1">
                                                                        <button
                                                                            type="button"
                                                                            onClick={() => openEdit(item)}
                                                                            className="rounded border border-slate-200 px-2 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
                                                                        >
                                                                            Edit
                                                                        </button>
                                                                        {!isSelf && (
                                                                            <button
                                                                                type="button"
                                                                                disabled={isToggling}
                                                                                onClick={() => handleToggleActive(item)}
                                                                                className="inline-flex items-center gap-1 rounded border border-slate-200 px-2 py-1 text-[11px] font-medium text-slate-600 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-60 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800"
                                                                            >
                                                                                {isToggling && (
                                                                                    <svg className="h-3 w-3 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                                                                        <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                                                                                        <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                                                                                    </svg>
                                                                                )}
                                                                                <span>
                                                                                    {isToggling ? 'Memproses...' : item.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                                                                                </span>
                                                                            </button>
                                                                        )}
                                                                    </div>
                                                                )}
                                                            </td>
                                                        )}
                                                    </tr>
                                                );
                                            })}
                                        </tbody>
                                    </table>
                                </div>
                            </>
                        )}

                        <nav
                            aria-label="Navigasi halaman asatidz"
                            className="flex flex-col gap-2 border-t border-slate-200 px-3.5 py-2.5 sm:flex-row sm:items-center sm:justify-between dark:border-[#1F2937]"
                        >
                            <div className="flex flex-wrap items-center gap-3 text-[11px] text-slate-500 dark:text-gray-400">
                                <span>
                                    Menampilkan <span className="font-mono font-semibold text-slate-700 dark:text-gray-200">{asatidzList.from ?? 0}</span>–
                                    <span className="font-mono font-semibold text-slate-700 dark:text-gray-200">{asatidzList.to ?? 0}</span> dari{' '}
                                    <span className="font-mono font-semibold text-slate-700 dark:text-gray-200">{asatidzList.total}</span> akun
                                </span>
                                <label className="inline-flex items-center gap-1.5">
                                    <span>Baris:</span>
                                    <select
                                        aria-label="Jumlah baris per halaman"
                                        value={perPage}
                                        onChange={(e) => {
                                            setPerPage(e.target.value);
                                            applyFilters({ per_page: e.target.value });
                                        }}
                                        className="h-7 rounded border border-slate-200 bg-white px-1.5 font-mono text-[11px] text-slate-700 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-200"
                                    >
                                        <option value="10">10</option>
                                        <option value="15">15</option>
                                        <option value="25">25</option>
                                        <option value="50">50</option>
                                        <option value="100">100</option>
                                    </select>
                                </label>
                            </div>

                            {asatidzList.last_page > 1 && (
                                <div className="flex flex-wrap items-center gap-1">
                                    {asatidzList.links.map((link, idx) => (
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
                            )}
                        </nav>
                    </section>
                </div>
            </ZenithShell>

            <ModalDialog
                open={modalOpen}
                onClose={() => setModalOpen(false)}
                titleId="asatidz-modal-title"
                title={editingItem ? `Edit Pengguna — ${editingItem.nama_lengkap}` : 'Tambah Asatidz / Pengguna Baru'}
                subtitle="Isi username & kata sandi apabila asatidz/staf diberi izin masuk ke sistem."
                maxWidthClass="max-w-xl"
            >
                <form ref={asatidzFormRef} onSubmit={handleSubmit} className="space-y-4">
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div className="sm:col-span-2">
                            <label htmlFor="af-nama" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Nama Lengkap &amp; Gelar <span className="text-rose-600">*</span>
                            </label>
                            <input
                                id="af-nama"
                                type="text"
                                required
                                aria-invalid={Boolean(form.errors.nama_lengkap)}
                                value={form.data.nama_lengkap}
                                onChange={(e) => handleNamaChange(e.target.value)}
                                className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.nama_lengkap))}`}
                            />
                            <FieldError message={form.errors.nama_lengkap} />
                        </div>

                        <div>
                            <label htmlFor="af-niy" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                NIY (Opsional)
                            </label>
                            <input
                                id="af-niy"
                                type="text"
                                aria-invalid={Boolean(form.errors.niy)}
                                value={form.data.niy}
                                onChange={(e) => form.setData('niy', e.target.value.toUpperCase())}
                                placeholder="Contoh: UST-002"
                                className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 font-mono text-sm uppercase dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.niy))}`}
                            />
                            <FieldError message={form.errors.niy} />
                        </div>

                        <div>
                            <label htmlFor="af-hp" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                No. HP / WhatsApp
                            </label>
                            <input
                                id="af-hp"
                                type="tel"
                                aria-invalid={Boolean(form.errors.no_hp)}
                                value={form.data.no_hp}
                                onChange={(e) => form.setData('no_hp', e.target.value)}
                                className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.no_hp))}`}
                            />
                            <FieldError message={form.errors.no_hp} />
                        </div>

                        <div id="af-roles" className="sm:col-span-2">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <span className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                    Amanah / Jabatan &amp; Hak Akses <span className="text-rose-600">*</span>
                                </span>
                                <span className="text-[11px] text-slate-400 dark:text-gray-500">
                                    Bisa pilih lebih dari satu amanah
                                </span>
                            </div>

                            <div className="mt-1.5 grid grid-cols-1 gap-2 sm:grid-cols-2">
                                {selectableRoles.map((opt) => {
                                    const checked = Array.isArray(form.data.roles) && form.data.roles.includes(opt.kode);
                                    const isPrimary = checked && form.data.primary_role === opt.kode;
                                    return (
                                        <label
                                            key={opt.kode}
                                            className={`flex cursor-pointer items-start gap-2.5 rounded-lg border px-3 py-2 text-left transition-colors ${
                                                checked
                                                    ? 'border-emerald-500 bg-emerald-50/70 dark:border-emerald-600 dark:bg-emerald-950/30'
                                                    : 'border-slate-200 bg-white hover:bg-slate-50 dark:border-gray-700 dark:bg-[#0B0F17] dark:hover:bg-gray-900/60'
                                            }`}
                                        >
                                            <input
                                                type="checkbox"
                                                checked={checked}
                                                onChange={() => toggleFormRole(opt.kode)}
                                                className="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 accent-emerald-600"
                                            />
                                            <div className="min-w-0 flex-1">
                                                <div className="flex items-center justify-between gap-1.5">
                                                    <span className="truncate text-xs font-semibold text-slate-800 dark:text-gray-100">
                                                        {opt.nama}
                                                    </span>
                                                    {isPrimary && (form.data.roles?.length ?? 0) > 1 && (
                                                        <span className="shrink-0 rounded bg-emerald-600 px-1.5 py-0.5 text-[9px] font-semibold uppercase text-white dark:bg-emerald-500 dark:text-slate-950">
                                                            Utama
                                                        </span>
                                                    )}
                                                </div>
                                                {opt.deskripsi && (
                                                    <p className="mt-0.5 line-clamp-1 text-[10px] text-slate-500 dark:text-gray-400">
                                                        {opt.deskripsi}
                                                    </p>
                                                )}
                                            </div>
                                        </label>
                                    );
                                })}
                            </div>
                            <FieldError message={form.errors.roles || form.errors.role} />

                            {(form.data.roles?.length ?? 0) > 1 && (
                                <div className="mt-2.5 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50/80 px-3 py-2 dark:border-gray-800 dark:bg-[#0B0F17]">
                                    <label htmlFor="af-primary-role" className="text-[11px] font-medium text-slate-600 dark:text-gray-300">
                                        Amanah Utama (label ringkas profil):
                                    </label>
                                    <select
                                        id="af-primary-role"
                                        value={form.data.primary_role}
                                        onChange={(e) => form.setData('primary_role', e.target.value)}
                                        className="h-8 rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-800 dark:border-gray-700 dark:bg-[#111827] dark:text-white"
                                    >
                                        {form.data.roles.map((kode) => (
                                            <option key={kode} value={kode}>
                                                {roleLabelMap[kode] ?? kode}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            )}
                        </div>
                    </div>

                    <div className="flex flex-wrap gap-5 pt-1">
                        <label className="flex cursor-pointer items-center gap-2 text-xs text-slate-700 dark:text-gray-300">
                            <input
                                type="checkbox"
                                checked={form.data.is_pengajar}
                                onChange={(e) => form.setData('is_pengajar', e.target.checked)}
                                className="h-4 w-4 rounded border-slate-300 accent-emerald-600"
                            />
                            Dapat diplot sebagai Pengampu Mapel
                        </label>
                        <label className="flex cursor-pointer items-center gap-2 text-xs text-slate-700 dark:text-gray-300">
                            <input
                                type="checkbox"
                                checked={form.data.is_active}
                                onChange={(e) => form.setData('is_active', e.target.checked)}
                                className="h-4 w-4 rounded border-slate-300 accent-emerald-600"
                            />
                            Status Aktif
                        </label>
                    </div>
                    <FieldError message={form.errors.is_active} />

                    <fieldset className="space-y-3 border-t border-slate-200 pt-4 dark:border-[#1F2937]">
                        <legend className="text-xs font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">
                            Kredensial Login (Opsional)
                        </legend>
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <div className="flex items-center justify-between gap-2">
                                    <label htmlFor="af-username" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                        Username
                                    </label>
                                    <div className="flex items-center gap-2 text-[11px]">
                                        <button
                                            type="button"
                                            onClick={handleRegenerateCredentials}
                                            className="font-medium text-emerald-700 hover:underline dark:text-emerald-400"
                                        >
                                            {form.data.username ? 'Acak angka' : 'Buat default'}
                                        </button>
                                        {form.data.username && (
                                            <button
                                                type="button"
                                                onClick={handleClearLogin}
                                                className="font-medium text-slate-500 hover:text-rose-600 hover:underline dark:text-gray-400 dark:hover:text-rose-400"
                                            >
                                                Tanpa login
                                            </button>
                                        )}
                                    </div>
                                </div>
                                <input
                                    id="af-username"
                                    type="text"
                                    autoComplete="off"
                                    autoCapitalize="none"
                                    spellCheck={false}
                                    aria-invalid={Boolean(form.errors.username)}
                                    value={form.data.username}
                                    onChange={(e) => {
                                        setUsernameTouched(true);
                                        form.setData('username', e.target.value.toLowerCase());
                                    }}
                                    placeholder="Otomatis dari nama + angka"
                                    className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 font-mono text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.username))}`}
                                />
                                <FieldError message={form.errors.username} />
                            </div>
                            <div>
                                <div className="flex items-center justify-between gap-2">
                                    <label htmlFor="af-password" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                        {editingItem?.has_password ? 'Kata Sandi Baru (Opsional)' : 'Kata Sandi'}
                                    </label>
                                    <button
                                        type="button"
                                        onClick={() => setShowPassword((prev) => !prev)}
                                        className="text-[11px] font-medium text-slate-500 hover:text-slate-800 dark:text-gray-400 dark:hover:text-gray-200"
                                    >
                                        {showPassword ? 'Sembunyikan' : 'Lihat'}
                                    </button>
                                </div>
                                <input
                                    id="af-password"
                                    type={showPassword ? 'text' : 'password'}
                                    autoComplete="new-password"
                                    aria-invalid={Boolean(form.errors.password)}
                                    value={form.data.password}
                                    onChange={(e) => form.setData('password', e.target.value)}
                                    placeholder={editingItem?.has_password ? 'Kosongkan jika tetap' : 'Min. 6 karakter'}
                                    className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.password))}`}
                                />
                                {!editingItem?.has_password && defaultPassword && (
                                    <p className="mt-1 text-[11px] text-slate-400 dark:text-gray-500">
                                        Default kata sandi:{' '}
                                        <span className="font-mono font-semibold text-slate-600 dark:text-gray-300">
                                            {defaultPassword}
                                        </span>
                                    </p>
                                )}
                                <FieldError message={form.errors.password} />
                            </div>
                        </div>
                    </fieldset>

                    <div className="space-y-3 border-t border-slate-200 pt-4 dark:border-[#1F2937]">
                        <FormErrorAlert
                            errors={form.errors}
                            fieldIds={ASATIDZ_FIELD_IDS}
                            formRef={asatidzFormRef}
                        />
                        <div className="flex items-center justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setModalOpen(false)}
                                className="min-h-10 rounded-lg border border-slate-300 bg-white px-4 text-xs font-semibold text-slate-700 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-300"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                disabled={form.processing}
                                className="min-h-10 rounded-lg bg-[#0B1713] px-5 text-xs font-semibold text-white hover:bg-[#162C24] disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950"
                            >
                                {form.processing ? 'Menyimpan...' : editingItem ? 'Simpan Perubahan' : 'Simpan Pengguna'}
                            </button>
                        </div>
                    </div>
                </form>
            </ModalDialog>
        </>
    );
}
