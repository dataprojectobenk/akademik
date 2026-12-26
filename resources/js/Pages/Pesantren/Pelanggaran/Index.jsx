// resources/js/Pages/Pesantren/Pelanggaran/Index.jsx
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { FormErrorAlert } from '../../../Components/FormErrorFeedback';
import ModalDialog from '../../../Components/ModalDialog';
import SantriSearchSelect from '../../../Components/SantriSearchSelect';
import SearchableSelect from '../../../Components/SearchableSelect';
import ZenithShell from '../../../Components/ZenithShell';
import { appUrl } from '../../../lib/url';

const TINGKAT_BADGE = {
    ringan: 'border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300',
    sedang: 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
    berat: 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300',
};

const STATUS_PELANGGARAN_BADGE = {
    tercatat: 'border-slate-200 bg-slate-100 text-slate-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300',
    pembinaan: 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
    selesai: 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300',
};

const STATUS_IZIN_BADGE = {
    menunggu: 'border-slate-200 bg-slate-100 text-slate-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300',
    disetujui: 'border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300',
    keluar: 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
    kembali: 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300',
    terlambat: 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300',
    ditolak: 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300',
};

export default function PelanggaranIndex({
    semesters = [],
    selectedSemester = null,
    periodeAktif = null,
    kelasOptions = [],
    activeKelasId = 'all',
    searchQuery = '',
    today = '',
    nowDatetime = '',
    pelanggaranRows = [],
    poinRows = [],
    perizinanRows = [],
    kategoris = [],
    santriOptions = [],
    canManage = false,
    canManageKategori = false,
    summary = { total_kasus: 0, dalam_pembinaan: 0, sedang_keluar: 0, terlambat_count: 0 },
}) {
    const { auth, errors: pageErrors = {} } = usePage().props;
    const user = auth?.user;

    const [activeTab, setActiveTab] = useState('pelanggaran');
    const [searchText, setSearchText] = useState(searchQuery);

    const [pelanggaranModalOpen, setPelanggaranModalOpen] = useState(false);
    const [statusTarget, setStatusTarget] = useState(null);
    const [izinModalOpen, setIzinModalOpen] = useState(false);
    const [returnTarget, setReturnTarget] = useState(null);
    const [kategoriModalOpen, setKategoriModalOpen] = useState(false);
    const [editingKategori, setEditingKategori] = useState(null);

    const activeKategoris = useMemo(() => kategoris.filter((k) => k.is_active), [kategoris]);

    const pelanggaranForm = useForm({
        semester_id: selectedSemester?.id ? String(selectedSemester.id) : '',
        santri_id: santriOptions[0]?.id ? String(santriOptions[0].id) : '',
        kategori_id: activeKategoris[0]?.id ? String(activeKategoris[0].id) : '',
        tanggal: today,
        tingkat: activeKategoris[0]?.tingkat ?? 'ringan',
        poin: activeKategoris[0]?.poin ?? 5,
        uraian: '',
        tindakan_pembinaan: activeKategoris[0]?.tindakan_bawaan ?? '',
        status: 'tercatat',
    });

    const statusForm = useForm({
        status: 'pembinaan',
        tindakan_pembinaan: '',
        catatan_penyelesaian: '',
    });

    const izinForm = useForm({
        semester_id: selectedSemester?.id ? String(selectedSemester.id) : '',
        santri_id: santriOptions[0]?.id ? String(santriOptions[0].id) : '',
        jenis_izin: 'keluar_pondok',
        keperluan: '',
        penjemput: '',
        no_hp_penjemput: '',
        tanggal_keluar: today,
        jam_keluar: '',
        estimasi_kembali: today,
        jam_estimasi_kembali: '',
        status: 'keluar',
        catatan: '',
    });

    const returnForm = useForm({
        waktu_kembali_aktual: nowDatetime,
        catatan: '',
    });

    const kategoriForm = useForm({
        kode: '',
        nama: '',
        tingkat: 'ringan',
        poin: 5,
        tindakan_bawaan: '',
        is_active: true,
    });

    const applyFilter = (overrides = {}) => {
        router.get(
            appUrl('/pelanggaran'),
            {
                semester_id: overrides.semester_id ?? selectedSemester?.id ?? '',
                kelas_id: overrides.kelas_id !== undefined ? overrides.kelas_id : activeKelasId,
                q: overrides.q !== undefined ? overrides.q : searchText,
            },
            { preserveState: false, replace: true },
        );
    };

    const handleKategoriChange = (kategoriId) => {
        const picked = kategoris.find((k) => String(k.id) === String(kategoriId));
        if (picked) {
            pelanggaranForm.setData({
                ...pelanggaranForm.data,
                kategori_id: String(picked.id),
                tingkat: picked.tingkat,
                poin: picked.poin,
                tindakan_pembinaan: picked.tindakan_bawaan ?? '',
            });
        } else {
            pelanggaranForm.setData('kategori_id', '');
        }
    };

    const openPelanggaranModal = () => {
        const firstKat = activeKategoris[0];
        pelanggaranForm.clearErrors();
        pelanggaranForm.setData({
            semester_id: selectedSemester?.id ? String(selectedSemester.id) : '',
            santri_id: santriOptions[0]?.id ? String(santriOptions[0].id) : '',
            kategori_id: firstKat?.id ? String(firstKat.id) : '',
            tanggal: today,
            tingkat: firstKat?.tingkat ?? 'ringan',
            poin: firstKat?.poin ?? 5,
            uraian: '',
            tindakan_pembinaan: firstKat?.tindakan_bawaan ?? '',
            status: 'tercatat',
        });
        setPelanggaranModalOpen(true);
    };

    const submitPelanggaran = (e) => {
        e.preventDefault();
        pelanggaranForm.post(appUrl('/pelanggaran/kasus'), {
            preserveScroll: true,
            onSuccess: () => setPelanggaranModalOpen(false),
        });
    };

    const openStatusModal = (row) => {
        setStatusTarget(row);
        statusForm.clearErrors();
        statusForm.setData({
            status: row.status === 'tercatat' ? 'pembinaan' : 'selesai',
            tindakan_pembinaan: row.tindakan_pembinaan ?? '',
            catatan_penyelesaian: row.catatan_penyelesaian ?? '',
        });
    };

    const submitStatusUpdate = (e) => {
        e.preventDefault();
        if (!statusTarget) return;
        statusForm.patch(appUrl(`/pelanggaran/kasus/${statusTarget.id}/status`), {
            preserveScroll: true,
            onSuccess: () => setStatusTarget(null),
        });
    };

    const openIzinModal = () => {
        izinForm.clearErrors();
        izinForm.setData({
            semester_id: selectedSemester?.id ? String(selectedSemester.id) : '',
            santri_id: santriOptions[0]?.id ? String(santriOptions[0].id) : '',
            jenis_izin: 'keluar_pondok',
            keperluan: '',
            penjemput: '',
            no_hp_penjemput: '',
            tanggal_keluar: today,
            jam_keluar: '',
            estimasi_kembali: today,
            jam_estimasi_kembali: '',
            status: 'keluar',
            catatan: '',
        });
        setIzinModalOpen(true);
    };

    const submitIzin = (e) => {
        e.preventDefault();
        izinForm.post(appUrl('/pelanggaran/izin'), {
            preserveScroll: true,
            onSuccess: () => setIzinModalOpen(false),
        });
    };

    const handleVerifyIzin = (izinId, nextStatus) => {
        router.patch(
            appUrl(`/pelanggaran/izin/${izinId}/verify`),
            { status: nextStatus },
            { preserveScroll: true },
        );
    };

    const openReturnModal = (row) => {
        setReturnTarget(row);
        returnForm.clearErrors();
        returnForm.setData({
            waktu_kembali_aktual: nowDatetime,
            catatan: row.catatan ?? '',
        });
    };

    const submitReturnIzin = (e) => {
        e.preventDefault();
        if (!returnTarget) return;
        returnForm.patch(appUrl(`/pelanggaran/izin/${returnTarget.id}/kembali`), {
            preserveScroll: true,
            onSuccess: () => setReturnTarget(null),
        });
    };

    const openCreateKategori = () => {
        setEditingKategori(null);
        kategoriForm.clearErrors();
        kategoriForm.setData({
            kode: '',
            nama: '',
            tingkat: 'ringan',
            poin: 5,
            tindakan_bawaan: '',
            is_active: true,
        });
        setKategoriModalOpen(true);
    };

    const openEditKategori = (kat) => {
        setEditingKategori(kat);
        kategoriForm.clearErrors();
        kategoriForm.setData({
            kode: kat.kode,
            nama: kat.nama,
            tingkat: kat.tingkat,
            poin: kat.poin,
            tindakan_bawaan: kat.tindakan_bawaan ?? '',
            is_active: Boolean(kat.is_active),
        });
        setKategoriModalOpen(true);
    };

    const submitKategori = (e) => {
        e.preventDefault();
        const opts = {
            preserveScroll: true,
            onSuccess: () => setKategoriModalOpen(false),
        };
        if (editingKategori) {
            kategoriForm.put(appUrl(`/pelanggaran/kategori/${editingKategori.id}`), opts);
        } else {
            kategoriForm.post(appUrl('/pelanggaran/kategori'), opts);
        }
    };

    const exportHref = appUrl(
        `/pelanggaran/export?semester_id=${selectedSemester?.id ?? ''}&kelas_id=${activeKelasId ?? 'all'}&q=${encodeURIComponent(searchText)}`,
    );

    return (
        <>
            <Head title="Pelanggaran & Perizinan" />

            <ZenithShell
                activeNav="pelanggaran"
                user={user}
                periodeLabel={
                    periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum Ada Periode'
                }
            >
                <div className="mx-auto max-w-7xl space-y-2.5 sm:space-y-4">
                    {/* Header */}
                    <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div className="min-w-0">
                            <h1 className="text-base font-bold tracking-tight text-slate-900 sm:text-xl dark:text-white">
                                Pelanggaran &amp; Perizinan Asrama
                            </h1>
                            <p className="mt-0.5 hidden text-xs text-slate-500 sm:block dark:text-gray-400">
                                Pencatatan kedisiplinan santri, akumulasi poin tata tertib, pembinaan musyrif, serta kontrol izin keluar dan pulang pondok.
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center gap-1.5 sm:gap-2">
                            {selectedSemester && (
                                <a
                                    href={exportHref}
                                    className="inline-flex h-8 items-center rounded-lg border border-slate-300 bg-white px-2.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 sm:h-9 sm:px-3 sm:text-xs dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200"
                                >
                                    Ekspor Excel
                                </a>
                            )}
                            {canManage && (
                                <>
                                    <button
                                        type="button"
                                        onClick={openIzinModal}
                                        className="inline-flex h-8 items-center rounded-lg border border-emerald-600 bg-emerald-50 px-2.5 text-[11px] font-semibold text-emerald-700 hover:bg-emerald-100 sm:h-9 sm:px-3 sm:text-xs dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300"
                                    >
                                        + Izin
                                    </button>
                                    <button
                                        type="button"
                                        onClick={openPelanggaranModal}
                                        className="inline-flex h-8 items-center rounded-lg bg-[#0B1713] px-2.5 text-[11px] font-semibold text-white hover:bg-[#162C24] sm:h-9 sm:px-3.5 sm:text-xs dark:bg-emerald-500 dark:text-slate-950"
                                    >
                                        + Pelanggaran
                                    </button>
                                </>
                            )}
                        </div>
                    </div>

                    <FormErrorAlert errors={pageErrors} />

                    {/* KPI Strip */}
                    <div className="grid grid-cols-4 gap-1.5 sm:gap-2.5">
                        <button
                            type="button"
                            onClick={() => setActiveTab('pelanggaran')}
                            className="rounded-xl border border-slate-200 bg-white p-2 text-left sm:p-3 dark:border-[#1F2937] dark:bg-[#111827]"
                        >
                            <p className="truncate text-[10px] font-medium text-slate-500 sm:text-[11px] dark:text-gray-400">
                                <span className="sm:hidden">Kasus</span>
                                <span className="hidden sm:inline">Kasus Pelanggaran</span>
                            </p>
                            <p className="mt-0.5 font-mono text-base font-bold text-slate-900 sm:mt-1 sm:text-xl dark:text-white">{summary.total_kasus}</p>
                        </button>
                        <button
                            type="button"
                            onClick={() => setActiveTab('pelanggaran')}
                            className="rounded-xl border border-amber-200 bg-amber-50/70 p-2 text-left sm:p-3 dark:border-amber-900/50 dark:bg-amber-950/25"
                        >
                            <p className="truncate text-[10px] font-medium text-amber-800 sm:text-[11px] dark:text-amber-300">
                                <span className="sm:hidden">Bina</span>
                                <span className="hidden sm:inline">Dalam Pembinaan</span>
                            </p>
                            <p className="mt-0.5 font-mono text-base font-bold text-amber-900 sm:mt-1 sm:text-xl dark:text-amber-200">{summary.dalam_pembinaan}</p>
                        </button>
                        <button
                            type="button"
                            onClick={() => setActiveTab('perizinan')}
                            className="rounded-xl border border-sky-200 bg-sky-50/70 p-2 text-left sm:p-3 dark:border-sky-900/50 dark:bg-sky-950/25"
                        >
                            <p className="truncate text-[10px] font-medium text-sky-800 sm:text-[11px] dark:text-sky-300">
                                <span className="sm:hidden">Izin</span>
                                <span className="hidden sm:inline">Sedang Izin Keluar</span>
                            </p>
                            <p className="mt-0.5 font-mono text-base font-bold text-sky-900 sm:mt-1 sm:text-xl dark:text-sky-200">{summary.sedang_keluar}</p>
                        </button>
                        <button
                            type="button"
                            onClick={() => setActiveTab('perizinan')}
                            className="rounded-xl border border-rose-200 bg-rose-50/70 p-2 text-left sm:p-3 dark:border-rose-900/50 dark:bg-rose-950/25"
                        >
                            <p className="truncate text-[10px] font-medium text-rose-800 sm:text-[11px] dark:text-rose-300">
                                <span className="sm:hidden">Telat</span>
                                <span className="hidden sm:inline">Izin Terlambat</span>
                            </p>
                            <p className="mt-0.5 font-mono text-base font-bold text-rose-900 sm:mt-1 sm:text-xl dark:text-rose-200">{summary.terlambat_count}</p>
                        </button>
                    </div>

                    {/* Filter Bar */}
                    <section className="rounded-xl border border-slate-200 bg-white p-2.5 sm:p-3 dark:border-[#1F2937] dark:bg-[#111827]">
                        <div className="grid grid-cols-1 gap-2 sm:grid-cols-12 sm:gap-2.5">
                            <div className="sm:col-span-4">
                                <label htmlFor="plg-kelas" className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                    Kelas
                                </label>
                                <select
                                    id="plg-kelas"
                                    value={activeKelasId}
                                    onChange={(e) => applyFilter({ kelas_id: e.target.value })}
                                    className="mt-0.5 h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    <option value="all">Semua Kelas</option>
                                    {kelasOptions.map((k) => (
                                        <option key={k.id} value={String(k.id)}>
                                            {k.nama_kelas} ({k.jenis_kelamin === 'P' ? 'Pi' : 'Pa'})
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div className="sm:col-span-8">
                                <label htmlFor="plg-search" className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                    Cari Santri (Nama / NIS)
                                </label>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        applyFilter({ q: searchText });
                                    }}
                                    className="mt-0.5 flex gap-1.5"
                                >
                                    <input
                                        id="plg-search"
                                        type="text"
                                        value={searchText}
                                        onChange={(e) => setSearchText(e.target.value)}
                                        placeholder="Ketik nama atau NIS..."
                                        className="h-8 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                    />
                                    <button
                                        type="submit"
                                        className="h-8 shrink-0 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-200"
                                    >
                                        Cari
                                    </button>
                                </form>
                            </div>
                        </div>
                    </section>

                    {/* Tabs */}
                    <div className="flex flex-nowrap items-center gap-1.5 overflow-x-auto border-b border-slate-200 pb-2 dark:border-gray-800">
                        {[
                            { id: 'pelanggaran', shortLabel: `Pelanggaran (${pelanggaranRows.length})`, label: `Catatan Pelanggaran (${pelanggaranRows.length})` },
                            { id: 'poin', shortLabel: `Poin (${poinRows.length})`, label: `Akumulasi Poin (${poinRows.length})` },
                            { id: 'perizinan', shortLabel: `Perizinan (${perizinanRows.length})`, label: `Perizinan Keluar & Pulang (${perizinanRows.length})` },
                            { id: 'kategori', shortLabel: `Tata Tertib (${kategoris.length})`, label: `Tata Tertib & Poin (${kategoris.length})` },
                        ].map((tab) => (
                            <button
                                key={tab.id}
                                type="button"
                                onClick={() => setActiveTab(tab.id)}
                                className={`shrink-0 whitespace-nowrap rounded-lg px-2.5 py-1.5 text-[11px] font-semibold transition-colors sm:px-3 sm:text-xs ${
                                    activeTab === tab.id
                                        ? 'bg-[#0B1713] text-white dark:bg-emerald-500 dark:text-slate-950'
                                        : 'bg-white text-slate-600 hover:bg-slate-100 dark:bg-[#111827] dark:text-gray-300 dark:hover:bg-gray-800'
                                }`}
                            >
                                <span className="sm:hidden">{tab.shortLabel}</span>
                                <span className="hidden sm:inline">{tab.label}</span>
                            </button>
                        ))}
                    </div>

                    {/* Tab 1: Catatan Pelanggaran */}
                    {activeTab === 'pelanggaran' && (
                        <section className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                            {pelanggaranRows.length === 0 ? (
                                <div className="p-8 text-center text-xs text-slate-500 dark:text-gray-400">
                                    Belum ada catatan pelanggaran pada filter periode ini.
                                </div>
                            ) : (
                                <>
                                    <ul className="divide-y divide-slate-100 md:hidden dark:divide-gray-800">
                                        {pelanggaranRows.map((row) => (
                                            <li key={row.id} className="space-y-1.5 p-3.5 text-xs">
                                                <div className="flex items-start justify-between gap-2">
                                                    <div>
                                                        <div className="font-bold text-slate-900 dark:text-white">{row.nama_lengkap}</div>
                                                        <div className="font-mono text-[10px] text-slate-400">
                                                            {row.tanggal} · NIS {row.nis} · {row.kelas_nama}
                                                        </div>
                                                    </div>
                                                    <span className="rounded bg-rose-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-rose-800">
                                                        +{row.poin} poin
                                                    </span>
                                                </div>
                                                <div className="flex flex-wrap gap-1">
                                                    <span className={`rounded border px-1.5 py-0.5 text-[10px] font-semibold ${TINGKAT_BADGE[row.tingkat] ?? TINGKAT_BADGE.ringan}`}>
                                                        {row.tingkat_label}
                                                    </span>
                                                    <span className={`rounded border px-1.5 py-0.5 text-[10px] font-semibold ${STATUS_PELANGGARAN_BADGE[row.status] ?? STATUS_PELANGGARAN_BADGE.tercatat}`}>
                                                        {row.status_label}
                                                    </span>
                                                </div>
                                                <p className="text-[11px] font-medium text-slate-700 dark:text-gray-200">{row.kategori_nama}</p>
                                                <p className="text-[11px] text-slate-500 dark:text-gray-400">{row.uraian}</p>
                                                {canManage && (
                                                    <div className="flex gap-2 pt-1">
                                                        <button
                                                            type="button"
                                                            onClick={() => openStatusModal(row)}
                                                            className="rounded border border-emerald-300 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700"
                                                        >
                                                            Update Pembinaan
                                                        </button>
                                                    </div>
                                                )}
                                            </li>
                                        ))}
                                    </ul>

                                    <div className="hidden overflow-x-auto md:block">
                                        <table className="w-full text-left text-xs">
                                            <thead className="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#0B0F17] dark:text-gray-400">
                                                <tr className="border-b border-slate-200 dark:border-gray-800">
                                                    <th className="px-3.5 py-2.5">Tanggal</th>
                                                    <th className="px-3.5 py-2.5">Santri</th>
                                                    <th className="px-3.5 py-2.5">Kategori &amp; Uraian</th>
                                                    <th className="px-3 py-2.5 text-center">Tingkat / Poin</th>
                                                    <th className="px-3 py-2.5 text-center">Status</th>
                                                    {canManage && <th className="px-3.5 py-2.5 text-right">Aksi</th>}
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                                {pelanggaranRows.map((row) => (
                                                    <tr key={row.id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/30">
                                                        <td className="px-3.5 py-2.5 font-mono text-[11px] whitespace-nowrap text-slate-500">
                                                            {row.tanggal}
                                                        </td>
                                                        <td className="px-3.5 py-2.5">
                                                            <div className="font-semibold text-slate-900 dark:text-white">{row.nama_lengkap}</div>
                                                            <div className="font-mono text-[10px] text-slate-400">
                                                                NIS {row.nis} · {row.kelas_nama}
                                                            </div>
                                                        </td>
                                                        <td className="px-3.5 py-2.5">
                                                            <div className="font-semibold text-slate-800 dark:text-gray-200">{row.kategori_nama}</div>
                                                            <div className="text-[11px] text-slate-500 dark:text-gray-400">{row.uraian}</div>
                                                            {row.tindakan_pembinaan && (
                                                                <div className="mt-0.5 text-[10px] text-emerald-700 dark:text-emerald-300">
                                                                    Pembinaan: {row.tindakan_pembinaan}
                                                                </div>
                                                            )}
                                                        </td>
                                                        <td className="px-3 py-2.5 text-center whitespace-nowrap">
                                                            <span className={`inline-block rounded border px-1.5 py-0.5 text-[10px] font-semibold ${TINGKAT_BADGE[row.tingkat] ?? TINGKAT_BADGE.ringan}`}>
                                                                {row.tingkat_label} · {row.poin}p
                                                            </span>
                                                        </td>
                                                        <td className="px-3 py-2.5 text-center whitespace-nowrap">
                                                            <span className={`inline-block rounded border px-2 py-0.5 text-[10px] font-semibold ${STATUS_PELANGGARAN_BADGE[row.status] ?? STATUS_PELANGGARAN_BADGE.tercatat}`}>
                                                                {row.status_label}
                                                            </span>
                                                        </td>
                                                        {canManage && (
                                                            <td className="px-3.5 py-2.5 text-right whitespace-nowrap">
                                                                <button
                                                                    type="button"
                                                                    onClick={() => openStatusModal(row)}
                                                                    className="rounded border border-slate-300 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-200"
                                                                >
                                                                    Pembinaan
                                                                </button>
                                                            </td>
                                                        )}
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                </>
                            )}
                        </section>
                    )}

                    {/* Tab 2: Akumulasi Poin */}
                    {activeTab === 'poin' && (
                        <section className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                            {poinRows.length === 0 ? (
                                <div className="p-8 text-center text-xs text-slate-500 dark:text-gray-400">
                                    Belum ada akumulasi poin pelanggaran pada semester ini.
                                </div>
                            ) : (
                                <div className="overflow-x-auto">
                                    <table className="w-full text-left text-xs">
                                        <thead className="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#0B0F17] dark:text-gray-400">
                                            <tr className="border-b border-slate-200 dark:border-gray-800">
                                                <th className="px-3.5 py-2.5">Santri</th>
                                                <th className="px-3 py-2.5 text-center">Kasus</th>
                                                <th className="px-3 py-2.5 text-center">Ringan / Sedang / Berat</th>
                                                <th className="px-3 py-2.5 text-center">Total Poin</th>
                                                <th className="px-3 py-2.5 text-center">Belum Selesai</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                            {poinRows.map((p) => (
                                                <tr key={p.santri_id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/30">
                                                    <td className="px-3.5 py-2.5">
                                                        <div className="font-semibold text-slate-900 dark:text-white">{p.nama_lengkap}</div>
                                                        <div className="font-mono text-[10px] text-slate-400">
                                                            NIS {p.nis} · {p.kelas_nama}
                                                        </div>
                                                    </td>
                                                    <td className="px-3 py-2.5 text-center font-mono font-semibold">{p.total_kasus}</td>
                                                    <td className="px-3 py-2.5 text-center font-mono text-[11px]">
                                                        {p.ringan_count} / {p.sedang_count} / {p.berat_count}
                                                    </td>
                                                    <td className="px-3 py-2.5 text-center font-mono text-sm font-bold text-rose-700 dark:text-rose-300">
                                                        {p.total_poin}
                                                    </td>
                                                    <td className="px-3 py-2.5 text-center font-mono">
                                                        {p.aktif_pembinaan}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </section>
                    )}

                    {/* Tab 3: Perizinan Keluar & Pulang */}
                    {activeTab === 'perizinan' && (
                        <section className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                            {perizinanRows.length === 0 ? (
                                <div className="p-8 text-center text-xs text-slate-500 dark:text-gray-400">
                                    Belum ada data perizinan santri pada periode ini.
                                </div>
                            ) : (
                                <>
                                    <ul className="divide-y divide-slate-100 md:hidden dark:divide-gray-800">
                                        {perizinanRows.map((row) => (
                                            <li key={row.id} className="space-y-1.5 p-3.5 text-xs">
                                                <div className="flex items-start justify-between gap-2">
                                                    <div>
                                                        <div className="font-bold text-slate-900 dark:text-white">{row.nama_lengkap}</div>
                                                        <div className="font-mono text-[10px] text-slate-400">
                                                            NIS {row.nis} · {row.kelas_nama}
                                                        </div>
                                                    </div>
                                                    <span className={`rounded border px-1.5 py-0.5 text-[10px] font-semibold ${STATUS_IZIN_BADGE[row.status] ?? STATUS_IZIN_BADGE.keluar}`}>
                                                        {row.status_label}
                                                    </span>
                                                </div>
                                                <div className="text-[11px] font-medium text-slate-700 dark:text-gray-200">
                                                    {row.jenis_izin_label}: {row.keperluan}
                                                </div>
                                                <div className="font-mono text-[10px] text-slate-500">
                                                    Keluar: {row.tanggal_keluar} {row.jam_keluar ?? ''} &rarr; Est: {row.estimasi_kembali} {row.jam_estimasi_kembali ?? ''}
                                                </div>
                                                {canManage && (
                                                    <div className="flex flex-wrap gap-1.5 pt-1">
                                                        {row.status === 'menunggu' && (
                                                            <>
                                                                <button
                                                                    type="button"
                                                                    onClick={() => handleVerifyIzin(row.id, 'keluar')}
                                                                    className="rounded bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white"
                                                                >
                                                                    Setujui &amp; Keluar
                                                                </button>
                                                                <button
                                                                    type="button"
                                                                    onClick={() => handleVerifyIzin(row.id, 'ditolak')}
                                                                    className="rounded border border-rose-300 px-2.5 py-1 text-[11px] font-semibold text-rose-700"
                                                                >
                                                                    Tolak
                                                                </button>
                                                            </>
                                                        )}
                                                        {(row.status === 'disetujui' || row.status === 'keluar') && (
                                                            <button
                                                                type="button"
                                                                onClick={() => openReturnModal(row)}
                                                                className="rounded border border-sky-300 bg-sky-50 px-2.5 py-1 text-[11px] font-semibold text-sky-700"
                                                            >
                                                                Catat Kembali
                                                            </button>
                                                        )}
                                                    </div>
                                                )}
                                            </li>
                                        ))}
                                    </ul>

                                    <div className="hidden overflow-x-auto md:block">
                                        <table className="w-full text-left text-xs">
                                            <thead className="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#0B0F17] dark:text-gray-400">
                                                <tr className="border-b border-slate-200 dark:border-gray-800">
                                                    <th className="px-3.5 py-2.5">Santri</th>
                                                    <th className="px-3.5 py-2.5">Jenis &amp; Keperluan</th>
                                                    <th className="px-3.5 py-2.5">Jadwal Izin</th>
                                                    <th className="px-3 py-2.5 text-center">Status</th>
                                                    {canManage && <th className="px-3.5 py-2.5 text-right">Aksi</th>}
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                                {perizinanRows.map((row) => (
                                                    <tr key={row.id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/30">
                                                        <td className="px-3.5 py-2.5">
                                                            <div className="font-semibold text-slate-900 dark:text-white">{row.nama_lengkap}</div>
                                                            <div className="font-mono text-[10px] text-slate-400">
                                                                NIS {row.nis} · {row.kelas_nama}
                                                            </div>
                                                        </td>
                                                        <td className="px-3.5 py-2.5">
                                                            <div className="font-semibold text-slate-800 dark:text-gray-200">{row.jenis_izin_label}</div>
                                                            <div className="text-[11px] text-slate-500 dark:text-gray-400">{row.keperluan}</div>
                                                            {row.penjemput && (
                                                                <div className="text-[10px] text-slate-400">
                                                                    Penjemput: {row.penjemput} {row.no_hp_penjemput ? `(${row.no_hp_penjemput})` : ''}
                                                                </div>
                                                            )}
                                                        </td>
                                                        <td className="px-3.5 py-2.5 font-mono text-[11px] whitespace-nowrap">
                                                            <div>Keluar: {row.tanggal_keluar} {row.jam_keluar ?? ''}</div>
                                                            <div className="text-slate-500">Est. Kembali: {row.estimasi_kembali} {row.jam_estimasi_kembali ?? ''}</div>
                                                            {row.tanggal_kembali_aktual_label && (
                                                                <div className="text-emerald-700 dark:text-emerald-300">
                                                                    Aktual: {row.tanggal_kembali_aktual_label}
                                                                </div>
                                                            )}
                                                        </td>
                                                        <td className="px-3 py-2.5 text-center whitespace-nowrap">
                                                            <span className={`inline-block rounded border px-2 py-0.5 text-[10px] font-semibold ${STATUS_IZIN_BADGE[row.status] ?? STATUS_IZIN_BADGE.keluar}`}>
                                                                {row.status_label}
                                                            </span>
                                                            {row.is_overdue && (
                                                                <div className="mt-1 text-[10px] font-bold text-rose-600">
                                                                    Lewat Batas!
                                                                </div>
                                                            )}
                                                        </td>
                                                        {canManage && (
                                                            <td className="px-3.5 py-2.5 text-right whitespace-nowrap">
                                                                <div className="inline-flex gap-1.5">
                                                                    {row.status === 'menunggu' && (
                                                                        <>
                                                                            <button
                                                                                type="button"
                                                                                onClick={() => handleVerifyIzin(row.id, 'keluar')}
                                                                                className="rounded bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700"
                                                                            >
                                                                                Setujui &amp; Keluar
                                                                            </button>
                                                                            <button
                                                                                type="button"
                                                                                onClick={() => handleVerifyIzin(row.id, 'ditolak')}
                                                                                className="rounded border border-rose-300 px-2.5 py-1 text-[11px] font-semibold text-rose-700 hover:bg-rose-50"
                                                                            >
                                                                                Tolak
                                                                            </button>
                                                                        </>
                                                                    )}
                                                                    {(row.status === 'disetujui' || row.status === 'keluar') && (
                                                                        <button
                                                                            type="button"
                                                                            onClick={() => openReturnModal(row)}
                                                                            className="rounded border border-sky-300 bg-sky-50 px-2.5 py-1 text-[11px] font-semibold text-sky-700 hover:bg-sky-100"
                                                                        >
                                                                            Catat Kembali
                                                                        </button>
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
                        </section>
                    )}

                    {/* Tab 4: Master Tata Tertib & Poin */}
                    {activeTab === 'kategori' && (
                        <section className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="flex items-center justify-between border-b border-slate-200 px-3.5 py-2.5 dark:border-gray-800">
                                <p className="text-xs font-semibold text-slate-800 dark:text-gray-200">
                                    Daftar Pasal Tata Tertib &amp; Bobot Poin
                                </p>
                                {canManageKategori && (
                                    <button
                                        type="button"
                                        onClick={openCreateKategori}
                                        className="rounded-lg bg-[#0B1713] px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-[#162C24] dark:bg-emerald-500 dark:text-slate-950"
                                    >
                                        + Tambah Pasal
                                    </button>
                                )}
                            </div>
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-xs">
                                    <thead className="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#0B0F17] dark:text-gray-400">
                                        <tr className="border-b border-slate-200 dark:border-gray-800">
                                            <th className="px-3.5 py-2">Kode</th>
                                            <th className="px-3.5 py-2">Pelanggaran Tata Tertib</th>
                                            <th className="px-3 py-2 text-center">Tingkat</th>
                                            <th className="px-3 py-2 text-center">Poin</th>
                                            <th className="px-3 py-2 text-center">Status</th>
                                            {canManageKategori && <th className="px-3.5 py-2 text-right">Aksi</th>}
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                        {kategoris.map((kat) => (
                                            <tr key={kat.id}>
                                                <td className="px-3.5 py-2 font-mono font-semibold">{kat.kode}</td>
                                                <td className="px-3.5 py-2">
                                                    <div className="font-medium text-slate-900 dark:text-white">{kat.nama}</div>
                                                    {kat.tindakan_bawaan && (
                                                        <div className="text-[10px] text-slate-400">{kat.tindakan_bawaan}</div>
                                                    )}
                                                </td>
                                                <td className="px-3 py-2 text-center">
                                                    <span className={`rounded border px-1.5 py-0.5 text-[10px] font-semibold ${TINGKAT_BADGE[kat.tingkat] ?? TINGKAT_BADGE.ringan}`}>
                                                        {kat.tingkat_label}
                                                    </span>
                                                </td>
                                                <td className="px-3 py-2 text-center font-mono font-bold">{kat.poin}</td>
                                                <td className="px-3 py-2 text-center">
                                                    <span className={`rounded px-1.5 py-0.5 text-[10px] font-semibold ${kat.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'}`}>
                                                        {kat.is_active ? 'Aktif' : 'Nonaktif'}
                                                    </span>
                                                </td>
                                                {canManageKategori && (
                                                    <td className="px-3.5 py-2 text-right">
                                                        <button
                                                            type="button"
                                                            onClick={() => openEditKategori(kat)}
                                                            className="rounded border border-slate-300 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-200"
                                                        >
                                                            Ubah
                                                        </button>
                                                    </td>
                                                )}
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    )}
                </div>
            </ZenithShell>

            {/* Modal Catat Pelanggaran */}
            <ModalDialog
                open={pelanggaranModalOpen}
                onClose={() => !pelanggaranForm.processing && setPelanggaranModalOpen(false)}
                title="Catat Pelanggaran Santri"
                maxWidthClass="max-w-lg"
            >
                <form onSubmit={submitPelanggaran} className="space-y-3 text-xs">
                    <div>
                        <label htmlFor="plg-santri" className="block font-semibold text-slate-700 dark:text-gray-200">Santri</label>
                        <SantriSearchSelect
                            id="plg-santri"
                            value={pelanggaranForm.data.santri_id}
                            options={santriOptions}
                            onChange={(val) => pelanggaranForm.setData('santri_id', val)}
                            hasError={Boolean(pelanggaranForm.errors.santri_id)}
                        />
                    </div>

                    <div>
                        <label htmlFor="plg-kategori" className="block font-semibold text-slate-700 dark:text-gray-200">Kategori Tata Tertib</label>
                        <SearchableSelect
                            id="plg-kategori"
                            value={pelanggaranForm.data.kategori_id}
                            emptyOptionLabel="-- Pelanggaran Lainnya (Manual) --"
                            placeholder="Ketik kode atau nama tata tertib..."
                            options={activeKategoris.map((k) => ({
                                value: String(k.id),
                                label: `[${k.kode}] ${k.nama}`,
                                sublabel: `${k.poin} poin`,
                                keywords: `${k.kode} ${k.nama} ${k.tingkat_label ?? k.tingkat}`,
                            }))}
                            onChange={(val) => handleKategoriChange(val)}
                        />
                    </div>

                    <div className="grid grid-cols-3 gap-2">
                        <div>
                            <label className="block font-semibold text-slate-700 dark:text-gray-200">Tanggal</label>
                            <input
                                type="date"
                                required
                                value={pelanggaranForm.data.tanggal}
                                onChange={(e) => pelanggaranForm.setData('tanggal', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                        </div>
                        <div>
                            <label className="block font-semibold text-slate-700 dark:text-gray-200">Tingkat</label>
                            <select
                                value={pelanggaranForm.data.tingkat}
                                onChange={(e) => pelanggaranForm.setData('tingkat', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            >
                                <option value="ringan">Ringan</option>
                                <option value="sedang">Sedang</option>
                                <option value="berat">Berat</option>
                            </select>
                        </div>
                        <div>
                            <label className="block font-semibold text-slate-700 dark:text-gray-200">Poin</label>
                            <input
                                type="number"
                                min={0}
                                max={500}
                                value={pelanggaranForm.data.poin}
                                onChange={(e) => pelanggaranForm.setData('poin', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                        </div>
                    </div>

                    <div>
                        <label className="block font-semibold text-slate-700 dark:text-gray-200">Uraian Kejadian</label>
                        <textarea
                            required
                            rows={2}
                            value={pelanggaranForm.data.uraian}
                            onChange={(e) => pelanggaranForm.setData('uraian', e.target.value)}
                            className="mt-1 w-full rounded-lg border border-slate-300 bg-white p-2 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        />
                    </div>

                    <div>
                        <label className="block font-semibold text-slate-700 dark:text-gray-200">Tindakan / Pembinaan</label>
                        <input
                            type="text"
                            value={pelanggaranForm.data.tindakan_pembinaan}
                            onChange={(e) => pelanggaranForm.setData('tindakan_pembinaan', e.target.value)}
                            className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        />
                    </div>

                    <div className="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            onClick={() => setPelanggaranModalOpen(false)}
                            className="h-9 rounded-lg border border-slate-300 px-4 font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={pelanggaranForm.processing}
                            className="h-9 rounded-lg bg-[#059669] px-4 font-semibold text-white hover:bg-[#047857] disabled:opacity-50"
                        >
                            Simpan Catatan
                        </button>
                    </div>
                </form>
            </ModalDialog>

            {/* Modal Update Status Pembinaan */}
            <ModalDialog
                open={Boolean(statusTarget)}
                onClose={() => !statusForm.processing && setStatusTarget(null)}
                title={`Update Pembinaan: ${statusTarget?.nama_lengkap ?? ''}`}
                maxWidthClass="max-w-md"
            >
                <form onSubmit={submitStatusUpdate} className="space-y-3 text-xs">
                    <div>
                        <label className="block font-semibold text-slate-700 dark:text-gray-200">Status</label>
                        <select
                            value={statusForm.data.status}
                            onChange={(e) => statusForm.setData('status', e.target.value)}
                            className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        >
                            <option value="tercatat">Tercatat</option>
                            <option value="pembinaan">Dalam Pembinaan</option>
                            <option value="selesai">Selesai</option>
                        </select>
                    </div>
                    <div>
                        <label className="block font-semibold text-slate-700 dark:text-gray-200">Tindakan Pembinaan</label>
                        <input
                            type="text"
                            value={statusForm.data.tindakan_pembinaan}
                            onChange={(e) => statusForm.setData('tindakan_pembinaan', e.target.value)}
                            className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        />
                    </div>
                    <div>
                        <label className="block font-semibold text-slate-700 dark:text-gray-200">Catatan Penyelesaian</label>
                        <textarea
                            rows={2}
                            value={statusForm.data.catatan_penyelesaian}
                            onChange={(e) => statusForm.setData('catatan_penyelesaian', e.target.value)}
                            className="mt-1 w-full rounded-lg border border-slate-300 bg-white p-2 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        />
                    </div>
                    <div className="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            onClick={() => setStatusTarget(null)}
                            className="h-9 rounded-lg border border-slate-300 px-4 font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={statusForm.processing}
                            className="h-9 rounded-lg bg-[#059669] px-4 font-semibold text-white hover:bg-[#047857] disabled:opacity-50"
                        >
                            Simpan Status
                        </button>
                    </div>
                </form>
            </ModalDialog>

            {/* Modal Catat Perizinan */}
            <ModalDialog
                open={izinModalOpen}
                onClose={() => !izinForm.processing && setIzinModalOpen(false)}
                title="Catat Perizinan Keluar / Pulang"
                maxWidthClass="max-w-lg"
            >
                <form onSubmit={submitIzin} className="space-y-3 text-xs">
                    <div>
                        <label htmlFor="izin-santri" className="block font-semibold text-slate-700 dark:text-gray-200">Santri</label>
                        <SantriSearchSelect
                            id="izin-santri"
                            value={izinForm.data.santri_id}
                            options={santriOptions}
                            onChange={(val) => izinForm.setData('santri_id', val)}
                            hasError={Boolean(izinForm.errors.santri_id)}
                        />
                    </div>

                    <div className="grid grid-cols-2 gap-2">
                        <div>
                            <label className="block font-semibold text-slate-700 dark:text-gray-200">Jenis Izin</label>
                            <select
                                value={izinForm.data.jenis_izin}
                                onChange={(e) => izinForm.setData('jenis_izin', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            >
                                <option value="keluar_pondok">Izin Keluar Pondok</option>
                                <option value="pulang">Izin Pulang</option>
                                <option value="kegiatan_luar">Kegiatan / Lomba Luar</option>
                                <option value="sakit_pulang">Pulang (Sakit)</option>
                            </select>
                        </div>
                        <div>
                            <label className="block font-semibold text-slate-700 dark:text-gray-200">Status Awal</label>
                            <select
                                value={izinForm.data.status}
                                onChange={(e) => izinForm.setData('status', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            >
                                <option value="keluar">Langsung Keluar / Diizinkan</option>
                                <option value="menunggu">Menunggu Persetujuan</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label className="block font-semibold text-slate-700 dark:text-gray-200">Keperluan</label>
                        <input
                            type="text"
                            required
                            value={izinForm.data.keperluan}
                            onChange={(e) => izinForm.setData('keperluan', e.target.value)}
                            className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        />
                    </div>

                    <div className="grid grid-cols-2 gap-2">
                        <div>
                            <label className="block font-semibold text-slate-700 dark:text-gray-200">Penjemput</label>
                            <input
                                type="text"
                                value={izinForm.data.penjemput}
                                onChange={(e) => izinForm.setData('penjemput', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                        </div>
                        <div>
                            <label className="block font-semibold text-slate-700 dark:text-gray-200">No. HP Penjemput</label>
                            <input
                                type="text"
                                value={izinForm.data.no_hp_penjemput}
                                onChange={(e) => izinForm.setData('no_hp_penjemput', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                        </div>
                    </div>

                    <div className="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        <div>
                            <label className="block font-semibold text-slate-700 dark:text-gray-200">Tgl Keluar</label>
                            <input
                                type="date"
                                required
                                value={izinForm.data.tanggal_keluar}
                                onChange={(e) => izinForm.setData('tanggal_keluar', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                        </div>
                        <div>
                            <label className="block font-semibold text-slate-700 dark:text-gray-200">Jam Keluar</label>
                            <input
                                type="time"
                                value={izinForm.data.jam_keluar}
                                onChange={(e) => izinForm.setData('jam_keluar', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                        </div>
                        <div>
                            <label className="block font-semibold text-slate-700 dark:text-gray-200">Est. Kembali</label>
                            <input
                                type="date"
                                required
                                value={izinForm.data.estimasi_kembali}
                                onChange={(e) => izinForm.setData('estimasi_kembali', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                        </div>
                        <div>
                            <label className="block font-semibold text-slate-700 dark:text-gray-200">Jam Est.</label>
                            <input
                                type="time"
                                value={izinForm.data.jam_estimasi_kembali}
                                onChange={(e) => izinForm.setData('jam_estimasi_kembali', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                        </div>
                    </div>

                    <div className="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            onClick={() => setIzinModalOpen(false)}
                            className="h-9 rounded-lg border border-slate-300 px-4 font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={izinForm.processing}
                            className="h-9 rounded-lg bg-[#059669] px-4 font-semibold text-white hover:bg-[#047857] disabled:opacity-50"
                        >
                            Simpan Perizinan
                        </button>
                    </div>
                </form>
            </ModalDialog>

            {/* Modal Catat Kembali */}
            <ModalDialog
                open={Boolean(returnTarget)}
                onClose={() => !returnForm.processing && setReturnTarget(null)}
                title={`Catat Kepulangan: ${returnTarget?.nama_lengkap ?? ''}`}
                maxWidthClass="max-w-md"
            >
                <form onSubmit={submitReturnIzin} className="space-y-3 text-xs">
                    <p className="text-slate-500 dark:text-gray-400">
                        Estimasi kembali: <strong>{returnTarget?.estimasi_kembali} {returnTarget?.jam_estimasi_kembali ?? ''}</strong>. Sistem otomatis menandai terlambat jika melebihi estimasi.
                    </p>
                    <div>
                        <label className="block font-semibold text-slate-700 dark:text-gray-200">Waktu Kembali Aktual</label>
                        <input
                            type="datetime-local"
                            required
                            value={returnForm.data.waktu_kembali_aktual}
                            onChange={(e) => returnForm.setData('waktu_kembali_aktual', e.target.value)}
                            className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        />
                    </div>
                    <div>
                        <label className="block font-semibold text-slate-700 dark:text-gray-200">Catatan</label>
                        <textarea
                            rows={2}
                            value={returnForm.data.catatan}
                            onChange={(e) => returnForm.setData('catatan', e.target.value)}
                            className="mt-1 w-full rounded-lg border border-slate-300 bg-white p-2 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        />
                    </div>
                    <div className="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            onClick={() => setReturnTarget(null)}
                            className="h-9 rounded-lg border border-slate-300 px-4 font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={returnForm.processing}
                            className="h-9 rounded-lg bg-[#059669] px-4 font-semibold text-white hover:bg-[#047857] disabled:opacity-50"
                        >
                            Simpan Kepulangan
                        </button>
                    </div>
                </form>
            </ModalDialog>

            {/* Modal Tambah/Edit Kategori Tata Tertib */}
            <ModalDialog
                open={kategoriModalOpen}
                onClose={() => !kategoriForm.processing && setKategoriModalOpen(false)}
                title={editingKategori ? `Edit Pasal ${editingKategori.kode}` : 'Tambah Pasal Tata Tertib'}
                maxWidthClass="max-w-md"
            >
                <form onSubmit={submitKategori} className="space-y-3 text-xs">
                    <div className="grid grid-cols-3 gap-2">
                        <div>
                            <label className="block font-semibold text-slate-700 dark:text-gray-200">Kode</label>
                            <input
                                type="text"
                                required
                                value={kategoriForm.data.kode}
                                onChange={(e) => kategoriForm.setData('kode', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                        </div>
                        <div>
                            <label className="block font-semibold text-slate-700 dark:text-gray-200">Tingkat</label>
                            <select
                                value={kategoriForm.data.tingkat}
                                onChange={(e) => kategoriForm.setData('tingkat', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            >
                                <option value="ringan">Ringan</option>
                                <option value="sedang">Sedang</option>
                                <option value="berat">Berat</option>
                            </select>
                        </div>
                        <div>
                            <label className="block font-semibold text-slate-700 dark:text-gray-200">Poin</label>
                            <input
                                type="number"
                                min={0}
                                max={500}
                                required
                                value={kategoriForm.data.poin}
                                onChange={(e) => kategoriForm.setData('poin', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                        </div>
                    </div>

                    <div>
                        <label className="block font-semibold text-slate-700 dark:text-gray-200">Nama Pelanggaran</label>
                        <input
                            type="text"
                            required
                            value={kategoriForm.data.nama}
                            onChange={(e) => kategoriForm.setData('nama', e.target.value)}
                            className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        />
                    </div>

                    <div>
                        <label className="block font-semibold text-slate-700 dark:text-gray-200">Tindakan Bawaan</label>
                        <input
                            type="text"
                            value={kategoriForm.data.tindakan_bawaan}
                            onChange={(e) => kategoriForm.setData('tindakan_bawaan', e.target.value)}
                            className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        />
                    </div>

                    {editingKategori && (
                        <label className="flex items-center gap-2 font-medium text-slate-700 dark:text-gray-200">
                            <input
                                type="checkbox"
                                checked={kategoriForm.data.is_active}
                                onChange={(e) => kategoriForm.setData('is_active', e.target.checked)}
                                className="h-4 w-4 rounded border-slate-300 accent-emerald-600"
                            />
                            Kategori Aktif
                        </label>
                    )}

                    <div className="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            onClick={() => setKategoriModalOpen(false)}
                            className="h-9 rounded-lg border border-slate-300 px-4 font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={kategoriForm.processing}
                            className="h-9 rounded-lg bg-[#059669] px-4 font-semibold text-white hover:bg-[#047857] disabled:opacity-50"
                        >
                            Simpan Pasal
                        </button>
                    </div>
                </form>
            </ModalDialog>
        </>
    );
}
