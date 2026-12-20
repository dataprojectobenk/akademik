// resources/js/Pages/Master/Santri/Index.jsx
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useRef, useState } from 'react';
import {
    FieldError,
    FormErrorAlert,
    fieldBorderClass,
    scrollToFirstFormError,
} from '../../../Components/FormErrorFeedback';
import ModalDialog from '../../../Components/ModalDialog';
import ZenithShell from '../../../Components/ZenithShell';
import { appUrl } from '../../../lib/url';

const STATUS_BADGE = {
    aktif: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300',
    cuti: 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
    lulus: 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300',
    pindah: 'border-slate-200 bg-slate-100 text-slate-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300',
    keluar: 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300',
};

const EMPTY_SANTRI_FORM = {
    nis: '',
    nisn: '',
    nama_lengkap: '',
    tempat_lahir: '',
    tanggal_lahir: '',
    jenis_kelamin: 'L',
    agama: 'Islam',
    pendidikan_sebelumnya: '',
    alamat: '',
    status_santri: 'aktif',
    kelas_id: '',
    jenjang_aktif: '',
    nama_ayah: '',
    profesi_ayah: '',
    alamat_ayah: '',
    nama_ibu: '',
    profesi_ibu: '',
    alamat_ibu: '',
    nama_wali: '',
    profesi_wali: '',
    alamat_wali: '',
    no_hp_orang_tua: '',
};

const SANTRI_FIELD_IDS = {
    nis: 'sf-nis',
    nisn: 'sf-nisn',
    nama_lengkap: 'sf-nama',
    jenis_kelamin: 'sf-jk',
    status_santri: 'sf-status',
    kelas_id: 'sf-kelas',
    tempat_lahir: 'sf-tmp',
    tanggal_lahir: 'sf-tgl',
    pendidikan_sebelumnya: 'sf-asal',
    no_hp_orang_tua: 'sf-hp',
    alamat: 'sf-alamat',
    nama_ayah: 'sf-ayah',
    profesi_ayah: 'sf-prof-ayah',
    nama_ibu: 'sf-ibu',
    profesi_ibu: 'sf-prof-ibu',
    nama_wali: 'sf-wali',
    profesi_wali: 'sf-prof-wali',
};

export default function SantriIndex({
    santris,
    kelasOptions = [],
    filters = {},
    archivedCount = 0,
    canManage = false,
    periodeAktif = null,
}) {
    const { auth } = usePage().props;
    const user = auth?.user;
    const isArchive = Boolean(filters.arsip);

    const [searchText, setSearchText] = useState(filters.q ?? '');
    const [kelasFilter, setKelasFilter] = useState(filters.kelas_id ?? 'all');
    const [statusFilter, setStatusFilter] = useState(filters.status_santri ?? 'all');
    const [perPage, setPerPage] = useState(String(filters.per_page ?? 15));

    const [formOpen, setFormOpen] = useState(false);
    const [editingSantri, setEditingSantri] = useState(null);
    const [deletingSantri, setDeletingSantri] = useState(null);
    const [deleteMode, setDeleteMode] = useState('archive');
    const [isDeleting, setIsDeleting] = useState(false);
    const [restoringId, setRestoringId] = useState(null);
    const santriFormRef = useRef(null);

    const form = useForm(EMPTY_SANTRI_FORM);

    const applyFilters = (overrides = {}) => {
        const next = {
            q: overrides.q ?? searchText,
            kelas_id: overrides.kelas_id ?? kelasFilter,
            status_santri: overrides.status_santri ?? statusFilter,
            per_page: overrides.per_page ?? perPage,
            arsip: overrides.arsip ?? isArchive,
        };
        const params = {};
        if (next.q.trim() !== '') {
            params.q = next.q.trim();
        }
        if (next.kelas_id !== 'all') {
            params.kelas_id = next.kelas_id;
        }
        if (next.status_santri !== 'all') {
            params.status_santri = next.status_santri;
        }
        if (String(next.per_page) !== '15') {
            params.per_page = next.per_page;
        }
        if (next.arsip) {
            params.arsip = 1;
        }

        router.get(appUrl('/santri'), params, {
            preserveState: true,
            replace: true,
        });
    };

    const openCreateModal = () => {
        setEditingSantri(null);
        form.clearErrors();
        form.setData({
            ...EMPTY_SANTRI_FORM,
            kelas_id: kelasOptions[0]?.id ? String(kelasOptions[0].id) : '',
        });
        setFormOpen(true);
    };

    const openEditModal = (santri) => {
        setEditingSantri(santri);
        form.clearErrors();
        form.setData({
            nis: santri.nis ?? '',
            nisn: santri.nisn ?? '',
            nama_lengkap: santri.nama_lengkap ?? '',
            tempat_lahir: santri.tempat_lahir ?? '',
            tanggal_lahir: santri.tanggal_lahir ?? '',
            jenis_kelamin: santri.jenis_kelamin ?? 'L',
            agama: santri.agama ?? 'Islam',
            pendidikan_sebelumnya: santri.pendidikan_sebelumnya ?? '',
            alamat: santri.alamat ?? '',
            status_santri: santri.status_santri ?? 'aktif',
            kelas_id: santri.jenjang_aktif === 'pengabdian' ? '__pengabdian__' : (santri.kelas_id ? String(santri.kelas_id) : ''),
            jenjang_aktif: santri.jenjang_aktif ?? '',
            nama_ayah: santri.orang_tua?.nama_ayah ?? '',
            profesi_ayah: santri.orang_tua?.profesi_ayah ?? '',
            alamat_ayah: santri.orang_tua?.alamat_ayah ?? '',
            nama_ibu: santri.orang_tua?.nama_ibu ?? '',
            profesi_ibu: santri.orang_tua?.profesi_ibu ?? '',
            alamat_ibu: santri.orang_tua?.alamat_ibu ?? '',
            nama_wali: santri.orang_tua?.nama_wali ?? '',
            profesi_wali: santri.orang_tua?.profesi_wali ?? '',
            alamat_wali: santri.orang_tua?.alamat_wali ?? '',
            no_hp_orang_tua: santri.orang_tua?.no_hp_orang_tua ?? '',
        });
        setFormOpen(true);
    };

    const handleSaveSantri = (e) => {
        e.preventDefault();
        const isPengabdian = form.data.kelas_id === '__pengabdian__';
        form.transform((data) => ({
            ...data,
            kelas_id: isPengabdian ? '' : data.kelas_id,
            jenjang_aktif: isPengabdian ? 'pengabdian' : '',
            tingkat_kelas_aktif: isPengabdian ? 13 : '',
        }));
        const options = {
            onSuccess: () => setFormOpen(false),
            onError: (errors) => scrollToFirstFormError(errors, santriFormRef, SANTRI_FIELD_IDS),
        };
        if (editingSantri) {
            form.put(appUrl(`/santri/${editingSantri.id}`), options);
        } else {
            form.post(appUrl('/santri'), options);
        }
    };

    const openDeleteModal = (santri, mode = 'archive') => {
        setDeleteMode(mode);
        setDeletingSantri(santri);
    };

    const handleConfirmDelete = () => {
        if (!deletingSantri || isDeleting) {
            return;
        }
        const targetUrl =
            deleteMode === 'force'
                ? appUrl(`/santri/${deletingSantri.id}/force`)
                : appUrl(`/santri/${deletingSantri.id}`);

        router.delete(targetUrl, {
            onStart: () => setIsDeleting(true),
            onSuccess: () => setDeletingSantri(null),
            onFinish: () => setIsDeleting(false),
        });
    };

    const handleRestoreSantri = (santri) => {
        if (restoringId !== null) {
            return;
        }
        router.patch(
            appUrl(`/santri/${santri.id}/restore`),
            {},
            {
                onStart: () => setRestoringId(santri.id),
                onFinish: () => setRestoringId(null),
            },
        );
    };

    const hasActiveFilter = searchText.trim() !== '' || kelasFilter !== 'all' || statusFilter !== 'all';

    return (
        <>
            <Head title="Data Santri & Biodata" />

            <ZenithShell
                activeNav="data-santri"
                user={user}
                periodeLabel={
                    periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum Ada Periode'
                }
            >
                <div className="mx-auto max-w-7xl space-y-4">
                    {/* Compact Page Header */}
                    <div className="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
                        <div className="min-w-0">
                            <div className="flex items-center gap-2">
                                <h1 className="text-lg font-bold tracking-tight text-slate-900 sm:text-xl dark:text-white">
                                    {isArchive ? 'Arsip Santri Terhapus' : 'Data Santri & Biodata'}
                                </h1>
                                <span
                                    className={`rounded-full px-2 py-0.5 font-mono text-[11px] font-semibold tabular-nums ${
                                        isArchive
                                            ? 'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300'
                                            : 'bg-slate-100 text-slate-600 dark:bg-gray-800 dark:text-gray-300'
                                    }`}
                                >
                                    {santris.total}
                                </span>
                            </div>
                            {isArchive ? (
                                <p className="mt-0.5 text-xs text-amber-700 dark:text-amber-300">
                                    Pulihkan data salah hapus, atau hapus permanen (tanpa raport) agar NIS bisa dipakai ulang.
                                </p>
                            ) : (
                                <p className="mt-0.5 hidden text-xs text-slate-500 sm:block dark:text-gray-400">
                                    Identitas santri (NIS &amp; NISN), penempatan kelas (7–12), dan biodata keluarga.
                                </p>
                            )}
                        </div>

                        {canManage && (
                            <div className="flex shrink-0 items-center justify-between gap-2 sm:justify-end">
                                <button
                                    type="button"
                                    onClick={() => applyFilters({ arsip: !isArchive })}
                                    aria-pressed={isArchive}
                                    className={`inline-flex h-9 items-center gap-1.5 rounded-lg border px-3 text-xs font-semibold whitespace-nowrap transition-colors ${
                                        isArchive
                                            ? 'border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300 dark:hover:bg-amber-950/60'
                                            : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200 dark:hover:bg-gray-800'
                                    }`}
                                >
                                    {isArchive ? (
                                        <>
                                            <svg className="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 19l-7-7 7-7" />
                                            </svg>
                                            <span>Daftar Aktif</span>
                                        </>
                                    ) : (
                                        <>
                                            <svg className="h-3.5 w-3.5 text-slate-500 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.8} d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                                            </svg>
                                            <span>Arsip</span>
                                            <span className="rounded-full bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] tabular-nums text-slate-600 dark:bg-gray-800 dark:text-gray-300">
                                                {archivedCount}
                                            </span>
                                        </>
                                    )}
                                </button>

                                {!isArchive && (
                                    <>
                                        <Link
                                            href={appUrl('/kenaikan-kelas')}
                                            className="inline-flex h-9 items-center rounded-lg border border-emerald-600 bg-emerald-50 px-3 text-xs font-semibold whitespace-nowrap text-emerald-700 hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300"
                                        >
                                            Naik Kelas Massal
                                        </Link>
                                        <button
                                            type="button"
                                            onClick={openCreateModal}
                                            className="inline-flex h-9 items-center rounded-lg bg-[#0B1713] px-3.5 text-xs font-semibold whitespace-nowrap text-white transition-colors hover:bg-[#162C24] dark:bg-emerald-500 dark:text-slate-950 dark:hover:bg-emerald-400"
                                        >
                                            + Tambah Santri
                                        </button>
                                    </>
                                )}
                            </div>
                        )}
                    </div>

                    {/* Unified Card: Compact Toolbar + Data Table / Mobile List + Pagination */}
                    <section className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                        {/* Compact Integrated Filter Toolbar */}
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                applyFilters();
                            }}
                            aria-label="Filter Data Santri"
                            className="flex flex-col gap-2 border-b border-slate-200 bg-slate-50/60 p-3 sm:flex-row sm:items-center dark:border-[#1F2937] dark:bg-[#0B0F17]/60"
                        >
                            <div className="flex flex-1 items-center gap-2">
                                <div className="relative flex-1">
                                    <label htmlFor="santri-search" className="sr-only">
                                        Cari NIS, NISN, atau nama santri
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
                                        id="santri-search"
                                        type="search"
                                        value={searchText}
                                        onChange={(e) => setSearchText(e.target.value)}
                                        placeholder="Cari NIS, NISN, atau nama..."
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
                                    id="santri-filter-kelas"
                                    aria-label="Filter Kelas"
                                    value={kelasFilter}
                                    onChange={(e) => {
                                        setKelasFilter(e.target.value);
                                        applyFilters({ kelas_id: e.target.value });
                                    }}
                                    className="h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 focus:border-emerald-600 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-emerald-600 sm:w-44 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200"
                                >
                                    <option value="all">Semua Kelas</option>
                                    {kelasOptions.map((k) => (
                                        <option key={k.id} value={String(k.id)}>
                                            {k.nama_kelas}
                                        </option>
                                    ))}
                                    <option value="unassigned">Belum Ada Kelas</option>
                                </select>

                                <select
                                    id="santri-filter-status"
                                    aria-label="Filter Status Santri"
                                    value={statusFilter}
                                    onChange={(e) => {
                                        setStatusFilter(e.target.value);
                                        applyFilters({ status_santri: e.target.value });
                                    }}
                                    className="h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 focus:border-emerald-600 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-emerald-600 sm:w-36 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200"
                                >
                                    <option value="all">Semua Status</option>
                                    <option value="aktif">Aktif</option>
                                    <option value="cuti">Cuti</option>
                                    <option value="lulus">Lulus</option>
                                    <option value="pindah">Pindah</option>
                                    <option value="keluar">Keluar</option>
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
                                            setKelasFilter('all');
                                            setStatusFilter('all');
                                            applyFilters({ q: '', kelas_id: 'all', status_santri: 'all' });
                                        }}
                                        className="col-span-2 h-8 rounded-lg px-2.5 text-xs font-medium text-slate-500 hover:bg-slate-200/60 hover:text-slate-800 sm:h-9 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-200"
                                    >
                                        Reset
                                    </button>
                                )}
                            </div>
                        </form>

                        {/* Empty State */}
                        {santris.data.length === 0 ? (
                            <div className="px-4 py-10 text-center text-xs text-slate-400 dark:text-gray-500">
                                {isArchive
                                    ? 'Tidak ada data santri di dalam arsip terhapus.'
                                    : 'Belum ada data santri yang sesuai filter. Gunakan tombol "+ Tambah Santri" atau menu "Impor & Ekspor Data".'}
                            </div>
                        ) : (
                            <>
                                {/* Mobile Compact List (< md) */}
                                <ul className="divide-y divide-slate-100 md:hidden dark:divide-gray-800">
                                    {santris.data.map((santri) => (
                                        <li key={santri.id} className="px-3.5 py-3">
                                            <div className="flex items-start justify-between gap-2">
                                                <div className="min-w-0">
                                                    <div className="flex items-center gap-1.5">
                                                        <span className="truncate text-xs font-semibold text-slate-900 dark:text-white">
                                                            {santri.nama_lengkap}
                                                        </span>
                                                        <span className="shrink-0 font-mono text-[10px] text-slate-400">
                                                            ({santri.jenis_kelamin})
                                                        </span>
                                                    </div>
                                                    <p className="mt-0.5 font-mono text-[11px] text-slate-500 dark:text-gray-400">
                                                        NIS {santri.nis} · NISN {santri.nisn ?? '-'} · {santri.nama_kelas ?? 'Belum ada kelas'}
                                                    </p>
                                                    {(santri.orang_tua?.nama_ayah || santri.orang_tua?.nama_wali || santri.orang_tua?.no_hp_orang_tua) && (
                                                        <p className="mt-0.5 truncate text-[11px] text-slate-400 dark:text-gray-500">
                                                            Wali: {santri.orang_tua?.nama_ayah || santri.orang_tua?.nama_wali || '-'}
                                                            {santri.orang_tua?.no_hp_orang_tua ? ` · ${santri.orang_tua.no_hp_orang_tua}` : ''}
                                                        </p>
                                                    )}
                                                </div>

                                                <div className="flex shrink-0 flex-col items-end gap-1.5">
                                                    <span
                                                        className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold uppercase ${
                                                            STATUS_BADGE[santri.status_santri] ?? STATUS_BADGE.aktif
                                                        }`}
                                                    >
                                                        {santri.status_santri}
                                                    </span>
                                                    {canManage && (
                                                        <div className="flex items-center gap-1">
                                                            {isArchive ? (
                                                                <>
                                                                    <button
                                                                        type="button"
                                                                        disabled={restoringId === santri.id}
                                                                        onClick={() => handleRestoreSantri(santri)}
                                                                        className="inline-flex items-center gap-1 rounded border border-emerald-200 px-2 py-0.5 text-[11px] font-medium text-emerald-700 hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-60 dark:border-emerald-900/60 dark:text-emerald-300"
                                                                    >
                                                                        {restoringId === santri.id ? 'Memulihkan...' : 'Pulihkan'}
                                                                    </button>
                                                                    <button
                                                                        type="button"
                                                                        disabled={santri.has_raports}
                                                                        title={santri.has_raports ? 'Santri sudah memiliki data raport' : 'Hapus permanen dan bebaskan NIS/NISN'}
                                                                        onClick={() => openDeleteModal(santri, 'force')}
                                                                        className="rounded border border-rose-200 px-2 py-0.5 text-[11px] font-medium text-rose-700 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-rose-900/60 dark:text-rose-400"
                                                                    >
                                                                        Hapus Permanen
                                                                    </button>
                                                                </>
                                                            ) : (
                                                                <>
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => openEditModal(santri)}
                                                                        className="rounded border border-slate-200 px-2 py-0.5 text-[11px] font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-300"
                                                                    >
                                                                        Edit
                                                                    </button>
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => openDeleteModal(santri, 'archive')}
                                                                        className="rounded border border-rose-200 px-2 py-0.5 text-[11px] font-medium text-rose-700 hover:bg-rose-50 dark:border-rose-900/60 dark:text-rose-400"
                                                                    >
                                                                        Hapus
                                                                    </button>
                                                                </>
                                                            )}
                                                        </div>
                                                    )}
                                                </div>
                                            </div>
                                        </li>
                                    ))}
                                </ul>

                                {/* Desktop Compact Table (>= md) */}
                                <div
                                    tabIndex={0}
                                    role="region"
                                    aria-labelledby="santri-table-caption"
                                    className="hidden overflow-x-auto md:block"
                                >
                                    <table className="w-full border-collapse text-left text-xs">
                                        <caption id="santri-table-caption" className="sr-only">
                                            Daftar santri dan rombel aktif
                                        </caption>
                                        <thead className="bg-slate-50 dark:bg-[#0B0F17]">
                                            <tr className="border-b border-slate-200 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:border-gray-800 dark:text-gray-400">
                                                <th scope="col" className="px-3.5 py-2">NIS / NISN</th>
                                                <th scope="col" className="px-3.5 py-2">Nama Lengkap</th>
                                                <th scope="col" className="px-2.5 py-2 text-center">L/P</th>
                                                <th scope="col" className="px-3.5 py-2">Kelas</th>
                                                <th scope="col" className="px-3.5 py-2">Orang Tua / Wali</th>
                                                <th scope="col" className="px-3.5 py-2">Status</th>
                                                {canManage && <th scope="col" className="px-3.5 py-2 text-right">Aksi</th>}
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100 text-slate-700 dark:divide-gray-800 dark:text-gray-300">
                                            {santris.data.map((santri) => (
                                                <tr key={santri.id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                                    <td className="px-3.5 py-2 font-mono tabular-nums whitespace-nowrap">
                                                        <span className="font-semibold text-slate-900 dark:text-white">{santri.nis}</span>
                                                        <span className="block text-[10px] text-slate-400 dark:text-gray-500">
                                                            NISN {santri.nisn ?? '-'}
                                                        </span>
                                                    </td>
                                                    <td className="px-3.5 py-2">
                                                        <div className="font-semibold text-slate-900 dark:text-white">{santri.nama_lengkap}</div>
                                                        {(santri.tempat_lahir || santri.tanggal_lahir) && (
                                                            <div className="text-[11px] text-slate-400 dark:text-gray-500">
                                                                {santri.tempat_lahir ?? '-'}
                                                                {santri.tanggal_lahir ? `, ${santri.tanggal_lahir}` : ''}
                                                            </div>
                                                        )}
                                                    </td>
                                                    <td className="px-2.5 py-2 text-center font-mono">{santri.jenis_kelamin}</td>
                                                    <td className="px-3.5 py-2 whitespace-nowrap">
                                                        {santri.nama_kelas ? (
                                                            <span className="inline-flex items-center rounded bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-800 dark:bg-gray-800 dark:text-gray-200">
                                                                {santri.nama_kelas}
                                                            </span>
                                                        ) : santri.jenjang_aktif === 'pengabdian' ? (
                                                            <span className="inline-flex items-center rounded bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                                                                Pengabdian (13)
                                                            </span>
                                                        ) : (
                                                            <span className="text-slate-400 dark:text-gray-500">-</span>
                                                        )}
                                                    </td>
                                                    <td className="px-3.5 py-2">
                                                        <div className="max-w-48 truncate">
                                                            {santri.orang_tua?.nama_ayah || santri.orang_tua?.nama_wali || '-'}
                                                        </div>
                                                        {santri.orang_tua?.no_hp_orang_tua && (
                                                            <div className="font-mono text-[10px] text-slate-400 dark:text-gray-500">
                                                                {santri.orang_tua.no_hp_orang_tua}
                                                            </div>
                                                        )}
                                                    </td>
                                                    <td className="px-3.5 py-2 whitespace-nowrap">
                                                        <span
                                                            className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold uppercase ${
                                                                STATUS_BADGE[santri.status_santri] ?? STATUS_BADGE.aktif
                                                            }`}
                                                        >
                                                            {santri.status_santri}
                                                        </span>
                                                    </td>
                                                    {canManage && (
                                                        <td className="px-3.5 py-2 text-right whitespace-nowrap">
                                                            <div className="inline-flex items-center gap-1">
                                                                {isArchive ? (
                                                                    <>
                                                                        <button
                                                                            type="button"
                                                                            disabled={restoringId === santri.id}
                                                                            onClick={() => handleRestoreSantri(santri)}
                                                                            className="inline-flex items-center gap-1 rounded border border-emerald-200 px-2 py-1 text-[11px] font-medium text-emerald-700 hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-60 dark:border-emerald-900/60 dark:text-emerald-300 dark:hover:bg-emerald-950/30"
                                                                        >
                                                                            {restoringId === santri.id && (
                                                                                <svg className="h-3 w-3 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                                                                    <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                                                                                    <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                                                                                </svg>
                                                                            )}
                                                                            <span>{restoringId === santri.id ? 'Memulihkan...' : 'Pulihkan'}</span>
                                                                        </button>
                                                                        <button
                                                                            type="button"
                                                                            disabled={santri.has_raports}
                                                                            title={santri.has_raports ? 'Santri sudah memiliki data raport' : 'Hapus permanen dan bebaskan NIS/NISN'}
                                                                            onClick={() => openDeleteModal(santri, 'force')}
                                                                            className="rounded border border-rose-200 px-2 py-1 text-[11px] font-medium text-rose-700 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-rose-900/60 dark:text-rose-400 dark:hover:bg-rose-950/30"
                                                                        >
                                                                            Hapus Permanen
                                                                        </button>
                                                                    </>
                                                                ) : (
                                                                    <>
                                                                        <button
                                                                            type="button"
                                                                            onClick={() => openEditModal(santri)}
                                                                            className="rounded border border-slate-200 px-2 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
                                                                        >
                                                                            Edit
                                                                        </button>
                                                                        <button
                                                                            type="button"
                                                                            onClick={() => openDeleteModal(santri, 'archive')}
                                                                            className="rounded border border-rose-200 px-2 py-1 text-[11px] font-medium text-rose-700 hover:bg-rose-50 dark:border-rose-900/60 dark:text-rose-400 dark:hover:bg-rose-950/30"
                                                                        >
                                                                            Hapus
                                                                        </button>
                                                                    </>
                                                                )}
                                                            </div>
                                                        </td>
                                                    )}
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </>
                        )}

                        {/* Pagination & Per-Page Footer */}
                        <nav
                            aria-label="Navigasi halaman santri"
                            className="flex flex-col gap-2 border-t border-slate-200 px-3.5 py-2.5 sm:flex-row sm:items-center sm:justify-between dark:border-[#1F2937]"
                        >
                            <div className="flex flex-wrap items-center gap-3 text-[11px] text-slate-500 dark:text-gray-400">
                                <span>
                                    Menampilkan <span className="font-mono font-semibold text-slate-700 dark:text-gray-200">{santris.from ?? 0}</span>–
                                    <span className="font-mono font-semibold text-slate-700 dark:text-gray-200">{santris.to ?? 0}</span> dari{' '}
                                    <span className="font-mono font-semibold text-slate-700 dark:text-gray-200">{santris.total}</span> santri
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

                            {santris.last_page > 1 && (
                                <div className="flex flex-wrap items-center gap-1">
                                    {santris.links.map((link, idx) => (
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

            {/* Modal Tambah / Edit Santri */}
            <ModalDialog
                open={formOpen}
                onClose={() => setFormOpen(false)}
                titleId="santri-form-title"
                title={editingSantri ? `Edit Data Santri — ${editingSantri.nama_lengkap}` : 'Tambah Santri Baru'}
                subtitle="Lengkapi identitas santri (NIS & NISN wajib diisi), penempatan kelas, serta biodata orang tua/wali."
                maxWidthClass="max-w-3xl"
            >
                <form ref={santriFormRef} onSubmit={handleSaveSantri} className="space-y-6">
                    <fieldset className="space-y-3">
                        <legend className="text-xs font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">
                            1. Identitas &amp; Penempatan Kelas
                        </legend>
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label htmlFor="sf-nis" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                    NIS <span className="text-rose-600">*</span>
                                </label>
                                <input
                                    id="sf-nis"
                                    type="text"
                                    required
                                    aria-invalid={Boolean(form.errors.nis)}
                                    value={form.data.nis}
                                    onChange={(e) => form.setData('nis', e.target.value)}
                                    className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.nis))}`}
                                />
                                <FieldError message={form.errors.nis} />
                            </div>
                            <div>
                                <label htmlFor="sf-nisn" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                    NISN <span className="text-rose-600">*</span>
                                </label>
                                <input
                                    id="sf-nisn"
                                    type="text"
                                    required
                                    aria-invalid={Boolean(form.errors.nisn)}
                                    value={form.data.nisn}
                                    onChange={(e) => form.setData('nisn', e.target.value)}
                                    className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.nisn))}`}
                                />
                                <FieldError message={form.errors.nisn} />
                            </div>
                            <div className="sm:col-span-2">
                                <label htmlFor="sf-nama" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                    Nama Lengkap <span className="text-rose-600">*</span>
                                </label>
                                <input
                                    id="sf-nama"
                                    type="text"
                                    required
                                    aria-invalid={Boolean(form.errors.nama_lengkap)}
                                    value={form.data.nama_lengkap}
                                    onChange={(e) => form.setData('nama_lengkap', e.target.value)}
                                    className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.nama_lengkap))}`}
                                />
                                <FieldError message={form.errors.nama_lengkap} />
                            </div>
                            <div>
                                <label htmlFor="sf-jk" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                    Jenis Kelamin
                                </label>
                                <select
                                    id="sf-jk"
                                    aria-invalid={Boolean(form.errors.jenis_kelamin)}
                                    value={form.data.jenis_kelamin}
                                    onChange={(e) => {
                                        const nextGender = e.target.value;
                                        const currentKelas = kelasOptions.find((k) => String(k.id) === String(form.data.kelas_id));
                                        const resetKelas = currentKelas?.jenis_kelamin && currentKelas.jenis_kelamin !== nextGender;
                                        form.setData((prev) => ({
                                            ...prev,
                                            jenis_kelamin: nextGender,
                                            kelas_id: resetKelas ? '' : prev.kelas_id,
                                        }));
                                    }}
                                    className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.jenis_kelamin))}`}
                                >
                                    <option value="L">Laki-laki (Putra / Ikhwan)</option>
                                    <option value="P">Perempuan (Putri / Akhwat)</option>
                                </select>
                                <FieldError message={form.errors.jenis_kelamin} />
                            </div>
                            <div>
                                <label htmlFor="sf-status" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                    Status Santri
                                </label>
                                <select
                                    id="sf-status"
                                    aria-invalid={Boolean(form.errors.status_santri)}
                                    value={form.data.status_santri}
                                    onChange={(e) => form.setData('status_santri', e.target.value)}
                                    className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.status_santri))}`}
                                >
                                    <option value="aktif">Aktif</option>
                                    <option value="cuti">Cuti</option>
                                    <option value="lulus">Lulus</option>
                                    <option value="pindah">Pindah</option>
                                    <option value="keluar">Keluar</option>
                                </select>
                                <FieldError message={form.errors.status_santri} />
                            </div>
                            <div className="sm:col-span-2">
                                <label htmlFor="sf-kelas" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                    Kelas {form.data.jenis_kelamin === 'P' ? 'Akhwat' : 'Ikhwan'} (7–12) / Pengabdian (13)
                                </label>
                                <select
                                    id="sf-kelas"
                                    aria-invalid={Boolean(form.errors.kelas_id)}
                                    value={form.data.kelas_id}
                                    onChange={(e) => form.setData('kelas_id', e.target.value)}
                                    className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.kelas_id))}`}
                                >
                                    <option value="">-- Belum ditempatkan --</option>
                                    <option value="__pengabdian__">Santri Pengabdian (Kelas 13)</option>
                                    {kelasOptions
                                        .filter((k) => !k.jenis_kelamin || k.jenis_kelamin === form.data.jenis_kelamin)
                                        .map((k) => (
                                            <option key={k.id} value={String(k.id)}>
                                                {k.nama_kelas} ({k.jenis_kelamin === 'P' ? 'Akhwat' : 'Ikhwan'})
                                            </option>
                                        ))}
                                </select>
                                <FieldError message={form.errors.kelas_id} />
                            </div>
                            <div>
                                <label htmlFor="sf-tmp" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                    Tempat Lahir
                                </label>
                                <input
                                    id="sf-tmp"
                                    type="text"
                                    aria-invalid={Boolean(form.errors.tempat_lahir)}
                                    value={form.data.tempat_lahir}
                                    onChange={(e) => form.setData('tempat_lahir', e.target.value)}
                                    className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.tempat_lahir))}`}
                                />
                                <FieldError message={form.errors.tempat_lahir} />
                            </div>
                            <div>
                                <label htmlFor="sf-tgl" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                    Tanggal Lahir
                                </label>
                                <input
                                    id="sf-tgl"
                                    type="date"
                                    aria-invalid={Boolean(form.errors.tanggal_lahir)}
                                    value={form.data.tanggal_lahir}
                                    onChange={(e) => form.setData('tanggal_lahir', e.target.value)}
                                    className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.tanggal_lahir))}`}
                                />
                                <FieldError message={form.errors.tanggal_lahir} />
                            </div>
                            <div>
                                <label htmlFor="sf-asal" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                    Pendidikan Sebelumnya
                                </label>
                                <input
                                    id="sf-asal"
                                    type="text"
                                    aria-invalid={Boolean(form.errors.pendidikan_sebelumnya)}
                                    value={form.data.pendidikan_sebelumnya}
                                    onChange={(e) => form.setData('pendidikan_sebelumnya', e.target.value)}
                                    className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.pendidikan_sebelumnya))}`}
                                />
                                <FieldError message={form.errors.pendidikan_sebelumnya} />
                            </div>
                            <div>
                                <label htmlFor="sf-hp" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                    No. HP Orang Tua / Wali
                                </label>
                                <input
                                    id="sf-hp"
                                    type="tel"
                                    aria-invalid={Boolean(form.errors.no_hp_orang_tua)}
                                    value={form.data.no_hp_orang_tua}
                                    onChange={(e) => form.setData('no_hp_orang_tua', e.target.value)}
                                    className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.no_hp_orang_tua))}`}
                                />
                                <FieldError message={form.errors.no_hp_orang_tua} />
                            </div>
                            <div className="sm:col-span-2">
                                <label htmlFor="sf-alamat" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                    Alamat Santri
                                </label>
                                <textarea
                                    id="sf-alamat"
                                    rows={2}
                                    aria-invalid={Boolean(form.errors.alamat)}
                                    value={form.data.alamat}
                                    onChange={(e) => form.setData('alamat', e.target.value)}
                                    className={`mt-1 w-full rounded-lg border bg-white p-2.5 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.alamat))}`}
                                />
                                <FieldError message={form.errors.alamat} />
                            </div>
                        </div>
                    </fieldset>

                    <fieldset className="space-y-3 border-t border-slate-200 pt-4 dark:border-[#1F2937]">
                        <legend className="text-xs font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">
                            2. Biodata Orang Tua &amp; Wali (Untuk Lembar Biodata Raport)
                        </legend>
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label htmlFor="sf-ayah" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                    Nama Ayah
                                </label>
                                <input
                                    id="sf-ayah"
                                    type="text"
                                    aria-invalid={Boolean(form.errors.nama_ayah)}
                                    value={form.data.nama_ayah}
                                    onChange={(e) => form.setData('nama_ayah', e.target.value)}
                                    className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.nama_ayah))}`}
                                />
                                <FieldError message={form.errors.nama_ayah} />
                            </div>
                            <div>
                                <label htmlFor="sf-prof-ayah" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                    Pekerjaan Ayah
                                </label>
                                <input
                                    id="sf-prof-ayah"
                                    type="text"
                                    aria-invalid={Boolean(form.errors.profesi_ayah)}
                                    value={form.data.profesi_ayah}
                                    onChange={(e) => form.setData('profesi_ayah', e.target.value)}
                                    className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.profesi_ayah))}`}
                                />
                                <FieldError message={form.errors.profesi_ayah} />
                            </div>
                            <div>
                                <label htmlFor="sf-ibu" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                    Nama Ibu
                                </label>
                                <input
                                    id="sf-ibu"
                                    type="text"
                                    aria-invalid={Boolean(form.errors.nama_ibu)}
                                    value={form.data.nama_ibu}
                                    onChange={(e) => form.setData('nama_ibu', e.target.value)}
                                    className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.nama_ibu))}`}
                                />
                                <FieldError message={form.errors.nama_ibu} />
                            </div>
                            <div>
                                <label htmlFor="sf-prof-ibu" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                    Pekerjaan Ibu
                                </label>
                                <input
                                    id="sf-prof-ibu"
                                    type="text"
                                    aria-invalid={Boolean(form.errors.profesi_ibu)}
                                    value={form.data.profesi_ibu}
                                    onChange={(e) => form.setData('profesi_ibu', e.target.value)}
                                    className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.profesi_ibu))}`}
                                />
                                <FieldError message={form.errors.profesi_ibu} />
                            </div>
                            <div>
                                <label htmlFor="sf-wali" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                    Nama Wali (Jika Ada)
                                </label>
                                <input
                                    id="sf-wali"
                                    type="text"
                                    aria-invalid={Boolean(form.errors.nama_wali)}
                                    value={form.data.nama_wali}
                                    onChange={(e) => form.setData('nama_wali', e.target.value)}
                                    className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.nama_wali))}`}
                                />
                                <FieldError message={form.errors.nama_wali} />
                            </div>
                            <div>
                                <label htmlFor="sf-prof-wali" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                    Pekerjaan Wali
                                </label>
                                <input
                                    id="sf-prof-wali"
                                    type="text"
                                    aria-invalid={Boolean(form.errors.profesi_wali)}
                                    value={form.data.profesi_wali}
                                    onChange={(e) => form.setData('profesi_wali', e.target.value)}
                                    className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.profesi_wali))}`}
                                />
                                <FieldError message={form.errors.profesi_wali} />
                            </div>
                        </div>
                    </fieldset>

                    <div className="space-y-3 border-t border-slate-200 pt-4 dark:border-[#1F2937]">
                        <FormErrorAlert
                            errors={form.errors}
                            fieldIds={SANTRI_FIELD_IDS}
                            formRef={santriFormRef}
                        />
                        <div className="flex items-center justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setFormOpen(false)}
                                className="min-h-10 rounded-lg border border-slate-300 bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-300"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                disabled={form.processing}
                                className="min-h-10 rounded-lg bg-[#0B1713] px-5 text-xs font-semibold text-white hover:bg-[#162C24] disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950"
                            >
                                {form.processing ? 'Menyimpan...' : editingSantri ? 'Simpan Perubahan' : 'Simpan Santri'}
                            </button>
                        </div>
                    </div>
                </form>
            </ModalDialog>

            {/* Modal Konfirmasi Hapus (Arsip / Hapus Permanen) */}
            <ModalDialog
                open={Boolean(deletingSantri)}
                onClose={() => {
                    if (!isDeleting) {
                        setDeletingSantri(null);
                    }
                }}
                titleId="santri-delete-title"
                title={isArchive || deleteMode === 'force' ? 'Hapus Permanen Data Santri?' : 'Hapus Data Santri?'}
                maxWidthClass="max-w-md"
            >
                <div className="space-y-4">
                    <p className="text-xs leading-relaxed text-slate-600 dark:text-gray-300">
                        Santri: <span className="font-semibold text-slate-900 dark:text-white">{deletingSantri?.nama_lengkap}</span> (NIS{' '}
                        <span className="font-mono">{deletingSantri?.nis}</span>).
                    </p>

                    {!isArchive ? (
                        <div className="space-y-2">
                            <label
                                className={`flex cursor-pointer items-start gap-2.5 rounded-lg border p-3 text-xs transition-colors ${
                                    deleteMode === 'archive'
                                        ? 'border-emerald-500 bg-emerald-50/70 dark:border-emerald-500/70 dark:bg-emerald-950/30'
                                        : 'border-slate-200 hover:bg-slate-50 dark:border-gray-700 dark:hover:bg-gray-800/40'
                                }`}
                            >
                                <input
                                    type="radio"
                                    name="delete-mode"
                                    value="archive"
                                    disabled={isDeleting}
                                    checked={deleteMode === 'archive'}
                                    onChange={() => setDeleteMode('archive')}
                                    className="mt-0.5 accent-emerald-600"
                                />
                                <div>
                                    <span className="font-semibold text-slate-900 dark:text-white">Arsipkan (Disarankan)</span>
                                    <p className="mt-0.5 text-[11px] text-slate-500 dark:text-gray-400">
                                        Data disembunyikan dari daftar aktif dan dapat dipulihkan dari tab Arsip. NIS tetap tersimpan milik santri ini.
                                    </p>
                                </div>
                            </label>

                            <label
                                className={`flex items-start gap-2.5 rounded-lg border p-3 text-xs transition-colors ${
                                    deletingSantri?.has_raports
                                        ? 'cursor-not-allowed border-slate-200 bg-slate-50 opacity-60 dark:border-gray-800 dark:bg-[#0B0F17]'
                                        : deleteMode === 'force'
                                          ? 'cursor-pointer border-rose-500 bg-rose-50/70 dark:border-rose-500/70 dark:bg-rose-950/30'
                                          : 'cursor-pointer border-slate-200 hover:bg-slate-50 dark:border-gray-700 dark:hover:bg-gray-800/40'
                                }`}
                            >
                                <input
                                    type="radio"
                                    name="delete-mode"
                                    value="force"
                                    disabled={isDeleting || Boolean(deletingSantri?.has_raports)}
                                    checked={deleteMode === 'force'}
                                    onChange={() => setDeleteMode('force')}
                                    className="mt-0.5 accent-rose-600"
                                />
                                <div>
                                    <span className="font-semibold text-rose-700 dark:text-rose-400">
                                        Hapus Permanen (Salah Input)
                                    </span>
                                    <p className="mt-0.5 text-[11px] text-slate-500 dark:text-gray-400">
                                        {deletingSantri?.has_raports
                                            ? 'Tidak tersedia karena santri ini sudah memiliki riwayat data raport.'
                                            : 'Menghapus data secara permanen sehingga NIS & NISN langsung bebas dipakai ulang.'}
                                    </p>
                                </div>
                            </label>
                        </div>
                    ) : (
                        <p className="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] leading-relaxed text-rose-800 dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-200">
                            Tindakan ini menghapus data secara permanen dan tidak dapat dibatalkan. NIS &amp; NISN akan bebas dipakai ulang untuk santri baru.
                        </p>
                    )}

                    {isDeleting && (
                        <div
                            role="status"
                            aria-live="polite"
                            className="flex items-center gap-2 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-300"
                        >
                            <svg
                                className="h-4 w-4 shrink-0 animate-spin text-rose-600 dark:text-rose-400"
                                fill="none"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                                <path
                                    className="opacity-75"
                                    fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                />
                            </svg>
                            <span>
                                {deleteMode === 'force' ? 'Sedang menghapus permanen data santri...' : 'Sedang mengarsipkan data santri...'}
                            </span>
                        </div>
                    )}
                    <div className="flex items-center justify-end gap-2 pt-2">
                        <button
                            type="button"
                            autoFocus
                            disabled={isDeleting}
                            onClick={() => setDeletingSantri(null)}
                            className="min-h-10 rounded-lg border border-slate-300 bg-white px-4 text-xs font-semibold text-slate-700 disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-300"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            disabled={isDeleting}
                            aria-busy={isDeleting}
                            onClick={handleConfirmDelete}
                            className="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-rose-600 px-4 text-xs font-semibold text-white transition-colors hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {isDeleting ? (
                                <>
                                    <svg
                                        className="h-3.5 w-3.5 animate-spin"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        aria-hidden="true"
                                    >
                                        <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                                        <path
                                            className="opacity-75"
                                            fill="currentColor"
                                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                        />
                                    </svg>
                                    <span>{deleteMode === 'force' ? 'Menghapus Permanen...' : 'Mengarsipkan...'}</span>
                                </>
                            ) : (
                                deleteMode === 'force' ? 'Hapus Permanen' : 'Ya, Arsipkan'
                            )}
                        </button>
                    </div>
                </div>
            </ModalDialog>
        </>
    );
}
