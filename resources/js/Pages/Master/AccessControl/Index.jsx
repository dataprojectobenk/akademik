// resources/js/Pages/Master/AccessControl/Index.jsx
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

function slugifyCode(text) {
    return String(text ?? '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '_')
        .replace(/^_+|_+$/g, '')
        .slice(0, 50);
}

const JABATAN_FIELD_IDS = {
    nama: 'jb-nama',
    kode: 'jb-kode',
    deskripsi: 'jb-desk',
    urutan: 'jb-urutan',
};

const ROLE_FIELD_IDS = {
    nama: 'rl-nama',
    kode: 'rl-kode',
    deskripsi: 'rl-desk',
    permissions: 'rl-perms',
};

export default function AccessControlIndex({
    jabatans = [],
    roles = [],
    permissionGroups = [],
    periodeAktif = null,
}) {
    const { auth } = usePage().props;
    const user = auth?.user;

    const [activeSection, setActiveSection] = useState('roles'); // 'roles' | 'jabatans'

    // Jabatan modal state
    const [jabatanModalOpen, setJabatanModalOpen] = useState(false);
    const [editingJabatan, setEditingJabatan] = useState(null);
    const [jabatanCodeTouched, setJabatanCodeTouched] = useState(false);
    const jabatanFormRef = useRef(null);

    const jabatanForm = useForm({
        kode: '',
        nama: '',
        deskripsi: '',
        urutan: 1,
        is_active: true,
    });

    // Role modal state
    const [roleModalOpen, setRoleModalOpen] = useState(false);
    const [editingRole, setEditingRole] = useState(null);
    const [roleCodeTouched, setRoleCodeTouched] = useState(false);
    const roleFormRef = useRef(null);

    const roleForm = useForm({
        kode: '',
        nama: '',
        deskripsi: '',
        permissions: ['dashboard.view'],
        urutan: 1,
        is_active: true,
    });

    // Delete confirm state
    const [deletingItem, setDeletingItem] = useState(null); // { type: 'role' | 'jabatan', item }
    const [isDeleting, setIsDeleting] = useState(false);

    const allPermissionKeys = useMemo(
        () => permissionGroups.flatMap((g) => g.items.map((i) => i.key)),
        [permissionGroups],
    );

    const openCreateJabatan = () => {
        setEditingJabatan(null);
        setJabatanCodeTouched(false);
        jabatanForm.clearErrors();
        jabatanForm.setData({
            kode: '',
            nama: '',
            deskripsi: '',
            urutan: jabatans.length + 1,
            is_active: true,
        });
        setJabatanModalOpen(true);
    };

    const openEditJabatan = (item) => {
        setEditingJabatan(item);
        setJabatanCodeTouched(true);
        jabatanForm.clearErrors();
        jabatanForm.setData({
            kode: item.kode,
            nama: item.nama,
            deskripsi: item.deskripsi ?? '',
            urutan: item.urutan ?? 1,
            is_active: Boolean(item.is_active),
        });
        setJabatanModalOpen(true);
    };

    const handleSubmitJabatan = (e) => {
        e.preventDefault();
        const options = {
            onSuccess: () => setJabatanModalOpen(false),
            onError: (errors) => scrollToFirstFormError(errors, jabatanFormRef, JABATAN_FIELD_IDS),
        };
        if (editingJabatan) {
            jabatanForm.put(appUrl(`/jabatan-akses/jabatan/${editingJabatan.id}`), options);
        } else {
            jabatanForm.post(appUrl('/jabatan-akses/jabatan'), options);
        }
    };

    const openCreateRole = () => {
        setEditingRole(null);
        setRoleCodeTouched(false);
        roleForm.clearErrors();
        roleForm.setData({
            kode: '',
            nama: '',
            deskripsi: '',
            permissions: ['dashboard.view'],
            urutan: roles.length + 1,
            is_active: true,
        });
        setRoleModalOpen(true);
    };

    const openEditRole = (item) => {
        setEditingRole(item);
        setRoleCodeTouched(true);
        roleForm.clearErrors();
        roleForm.setData({
            kode: item.kode,
            nama: item.nama,
            deskripsi: item.deskripsi ?? '',
            permissions: Array.isArray(item.permissions) ? item.permissions : [],
            urutan: item.urutan ?? 1,
            is_active: Boolean(item.is_active),
        });
        setRoleModalOpen(true);
    };

    const handleSubmitRole = (e) => {
        e.preventDefault();
        const options = {
            onSuccess: () => setRoleModalOpen(false),
            onError: (errors) => scrollToFirstFormError(errors, roleFormRef, ROLE_FIELD_IDS),
        };
        if (editingRole) {
            roleForm.put(appUrl(`/jabatan-akses/role/${editingRole.id}`), options);
        } else {
            roleForm.post(appUrl('/jabatan-akses/role'), options);
        }
    };

    const togglePermission = (key) => {
        if (editingRole?.kode === 'super_admin') {
            return;
        }
        const current = roleForm.data.permissions ?? [];
        if (current.includes(key)) {
            roleForm.setData(
                'permissions',
                current.filter((k) => k !== key),
            );
        } else {
            roleForm.setData('permissions', [...current, key]);
        }
    };

    const toggleGroupPermissions = (groupItems) => {
        if (editingRole?.kode === 'super_admin') {
            return;
        }
        const keys = groupItems.map((i) => i.key);
        const current = roleForm.data.permissions ?? [];
        const allSelected = keys.every((k) => current.includes(k));
        if (allSelected) {
            roleForm.setData(
                'permissions',
                current.filter((k) => !keys.includes(k)),
            );
        } else {
            roleForm.setData('permissions', Array.from(new Set([...current, ...keys])));
        }
    };

    const handleConfirmDelete = () => {
        if (!deletingItem || isDeleting) {
            return;
        }
        const url =
            deletingItem.type === 'role'
                ? appUrl(`/jabatan-akses/role/${deletingItem.item.id}`)
                : appUrl(`/jabatan-akses/jabatan/${deletingItem.item.id}`);

        router.delete(url, {
            onStart: () => setIsDeleting(true),
            onSuccess: () => setDeletingItem(null),
            onFinish: () => setIsDeleting(false),
        });
    };

    const isSuperAdminRole = editingRole?.kode === 'super_admin';

    return (
        <>
            <Head title="Jabatan & Hak Akses" />

            <ZenithShell
                activeNav="jabatan-akses"
                user={user}
                periodeLabel={
                    periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum Ada Periode'
                }
            >
                <div className="mx-auto max-w-7xl space-y-4">
                    {/* Compact Header */}
                    <div className="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
                        <div className="min-w-0">
                            <div className="flex items-center gap-2">
                                <h1 className="truncate text-lg font-bold tracking-tight text-slate-900 sm:text-xl dark:text-white">
                                    Jabatan &amp; Hak Akses
                                </h1>
                            </div>
                            <p className="mt-0.5 hidden text-xs text-slate-500 sm:block dark:text-gray-400">
                                Setiap amanah / jabatan membawa paket hak akses modul. Satu pengguna dapat merangkap beberapa amanah sekaligus.
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center justify-between gap-2 sm:justify-end">
                            <Link
                                href={appUrl('/asatidz')}
                                className="inline-flex h-9 items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200 dark:hover:bg-gray-800"
                            >
                                <span>&larr; Asatidz</span>
                            </Link>

                            <div className="inline-flex rounded-lg border border-slate-200 bg-slate-100 p-0.5 dark:border-gray-700 dark:bg-[#0B0F17]">
                                <button
                                    type="button"
                                    onClick={() => setActiveSection('roles')}
                                    className={`rounded-md px-2.5 py-1.5 text-xs font-semibold transition-colors ${
                                        activeSection === 'roles'
                                            ? 'bg-white text-slate-900 shadow-xs dark:bg-[#111827] dark:text-white'
                                            : 'text-slate-600 hover:text-slate-900 dark:text-gray-400 dark:hover:text-white'
                                    }`}
                                >
                                    Amanah &amp; Akses ({roles.length})
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setActiveSection('jabatans')}
                                    className={`rounded-md px-2.5 py-1.5 text-xs font-semibold transition-colors ${
                                        activeSection === 'jabatans'
                                            ? 'bg-white text-slate-900 shadow-xs dark:bg-[#111827] dark:text-white'
                                            : 'text-slate-600 hover:text-slate-900 dark:text-gray-400 dark:hover:text-white'
                                    }`}
                                >
                                    Label Jabatan ({jabatans.length})
                                </button>
                            </div>

                            <button
                                type="button"
                                onClick={activeSection === 'roles' ? openCreateRole : openCreateJabatan}
                                className="inline-flex h-9 items-center rounded-lg bg-[#0B1713] px-3 text-xs font-semibold whitespace-nowrap text-white transition-colors hover:bg-[#162C24] dark:bg-emerald-500 dark:text-slate-950 dark:hover:bg-emerald-400"
                            >
                                {activeSection === 'roles' ? '+ Tambah Amanah' : '+ Tambah Label'}
                            </button>
                        </div>
                    </div>

                    {/* Section 1: Peran & Hak Akses */}
                    {activeSection === 'roles' && (
                        <section className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                            {/* Mobile list */}
                            <ul className="divide-y divide-slate-100 md:hidden dark:divide-gray-800">
                                {roles.map((role) => (
                                    <li key={role.id} className="px-3.5 py-3">
                                        <div className="flex items-start justify-between gap-2">
                                            <div className="min-w-0">
                                                <div className="flex flex-wrap items-center gap-1.5">
                                                    <span className="text-xs font-semibold text-slate-900 dark:text-white">
                                                        {role.nama}
                                                    </span>
                                                    <span className="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] text-slate-600 dark:bg-gray-800 dark:text-gray-300">
                                                        {role.kode}
                                                    </span>
                                                </div>
                                                {role.deskripsi && (
                                                    <p className="mt-0.5 text-[11px] text-slate-500 dark:text-gray-400">
                                                        {role.deskripsi}
                                                    </p>
                                                )}
                                                <p className="mt-1 font-mono text-[11px] text-slate-500 dark:text-gray-400">
                                                    {role.kode === 'super_admin'
                                                        ? `Penuh (${allPermissionKeys.length} akses)`
                                                        : `${role.permissions.length} hak akses`}{' '}
                                                    · {role.users_count} pengguna
                                                </p>
                                            </div>
                                            <div className="flex shrink-0 flex-col items-end gap-1.5">
                                                <span
                                                    className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold ${
                                                        role.is_active
                                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300'
                                                            : 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300'
                                                    }`}
                                                >
                                                    {role.is_active ? 'Aktif' : 'Nonaktif'}
                                                </span>
                                                <div className="flex items-center gap-1">
                                                    <button
                                                        type="button"
                                                        onClick={() => openEditRole(role)}
                                                        className="rounded border border-slate-200 px-2 py-0.5 text-[11px] font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-300"
                                                    >
                                                        Atur Akses
                                                    </button>
                                                    {!role.is_system && (
                                                        <button
                                                            type="button"
                                                            disabled={role.users_count > 0}
                                                            onClick={() => setDeletingItem({ type: 'role', item: role })}
                                                            className="rounded border border-rose-200 px-2 py-0.5 text-[11px] font-medium text-rose-700 disabled:opacity-40 dark:border-rose-900/60 dark:text-rose-400"
                                                        >
                                                            Hapus
                                                        </button>
                                                    )}
                                                </div>
                                            </div>
                                        </div>
                                    </li>
                                ))}
                            </ul>

                            {/* Desktop table */}
                            <div className="hidden overflow-x-auto md:block">
                                <table className="w-full border-collapse text-left text-xs">
                                    <thead className="bg-slate-50 dark:bg-[#0B0F17]">
                                        <tr className="border-b border-slate-200 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:border-gray-800 dark:text-gray-400">
                                            <th scope="col" className="px-3.5 py-2.5 whitespace-nowrap">Kode</th>
                                            <th scope="col" className="px-3.5 py-2.5">Nama Peran &amp; Keterangan</th>
                                            <th scope="col" className="px-3.5 py-2.5 whitespace-nowrap">Hak Akses</th>
                                            <th scope="col" className="px-3.5 py-2.5 text-center whitespace-nowrap">Pengguna</th>
                                            <th scope="col" className="px-3.5 py-2.5 whitespace-nowrap">Status</th>
                                            <th scope="col" className="px-3.5 py-2.5 text-right whitespace-nowrap">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 text-slate-700 dark:divide-gray-800 dark:text-gray-300">
                                        {roles.map((role) => (
                                            <tr key={role.id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                                <td className="px-3.5 py-2.5 font-mono whitespace-nowrap">
                                                    <span className="rounded bg-slate-100 px-2 py-0.5 text-slate-800 dark:bg-gray-800 dark:text-gray-200">
                                                        {role.kode}
                                                    </span>
                                                </td>
                                                <td className="px-3.5 py-2.5">
                                                    <div className="flex items-center gap-1.5 font-semibold text-slate-900 dark:text-white">
                                                        <span>{role.nama}</span>
                                                        {role.is_system && (
                                                            <span className="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-500 dark:bg-gray-800 dark:text-gray-400">
                                                                Bawaan
                                                            </span>
                                                        )}
                                                    </div>
                                                    {role.deskripsi && (
                                                        <div className="text-[11px] text-slate-400 dark:text-gray-500">
                                                            {role.deskripsi}
                                                        </div>
                                                    )}
                                                </td>
                                                <td className="px-3.5 py-2.5 whitespace-nowrap font-mono text-[11px]">
                                                    {role.kode === 'super_admin' ? (
                                                        <span className="text-emerald-700 dark:text-emerald-400">
                                                            Akses Penuh ({allPermissionKeys.length})
                                                        </span>
                                                    ) : (
                                                        <span>
                                                            {role.permissions.length} / {allPermissionKeys.length} modul
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="px-3.5 py-2.5 text-center font-mono tabular-nums whitespace-nowrap">
                                                    {role.users_count}
                                                </td>
                                                <td className="px-3.5 py-2.5 whitespace-nowrap">
                                                    <span
                                                        className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold ${
                                                            role.is_active
                                                                ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300'
                                                                : 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300'
                                                        }`}
                                                    >
                                                        {role.is_active ? 'Aktif' : 'Nonaktif'}
                                                    </span>
                                                </td>
                                                <td className="px-3.5 py-2.5 text-right whitespace-nowrap">
                                                    <div className="inline-flex items-center gap-1">
                                                        <button
                                                            type="button"
                                                            onClick={() => openEditRole(role)}
                                                            className="rounded border border-slate-200 px-2.5 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
                                                        >
                                                            {role.kode === 'super_admin' ? 'Edit Label' : 'Atur Hak Akses'}
                                                        </button>
                                                        {!role.is_system && (
                                                            <button
                                                                type="button"
                                                                disabled={role.users_count > 0}
                                                                title={role.users_count > 0 ? 'Masih digunakan oleh pengguna' : 'Hapus peran'}
                                                                onClick={() => setDeletingItem({ type: 'role', item: role })}
                                                                className="rounded border border-rose-200 px-2 py-1 text-[11px] font-medium text-rose-700 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-rose-900/60 dark:text-rose-400"
                                                            >
                                                                Hapus
                                                            </button>
                                                        )}
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    )}

                    {/* Section 2: Master Jabatan */}
                    {activeSection === 'jabatans' && (
                        <section className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                            {/* Mobile list */}
                            <ul className="divide-y divide-slate-100 md:hidden dark:divide-gray-800">
                                {jabatans.map((jab) => (
                                    <li key={jab.id} className="px-3.5 py-3">
                                        <div className="flex items-start justify-between gap-2">
                                            <div className="min-w-0">
                                                <div className="flex flex-wrap items-center gap-1.5">
                                                    <span className="text-xs font-semibold text-slate-900 dark:text-white">
                                                        {jab.nama}
                                                    </span>
                                                    <span className="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] text-slate-600 dark:bg-gray-800 dark:text-gray-300">
                                                        {jab.kode}
                                                    </span>
                                                </div>
                                                {jab.deskripsi && (
                                                    <p className="mt-0.5 text-[11px] text-slate-500 dark:text-gray-400">
                                                        {jab.deskripsi}
                                                    </p>
                                                )}
                                                <p className="mt-1 font-mono text-[11px] text-slate-400 dark:text-gray-500">
                                                    {jab.users_count} pengguna
                                                </p>
                                            </div>
                                            <div className="flex shrink-0 flex-col items-end gap-1.5">
                                                <span
                                                    className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold ${
                                                        jab.is_active
                                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300'
                                                            : 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300'
                                                    }`}
                                                >
                                                    {jab.is_active ? 'Aktif' : 'Nonaktif'}
                                                </span>
                                                <div className="flex items-center gap-1">
                                                    <button
                                                        type="button"
                                                        onClick={() => openEditJabatan(jab)}
                                                        className="rounded border border-slate-200 px-2 py-0.5 text-[11px] font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-300"
                                                    >
                                                        Edit
                                                    </button>
                                                    {!jab.is_system && (
                                                        <button
                                                            type="button"
                                                            disabled={jab.users_count > 0}
                                                            onClick={() => setDeletingItem({ type: 'jabatan', item: jab })}
                                                            className="rounded border border-rose-200 px-2 py-0.5 text-[11px] font-medium text-rose-700 disabled:opacity-40 dark:border-rose-900/60 dark:text-rose-400"
                                                        >
                                                            Hapus
                                                        </button>
                                                    )}
                                                </div>
                                            </div>
                                        </div>
                                    </li>
                                ))}
                            </ul>

                            {/* Desktop table */}
                            <div className="hidden overflow-x-auto md:block">
                                <table className="w-full border-collapse text-left text-xs">
                                    <thead className="bg-slate-50 dark:bg-[#0B0F17]">
                                        <tr className="border-b border-slate-200 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:border-gray-800 dark:text-gray-400">
                                            <th scope="col" className="px-3.5 py-2.5 whitespace-nowrap">Kode</th>
                                            <th scope="col" className="px-3.5 py-2.5">Nama Jabatan &amp; Keterangan</th>
                                            <th scope="col" className="px-3.5 py-2.5 text-center whitespace-nowrap">Pengguna</th>
                                            <th scope="col" className="px-3.5 py-2.5 whitespace-nowrap">Status</th>
                                            <th scope="col" className="px-3.5 py-2.5 text-right whitespace-nowrap">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 text-slate-700 dark:divide-gray-800 dark:text-gray-300">
                                        {jabatans.map((jab) => (
                                            <tr key={jab.id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                                <td className="px-3.5 py-2.5 font-mono whitespace-nowrap">
                                                    <span className="rounded bg-slate-100 px-2 py-0.5 text-slate-800 dark:bg-gray-800 dark:text-gray-200">
                                                        {jab.kode}
                                                    </span>
                                                </td>
                                                <td className="px-3.5 py-2.5">
                                                    <div className="flex items-center gap-1.5 font-semibold text-slate-900 dark:text-white">
                                                        <span>{jab.nama}</span>
                                                        {jab.is_system && (
                                                            <span className="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-500 dark:bg-gray-800 dark:text-gray-400">
                                                                Bawaan
                                                            </span>
                                                        )}
                                                    </div>
                                                    {jab.deskripsi && (
                                                        <div className="text-[11px] text-slate-400 dark:text-gray-500">
                                                            {jab.deskripsi}
                                                        </div>
                                                    )}
                                                </td>
                                                <td className="px-3.5 py-2.5 text-center font-mono tabular-nums whitespace-nowrap">
                                                    {jab.users_count}
                                                </td>
                                                <td className="px-3.5 py-2.5 whitespace-nowrap">
                                                    <span
                                                        className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold ${
                                                            jab.is_active
                                                                ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300'
                                                                : 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300'
                                                        }`}
                                                    >
                                                        {jab.is_active ? 'Aktif' : 'Nonaktif'}
                                                    </span>
                                                </td>
                                                <td className="px-3.5 py-2.5 text-right whitespace-nowrap">
                                                    <div className="inline-flex items-center gap-1">
                                                        <button
                                                            type="button"
                                                            onClick={() => openEditJabatan(jab)}
                                                            className="rounded border border-slate-200 px-2.5 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
                                                        >
                                                            Edit
                                                        </button>
                                                        {!jab.is_system && (
                                                            <button
                                                                type="button"
                                                                disabled={jab.users_count > 0}
                                                                title={jab.users_count > 0 ? 'Masih digunakan oleh pengguna' : 'Hapus jabatan'}
                                                                onClick={() => setDeletingItem({ type: 'jabatan', item: jab })}
                                                                className="rounded border border-rose-200 px-2 py-1 text-[11px] font-medium text-rose-700 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-rose-900/60 dark:text-rose-400"
                                                            >
                                                                Hapus
                                                            </button>
                                                        )}
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    )}
                </div>
            </ZenithShell>

            {/* Modal Tambah / Edit Jabatan */}
            <ModalDialog
                open={jabatanModalOpen}
                onClose={() => setJabatanModalOpen(false)}
                titleId="jabatan-modal-title"
                title={editingJabatan ? `Edit Jabatan — ${editingJabatan.nama}` : 'Tambah Jabatan Baru'}
                maxWidthClass="max-w-md"
            >
                <form ref={jabatanFormRef} onSubmit={handleSubmitJabatan} className="space-y-4">
                    <div>
                        <label htmlFor="jb-nama" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Nama Jabatan <span className="text-rose-600">*</span>
                        </label>
                        <input
                            id="jb-nama"
                            type="text"
                            required
                            placeholder="Contoh: Kepala Bagian Kurikulum"
                            aria-invalid={Boolean(jabatanForm.errors.nama)}
                            value={jabatanForm.data.nama}
                            onChange={(e) => {
                                const val = e.target.value;
                                if (!editingJabatan && !jabatanCodeTouched) {
                                    jabatanForm.setData((prev) => ({ ...prev, nama: val, kode: slugifyCode(val) }));
                                } else {
                                    jabatanForm.setData('nama', val);
                                }
                            }}
                            className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(jabatanForm.errors.nama))}`}
                        />
                        <FieldError message={jabatanForm.errors.nama} />
                    </div>

                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label htmlFor="jb-kode" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Kode Jabatan <span className="text-rose-600">*</span>
                            </label>
                            <input
                                id="jb-kode"
                                type="text"
                                required
                                disabled={Boolean(editingJabatan)}
                                placeholder="kabag_kurikulum"
                                aria-invalid={Boolean(jabatanForm.errors.kode)}
                                value={jabatanForm.data.kode}
                                onChange={(e) => {
                                    setJabatanCodeTouched(true);
                                    jabatanForm.setData('kode', e.target.value.toLowerCase());
                                }}
                                className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 font-mono text-sm disabled:bg-slate-100 disabled:text-slate-500 dark:bg-[#0B0F17] dark:text-white dark:disabled:bg-gray-900 ${fieldBorderClass(Boolean(jabatanForm.errors.kode))}`}
                            />
                            <FieldError message={jabatanForm.errors.kode} />
                        </div>
                        <div>
                            <label htmlFor="jb-urutan" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Urutan
                            </label>
                            <input
                                id="jb-urutan"
                                type="number"
                                min={0}
                                max={999}
                                aria-invalid={Boolean(jabatanForm.errors.urutan)}
                                value={jabatanForm.data.urutan}
                                onChange={(e) => jabatanForm.setData('urutan', e.target.value)}
                                className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 font-mono text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(jabatanForm.errors.urutan))}`}
                            />
                            <FieldError message={jabatanForm.errors.urutan} />
                        </div>
                    </div>

                    <div>
                        <label htmlFor="jb-desk" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Keterangan (Opsional)
                        </label>
                        <input
                            id="jb-desk"
                            type="text"
                            aria-invalid={Boolean(jabatanForm.errors.deskripsi)}
                            value={jabatanForm.data.deskripsi}
                            onChange={(e) => jabatanForm.setData('deskripsi', e.target.value)}
                            className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(jabatanForm.errors.deskripsi))}`}
                        />
                        <FieldError message={jabatanForm.errors.deskripsi} />
                    </div>

                    <label className="flex cursor-pointer items-center gap-2 text-xs text-slate-700 dark:text-gray-300">
                        <input
                            type="checkbox"
                            checked={jabatanForm.data.is_active}
                            onChange={(e) => jabatanForm.setData('is_active', e.target.checked)}
                            className="h-4 w-4 rounded border-slate-300 accent-emerald-600"
                        />
                        Jabatan aktif (tampil di pilihan tambah/edit pengguna)
                    </label>

                    <div className="space-y-3 border-t border-slate-200 pt-4 dark:border-[#1F2937]">
                        <FormErrorAlert errors={jabatanForm.errors} fieldIds={JABATAN_FIELD_IDS} formRef={jabatanFormRef} />
                        <div className="flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setJabatanModalOpen(false)}
                                className="min-h-10 rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                disabled={jabatanForm.processing}
                                className="min-h-10 rounded-lg bg-[#0B1713] px-5 text-xs font-semibold text-white hover:bg-[#162C24] disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950"
                            >
                                {jabatanForm.processing ? 'Menyimpan...' : 'Simpan Jabatan'}
                            </button>
                        </div>
                    </div>
                </form>
            </ModalDialog>

            {/* Modal Tambah / Edit Peran & Hak Akses */}
            <ModalDialog
                open={roleModalOpen}
                onClose={() => setRoleModalOpen(false)}
                titleId="role-modal-title"
                title={editingRole ? `Atur Peran & Hak Akses — ${editingRole.nama}` : 'Tambah Peran Akses Baru'}
                subtitle="Centang modul dan kewenangan yang diizinkan untuk peran ini."
                maxWidthClass="max-w-3xl"
            >
                <form ref={roleFormRef} onSubmit={handleSubmitRole} className="space-y-4">
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label htmlFor="rl-nama" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Nama Peran <span className="text-rose-600">*</span>
                            </label>
                            <input
                                id="rl-nama"
                                type="text"
                                required
                                placeholder="Contoh: Staf Akademik"
                                aria-invalid={Boolean(roleForm.errors.nama)}
                                value={roleForm.data.nama}
                                onChange={(e) => {
                                    const val = e.target.value;
                                    if (!editingRole && !roleCodeTouched) {
                                        roleForm.setData((prev) => ({ ...prev, nama: val, kode: slugifyCode(val) }));
                                    } else {
                                        roleForm.setData('nama', val);
                                    }
                                }}
                                className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(roleForm.errors.nama))}`}
                            />
                            <FieldError message={roleForm.errors.nama} />
                        </div>

                        <div>
                            <label htmlFor="rl-kode" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Kode Peran <span className="text-rose-600">*</span>
                            </label>
                            <input
                                id="rl-kode"
                                type="text"
                                required
                                disabled={Boolean(editingRole)}
                                placeholder="staf_akademik"
                                aria-invalid={Boolean(roleForm.errors.kode)}
                                value={roleForm.data.kode}
                                onChange={(e) => {
                                    setRoleCodeTouched(true);
                                    roleForm.setData('kode', e.target.value.toLowerCase());
                                }}
                                className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 font-mono text-sm disabled:bg-slate-100 disabled:text-slate-500 dark:bg-[#0B0F17] dark:text-white dark:disabled:bg-gray-900 ${fieldBorderClass(Boolean(roleForm.errors.kode))}`}
                            />
                            <FieldError message={roleForm.errors.kode} />
                        </div>

                        <div className="sm:col-span-2">
                            <label htmlFor="rl-desk" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Keterangan Peran (Opsional)
                            </label>
                            <input
                                id="rl-desk"
                                type="text"
                                aria-invalid={Boolean(roleForm.errors.deskripsi)}
                                value={roleForm.data.deskripsi}
                                onChange={(e) => roleForm.setData('deskripsi', e.target.value)}
                                className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(roleForm.errors.deskripsi))}`}
                            />
                            <FieldError message={roleForm.errors.deskripsi} />
                        </div>
                    </div>

                    {/* Permission Matrix */}
                    <fieldset id="rl-perms" className="space-y-3 border-t border-slate-200 pt-4 dark:border-[#1F2937]">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <legend className="text-xs font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">
                                Pengaturan Hak Akses Modul ({roleForm.data.permissions.length} dipilih)
                            </legend>
                            {isSuperAdminRole && (
                                <span className="rounded bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                                    Super Admin selalu memiliki akses penuh
                                </span>
                            )}
                        </div>

                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            {permissionGroups.map((group) => {
                                const groupKeys = group.items.map((i) => i.key);
                                const allChecked = groupKeys.every((k) => roleForm.data.permissions.includes(k));
                                return (
                                    <div
                                        key={group.group}
                                        className="rounded-lg border border-slate-200 bg-slate-50/50 p-3 dark:border-gray-800 dark:bg-[#0B0F17]/60"
                                    >
                                        <div className="mb-2 flex items-center justify-between gap-2 border-b border-slate-200/80 pb-1.5 dark:border-gray-800">
                                            <span className="text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-gray-200">
                                                {group.group}
                                            </span>
                                            {!isSuperAdminRole && (
                                                <button
                                                    type="button"
                                                    onClick={() => toggleGroupPermissions(group.items)}
                                                    className="text-[11px] font-medium text-emerald-700 hover:underline dark:text-emerald-400"
                                                >
                                                    {allChecked ? 'Kosongkan' : 'Pilih semua'}
                                                </button>
                                            )}
                                        </div>
                                        <div className="space-y-2">
                                            {group.items.map((perm) => {
                                                const checked = roleForm.data.permissions.includes(perm.key);
                                                return (
                                                    <label
                                                        key={perm.key}
                                                        className={`flex items-start gap-2 text-xs ${
                                                            isSuperAdminRole ? 'cursor-not-allowed opacity-80' : 'cursor-pointer'
                                                        }`}
                                                    >
                                                        <input
                                                            type="checkbox"
                                                            disabled={isSuperAdminRole}
                                                            checked={checked}
                                                            onChange={() => togglePermission(perm.key)}
                                                            className="mt-0.5 h-4 w-4 rounded border-slate-300 accent-emerald-600"
                                                        />
                                                        <div>
                                                            <span className="font-medium text-slate-800 dark:text-gray-200">
                                                                {perm.label}
                                                            </span>
                                                            <p className="text-[11px] text-slate-500 dark:text-gray-400">
                                                                {perm.description}
                                                            </p>
                                                        </div>
                                                    </label>
                                                );
                                            })}
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                        <FieldError message={roleForm.errors.permissions} />
                    </fieldset>

                    {!isSuperAdminRole && (
                        <label className="flex cursor-pointer items-center gap-2 text-xs text-slate-700 dark:text-gray-300">
                            <input
                                type="checkbox"
                                checked={roleForm.data.is_active}
                                onChange={(e) => roleForm.setData('is_active', e.target.checked)}
                                className="h-4 w-4 rounded border-slate-300 accent-emerald-600"
                            />
                            Peran aktif
                        </label>
                    )}

                    <div className="space-y-3 border-t border-slate-200 pt-4 dark:border-[#1F2937]">
                        <FormErrorAlert errors={roleForm.errors} fieldIds={ROLE_FIELD_IDS} formRef={roleFormRef} />
                        <div className="flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setRoleModalOpen(false)}
                                className="min-h-10 rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                disabled={roleForm.processing}
                                className="min-h-10 rounded-lg bg-[#0B1713] px-5 text-xs font-semibold text-white hover:bg-[#162C24] disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950"
                            >
                                {roleForm.processing ? 'Menyimpan...' : 'Simpan Peran & Akses'}
                            </button>
                        </div>
                    </div>
                </form>
            </ModalDialog>

            {/* Modal Konfirmasi Hapus Peran / Jabatan */}
            <ModalDialog
                open={Boolean(deletingItem)}
                onClose={() => {
                    if (!isDeleting) {
                        setDeletingItem(null);
                    }
                }}
                titleId="ac-delete-title"
                title={deletingItem?.type === 'role' ? 'Hapus Peran Akses?' : 'Hapus Jabatan?'}
                maxWidthClass="max-w-md"
            >
                <div className="space-y-4">
                    <p className="text-xs leading-relaxed text-slate-600 dark:text-gray-300">
                        Apakah Anda yakin ingin menghapus{' '}
                        <span className="font-semibold text-slate-900 dark:text-white">{deletingItem?.item?.nama}</span> (kode{' '}
                        <span className="font-mono">{deletingItem?.item?.kode}</span>)?
                    </p>
                    <div className="flex items-center justify-end gap-2 pt-2">
                        <button
                            type="button"
                            disabled={isDeleting}
                            onClick={() => setDeletingItem(null)}
                            className="min-h-10 rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            disabled={isDeleting}
                            onClick={handleConfirmDelete}
                            className="inline-flex min-h-10 items-center gap-2 rounded-lg bg-rose-600 px-4 text-xs font-semibold text-white hover:bg-rose-700 disabled:opacity-60"
                        >
                            {isDeleting ? 'Menghapus...' : 'Ya, Hapus'}
                        </button>
                    </div>
                </div>
            </ModalDialog>
        </>
    );
}
