// resources/js/Pages/Pesantren/Sarpras/Index.jsx
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { FormErrorAlert } from '../../../Components/FormErrorFeedback';
import ModalDialog from '../../../Components/ModalDialog';
import SearchableSelect from '../../../Components/SearchableSelect';
import ZenithShell from '../../../Components/ZenithShell';
import { appUrl } from '../../../lib/url';

const URGENSI_BADGE = {
    rendah: 'border-slate-200 bg-slate-100 text-slate-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300',
    sedang: 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
    tinggi: 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300',
};

const STATUS_LAPORAN_BADGE = {
    dilaporkan: 'border-slate-200 bg-slate-100 text-slate-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300',
    diproses: 'border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300',
    menunggu_komponen: 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
    selesai: 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300',
    ditolak: 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300',
};

const STATUS_PEMINJAMAN_BADGE = {
    menunggu: 'border-slate-200 bg-slate-100 text-slate-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300',
    disetujui: 'border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300',
    dipinjam: 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
    dikembalikan: 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300',
    ditolak: 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300',
};

const KONDISI_BADGE = {
    baik: 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300',
    rusak_ringan: 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
    rusak_berat: 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300',
    hilang: 'border-slate-300 bg-slate-200 text-slate-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300',
};

export default function SarprasIndex({
    selectedSemester = null,
    periodeAktif = null,
    canManage = false,
    canReport = false,
    today = '',
    filters = {},
    lokasis = [],
    inventarisRows = [],
    inventarisOptions = [],
    laporanRows = [],
    peminjamanRows = [],
    kelasOptions = [],
    staffOptions = [],
    options = {},
    summary = { aset_baik: 0, aset_rusak: 0, laporan_aktif: 0, peminjaman_aktif: 0, peminjaman_overdue: 0 },
}) {
    const { auth, flash, errors: pageErrors } = usePage().props;
    const user = auth?.user;
    const [activeTab, setActiveTab] = useState('laporan');
    const [searchText, setSearchText] = useState(filters.q ?? '');

    const [showLaporanModal, setShowLaporanModal] = useState(false);
    const [handlingLaporan, setHandlingLaporan] = useState(null);

    const [showPeminjamanModal, setShowPeminjamanModal] = useState(false);
    const [handlingPeminjaman, setHandlingPeminjaman] = useState(null);

    const [showLokasiModal, setShowLokasiModal] = useState(false);
    const [editingLokasi, setEditingLokasi] = useState(null);

    const [showInventarisModal, setShowInventarisModal] = useState(false);
    const [editingInventaris, setEditingInventaris] = useState(null);

    const activeLokasis = useMemo(() => lokasis.filter((l) => l.is_active), [lokasis]);

    const laporanForm = useForm({
        semester_id: selectedSemester?.id ? String(selectedSemester.id) : '',
        lokasi_id: activeLokasis[0]?.id ? String(activeLokasis[0].id) : '',
        inventaris_id: '',
        urgensi: 'sedang',
        judul: '',
        uraian: '',
        jumlah_terdampak: 1,
        tanggal_lapor: today,
        tandai_aset_rusak: false,
    });

    const handleLaporanForm = useForm({
        status: 'diproses',
        tindakan_perbaikan: '',
        catatan_penolakan: '',
        tanggal_selesai: today,
        pulihkan_kondisi_aset: true,
        kondisi_aset: '',
    });

    const peminjamanForm = useForm({
        semester_id: selectedSemester?.id ? String(selectedSemester.id) : '',
        jenis: 'peminjaman_aset',
        lokasi_id: '',
        inventaris_id: '',
        nama_kebutuhan: '',
        jumlah: 1,
        keperluan: '',
        tanggal_pakai: today,
        tanggal_kembali_rencana: today,
    });

    const handlePeminjamanForm = useForm({
        status: 'disetujui',
        tanggal_kembali_aktual: today,
        catatan_petugas: '',
    });

    const lokasiForm = useForm({
        kode: '',
        nama: '',
        kategori: 'umum',
        kelas_id: '',
        penanggung_jawab_id: '',
        keterangan: '',
        is_active: true,
    });

    const inventarisForm = useForm({
        lokasi_id: activeLokasis[0]?.id ? String(activeLokasis[0].id) : '',
        kode_inventaris: '',
        nama_barang: '',
        kategori_barang: 'lainnya',
        jumlah: 1,
        satuan: 'unit',
        kondisi: 'baik',
        catatan: '',
        is_active: true,
    });

    const filteredInventarisForLaporan = useMemo(() => {
        if (!laporanForm.data.lokasi_id) return [];
        return inventarisOptions.filter((i) => String(i.lokasi_id) === String(laporanForm.data.lokasi_id));
    }, [inventarisOptions, laporanForm.data.lokasi_id]);

    const filteredInventarisForPeminjaman = useMemo(() => {
        if (!peminjamanForm.data.lokasi_id) return inventarisOptions;
        return inventarisOptions.filter((i) => String(i.lokasi_id) === String(peminjamanForm.data.lokasi_id));
    }, [inventarisOptions, peminjamanForm.data.lokasi_id]);

    const applyFilter = (overrides = {}) => {
        router.get(
            appUrl('/sarpras'),
            {
                lokasi_id: overrides.lokasi_id ?? filters.lokasi_id ?? 'all',
                status_laporan: overrides.status_laporan ?? filters.status_laporan ?? 'all',
                urgensi: overrides.urgensi ?? filters.urgensi ?? 'all',
                kondisi: overrides.kondisi ?? filters.kondisi ?? 'all',
                q: overrides.q ?? searchText,
            },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    const openCreateLaporan = (presetLokasiId = '', presetInventarisId = '') => {
        laporanForm.clearErrors();
        laporanForm.setData({
            semester_id: selectedSemester?.id ? String(selectedSemester.id) : '',
            lokasi_id: presetLokasiId || (activeLokasis[0]?.id ? String(activeLokasis[0].id) : ''),
            inventaris_id: presetInventarisId ? String(presetInventarisId) : '',
            urgensi: 'sedang',
            judul: '',
            uraian: '',
            jumlah_terdampak: 1,
            tanggal_lapor: today,
            tandai_aset_rusak: false,
        });
        setShowLaporanModal(true);
    };

    const submitLaporan = (e) => {
        e.preventDefault();
        laporanForm.post(appUrl('/sarpras/laporan'), {
            preserveScroll: true,
            onSuccess: () => setShowLaporanModal(false),
        });
    };

    const openHandleLaporan = (row) => {
        setHandlingLaporan(row);
        handleLaporanForm.clearErrors();
        handleLaporanForm.setData({
            status: row.status === 'dilaporkan' ? 'diproses' : row.status,
            tindakan_perbaikan: row.tindakan_perbaikan ?? '',
            catatan_penolakan: row.catatan_penolakan ?? '',
            tanggal_selesai: row.tanggal_selesai ?? today,
            pulihkan_kondisi_aset: true,
            kondisi_aset: '',
        });
    };

    const submitHandleLaporan = (e) => {
        e.preventDefault();
        if (!handlingLaporan) return;
        handleLaporanForm.patch(appUrl(`/sarpras/laporan/${handlingLaporan.id}/handle`), {
            preserveScroll: true,
            onSuccess: () => setHandlingLaporan(null),
        });
    };

    const openCreatePeminjaman = () => {
        peminjamanForm.clearErrors();
        peminjamanForm.setData({
            semester_id: selectedSemester?.id ? String(selectedSemester.id) : '',
            jenis: 'peminjaman_aset',
            lokasi_id: '',
            inventaris_id: '',
            nama_kebutuhan: '',
            jumlah: 1,
            keperluan: '',
            tanggal_pakai: today,
            tanggal_kembali_rencana: today,
        });
        setShowPeminjamanModal(true);
    };

    const submitPeminjaman = (e) => {
        e.preventDefault();
        peminjamanForm.post(appUrl('/sarpras/peminjaman'), {
            preserveScroll: true,
            onSuccess: () => setShowPeminjamanModal(false),
        });
    };

    const openHandlePeminjaman = (row) => {
        setHandlingPeminjaman(row);
        handlePeminjamanForm.clearErrors();
        const nextStatus = row.status === 'menunggu'
            ? 'disetujui'
            : (row.status === 'disetujui' ? 'dipinjam' : 'dikembalikan');
        handlePeminjamanForm.setData({
            status: nextStatus,
            tanggal_kembali_aktual: row.tanggal_kembali_aktual ?? today,
            catatan_petugas: row.catatan_petugas ?? '',
        });
    };

    const submitHandlePeminjaman = (e) => {
        e.preventDefault();
        if (!handlingPeminjaman) return;
        handlePeminjamanForm.patch(appUrl(`/sarpras/peminjaman/${handlingPeminjaman.id}/handle`), {
            preserveScroll: true,
            onSuccess: () => setHandlingPeminjaman(null),
        });
    };

    const openLokasiModal = (loc = null) => {
        setEditingLokasi(loc);
        lokasiForm.clearErrors();
        lokasiForm.setData({
            kode: loc?.kode ?? '',
            nama: loc?.nama ?? '',
            kategori: loc?.kategori ?? 'umum',
            kelas_id: loc?.kelas_id ? String(loc.kelas_id) : '',
            penanggung_jawab_id: loc?.penanggung_jawab_id ? String(loc.penanggung_jawab_id) : '',
            keterangan: loc?.keterangan ?? '',
            is_active: loc ? Boolean(loc.is_active) : true,
        });
        setShowLokasiModal(true);
    };

    const submitLokasi = (e) => {
        e.preventDefault();
        if (editingLokasi) {
            lokasiForm.put(appUrl(`/sarpras/lokasi/${editingLokasi.id}`), {
                preserveScroll: true,
                onSuccess: () => setShowLokasiModal(false),
            });
            return;
        }
        lokasiForm.post(appUrl('/sarpras/lokasi'), {
            preserveScroll: true,
            onSuccess: () => setShowLokasiModal(false),
        });
    };

    const openInventarisModal = (item = null) => {
        setEditingInventaris(item);
        inventarisForm.clearErrors();
        inventarisForm.setData({
            lokasi_id: item?.lokasi_id ? String(item.lokasi_id) : (activeLokasis[0]?.id ? String(activeLokasis[0].id) : ''),
            kode_inventaris: item?.kode_inventaris ?? '',
            nama_barang: item?.nama_barang ?? '',
            kategori_barang: item?.kategori_barang ?? 'lainnya',
            jumlah: item?.jumlah ?? 1,
            satuan: item?.satuan ?? 'unit',
            kondisi: item?.kondisi ?? 'baik',
            catatan: item?.catatan ?? '',
            is_active: item ? Boolean(item.is_active) : true,
        });
        setShowInventarisModal(true);
    };

    const submitInventaris = (e) => {
        e.preventDefault();
        if (editingInventaris) {
            inventarisForm.put(appUrl(`/sarpras/inventaris/${editingInventaris.id}`), {
                preserveScroll: true,
                onSuccess: () => setShowInventarisModal(false),
            });
            return;
        }
        inventarisForm.post(appUrl('/sarpras/inventaris'), {
            preserveScroll: true,
            onSuccess: () => setShowInventarisModal(false),
        });
    };

    const exportHref = appUrl(
        `/sarpras/export?lokasi_id=${filters.lokasi_id ?? 'all'}&status_laporan=${filters.status_laporan ?? 'all'}&urgensi=${filters.urgensi ?? 'all'}&kondisi=${filters.kondisi ?? 'all'}&q=${encodeURIComponent(searchText)}`
    );

    const lokasiSelectOptions = [
        { value: 'all', label: 'Semua Lokasi / Ruangan' },
        ...lokasis.map((l) => ({ value: String(l.id), label: l.nama, sublabel: `${l.kode} · ${l.kategori_label}` })),
    ];

    return (
        <>
            <Head title="Koordinasi Sarpras" />
            <ZenithShell
                activeNav="sarpras"
                user={user}
                periodeLabel={periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum Ada Periode'}
            >
                <div className="space-y-3 sm:space-y-5">
                    {flash?.success && (
                        <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-medium text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
                            {flash.success}
                        </div>
                    )}
                    {flash?.error && (
                        <div className="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300">
                            {flash.error}
                        </div>
                    )}
                    <FormErrorAlert errors={pageErrors} />

                    {/* Header */}
                    <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h1 className="text-lg font-bold text-slate-900 sm:text-xl dark:text-white">
                                Koordinasi Sarana &amp; Prasarana
                            </h1>
                            <p className="text-[11px] text-slate-500 sm:text-xs dark:text-gray-400">
                                Pelaporan kerusakan fasilitas, peminjaman alat/kebutuhan, serta inventaris kelas &amp; asrama.
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center gap-1.5 sm:gap-2">
                            <a
                                href={exportHref}
                                className="inline-flex h-8 items-center rounded-lg border border-slate-300 bg-white px-2.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 sm:h-9 sm:px-3 sm:text-xs dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200"
                            >
                                Ekspor Excel
                            </a>
                            {canReport && (
                                <>
                                    <button
                                        type="button"
                                        onClick={openCreatePeminjaman}
                                        className="inline-flex h-8 items-center rounded-lg border border-emerald-600 bg-emerald-50 px-2.5 text-[11px] font-semibold text-emerald-700 hover:bg-emerald-100 sm:h-9 sm:px-3 sm:text-xs dark:border-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300"
                                    >
                                        + Pinjam Alat
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => openCreateLaporan()}
                                        className="inline-flex h-8 items-center rounded-lg bg-[#0B1713] px-3 text-[11px] font-semibold text-white hover:bg-[#162C24] sm:h-9 sm:px-3.5 sm:text-xs dark:bg-emerald-500 dark:text-slate-950"
                                    >
                                        + Laporkan Kerusakan
                                    </button>
                                </>
                            )}
                        </div>
                    </div>

                    {/* KPI Strip (2x2 mobile, 4-col desktop) */}
                    <div className="grid grid-cols-2 gap-2 sm:grid-cols-4 sm:gap-3">
                        <button
                            type="button"
                            onClick={() => setActiveTab('laporan')}
                            className="rounded-xl border border-amber-200 bg-amber-50/70 px-2.5 py-2 text-left transition hover:bg-amber-50 sm:p-3.5 dark:border-amber-900/50 dark:bg-amber-950/30"
                        >
                            <p className="truncate text-[10px] font-medium text-amber-800 sm:text-[11px] dark:text-amber-300">
                                Laporan Aktif
                            </p>
                            <p className="mt-0.5 font-mono text-base font-bold text-amber-900 sm:mt-1 sm:text-xl dark:text-amber-200">
                                {summary.laporan_aktif}
                            </p>
                        </button>
                        <button
                            type="button"
                            onClick={() => setActiveTab('peminjaman')}
                            className="rounded-xl border border-sky-200 bg-sky-50/70 px-2.5 py-2 text-left transition hover:bg-sky-50 sm:p-3.5 dark:border-sky-900/50 dark:bg-sky-950/30"
                        >
                            <p className="truncate text-[10px] font-medium text-sky-800 sm:text-[11px] dark:text-sky-300">
                                Peminjaman Aktif
                            </p>
                            <div className="mt-0.5 flex items-baseline gap-1.5 sm:mt-1">
                                <span className="font-mono text-base font-bold text-sky-900 sm:text-xl dark:text-sky-200">
                                    {summary.peminjaman_aktif}
                                </span>
                                {summary.peminjaman_overdue > 0 && (
                                    <span className="rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700 dark:bg-rose-950/60 dark:text-rose-300">
                                        {summary.peminjaman_overdue} telat
                                    </span>
                                )}
                            </div>
                        </button>
                        <button
                            type="button"
                            onClick={() => setActiveTab('inventaris')}
                            className="rounded-xl border border-emerald-200 bg-emerald-50/70 px-2.5 py-2 text-left transition hover:bg-emerald-50 sm:p-3.5 dark:border-emerald-900/50 dark:bg-emerald-950/30"
                        >
                            <p className="truncate text-[10px] font-medium text-emerald-800 sm:text-[11px] dark:text-emerald-300">
                                Aset Kondisi Baik
                            </p>
                            <p className="mt-0.5 font-mono text-base font-bold text-emerald-900 sm:mt-1 sm:text-xl dark:text-emerald-200">
                                {summary.aset_baik}
                            </p>
                        </button>
                        <button
                            type="button"
                            onClick={() => setActiveTab('inventaris')}
                            className="rounded-xl border border-rose-200 bg-rose-50/70 px-2.5 py-2 text-left transition hover:bg-rose-50 sm:p-3.5 dark:border-rose-900/50 dark:bg-rose-950/30"
                        >
                            <p className="truncate text-[10px] font-medium text-rose-800 sm:text-[11px] dark:text-rose-300">
                                Aset Rusak / Hilang
                            </p>
                            <p className="mt-0.5 font-mono text-base font-bold text-rose-900 sm:mt-1 sm:text-xl dark:text-rose-200">
                                {summary.aset_rusak}
                            </p>
                        </button>
                    </div>

                    {/* Filter Bar */}
                    <section className="rounded-xl border border-slate-200 bg-white p-2.5 sm:p-3 dark:border-[#1F2937] dark:bg-[#111827]">
                        <div className="grid grid-cols-1 gap-2 sm:grid-cols-12 sm:gap-2.5">
                            <div className="sm:col-span-4">
                                <label className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                    Lokasi / Ruangan
                                </label>
                                <SearchableSelect
                                    value={filters.lokasi_id ?? 'all'}
                                    options={lokasiSelectOptions}
                                    placeholder="Semua lokasi..."
                                    heightClass="h-8 sm:h-9"
                                    wrapperClass="mt-0.5"
                                    onChange={(val) => applyFilter({ lokasi_id: val })}
                                />
                            </div>

                            {activeTab === 'laporan' && (
                                <>
                                    <div className="sm:col-span-2">
                                        <label htmlFor="srp-stat" className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                            Status
                                        </label>
                                        <select
                                            id="srp-stat"
                                            value={filters.status_laporan ?? 'all'}
                                            onChange={(e) => applyFilter({ status_laporan: e.target.value })}
                                            className="mt-0.5 h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs sm:h-9 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                        >
                                            <option value="all">Semua Status</option>
                                            {(options.statusLaporan ?? []).map((o) => (
                                                <option key={o.value} value={o.value}>{o.label}</option>
                                            ))}
                                        </select>
                                    </div>
                                    <div className="sm:col-span-2">
                                        <label htmlFor="srp-urg" className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                            Urgensi
                                        </label>
                                        <select
                                            id="srp-urg"
                                            value={filters.urgensi ?? 'all'}
                                            onChange={(e) => applyFilter({ urgensi: e.target.value })}
                                            className="mt-0.5 h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs sm:h-9 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                        >
                                            <option value="all">Semua</option>
                                            {(options.urgensi ?? []).map((o) => (
                                                <option key={o.value} value={o.value}>{o.label}</option>
                                            ))}
                                        </select>
                                    </div>
                                </>
                            )}

                            {activeTab === 'inventaris' && (
                                <div className="sm:col-span-4">
                                    <label htmlFor="srp-kondisi" className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                        Kondisi Aset
                                    </label>
                                    <select
                                        id="srp-kondisi"
                                        value={filters.kondisi ?? 'all'}
                                        onChange={(e) => applyFilter({ kondisi: e.target.value })}
                                        className="mt-0.5 h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs sm:h-9 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                    >
                                        <option value="all">Semua Kondisi</option>
                                        {(options.kondisi ?? []).map((o) => (
                                            <option key={o.value} value={o.value}>{o.label}</option>
                                        ))}
                                    </select>
                                </div>
                            )}

                            <div className={activeTab === 'peminjaman' || activeTab === 'lokasi' ? 'sm:col-span-8' : 'sm:col-span-4'}>
                                <label htmlFor="srp-search" className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                    Cari Tiket / Barang / Nama
                                </label>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        applyFilter({ q: searchText });
                                    }}
                                    className="mt-0.5 flex gap-1.5"
                                >
                                    <input
                                        id="srp-search"
                                        type="search"
                                        value={searchText}
                                        onChange={(e) => setSearchText(e.target.value)}
                                        placeholder="Kode tiket, alat, lokasi..."
                                        className="h-8 flex-1 rounded-lg border border-slate-300 bg-slate-50 px-2.5 text-xs sm:h-9 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                    />
                                    <button
                                        type="submit"
                                        className="h-8 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 sm:h-9 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200"
                                    >
                                        Cari
                                    </button>
                                </form>
                            </div>
                        </div>
                    </section>

                    {/* Tabs */}
                    <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 dark:border-[#1F2937]">
                        <div className="flex flex-nowrap gap-1 overflow-x-auto">
                            {[
                                { id: 'laporan', label: `Tiket Kerusakan (${laporanRows.length})` },
                                { id: 'peminjaman', label: `Peminjaman & Kebutuhan (${peminjamanRows.length})` },
                                { id: 'inventaris', label: `Inventaris Aset (${inventarisRows.length})` },
                                { id: 'lokasi', label: `Lokasi & Ruangan (${lokasis.length})` },
                            ].map((tab) => (
                                <button
                                    key={tab.id}
                                    type="button"
                                    onClick={() => setActiveTab(tab.id)}
                                    className={`shrink-0 whitespace-nowrap rounded-t-lg px-3 py-2 text-xs font-semibold transition-colors ${
                                        activeTab === tab.id
                                            ? 'bg-[#0B1713] text-white dark:bg-emerald-500 dark:text-slate-950'
                                            : 'text-slate-600 hover:bg-slate-100 dark:text-gray-400 dark:hover:bg-gray-800'
                                    }`}
                                >
                                    {tab.label}
                                </button>
                            ))}
                        </div>

                        {canManage && (activeTab === 'inventaris' || activeTab === 'lokasi') && (
                            <div className="flex items-center gap-1.5 pb-1">
                                {activeTab === 'lokasi' && (
                                    <button
                                        type="button"
                                        onClick={() => openLokasiModal()}
                                        className="inline-flex h-8 items-center rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-200"
                                    >
                                        + Lokasi
                                    </button>
                                )}
                                {activeTab === 'inventaris' && (
                                    <button
                                        type="button"
                                        onClick={() => openInventarisModal()}
                                        className="inline-flex h-8 items-center rounded-lg bg-[#059669] px-3 text-xs font-semibold text-white hover:bg-[#047857]"
                                    >
                                        + Tambah Aset
                                    </button>
                                )}
                            </div>
                        )}
                    </div>

                    {/* Tab 1: Laporan Kerusakan */}
                    {activeTab === 'laporan' && (
                        <>
                            {laporanRows.length === 0 ? (
                                <div className="rounded-xl border border-dashed border-slate-300 bg-white px-4 py-10 text-center text-xs text-slate-500 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-400">
                                    Belum ada tiket laporan kerusakan pada semester aktif ini.
                                </div>
                            ) : (
                                <>
                                    {/* Mobile Cards */}
                                    <div className="space-y-2.5 md:hidden">
                                        {laporanRows.map((row) => (
                                            <article
                                                key={row.id}
                                                className="rounded-xl border border-slate-200 bg-white p-3 dark:border-[#1F2937] dark:bg-[#111827]"
                                            >
                                                <div className="flex flex-wrap items-center gap-1.5">
                                                    <span className="font-mono text-[11px] font-bold text-slate-700 dark:text-gray-200">
                                                        {row.kode_tiket}
                                                    </span>
                                                    <span className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold ${URGENSI_BADGE[row.urgensi] ?? URGENSI_BADGE.sedang}`}>
                                                        {row.urgensi_label}
                                                    </span>
                                                    <span className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold ${STATUS_LAPORAN_BADGE[row.status] ?? STATUS_LAPORAN_BADGE.dilaporkan}`}>
                                                        {row.status_label}
                                                    </span>
                                                </div>
                                                <h3 className="mt-1 text-sm font-bold text-slate-900 dark:text-white">{row.judul}</h3>
                                                <p className="mt-0.5 text-xs text-slate-600 dark:text-gray-300">{row.uraian}</p>
                                                <div className="mt-1.5 flex flex-wrap gap-x-3 gap-y-0.5 text-[11px] text-slate-500 dark:text-gray-400">
                                                    <span>{row.lokasi_nama}</span>
                                                    {row.inventaris_nama && <span>· {row.inventaris_nama}</span>}
                                                    <span>· {row.tanggal_lapor}</span>
                                                    <span>· {row.pelapor_nama}</span>
                                                </div>
                                                {(row.tindakan_perbaikan || row.catatan_penolakan) && (
                                                    <div className="mt-2 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-[11px] text-slate-700 dark:border-gray-800 dark:bg-[#0B0F17] dark:text-gray-300">
                                                        <strong>{row.status === 'ditolak' ? 'Ditolak: ' : 'Tindakan: '}</strong>
                                                        {row.tindakan_perbaikan || row.catatan_penolakan}
                                                    </div>
                                                )}
                                                {(canManage || row.can_cancel) && (
                                                    <div className="mt-2 flex flex-wrap gap-1.5">
                                                        {canManage && (
                                                            <button
                                                                type="button"
                                                                onClick={() => openHandleLaporan(row)}
                                                                className="inline-flex h-7 items-center rounded-lg border border-emerald-600 bg-emerald-50 px-2.5 text-[11px] font-semibold text-emerald-700 dark:border-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300"
                                                            >
                                                                Tindak Lanjuti
                                                            </button>
                                                        )}
                                                        {row.can_cancel && (
                                                            <button
                                                                type="button"
                                                                onClick={() => {
                                                                    if (window.confirm(`Hapus/batalkan tiket ${row.kode_tiket}?`)) {
                                                                        router.delete(appUrl(`/sarpras/laporan/${row.id}`), { preserveScroll: true });
                                                                    }
                                                                }}
                                                                className="inline-flex h-7 items-center rounded-lg border border-rose-200 px-2.5 text-[11px] font-semibold text-rose-700 dark:border-rose-900 dark:text-rose-300"
                                                            >
                                                                Batalkan
                                                            </button>
                                                        )}
                                                    </div>
                                                )}
                                            </article>
                                        ))}
                                    </div>

                                    {/* HD+ Table */}
                                    <div className="hidden overflow-hidden rounded-xl border border-slate-200 bg-white md:block dark:border-[#1F2937] dark:bg-[#111827]">
                                        <div className="overflow-x-auto">
                                            <table className="min-w-full divide-y divide-slate-200 text-xs dark:divide-gray-800">
                                                <thead className="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#0B0F17] dark:text-gray-400">
                                                    <tr>
                                                        <th className="px-3 py-2.5 text-left">Tiket &amp; Tgl</th>
                                                        <th className="px-3 py-2.5 text-left">Lokasi &amp; Aset</th>
                                                        <th className="px-3 py-2.5 text-left">Keluhan / Kerusakan</th>
                                                        <th className="px-3 py-2.5 text-left">Urgensi &amp; Status</th>
                                                        <th className="px-3 py-2.5 text-left">Tindakan Sarpras</th>
                                                        <th className="px-3 py-2.5 text-right">Aksi</th>
                                                    </tr>
                                                </thead>
                                                <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                                    {laporanRows.map((row) => (
                                                        <tr key={row.id} className="align-top hover:bg-slate-50/70 dark:hover:bg-[#0B0F17]/50">
                                                            <td className="px-3 py-2.5 whitespace-nowrap">
                                                                <div className="font-mono font-bold text-slate-800 dark:text-gray-200">{row.kode_tiket}</div>
                                                                <div className="text-[11px] text-slate-500 dark:text-gray-400">{row.tanggal_lapor}</div>
                                                                <div className="text-[11px] text-slate-500 dark:text-gray-400">Pelapor: {row.pelapor_nama}</div>
                                                            </td>
                                                            <td className="px-3 py-2.5">
                                                                <div className="font-semibold text-slate-900 dark:text-white">{row.lokasi_nama}</div>
                                                                {row.inventaris_nama ? (
                                                                    <div className="text-[11px] text-slate-600 dark:text-gray-300">
                                                                        {row.inventaris_nama} ({row.inventaris_kode})
                                                                    </div>
                                                                ) : (
                                                                    <div className="text-[11px] text-slate-400">Fasilitas Umum</div>
                                                                )}
                                                                <div className="text-[11px] text-slate-500 dark:text-gray-400">Unit terdampak: {row.jumlah_terdampak}</div>
                                                            </td>
                                                            <td className="max-w-xs px-3 py-2.5">
                                                                <div className="font-semibold text-slate-900 dark:text-white">{row.judul}</div>
                                                                <div className="mt-0.5 line-clamp-2 text-[11px] text-slate-600 dark:text-gray-300">{row.uraian}</div>
                                                            </td>
                                                            <td className="px-3 py-2.5 whitespace-nowrap">
                                                                <div className="flex flex-col items-start gap-1">
                                                                    <span className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold ${URGENSI_BADGE[row.urgensi] ?? URGENSI_BADGE.sedang}`}>
                                                                        {row.urgensi_label}
                                                                    </span>
                                                                    <span className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold ${STATUS_LAPORAN_BADGE[row.status] ?? STATUS_LAPORAN_BADGE.dilaporkan}`}>
                                                                        {row.status_label}
                                                                    </span>
                                                                </div>
                                                            </td>
                                                            <td className="max-w-xs px-3 py-2.5">
                                                                {row.tindakan_perbaikan || row.catatan_penolakan ? (
                                                                    <>
                                                                        <div className="text-[11px] text-slate-700 dark:text-gray-300">
                                                                            {row.tindakan_perbaikan || row.catatan_penolakan}
                                                                        </div>
                                                                        {row.petugas_nama && (
                                                                            <div className="mt-0.5 text-[10px] text-slate-500 dark:text-gray-400">
                                                                                {row.petugas_nama}{row.tanggal_selesai ? ` · ${row.tanggal_selesai}` : ''}
                                                                            </div>
                                                                        )}
                                                                    </>
                                                                ) : (
                                                                    <span className="text-[11px] text-slate-400">-</span>
                                                                )}
                                                            </td>
                                                            <td className="px-3 py-2.5 text-right whitespace-nowrap">
                                                                <div className="inline-flex items-center gap-2">
                                                                    {canManage && (
                                                                        <button
                                                                            type="button"
                                                                            onClick={() => openHandleLaporan(row)}
                                                                            className="text-[11px] font-semibold text-emerald-700 hover:underline dark:text-emerald-400"
                                                                        >
                                                                            Tindak Lanjuti
                                                                        </button>
                                                                    )}
                                                                    {row.can_cancel && (
                                                                        <button
                                                                            type="button"
                                                                            onClick={() => {
                                                                                if (window.confirm(`Hapus/batalkan tiket ${row.kode_tiket}?`)) {
                                                                                    router.delete(appUrl(`/sarpras/laporan/${row.id}`), { preserveScroll: true });
                                                                                }
                                                                            }}
                                                                            className="text-[11px] font-semibold text-rose-600 hover:underline dark:text-rose-400"
                                                                        >
                                                                            Batalkan
                                                                        </button>
                                                                    )}
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    ))}
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </>
                            )}
                        </>
                    )}

                    {/* Tab 2: Peminjaman & Kebutuhan */}
                    {activeTab === 'peminjaman' && (
                        <>
                            {peminjamanRows.length === 0 ? (
                                <div className="rounded-xl border border-dashed border-slate-300 bg-white px-4 py-10 text-center text-xs text-slate-500 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-400">
                                    Belum ada pengajuan peminjaman alat atau permintaan kebutuhan pada semester aktif.
                                </div>
                            ) : (
                                <>
                                    {/* Mobile Cards */}
                                    <div className="space-y-2.5 md:hidden">
                                        {peminjamanRows.map((row) => (
                                            <article
                                                key={row.id}
                                                className="rounded-xl border border-slate-200 bg-white p-3 dark:border-[#1F2937] dark:bg-[#111827]"
                                            >
                                                <div className="flex flex-wrap items-center gap-1.5">
                                                    <span className="font-mono text-[11px] font-bold text-slate-700 dark:text-gray-200">
                                                        {row.kode_peminjaman}
                                                    </span>
                                                    <span className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold ${STATUS_PEMINJAMAN_BADGE[row.status] ?? STATUS_PEMINJAMAN_BADGE.menunggu}`}>
                                                        {row.status_label}
                                                    </span>
                                                    {row.is_overdue && (
                                                        <span className="inline-flex rounded-full border border-rose-300 bg-rose-100 px-2 py-0.5 text-[10px] font-bold text-rose-800 dark:border-rose-800 dark:bg-rose-950/50 dark:text-rose-300">
                                                            Terlambat
                                                        </span>
                                                    )}
                                                </div>
                                                <h3 className="mt-1 text-sm font-bold text-slate-900 dark:text-white">
                                                    {row.nama_kebutuhan} <span className="font-mono text-xs text-emerald-700 dark:text-emerald-400">({row.jumlah}x)</span>
                                                </h3>
                                                <p className="mt-0.5 text-xs text-slate-600 dark:text-gray-300">{row.keperluan}</p>
                                                <div className="mt-1.5 flex flex-wrap gap-x-3 gap-y-0.5 text-[11px] text-slate-500 dark:text-gray-400">
                                                    <span>{row.pemohon_nama}</span>
                                                    <span>· Pakai: {row.tanggal_pakai}</span>
                                                    {row.tanggal_kembali_rencana && <span>· Kembali: {row.tanggal_kembali_rencana}</span>}
                                                </div>
                                                {row.catatan_petugas && (
                                                    <div className="mt-2 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-[11px] text-slate-700 dark:border-gray-800 dark:bg-[#0B0F17] dark:text-gray-300">
                                                        <strong>Sarpras: </strong>{row.catatan_petugas}
                                                    </div>
                                                )}
                                                {(canManage || row.can_cancel) && (
                                                    <div className="mt-2 flex flex-wrap gap-1.5">
                                                        {canManage && (
                                                            <button
                                                                type="button"
                                                                onClick={() => openHandlePeminjaman(row)}
                                                                className="inline-flex h-7 items-center rounded-lg border border-sky-600 bg-sky-50 px-2.5 text-[11px] font-semibold text-sky-700 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300"
                                                            >
                                                                Verifikasi / Status
                                                            </button>
                                                        )}
                                                        {row.can_cancel && (
                                                            <button
                                                                type="button"
                                                                onClick={() => {
                                                                    if (window.confirm(`Batalkan pengajuan ${row.kode_peminjaman}?`)) {
                                                                        router.delete(appUrl(`/sarpras/peminjaman/${row.id}`), { preserveScroll: true });
                                                                    }
                                                                }}
                                                                className="inline-flex h-7 items-center rounded-lg border border-rose-200 px-2.5 text-[11px] font-semibold text-rose-700 dark:border-rose-900 dark:text-rose-300"
                                                            >
                                                                Batalkan
                                                            </button>
                                                        )}
                                                    </div>
                                                )}
                                            </article>
                                        ))}
                                    </div>

                                    {/* HD+ Table */}
                                    <div className="hidden overflow-hidden rounded-xl border border-slate-200 bg-white md:block dark:border-[#1F2937] dark:bg-[#111827]">
                                        <div className="overflow-x-auto">
                                            <table className="min-w-full divide-y divide-slate-200 text-xs dark:divide-gray-800">
                                                <thead className="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#0B0F17] dark:text-gray-400">
                                                    <tr>
                                                        <th className="px-3 py-2.5 text-left">Kode &amp; Jenis</th>
                                                        <th className="px-3 py-2.5 text-left">Alat / Kebutuhan</th>
                                                        <th className="px-3 py-2.5 text-left">Pemohon &amp; Lokasi</th>
                                                        <th className="px-3 py-2.5 text-left">Jadwal Pakai</th>
                                                        <th className="px-3 py-2.5 text-left">Status</th>
                                                        <th className="px-3 py-2.5 text-right">Aksi</th>
                                                    </tr>
                                                </thead>
                                                <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                                    {peminjamanRows.map((row) => (
                                                        <tr key={row.id} className="align-top hover:bg-slate-50/70 dark:hover:bg-[#0B0F17]/50">
                                                            <td className="px-3 py-2.5 whitespace-nowrap">
                                                                <div className="font-mono font-bold text-slate-800 dark:text-gray-200">{row.kode_peminjaman}</div>
                                                                <div className="text-[11px] text-slate-500 dark:text-gray-400">{row.jenis_label}</div>
                                                            </td>
                                                            <td className="max-w-xs px-3 py-2.5">
                                                                <div className="font-semibold text-slate-900 dark:text-white">
                                                                    {row.nama_kebutuhan} <span className="font-mono text-emerald-700 dark:text-emerald-400">({row.jumlah}x)</span>
                                                                </div>
                                                                <div className="mt-0.5 text-[11px] text-slate-600 dark:text-gray-300">{row.keperluan}</div>
                                                                {row.catatan_petugas && (
                                                                    <div className="mt-0.5 text-[10px] text-slate-500 dark:text-gray-400">
                                                                        Catatan: {row.catatan_petugas}
                                                                    </div>
                                                                )}
                                                            </td>
                                                            <td className="px-3 py-2.5">
                                                                <div className="font-semibold text-slate-800 dark:text-gray-200">{row.pemohon_nama}</div>
                                                                <div className="text-[11px] text-slate-500 dark:text-gray-400">{row.lokasi_nama}</div>
                                                            </td>
                                                            <td className="px-3 py-2.5 whitespace-nowrap font-mono text-[11px] text-slate-700 dark:text-gray-300">
                                                                <div>Pakai: {row.tanggal_pakai}</div>
                                                                {row.tanggal_kembali_rencana && <div>Est: {row.tanggal_kembali_rencana}</div>}
                                                                {row.tanggal_kembali_aktual && (
                                                                    <div className="text-emerald-700 dark:text-emerald-400">Kembali: {row.tanggal_kembali_aktual}</div>
                                                                )}
                                                            </td>
                                                            <td className="px-3 py-2.5 whitespace-nowrap">
                                                                <div className="flex flex-col items-start gap-1">
                                                                    <span className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold ${STATUS_PEMINJAMAN_BADGE[row.status] ?? STATUS_PEMINJAMAN_BADGE.menunggu}`}>
                                                                        {row.status_label}
                                                                    </span>
                                                                    {row.is_overdue && (
                                                                        <span className="inline-flex rounded-full border border-rose-300 bg-rose-100 px-2 py-0.5 text-[10px] font-bold text-rose-800 dark:border-rose-800 dark:bg-rose-950/50 dark:text-rose-300">
                                                                            Terlambat
                                                                        </span>
                                                                    )}
                                                                </div>
                                                            </td>
                                                            <td className="px-3 py-2.5 text-right whitespace-nowrap">
                                                                <div className="inline-flex items-center gap-2">
                                                                    {canManage && (
                                                                        <button
                                                                            type="button"
                                                                            onClick={() => openHandlePeminjaman(row)}
                                                                            className="text-[11px] font-semibold text-sky-700 hover:underline dark:text-sky-400"
                                                                        >
                                                                            Verifikasi / Status
                                                                        </button>
                                                                    )}
                                                                    {row.can_cancel && (
                                                                        <button
                                                                            type="button"
                                                                            onClick={() => {
                                                                                if (window.confirm(`Batalkan pengajuan ${row.kode_peminjaman}?`)) {
                                                                                    router.delete(appUrl(`/sarpras/peminjaman/${row.id}`), { preserveScroll: true });
                                                                                }
                                                                            }}
                                                                            className="text-[11px] font-semibold text-rose-600 hover:underline dark:text-rose-400"
                                                                        >
                                                                            Batalkan
                                                                        </button>
                                                                    )}
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    ))}
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </>
                            )}
                        </>
                    )}

                    {/* Tab 3: Inventaris Aset */}
                    {activeTab === 'inventaris' && (
                        <>
                            {inventarisRows.length === 0 ? (
                                <div className="rounded-xl border border-dashed border-slate-300 bg-white px-4 py-10 text-center text-xs text-slate-500 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-400">
                                    Belum ada data aset inventaris pada filter terpilih.
                                </div>
                            ) : (
                                <>
                                    {/* Mobile Cards */}
                                    <div className="space-y-2 md:hidden">
                                        {inventarisRows.map((item) => (
                                            <article
                                                key={item.id}
                                                className="rounded-xl border border-slate-200 bg-white p-3 dark:border-[#1F2937] dark:bg-[#111827]"
                                            >
                                                <div className="flex items-start justify-between gap-2">
                                                    <div>
                                                        <div className="font-mono text-[10px] font-bold text-slate-500 dark:text-gray-400">{item.kode_inventaris}</div>
                                                        <h3 className="text-sm font-bold text-slate-900 dark:text-white">{item.nama_barang}</h3>
                                                        <p className="text-[11px] text-slate-500 dark:text-gray-400">
                                                            {item.lokasi_nama} · {item.jumlah} {item.satuan}
                                                        </p>
                                                    </div>
                                                    <span className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold ${KONDISI_BADGE[item.kondisi] ?? KONDISI_BADGE.baik}`}>
                                                        {item.kondisi_label}
                                                    </span>
                                                </div>
                                                <div className="mt-2 flex flex-wrap gap-2">
                                                    {canReport && (
                                                        <button
                                                            type="button"
                                                            onClick={() => openCreateLaporan(String(item.lokasi_id), String(item.id))}
                                                            className="text-[11px] font-semibold text-amber-700 dark:text-amber-400"
                                                        >
                                                            Laporkan Rusak
                                                        </button>
                                                    )}
                                                    {canManage && (
                                                        <>
                                                            <button
                                                                type="button"
                                                                onClick={() => openInventarisModal(item)}
                                                                className="text-[11px] font-semibold text-sky-700 dark:text-sky-400"
                                                            >
                                                                Edit
                                                            </button>
                                                            <button
                                                                type="button"
                                                                onClick={() => {
                                                                    if (window.confirm(`Hapus aset ${item.nama_barang}?`)) {
                                                                        router.delete(appUrl(`/sarpras/inventaris/${item.id}`), { preserveScroll: true });
                                                                    }
                                                                }}
                                                                className="text-[11px] font-semibold text-rose-600 dark:text-rose-400"
                                                            >
                                                                Hapus
                                                            </button>
                                                        </>
                                                    )}
                                                </div>
                                            </article>
                                        ))}
                                    </div>

                                    {/* HD+ Table */}
                                    <div className="hidden overflow-hidden rounded-xl border border-slate-200 bg-white md:block dark:border-[#1F2937] dark:bg-[#111827]">
                                        <div className="overflow-x-auto">
                                            <table className="min-w-full divide-y divide-slate-200 text-xs dark:divide-gray-800">
                                                <thead className="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#0B0F17] dark:text-gray-400">
                                                    <tr>
                                                        <th className="px-3 py-2.5 text-left">Kode &amp; Barang</th>
                                                        <th className="px-3 py-2.5 text-left">Lokasi</th>
                                                        <th className="px-3 py-2.5 text-right">Jumlah</th>
                                                        <th className="px-3 py-2.5 text-left">Kondisi</th>
                                                        <th className="px-3 py-2.5 text-right">Aksi</th>
                                                    </tr>
                                                </thead>
                                                <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                                    {inventarisRows.map((item) => (
                                                        <tr key={item.id} className="hover:bg-slate-50/70 dark:hover:bg-[#0B0F17]/50">
                                                            <td className="px-3 py-2.5">
                                                                <div className="font-semibold text-slate-900 dark:text-white">{item.nama_barang}</div>
                                                                <div className="font-mono text-[10px] text-slate-500 dark:text-gray-400">
                                                                    {item.kode_inventaris} · {item.kategori_barang_label}
                                                                </div>
                                                            </td>
                                                            <td className="px-3 py-2.5 text-slate-700 dark:text-gray-300">{item.lokasi_nama}</td>
                                                            <td className="px-3 py-2.5 text-right font-mono font-semibold text-slate-800 dark:text-gray-200">
                                                                {item.jumlah} {item.satuan}
                                                            </td>
                                                            <td className="px-3 py-2.5">
                                                                <span className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold ${KONDISI_BADGE[item.kondisi] ?? KONDISI_BADGE.baik}`}>
                                                                    {item.kondisi_label}
                                                                </span>
                                                            </td>
                                                            <td className="px-3 py-2.5 text-right whitespace-nowrap">
                                                                <div className="inline-flex items-center gap-2">
                                                                    {canReport && (
                                                                        <button
                                                                            type="button"
                                                                            onClick={() => openCreateLaporan(String(item.lokasi_id), String(item.id))}
                                                                            className="text-[11px] font-semibold text-amber-700 hover:underline dark:text-amber-400"
                                                                        >
                                                                            Laporkan Rusak
                                                                        </button>
                                                                    )}
                                                                    {canManage && (
                                                                        <>
                                                                            <button
                                                                                type="button"
                                                                                onClick={() => openInventarisModal(item)}
                                                                                className="text-[11px] font-semibold text-sky-700 hover:underline dark:text-sky-400"
                                                                            >
                                                                                Edit
                                                                            </button>
                                                                            <button
                                                                                type="button"
                                                                                onClick={() => {
                                                                                    if (window.confirm(`Hapus aset ${item.nama_barang}?`)) {
                                                                                        router.delete(appUrl(`/sarpras/inventaris/${item.id}`), { preserveScroll: true });
                                                                                    }
                                                                                }}
                                                                                className="text-[11px] font-semibold text-rose-600 hover:underline dark:text-rose-400"
                                                                            >
                                                                                Hapus
                                                                            </button>
                                                                        </>
                                                                    )}
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    ))}
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </>
                            )}
                        </>
                    )}

                    {/* Tab 4: Lokasi & Ruangan */}
                    {activeTab === 'lokasi' && (
                        <>
                            {lokasis.length === 0 ? (
                                <div className="rounded-xl border border-dashed border-slate-300 bg-white px-4 py-10 text-center text-xs text-slate-500 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-400">
                                    Belum ada lokasi atau ruangan terdaftar.
                                </div>
                            ) : (
                                <>
                                    {/* Mobile Cards */}
                                    <div className="space-y-2 md:hidden">
                                        {lokasis.map((loc) => (
                                            <article
                                                key={loc.id}
                                                className="flex items-center justify-between rounded-xl border border-slate-200 bg-white p-3 dark:border-[#1F2937] dark:bg-[#111827]"
                                            >
                                                <div className="min-w-0">
                                                    <div className="flex items-center gap-1.5">
                                                        <span className="font-mono text-[10px] font-bold text-emerald-700 dark:text-emerald-400">{loc.kode}</span>
                                                        <span className="truncate text-xs font-bold text-slate-900 dark:text-white">{loc.nama}</span>
                                                    </div>
                                                    <div className="text-[11px] text-slate-500 dark:text-gray-400">
                                                        {loc.kategori_label} · {loc.inventaris_count} item aset
                                                        {loc.penanggung_jawab_nama ? ` · PJ: ${loc.penanggung_jawab_nama}` : ''}
                                                    </div>
                                                </div>
                                                {canManage && (
                                                    <button
                                                        type="button"
                                                        onClick={() => openLokasiModal(loc)}
                                                        className="ml-2 shrink-0 text-xs font-semibold text-sky-700 dark:text-sky-400"
                                                    >
                                                        Ubah
                                                    </button>
                                                )}
                                            </article>
                                        ))}
                                    </div>

                                    {/* HD+ Table */}
                                    <div className="hidden overflow-hidden rounded-xl border border-slate-200 bg-white md:block dark:border-[#1F2937] dark:bg-[#111827]">
                                        <div className="overflow-x-auto">
                                            <table className="min-w-full divide-y divide-slate-200 text-xs dark:divide-gray-800">
                                                <thead className="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#0B0F17] dark:text-gray-400">
                                                    <tr>
                                                        <th className="px-3 py-2.5 text-left">Kode</th>
                                                        <th className="px-3 py-2.5 text-left">Nama Lokasi / Ruangan</th>
                                                        <th className="px-3 py-2.5 text-left">Kategori</th>
                                                        <th className="px-3 py-2.5 text-left">Penanggung Jawab</th>
                                                        <th className="px-3 py-2.5 text-right">Item Aset</th>
                                                        <th className="px-3 py-2.5 text-right">Aksi</th>
                                                    </tr>
                                                </thead>
                                                <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                                    {lokasis.map((loc) => (
                                                        <tr key={loc.id} className="hover:bg-slate-50/70 dark:hover:bg-[#0B0F17]/50">
                                                            <td className="px-3 py-2.5 font-mono font-bold text-emerald-700 dark:text-emerald-400 whitespace-nowrap">
                                                                {loc.kode}
                                                            </td>
                                                            <td className="px-3 py-2.5">
                                                                <div className="font-semibold text-slate-900 dark:text-white">{loc.nama}</div>
                                                                {loc.keterangan && (
                                                                    <div className="text-[11px] text-slate-500 dark:text-gray-400">{loc.keterangan}</div>
                                                                )}
                                                            </td>
                                                            <td className="px-3 py-2.5 text-slate-700 dark:text-gray-300 whitespace-nowrap">
                                                                {loc.kategori_label}
                                                            </td>
                                                            <td className="px-3 py-2.5 text-slate-700 dark:text-gray-300">
                                                                {loc.penanggung_jawab_nama || <span className="text-slate-400">-</span>}
                                                            </td>
                                                            <td className="px-3 py-2.5 text-right font-mono font-semibold text-slate-800 dark:text-gray-200 whitespace-nowrap">
                                                                {loc.inventaris_count}
                                                            </td>
                                                            <td className="px-3 py-2.5 text-right whitespace-nowrap">
                                                                <div className="inline-flex items-center gap-2">
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => {
                                                                            setActiveTab('inventaris');
                                                                            applyFilter({ lokasi_id: String(loc.id) });
                                                                        }}
                                                                        className="text-[11px] font-semibold text-emerald-700 hover:underline dark:text-emerald-400"
                                                                    >
                                                                        Lihat Aset
                                                                    </button>
                                                                    {canManage && (
                                                                        <button
                                                                            type="button"
                                                                            onClick={() => openLokasiModal(loc)}
                                                                            className="text-[11px] font-semibold text-sky-700 hover:underline dark:text-sky-400"
                                                                        >
                                                                            Ubah
                                                                        </button>
                                                                    )}
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    ))}
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </>
                            )}
                        </>
                    )}
                </div>
            </ZenithShell>

            {/* Modal 1: Laporkan Kerusakan */}
            <ModalDialog
                open={showLaporanModal}
                onClose={() => setShowLaporanModal(false)}
                titleId="srp-laporan-modal-title"
                title="Laporkan Kerusakan Fasilitas"
                subtitle="Tiket akan diteruskan ke Tim / Koordinator Sarpras pada semester aktif."
            >
                <form onSubmit={submitLaporan} className="space-y-3">
                    <div>
                        <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Lokasi / Ruangan</label>
                        <SearchableSelect
                            value={laporanForm.data.lokasi_id}
                            options={activeLokasis.map((l) => ({ value: String(l.id), label: l.nama, sublabel: `${l.kode} · ${l.kategori_label}` }))}
                            placeholder="Cari ruangan / area..."
                            onChange={(val) => laporanForm.setData((prev) => ({ ...prev, lokasi_id: val, inventaris_id: '' }))}
                        />
                        {laporanForm.errors.lokasi_id && <p className="mt-1 text-[11px] text-rose-600">{laporanForm.errors.lokasi_id}</p>}
                    </div>

                    <div>
                        <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Barang / Aset Terkait <span className="text-slate-400">(Opsional)</span>
                        </label>
                        <SearchableSelect
                            value={laporanForm.data.inventaris_id}
                            options={[
                                { value: '', label: '-- Umum / Bukan Aset Spesifik --' },
                                ...filteredInventarisForLaporan.map((i) => ({
                                    value: String(i.id),
                                    label: i.nama_barang,
                                    sublabel: `${i.kode_inventaris} · ${i.kondisi_label}`,
                                })),
                            ]}
                            placeholder="Pilih barang jika ada di daftar..."
                            onChange={(val) => laporanForm.setData('inventaris_id', val)}
                        />
                        {laporanForm.errors.inventaris_id && <p className="mt-1 text-[11px] text-rose-600">{laporanForm.errors.inventaris_id}</p>}
                    </div>

                    <div className="grid grid-cols-2 gap-2.5">
                        <div>
                            <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Urgensi</label>
                            <select
                                value={laporanForm.data.urgensi}
                                onChange={(e) => laporanForm.setData('urgensi', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            >
                                {(options.urgensi ?? []).map((u) => (
                                    <option key={u.value} value={u.value}>{u.label}</option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Jumlah Unit Rusak</label>
                            <input
                                type="number"
                                min={1}
                                value={laporanForm.data.jumlah_terdampak}
                                onChange={(e) => laporanForm.setData('jumlah_terdampak', Number(e.target.value) || 1)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                        </div>
                    </div>

                    <div>
                        <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Judul Masalah</label>
                        <input
                            type="text"
                            required
                            placeholder="Contoh: Lampu kelas padam / Keran wudhu bocor"
                            value={laporanForm.data.judul}
                            onChange={(e) => laporanForm.setData('judul', e.target.value)}
                            className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        />
                        {laporanForm.errors.judul && <p className="mt-1 text-[11px] text-rose-600">{laporanForm.errors.judul}</p>}
                    </div>

                    <div>
                        <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Detail / Uraian Kerusakan</label>
                        <textarea
                            rows={3}
                            required
                            placeholder="Jelaskan kondisi kerusakan secara ringkas & jelas..."
                            value={laporanForm.data.uraian}
                            onChange={(e) => laporanForm.setData('uraian', e.target.value)}
                            className="mt-1 w-full rounded-lg border border-slate-300 bg-white p-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        />
                        {laporanForm.errors.uraian && <p className="mt-1 text-[11px] text-rose-600">{laporanForm.errors.uraian}</p>}
                    </div>

                    {laporanForm.data.inventaris_id && (
                        <label className="flex items-center gap-2 text-xs text-slate-700 dark:text-gray-300">
                            <input
                                type="checkbox"
                                checked={laporanForm.data.tandai_aset_rusak}
                                onChange={(e) => laporanForm.setData('tandai_aset_rusak', e.target.checked)}
                            />
                            Otomatis tandai kondisi barang tersebut sebagai rusak
                        </label>
                    )}

                    <div className="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            onClick={() => setShowLaporanModal(false)}
                            className="h-9 rounded-lg border border-slate-300 px-3 text-xs font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={laporanForm.processing}
                            className="h-9 rounded-lg bg-[#0B1713] px-4 text-xs font-semibold text-white hover:bg-[#162C24] disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950"
                        >
                            {laporanForm.processing ? 'Mengirim...' : 'Kirim Laporan'}
                        </button>
                    </div>
                </form>
            </ModalDialog>

            {/* Modal 2: Tindak Lanjut Laporan */}
            <ModalDialog
                open={Boolean(handlingLaporan)}
                onClose={() => setHandlingLaporan(null)}
                titleId="srp-handle-laporan-title"
                title={`Tindak Lanjut ${handlingLaporan?.kode_tiket ?? ''}`}
                subtitle={handlingLaporan?.judul}
            >
                <form onSubmit={submitHandleLaporan} className="space-y-3">
                    <div>
                        <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Status Penanganan</label>
                        <select
                            value={handleLaporanForm.data.status}
                            onChange={(e) => handleLaporanForm.setData('status', e.target.value)}
                            className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        >
                            {(options.statusLaporan ?? []).map((s) => (
                                <option key={s.value} value={s.value}>{s.label}</option>
                            ))}
                        </select>
                    </div>

                    {handleLaporanForm.data.status === 'ditolak' ? (
                        <div>
                            <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Alasan Penolakan</label>
                            <textarea
                                rows={3}
                                required
                                value={handleLaporanForm.data.catatan_penolakan}
                                onChange={(e) => handleLaporanForm.setData('catatan_penolakan', e.target.value)}
                                className="mt-1 w-full rounded-lg border border-slate-300 bg-white p-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                            {handleLaporanForm.errors.catatan_penolakan && (
                                <p className="mt-1 text-[11px] text-rose-600">{handleLaporanForm.errors.catatan_penolakan}</p>
                            )}
                        </div>
                    ) : (
                        <>
                            <div>
                                <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Catatan / Tindakan Perbaikan</label>
                                <textarea
                                    rows={3}
                                    placeholder="Contoh: Diganti ballast & lampu LED baru"
                                    value={handleLaporanForm.data.tindakan_perbaikan}
                                    onChange={(e) => handleLaporanForm.setData('tindakan_perbaikan', e.target.value)}
                                    className="mt-1 w-full rounded-lg border border-slate-300 bg-white p-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                />
                            </div>
                            {handleLaporanForm.data.status === 'selesai' && (
                                <>
                                    <div>
                                        <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Tanggal Selesai</label>
                                        <input
                                            type="date"
                                            value={handleLaporanForm.data.tanggal_selesai}
                                            onChange={(e) => handleLaporanForm.setData('tanggal_selesai', e.target.value)}
                                            className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                        />
                                    </div>
                                    {handlingLaporan?.inventaris_id && (
                                        <label className="flex items-center gap-2 text-xs text-slate-700 dark:text-gray-300">
                                            <input
                                                type="checkbox"
                                                checked={handleLaporanForm.data.pulihkan_kondisi_aset}
                                                onChange={(e) => handleLaporanForm.setData('pulihkan_kondisi_aset', e.target.checked)}
                                            />
                                            Pulihkan status kondisi aset terkait ke &ldquo;Baik&rdquo;
                                        </label>
                                    )}
                                </>
                            )}
                        </>
                    )}

                    <div className="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            onClick={() => setHandlingLaporan(null)}
                            className="h-9 rounded-lg border border-slate-300 px-3 text-xs font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={handleLaporanForm.processing}
                            className="h-9 rounded-lg bg-[#059669] px-4 text-xs font-semibold text-white hover:bg-[#047857] disabled:opacity-60"
                        >
                            {handleLaporanForm.processing ? 'Menyimpan...' : 'Simpan Status'}
                        </button>
                    </div>
                </form>
            </ModalDialog>

            {/* Modal 3: Pengajuan Peminjaman / Kebutuhan */}
            <ModalDialog
                open={showPeminjamanModal}
                onClose={() => setShowPeminjamanModal(false)}
                titleId="srp-peminjaman-modal-title"
                title="Ajukan Peminjaman Alat / Kebutuhan"
                subtitle="Pengajuan akan diverifikasi oleh Divisi / Koordinator Sarpras."
            >
                <form onSubmit={submitPeminjaman} className="space-y-3">
                    <div>
                        <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Jenis Pengajuan</label>
                        <select
                            value={peminjamanForm.data.jenis}
                            onChange={(e) => peminjamanForm.setData('jenis', e.target.value)}
                            className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        >
                            {(options.jenisPeminjaman ?? []).map((j) => (
                                <option key={j.value} value={j.value}>{j.label}</option>
                            ))}
                        </select>
                    </div>

                    <div>
                        <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Pilih Aset dari Inventaris <span className="text-slate-400">(Opsional)</span>
                        </label>
                        <SearchableSelect
                            value={peminjamanForm.data.inventaris_id}
                            options={[
                                { value: '', label: '-- Input Manual / Barang Tidak Terdaftar --' },
                                ...filteredInventarisForPeminjaman.map((i) => ({
                                    value: String(i.id),
                                    label: i.nama_barang,
                                    sublabel: `${i.lokasi_nama} · ${i.jumlah} ${i.satuan}`,
                                })),
                            ]}
                            placeholder="Cari alat / aset..."
                            onChange={(val) => {
                                const selected = inventarisOptions.find((i) => String(i.id) === String(val));
                                peminjamanForm.setData((prev) => ({
                                    ...prev,
                                    inventaris_id: val,
                                    lokasi_id: selected ? String(selected.lokasi_id) : prev.lokasi_id,
                                    nama_kebutuhan: selected ? selected.nama_barang : prev.nama_kebutuhan,
                                }));
                            }}
                        />
                    </div>

                    <div className="grid grid-cols-3 gap-2">
                        <div className="col-span-2">
                            <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Nama Alat / Kebutuhan</label>
                            <input
                                type="text"
                                required
                                placeholder="Contoh: Proyektor / Spidol Whiteboard"
                                value={peminjamanForm.data.nama_kebutuhan}
                                onChange={(e) => peminjamanForm.setData('nama_kebutuhan', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                            {peminjamanForm.errors.nama_kebutuhan && <p className="mt-1 text-[11px] text-rose-600">{peminjamanForm.errors.nama_kebutuhan}</p>}
                        </div>
                        <div>
                            <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Jumlah</label>
                            <input
                                type="number"
                                min={1}
                                required
                                value={peminjamanForm.data.jumlah}
                                onChange={(e) => peminjamanForm.setData('jumlah', Number(e.target.value) || 1)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                        </div>
                    </div>

                    <div className="grid grid-cols-2 gap-2.5">
                        <div>
                            <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Tanggal Pakai</label>
                            <input
                                type="date"
                                required
                                value={peminjamanForm.data.tanggal_pakai}
                                onChange={(e) => peminjamanForm.setData('tanggal_pakai', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                        </div>
                        {peminjamanForm.data.jenis === 'peminjaman_aset' && (
                            <div>
                                <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Est. Tanggal Kembali</label>
                                <input
                                    type="date"
                                    required
                                    value={peminjamanForm.data.tanggal_kembali_rencana}
                                    onChange={(e) => peminjamanForm.setData('tanggal_kembali_rencana', e.target.value)}
                                    className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                />
                                {peminjamanForm.errors.tanggal_kembali_rencana && (
                                    <p className="mt-1 text-[11px] text-rose-600">{peminjamanForm.errors.tanggal_kembali_rencana}</p>
                                )}
                            </div>
                        )}
                    </div>

                    <div>
                        <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Keperluan Kegiatan</label>
                        <input
                            type="text"
                            required
                            placeholder="Contoh: Kajian rutin malam Jumat / Ujian Lisan Kelas 8A"
                            value={peminjamanForm.data.keperluan}
                            onChange={(e) => peminjamanForm.setData('keperluan', e.target.value)}
                            className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        />
                    </div>

                    <div className="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            onClick={() => setShowPeminjamanModal(false)}
                            className="h-9 rounded-lg border border-slate-300 px-3 text-xs font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={peminjamanForm.processing}
                            className="h-9 rounded-lg bg-[#059669] px-4 text-xs font-semibold text-white hover:bg-[#047857] disabled:opacity-60"
                        >
                            {peminjamanForm.processing ? 'Mengirim...' : 'Kirim Pengajuan'}
                        </button>
                    </div>
                </form>
            </ModalDialog>

            {/* Modal 4: Verifikasi / Status Peminjaman */}
            <ModalDialog
                open={Boolean(handlingPeminjaman)}
                onClose={() => setHandlingPeminjaman(null)}
                titleId="srp-handle-peminjaman-title"
                title={`Status ${handlingPeminjaman?.kode_peminjaman ?? ''}`}
                subtitle={`${handlingPeminjaman?.nama_kebutuhan ?? ''} · Pemohon: ${handlingPeminjaman?.pemohon_nama ?? ''}`}
            >
                <form onSubmit={submitHandlePeminjaman} className="space-y-3">
                    <div>
                        <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Status Peminjaman</label>
                        <select
                            value={handlePeminjamanForm.data.status}
                            onChange={(e) => handlePeminjamanForm.setData('status', e.target.value)}
                            className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        >
                            {(options.statusPeminjaman ?? []).map((s) => (
                                <option key={s.value} value={s.value}>{s.label}</option>
                            ))}
                        </select>
                    </div>

                    {handlePeminjamanForm.data.status === 'dikembalikan' && (
                        <div>
                            <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Tanggal Pengembalian Aktual</label>
                            <input
                                type="date"
                                value={handlePeminjamanForm.data.tanggal_kembali_aktual}
                                onChange={(e) => handlePeminjamanForm.setData('tanggal_kembali_aktual', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                        </div>
                    )}

                    <div>
                        <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Catatan Petugas {handlePeminjamanForm.data.status === 'ditolak' ? '(Wajib saat menolak)' : ''}
                        </label>
                        <textarea
                            rows={3}
                            required={handlePeminjamanForm.data.status === 'ditolak'}
                            value={handlePeminjamanForm.data.catatan_petugas}
                            onChange={(e) => handlePeminjamanForm.setData('catatan_petugas', e.target.value)}
                            className="mt-1 w-full rounded-lg border border-slate-300 bg-white p-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        />
                        {handlePeminjamanForm.errors.catatan_petugas && (
                            <p className="mt-1 text-[11px] text-rose-600">{handlePeminjamanForm.errors.catatan_petugas}</p>
                        )}
                    </div>

                    <div className="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            onClick={() => setHandlingPeminjaman(null)}
                            className="h-9 rounded-lg border border-slate-300 px-3 text-xs font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={handlePeminjamanForm.processing}
                            className="h-9 rounded-lg bg-[#059669] px-4 text-xs font-semibold text-white hover:bg-[#047857] disabled:opacity-60"
                        >
                            {handlePeminjamanForm.processing ? 'Menyimpan...' : 'Simpan'}
                        </button>
                    </div>
                </form>
            </ModalDialog>

            {/* Modal 5: Master Lokasi */}
            <ModalDialog
                open={showLokasiModal}
                onClose={() => setShowLokasiModal(false)}
                titleId="srp-lokasi-modal-title"
                title={editingLokasi ? `Edit Lokasi ${editingLokasi.kode}` : 'Tambah Lokasi / Ruangan'}
            >
                <form onSubmit={submitLokasi} className="space-y-3">
                    <div className="grid grid-cols-3 gap-2">
                        <div>
                            <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Kode</label>
                            <input
                                type="text"
                                required
                                placeholder="KLS-7A"
                                value={lokasiForm.data.kode}
                                onChange={(e) => lokasiForm.setData('kode', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs uppercase dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                            {lokasiForm.errors.kode && <p className="mt-1 text-[11px] text-rose-600">{lokasiForm.errors.kode}</p>}
                        </div>
                        <div className="col-span-2">
                            <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Nama Lokasi / Ruangan</label>
                            <input
                                type="text"
                                required
                                value={lokasiForm.data.nama}
                                onChange={(e) => lokasiForm.setData('nama', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                        </div>
                    </div>

                    <div className="grid grid-cols-2 gap-2.5">
                        <div>
                            <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Kategori</label>
                            <select
                                value={lokasiForm.data.kategori}
                                onChange={(e) => lokasiForm.setData('kategori', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            >
                                {(options.kategoriLokasi ?? []).map((k) => (
                                    <option key={k.value} value={k.value}>{k.label}</option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Tautkan Kelas (Opsional)</label>
                            <select
                                value={lokasiForm.data.kelas_id}
                                onChange={(e) => lokasiForm.setData('kelas_id', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            >
                                <option value="">-- Tidak terkait kelas --</option>
                                {kelasOptions.map((k) => (
                                    <option key={k.id} value={String(k.id)}>{k.nama_kelas}</option>
                                ))}
                            </select>
                        </div>
                    </div>

                    <div>
                        <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Penanggung Jawab Ruangan (Opsional)</label>
                        <SearchableSelect
                            value={lokasiForm.data.penanggung_jawab_id}
                            options={[
                                { value: '', label: '-- Belum ditentukan --' },
                                ...staffOptions.map((u) => ({ value: String(u.id), label: u.nama_lengkap })),
                            ]}
                            placeholder="Pilih ustadz / musyrif PJ..."
                            onChange={(val) => lokasiForm.setData('penanggung_jawab_id', val)}
                        />
                    </div>

                    <div className="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            onClick={() => setShowLokasiModal(false)}
                            className="h-9 rounded-lg border border-slate-300 px-3 text-xs font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={lokasiForm.processing}
                            className="h-9 rounded-lg bg-[#059669] px-4 text-xs font-semibold text-white hover:bg-[#047857]"
                        >
                            {lokasiForm.processing ? 'Menyimpan...' : 'Simpan Lokasi'}
                        </button>
                    </div>
                </form>
            </ModalDialog>

            {/* Modal 6: Master Inventaris */}
            <ModalDialog
                open={showInventarisModal}
                onClose={() => setShowInventarisModal(false)}
                titleId="srp-inv-modal-title"
                title={editingInventaris ? `Edit Aset ${editingInventaris.kode_inventaris}` : 'Tambah Aset Inventaris'}
            >
                <form onSubmit={submitInventaris} className="space-y-3">
                    <div>
                        <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Lokasi Penempatan</label>
                        <SearchableSelect
                            value={inventarisForm.data.lokasi_id}
                            options={activeLokasis.map((l) => ({ value: String(l.id), label: l.nama, sublabel: l.kode }))}
                            placeholder="Pilih lokasi..."
                            onChange={(val) => inventarisForm.setData('lokasi_id', val)}
                        />
                    </div>

                    <div className="grid grid-cols-3 gap-2">
                        <div>
                            <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Kode (Opsional)</label>
                            <input
                                type="text"
                                placeholder="Otomatis"
                                value={inventarisForm.data.kode_inventaris}
                                onChange={(e) => inventarisForm.setData('kode_inventaris', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs uppercase dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                        </div>
                        <div className="col-span-2">
                            <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Nama Barang / Aset</label>
                            <input
                                type="text"
                                required
                                value={inventarisForm.data.nama_barang}
                                onChange={(e) => inventarisForm.setData('nama_barang', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                        </div>
                    </div>

                    <div className="grid grid-cols-2 gap-2.5">
                        <div>
                            <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Kategori</label>
                            <select
                                value={inventarisForm.data.kategori_barang}
                                onChange={(e) => inventarisForm.setData('kategori_barang', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            >
                                {(options.kategoriBarang ?? []).map((k) => (
                                    <option key={k.value} value={k.value}>{k.label}</option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Kondisi</label>
                            <select
                                value={inventarisForm.data.kondisi}
                                onChange={(e) => inventarisForm.setData('kondisi', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            >
                                {(options.kondisi ?? []).map((k) => (
                                    <option key={k.value} value={k.value}>{k.label}</option>
                                ))}
                            </select>
                        </div>
                    </div>

                    <div className="grid grid-cols-2 gap-2.5">
                        <div>
                            <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Jumlah</label>
                            <input
                                type="number"
                                min={1}
                                required
                                value={inventarisForm.data.jumlah}
                                onChange={(e) => inventarisForm.setData('jumlah', Number(e.target.value) || 1)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                        </div>
                        <div>
                            <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">Satuan</label>
                            <input
                                type="text"
                                required
                                value={inventarisForm.data.satuan}
                                onChange={(e) => inventarisForm.setData('satuan', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                        </div>
                    </div>

                    <div className="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            onClick={() => setShowInventarisModal(false)}
                            className="h-9 rounded-lg border border-slate-300 px-3 text-xs font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={inventarisForm.processing}
                            className="h-9 rounded-lg bg-[#059669] px-4 text-xs font-semibold text-white hover:bg-[#047857]"
                        >
                            {inventarisForm.processing ? 'Menyimpan...' : 'Simpan Aset'}
                        </button>
                    </div>
                </form>
            </ModalDialog>
        </>
    );
}
