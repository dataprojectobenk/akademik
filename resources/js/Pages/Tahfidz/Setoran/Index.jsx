// resources/js/Pages/Tahfidz/Setoran/Index.jsx
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useRef, useState } from 'react';
import {
    FieldError,
    FormErrorAlert,
    fieldBorderClass,
    scrollToFirstFormError,
} from '../../../Components/FormErrorFeedback';
import ModalDialog from '../../../Components/ModalDialog';
import ZenithShell from '../../../Components/ZenithShell';
import { appUrl } from '../../../lib/url';

const JENIS_BADGE = {
    ziyadah: 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-900',
    dauriyyah: 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/40 dark:text-sky-300 dark:border-sky-900',
    itqoniyyah: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-900',
};

const PREDIKAT_OPTIONS = ['Mumtaz', 'Jayyid Jiddan', 'Jayyid', 'Maqbul', 'Rosib'];

const KEHADIRAN_LEGENDA = [
    { kode: 'A', label: 'Baik Tanpa Catatan' },
    { kode: 'B', label: 'Cukup' },
    { kode: 'C', label: 'Kurang dan Perlu Perbaikan' },
    { kode: 'D', label: 'Belum Ujian Kenaikan Juz / Buruk dan Sangat Perlu Perbaikan' },
];

const SETORAN_FIELD_IDS = {
    santri_id: 'st-santri',
    tanggal_setor: 'st-tgl',
    jenis_setoran: 'st-jenis',
    juz_mulai: 'st-juz-mulai',
    juz_sampai: 'st-juz-sampai',
    halaman_mulai: 'st-hal-mulai',
    halaman_sampai: 'st-hal-sampai',
    jumlah_halaman: 'st-jml',
    predikat: 'st-predikat',
    catatan_kendala: 'st-catatan',
};

function readCookie(name) {
    const match = document.cookie.match(new RegExp(`(^| )${name}=([^;]+)`));
    return match ? decodeURIComponent(match[2]) : '';
}

export default function TahfidzSetoranIndex({
    semesters = [],
    selectedSemester = null,
    halaqahOptions = [],
    activeHalaqah = null,
    setorans = null,
    rekapSantris = [],
    bulanHeaders = [],
    kehadiranRows = [],
    stats = {},
    filters = {},
    initialTab = 'log',
    canImportExcel = false,
    isPengampu = false,
    canEdit = false,
    periodeAktif = null,
}) {
    const { auth } = usePage().props;
    const user = auth?.user;

    const [activeTab, setActiveTab] = useState(initialTab);
    const [jenisFilter, setJenisFilter] = useState(filters.jenis_setoran ?? 'all');
    const [tanggalFilter, setTanggalFilter] = useState(filters.tanggal ?? '');
    const [searchText, setSearchText] = useState(filters.q ?? '');

    // Modal state
    const [modalOpen, setModalOpen] = useState(false);
    const [editingSetoran, setEditingSetoran] = useState(null);
    const [deletingSetoran, setDeletingSetoran] = useState(null);
    const formRef = useRef(null);

    // Modal Impor Excel Rekap Kehadiran (Admin)
    const [importModalOpen, setImportModalOpen] = useState(false);
    const [importBulanKey, setImportBulanKey] = useState(() => {
        const first = bulanHeaders[0];
        return first ? `${first.tahun}-${first.bulan}` : `${new Date().getFullYear()}-${new Date().getMonth() + 1}`;
    });
    const [importFile, setImportFile] = useState(null);
    const [importLoading, setImportLoading] = useState(false);
    const [importError, setImportError] = useState('');
    const [importPreview, setImportPreview] = useState(null);
    const [importRows, setImportRows] = useState([]);
    const [committingImport, setCommittingImport] = useState(false);

    // Kehadiran grid state
    const [gridValues, setGridValues] = useState(() => {
        const map = {};
        kehadiranRows.forEach((row) => {
            map[row.santri_id] = { ...row.values };
        });
        return map;
    });
    const [savingKehadiran, setSavingKehadiran] = useState(false);

    useEffect(() => {
        setActiveTab(initialTab);
    }, [initialTab]);

    useEffect(() => {
        const map = {};
        kehadiranRows.forEach((row) => {
            map[row.santri_id] = { ...row.values };
        });
        setGridValues(map);
    }, [kehadiranRows]);

    useEffect(() => {
        const first = bulanHeaders[0];
        if (!first) return;
        const validKeys = bulanHeaders.map((bh) => `${bh.tahun}-${bh.bulan}`);
        setImportBulanKey((prev) => (validKeys.includes(prev) ? prev : `${first.tahun}-${first.bulan}`));
    }, [bulanHeaders]);

    const todayStr = useMemo(() => new Date().toISOString().slice(0, 10), []);

    const form = useForm({
        semester_id: selectedSemester?.id ? String(selectedSemester.id) : '',
        halaqah_id: activeHalaqah?.id ? String(activeHalaqah.id) : '',
        santri_id: rekapSantris[0]?.santri_id ? String(rekapSantris[0].santri_id) : '',
        tanggal_setor: todayStr,
        jenis_setoran: 'ziyadah',
        juz_mulai: '',
        juz_sampai: '',
        halaman_mulai: '',
        halaman_sampai: '',
        jumlah_halaman: '1',
        predikat: 'Mumtaz',
        catatan_kendala: '',
    });

    const navigateFilters = (overrides = {}) => {
        const targetTab = overrides.tab ?? activeTab;
        const params = {
            tab: targetTab !== 'log' ? targetTab : '',
            semester_id: overrides.semester_id ?? selectedSemester?.id ?? '',
            halaqah_id: overrides.halaqah_id ?? activeHalaqah?.id ?? '',
            jenis_setoran: overrides.jenis_setoran ?? jenisFilter,
            tanggal: overrides.tanggal ?? tanggalFilter,
            q: overrides.q ?? searchText,
        };
        const clean = {};
        Object.entries(params).forEach(([k, v]) => {
            if (v !== '' && v !== null && v !== undefined && !(k === 'jenis_setoran' && v === 'all')) {
                clean[k] = v;
            }
        });
        router.get(appUrl('/tahfidz/setoran'), clean, {
            preserveState: true,
            replace: true,
        });
    };

    const openCreateModal = () => {
        setEditingSetoran(null);
        form.clearErrors();
        form.setData({
            semester_id: selectedSemester?.id ? String(selectedSemester.id) : '',
            halaqah_id: activeHalaqah?.id ? String(activeHalaqah.id) : '',
            santri_id: rekapSantris[0]?.santri_id ? String(rekapSantris[0].santri_id) : '',
            tanggal_setor: todayStr,
            jenis_setoran: 'ziyadah',
            juz_mulai: '',
            juz_sampai: '',
            halaman_mulai: '',
            halaman_sampai: '',
            jumlah_halaman: '1',
            predikat: 'Mumtaz',
            catatan_kendala: '',
        });
        setModalOpen(true);
    };

    const openEditModal = (row) => {
        setEditingSetoran(row);
        form.clearErrors();
        form.setData({
            semester_id: selectedSemester?.id ? String(selectedSemester.id) : '',
            halaqah_id: activeHalaqah?.id ? String(activeHalaqah.id) : '',
            santri_id: String(row.santri_id),
            tanggal_setor: row.tanggal_setor ?? todayStr,
            jenis_setoran: row.jenis_setoran ?? 'ziyadah',
            juz_mulai: row.juz_mulai ? String(row.juz_mulai) : '',
            juz_sampai: row.juz_sampai ? String(row.juz_sampai) : '',
            halaman_mulai: row.halaman_mulai ? String(row.halaman_mulai) : '',
            halaman_sampai: row.halaman_sampai ? String(row.halaman_sampai) : '',
            jumlah_halaman: String(row.jumlah_halaman ?? 1),
            predikat: row.predikat ?? '',
            catatan_kendala: row.catatan_kendala ?? '',
        });
        setModalOpen(true);
    };

    const handleHalamanRangeChange = (field, val) => {
        const next = { ...form.data, [field]: val };
        const start = Number(next.halaman_mulai);
        const end = Number(next.halaman_sampai || next.halaman_mulai);
        if (start > 0 && end >= start) {
            next.jumlah_halaman = String(end - start + 1);
        }
        form.setData(next);
    };

    const handleSaveSetoran = (e) => {
        e.preventDefault();
        const options = {
            preserveScroll: true,
            onSuccess: () => setModalOpen(false),
            onError: (errors) => scrollToFirstFormError(errors, formRef, SETORAN_FIELD_IDS),
        };
        if (editingSetoran) {
            form.put(appUrl(`/tahfidz/setoran/${editingSetoran.id}`), options);
        } else {
            form.post(appUrl('/tahfidz/setoran'), options);
        }
    };

    const handleConfirmDelete = () => {
        if (!deletingSetoran) return;
        router.delete(appUrl(`/tahfidz/setoran/${deletingSetoran.id}`), {
            preserveScroll: true,
            onSuccess: () => setDeletingSetoran(null),
        });
    };

    const setKehadiranCell = (santriId, key, val) => {
        setGridValues((prev) => ({
            ...prev,
            [santriId]: {
                ...(prev[santriId] ?? {}),
                [key]: val,
            },
        }));
    };

    const fillAllKehadiranA = () => {
        const next = {};
        kehadiranRows.forEach((row) => {
            if (row.is_raport_locked) {
                next[row.santri_id] = { ...(gridValues[row.santri_id] ?? {}) };
                return;
            }
            const vals = {};
            bulanHeaders.forEach((bh) => {
                const key = `${bh.tahun}-${bh.bulan}`;
                vals[key] = gridValues[row.santri_id]?.[key] || 'A';
            });
            next[row.santri_id] = vals;
        });
        setGridValues(next);
    };

    const handleSaveKehadiran = () => {
        if (!activeHalaqah || !selectedSemester) return;
        const entries = [];
        kehadiranRows.forEach((row) => {
            if (row.is_raport_locked) return;
            bulanHeaders.forEach((bh) => {
                const key = `${bh.tahun}-${bh.bulan}`;
                entries.push({
                    santri_id: row.santri_id,
                    bulan: bh.bulan,
                    tahun: bh.tahun,
                    predikat: gridValues[row.santri_id]?.[key] || null,
                });
            });
        });
        if (entries.length === 0) return;

        router.put(
            appUrl(`/tahfidz/setoran/${activeHalaqah.id}/kehadiran`),
            {
                semester_id: selectedSemester.id,
                entries,
            },
            {
                preserveScroll: true,
                onStart: () => setSavingKehadiran(true),
                onFinish: () => setSavingKehadiran(false),
            },
        );
    };

    const setorList = setorans?.data ?? [];

    const [importTahun, importBulan] = useMemo(() => {
        const parts = String(importBulanKey).split('-');
        return [Number(parts[0]) || new Date().getFullYear(), Number(parts[1]) || 7];
    }, [importBulanKey]);

    const templateDownloadUrl = appUrl(
        `/tahfidz/absensi/impor/template?semester_id=${selectedSemester?.id ?? ''}&bulan=${importBulan}&tahun=${importTahun}&halaqah_id=${activeHalaqah?.id ?? ''}`,
    );

    const handlePreviewImport = async (e) => {
        e.preventDefault();
        if (!importFile || !selectedSemester) return;

        setImportLoading(true);
        setImportError('');
        try {
            const fd = new FormData();
            fd.append('file', importFile);
            fd.append('semester_id', String(selectedSemester.id));
            fd.append('bulan', String(importBulan));
            fd.append('tahun', String(importTahun));

            const res = await fetch(appUrl('/tahfidz/absensi/impor/preview'), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': readCookie('XSRF-TOKEN'),
                },
                body: fd,
            });
            const json = await res.json();
            if (!res.ok || !json.status) {
                setImportError(json.message || 'Gagal membaca file rekap kehadiran.');
                setImportPreview(null);
                setImportRows([]);
                return;
            }
            setImportPreview(json.data.summary);
            setImportRows(json.data.rows);
        } catch {
            setImportError('Terjadi kesalahan jaringan saat memproses file.');
        } finally {
            setImportLoading(false);
        }
    };

    const handleCommitImport = () => {
        if (!selectedSemester || importRows.length === 0) return;
        const validRows = importRows.filter((r) => r.is_valid);
        if (validRows.length === 0) return;

        setImportError('');
        router.post(
            appUrl('/tahfidz/absensi/impor/commit'),
            {
                semester_id: selectedSemester.id,
                rows: validRows,
            },
            {
                preserveScroll: true,
                onStart: () => setCommittingImport(true),
                onFinish: () => setCommittingImport(false),
                onError: (errors) => {
                    const firstMsg = Object.values(errors ?? {})[0];
                    setImportError(firstMsg || 'Gagal menyimpan data impor kehadiran.');
                },
                onSuccess: () => {
                    setImportModalOpen(false);
                    setImportFile(null);
                    setImportPreview(null);
                    setImportRows([]);
                },
            },
        );
    };

    return (
        <>
            <Head title="Setoran & Kehadiran Tahfidz" />

            <ZenithShell
                activeNav="tahfidz-setoran"
                user={user}
                periodeLabel={periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum diatur'}
            >
                <div className="mx-auto max-w-7xl space-y-2.5 sm:space-y-4">
                    {/* Header */}
                    <div className="flex items-center justify-between gap-2">
                        <div className="min-w-0">
                            <h1 className="truncate text-base font-bold tracking-tight text-slate-900 sm:text-xl dark:text-white">
                                <span className="sm:hidden">Setoran &amp; Kehadiran</span>
                                <span className="hidden sm:inline">Mutaba&apos;ah Setoran &amp; Kehadiran Halaqah</span>
                            </h1>
                            <p className="mt-0.5 hidden text-xs text-slate-500 sm:block dark:text-gray-400">
                                Pencatatan harian Ziyadah, Dauriyyah, Itqoniyyah serta rekap kehadiran halaqah per bulan.
                            </p>
                        </div>

                        {canEdit && (
                            <button
                                type="button"
                                onClick={openCreateModal}
                                disabled={rekapSantris.length === 0}
                                className="inline-flex h-8 shrink-0 items-center justify-center rounded-lg bg-[#059669] px-3 text-[11px] font-semibold whitespace-nowrap text-white hover:bg-[#047857] disabled:opacity-50 sm:h-9 sm:px-3.5 sm:text-xs"
                            >
                                + Setoran
                            </button>
                        )}
                    </div>

                    {/* Period & Halaqah Selector */}
                    <div className="rounded-lg border border-slate-200 bg-white p-2.5 sm:p-3 dark:border-[#1F2937] dark:bg-[#111827]">
                        <div className="grid grid-cols-2 gap-2 sm:gap-2.5">
                            <div>
                                <label className="block text-[10px] font-medium text-slate-500 sm:text-[11px] dark:text-gray-400">
                                    Periode Semester
                                </label>
                                <select
                                    value={selectedSemester?.id ? String(selectedSemester.id) : ''}
                                    onChange={(e) => navigateFilters({ semester_id: e.target.value, halaqah_id: '' })}
                                    className="mt-0.5 h-8 w-full min-w-0 rounded-lg border border-slate-200 bg-white px-2 text-[11px] font-medium text-slate-800 sm:mt-1 sm:h-9 sm:px-2.5 sm:text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    {semesters.map((s) => (
                                        <option key={s.id} value={String(s.id)}>
                                            {s.nama} · {s.tahun_ajaran} {s.is_active ? '(Aktif)' : ''}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label className="block text-[10px] font-medium text-slate-500 sm:text-[11px] dark:text-gray-400">
                                    Kelompok Halaqah
                                </label>
                                <select
                                    value={activeHalaqah?.id ? String(activeHalaqah.id) : ''}
                                    onChange={(e) => navigateFilters({ halaqah_id: e.target.value })}
                                    className="mt-0.5 h-8 w-full min-w-0 rounded-lg border border-slate-200 bg-white px-2 text-[11px] font-medium text-slate-800 sm:mt-1 sm:h-9 sm:px-2.5 sm:text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    {halaqahOptions.length === 0 ? (
                                        <option value="">-- Belum ada halaqah yang dibina --</option>
                                    ) : (
                                        halaqahOptions.map((h) => (
                                            <option key={h.id} value={String(h.id)}>
                                                {h.nama_halaqah} ({h.anggota_count} santri)
                                            </option>
                                        ))
                                    )}
                                </select>
                            </div>
                        </div>

                        {activeHalaqah && (
                            <div className="mt-1.5 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-[10px] text-slate-500 sm:mt-2 sm:gap-2 sm:text-[11px] dark:text-gray-400">
                                <span className="font-medium text-slate-700 dark:text-gray-200">{activeHalaqah.mustawa_nama}</span>
                                <span>·</span>
                                <span>{activeHalaqah.gender_label}</span>
                                <span>·</span>
                                <span>{activeHalaqah.muhaffizh_nama}</span>
                                {selectedSemester?.is_locked && (
                                    <span className="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800">
                                        Terkunci
                                    </span>
                                )}
                            </div>
                        )}
                    </div>

                    {/* KPI Strip (1 baris 4 kolom ringkas di mobile) */}
                    <div className="grid grid-cols-4 gap-1.5 sm:gap-3">
                        <div className="rounded-lg border border-slate-200 bg-white px-1.5 py-1.5 text-center sm:p-3 sm:text-left dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="truncate text-[10px] font-medium text-slate-500 sm:text-[11px] dark:text-gray-400">
                                <span className="sm:hidden">Setoran</span>
                                <span className="hidden sm:inline">Frekuensi Setoran</span>
                            </div>
                            <div className="mt-0.5 font-mono text-base font-bold text-slate-900 sm:mt-1 sm:text-xl dark:text-white">
                                {stats.total_setoran ?? 0}
                            </div>
                        </div>
                        <div className="rounded-lg border border-slate-200 bg-white px-1.5 py-1.5 text-center sm:p-3 sm:text-left dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="truncate text-[10px] font-medium text-slate-500 sm:text-[11px] dark:text-gray-400">
                                <span className="sm:hidden">Ziyadah</span>
                                <span className="hidden sm:inline">Ziyadah (Halaman)</span>
                            </div>
                            <div className="mt-0.5 font-mono text-base font-bold text-emerald-600 sm:mt-1 sm:text-xl">
                                {stats.total_ziyadah ?? 0}
                            </div>
                        </div>
                        <div className="rounded-lg border border-slate-200 bg-white px-1.5 py-1.5 text-center sm:p-3 sm:text-left dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="truncate text-[10px] font-medium text-slate-500 sm:text-[11px] dark:text-gray-400">
                                <span className="sm:hidden">Dauriyyah</span>
                                <span className="hidden sm:inline">Dauriyyah (Halaman)</span>
                            </div>
                            <div className="mt-0.5 font-mono text-base font-bold text-sky-600 sm:mt-1 sm:text-xl">
                                {stats.total_dauriyyah ?? 0}
                            </div>
                        </div>
                        <div className="rounded-lg border border-slate-200 bg-white px-1.5 py-1.5 text-center sm:p-3 sm:text-left dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="truncate text-[10px] font-medium text-slate-500 sm:text-[11px] dark:text-gray-400">
                                <span className="sm:hidden">Itqoniyyah</span>
                                <span className="hidden sm:inline">Itqoniyyah (Halaman)</span>
                            </div>
                            <div className="mt-0.5 font-mono text-base font-bold text-amber-600 sm:mt-1 sm:text-xl">
                                {stats.total_itqoniyyah ?? 0}
                            </div>
                        </div>
                    </div>

                    {/* Tabs */}
                    <div className="grid grid-cols-3 border-b border-slate-200 sm:flex sm:items-center sm:gap-1 dark:border-gray-800">
                        {[
                            ['log', 'Log', 'Log Setoran Harian'],
                            ['rekap', 'Rekap', "Rekap Mutaba'ah Santri"],
                            ['kehadiran', 'Kehadiran', 'Kehadiran Halaqah'],
                        ].map(([key, shortLabel, fullLabel]) => (
                            <button
                                key={key}
                                type="button"
                                onClick={() => setActiveTab(key)}
                                className={`border-b-2 px-2 py-2 text-center text-xs font-semibold whitespace-nowrap sm:px-3 sm:text-left ${
                                    activeTab === key
                                        ? 'border-[#059669] text-[#059669]'
                                        : 'border-transparent text-slate-500 hover:text-slate-700 dark:text-gray-400'
                                }`}
                            >
                                <span className="sm:hidden">{shortLabel}</span>
                                <span className="hidden sm:inline">{fullLabel}</span>
                            </button>
                        ))}
                    </div>

                    {!activeHalaqah ? (
                        <div className="rounded-lg border border-dashed border-slate-300 bg-white p-8 text-center text-xs text-slate-500 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-400">
                            Belum ada halaqah aktif yang tersedia untuk akun Anda pada periode ini.
                        </div>
                    ) : activeTab === 'log' ? (
                        <div className="space-y-2.5 sm:space-y-3">
                            {/* Filter Log */}
                            <div className="grid grid-cols-2 gap-2 rounded-lg border border-slate-200 bg-white p-2.5 sm:grid-cols-12 sm:items-center dark:border-[#1F2937] dark:bg-[#111827]">
                                <div className="sm:col-span-3">
                                    <select
                                        aria-label="Filter jenis setoran"
                                        value={jenisFilter}
                                        onChange={(e) => {
                                            setJenisFilter(e.target.value);
                                            navigateFilters({ jenis_setoran: e.target.value });
                                        }}
                                        className="h-8 w-full min-w-0 rounded border border-slate-200 bg-white px-2 text-[11px] sm:text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                    >
                                        <option value="all">Semua Jenis</option>
                                        <option value="ziyadah">Ziyadah</option>
                                        <option value="dauriyyah">Dauriyyah</option>
                                        <option value="itqoniyyah">Itqoniyyah</option>
                                    </select>
                                </div>
                                <div className="sm:col-span-3">
                                    <input
                                        type="date"
                                        aria-label="Filter tanggal setoran"
                                        value={tanggalFilter}
                                        onChange={(e) => {
                                            setTanggalFilter(e.target.value);
                                            navigateFilters({ tanggal: e.target.value });
                                        }}
                                        className="h-8 w-full min-w-0 rounded border border-slate-200 bg-white px-2 text-[11px] sm:text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                    />
                                </div>
                                <div className="col-span-2 flex gap-1.5 sm:col-span-6">
                                    <input
                                        type="search"
                                        placeholder="Cari nama atau NIS santri..."
                                        value={searchText}
                                        onChange={(e) => setSearchText(e.target.value)}
                                        onKeyDown={(e) => {
                                            if (e.key === 'Enter') {
                                                e.preventDefault();
                                                navigateFilters({ q: searchText });
                                            }
                                        }}
                                        className="h-8 w-full min-w-0 rounded border border-slate-200 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                    />
                                    <button
                                        type="button"
                                        onClick={() => navigateFilters({ q: searchText })}
                                        className="h-8 shrink-0 rounded border border-slate-200 bg-slate-50 px-3 text-xs font-medium text-slate-700 hover:bg-slate-100 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-200"
                                    >
                                        Cari
                                    </button>
                                </div>
                            </div>

                            {/* Log List / Table */}
                            {setorList.length === 0 ? (
                                <div className="rounded-lg border border-dashed border-slate-300 bg-white p-8 text-center text-xs text-slate-500 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-400">
                                    Belum ada catatan setoran pada filter ini.
                                </div>
                            ) : (
                                <>
                                    {/* Mobile Cards (< md) */}
                                    <div className="space-y-2 md:hidden">
                                        {setorList.map((row) => (
                                            <div key={row.id} className="rounded-lg border border-slate-200 bg-white p-2.5 dark:border-[#1F2937] dark:bg-[#111827]">
                                                <div className="flex items-start justify-between gap-2">
                                                    <div className="min-w-0">
                                                        <div className="truncate text-xs font-semibold text-slate-900 dark:text-white">
                                                            {row.santri_nama}
                                                        </div>
                                                        <div className="font-mono text-[10px] text-slate-400">
                                                            NIS {row.santri_nis} · {row.tanggal_setor}
                                                        </div>
                                                    </div>
                                                    <span
                                                        className={`inline-flex shrink-0 rounded border px-1.5 py-0.5 text-[10px] font-semibold ${
                                                            JENIS_BADGE[row.jenis_setoran] ?? JENIS_BADGE.ziyadah
                                                        }`}
                                                    >
                                                        {row.jenis_label}
                                                    </span>
                                                </div>

                                                <div className="mt-1.5 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                                    <div className="font-mono text-slate-700 dark:text-gray-200">
                                                        Juz {row.juz || '-'} · Hal {row.no_halaman || '-'} ({row.jumlah_halaman} hal)
                                                    </div>
                                                    {row.predikat && (
                                                        <span className="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-700 dark:bg-gray-800 dark:text-gray-300">
                                                            {row.predikat}
                                                        </span>
                                                    )}
                                                </div>

                                                {row.catatan_kendala && (
                                                    <div className="mt-1 text-[11px] text-slate-500 dark:text-gray-400">
                                                        {row.catatan_kendala}
                                                    </div>
                                                )}

                                                {canEdit && (
                                                    <div className="mt-2 flex justify-end gap-1.5 border-t border-slate-100 pt-1.5 dark:border-gray-800">
                                                        {row.can_edit_row ? (
                                                            <>
                                                                <button
                                                                    type="button"
                                                                    onClick={() => openEditModal(row)}
                                                                    className="rounded border border-slate-200 px-2.5 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-100 dark:border-gray-700 dark:text-gray-200"
                                                                >
                                                                    Edit
                                                                </button>
                                                                <button
                                                                    type="button"
                                                                    onClick={() => setDeletingSetoran(row)}
                                                                    className="rounded border border-rose-200 px-2.5 py-1 text-[11px] font-medium text-rose-700 hover:bg-rose-50 dark:border-rose-900/60 dark:text-rose-400"
                                                                >
                                                                    Hapus
                                                                </button>
                                                            </>
                                                        ) : (
                                                            <span className="text-[10px] font-medium text-slate-400">
                                                                Terkunci
                                                            </span>
                                                        )}
                                                    </div>
                                                )}
                                            </div>
                                        ))}
                                    </div>

                                    {/* Desktop Table (>= md) */}
                                    <div className="hidden overflow-hidden rounded-lg border border-slate-200 bg-white md:block dark:border-[#1F2937] dark:bg-[#111827]">
                                        <div className="overflow-x-auto">
                                            <table className="w-full text-left text-xs">
                                                <thead className="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#0B0F17] dark:text-gray-400">
                                                    <tr className="border-b border-slate-200 dark:border-gray-800">
                                                        <th className="px-3.5 py-2.5">Tanggal</th>
                                                        <th className="px-3.5 py-2.5">Santri / NIS</th>
                                                        <th className="px-3.5 py-2.5">Jenis</th>
                                                        <th className="px-3.5 py-2.5">Juz &amp; Halaman</th>
                                                        <th className="px-3.5 py-2.5 text-center">Hal</th>
                                                        <th className="px-3.5 py-2.5">Predikat</th>
                                                        <th className="px-3.5 py-2.5">Catatan / Kendala</th>
                                                        {canEdit && <th className="px-3.5 py-2.5 text-right">Aksi</th>}
                                                    </tr>
                                                </thead>
                                                <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                                    {setorList.map((row) => (
                                                        <tr key={row.id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/30">
                                                            <td className="px-3.5 py-2.5 font-mono whitespace-nowrap text-slate-600 dark:text-gray-300">
                                                                {row.tanggal_setor}
                                                            </td>
                                                            <td className="px-3.5 py-2.5">
                                                                <div className="font-semibold text-slate-900 dark:text-white">
                                                                    {row.santri_nama}
                                                                </div>
                                                                <div className="font-mono text-[10px] text-slate-400">
                                                                    NIS {row.santri_nis}
                                                                </div>
                                                            </td>
                                                            <td className="px-3.5 py-2.5 whitespace-nowrap">
                                                                <span
                                                                    className={`inline-flex rounded border px-2 py-0.5 text-[10px] font-semibold ${
                                                                        JENIS_BADGE[row.jenis_setoran] ?? JENIS_BADGE.ziyadah
                                                                    }`}
                                                                >
                                                                    {row.jenis_label}
                                                                </span>
                                                            </td>
                                                            <td className="px-3.5 py-2.5 font-mono whitespace-nowrap text-slate-700 dark:text-gray-200">
                                                                Juz {row.juz || '-'} · Hal {row.no_halaman || '-'}
                                                            </td>
                                                            <td className="px-3.5 py-2.5 text-center font-mono font-semibold text-slate-900 dark:text-white">
                                                                {row.jumlah_halaman}
                                                            </td>
                                                            <td className="px-3.5 py-2.5 whitespace-nowrap text-slate-700 dark:text-gray-200">
                                                                {row.predikat || '-'}
                                                            </td>
                                                            <td className="max-w-52 truncate px-3.5 py-2.5 text-slate-600 dark:text-gray-300">
                                                                {row.catatan_kendala || '-'}
                                                            </td>
                                                            {canEdit && (
                                                                <td className="px-3.5 py-2.5 text-right whitespace-nowrap">
                                                                    {row.can_edit_row ? (
                                                                        <div className="inline-flex gap-1.5">
                                                                            <button
                                                                                type="button"
                                                                                onClick={() => openEditModal(row)}
                                                                                className="rounded border border-slate-200 px-2 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-100 dark:border-gray-700 dark:text-gray-200"
                                                                            >
                                                                                Edit
                                                                            </button>
                                                                            <button
                                                                                type="button"
                                                                                onClick={() => setDeletingSetoran(row)}
                                                                                className="rounded border border-rose-200 px-2 py-1 text-[11px] font-medium text-rose-700 hover:bg-rose-50 dark:border-rose-900/60 dark:text-rose-400"
                                                                            >
                                                                                Hapus
                                                                            </button>
                                                                        </div>
                                                                    ) : (
                                                                        <span className="text-[10px] font-medium text-slate-400">
                                                                            Terkunci
                                                                        </span>
                                                                    )}
                                                                </td>
                                                            )}
                                                        </tr>
                                                    ))}
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    {setorans?.last_page > 1 && (
                                        <div className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-[11px] text-slate-500 dark:border-gray-800 dark:bg-[#111827]">
                                            <span>
                                                Menampilkan {setorans.from ?? 0}–{setorans.to ?? 0} dari {setorans.total} setoran
                                            </span>
                                            <div className="flex flex-wrap gap-1">
                                                {setorans.links.map((link, idx) => (
                                                    <Link
                                                        key={idx}
                                                        href={link.url || '#'}
                                                        preserveState
                                                        className={`rounded px-2.5 py-1 ${
                                                            link.active
                                                                ? 'bg-[#059669] font-semibold text-white'
                                                                : link.url
                                                                  ? 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-300'
                                                                  : 'pointer-events-none text-slate-300'
                                                        }`}
                                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                                    />
                                                ))}
                                            </div>
                                        </div>
                                    )}
                                </>
                            )}
                        </div>
                    ) : activeTab === 'rekap' ? (
                        <div>
                            {/* Mobile Cards (< md) */}
                            <div className="space-y-2 md:hidden">
                                {rekapSantris.map((r) => (
                                    <div key={r.santri_id} className="rounded-lg border border-slate-200 bg-white p-2.5 dark:border-[#1F2937] dark:bg-[#111827]">
                                        <div className="flex items-start justify-between gap-2">
                                            <div className="min-w-0">
                                                <div className="truncate text-xs font-semibold text-slate-900 dark:text-white">
                                                    {r.no}. {r.nama_lengkap}
                                                </div>
                                                <div className="font-mono text-[10px] text-slate-400">
                                                    NIS {r.nis} · {r.kelas_label}
                                                </div>
                                            </div>
                                            <span className="shrink-0 font-mono text-[10px] text-slate-500">
                                                {r.frekuensi_setoran}x setor
                                            </span>
                                        </div>
                                        <div className="mt-2 grid grid-cols-3 gap-1.5 text-center">
                                            <div className="rounded bg-emerald-50/70 px-1.5 py-1 dark:bg-emerald-950/30">
                                                <div className="text-[9px] text-slate-500">Ziyadah</div>
                                                <div className="font-mono text-xs font-bold text-emerald-700 dark:text-emerald-400">{r.total_ziyadah}</div>
                                            </div>
                                            <div className="rounded bg-sky-50/70 px-1.5 py-1 dark:bg-sky-950/30">
                                                <div className="text-[9px] text-slate-500">Dauriyyah</div>
                                                <div className="font-mono text-xs font-bold text-sky-700 dark:text-sky-400">{r.total_dauriyyah}</div>
                                            </div>
                                            <div className="rounded bg-amber-50/70 px-1.5 py-1 dark:bg-amber-950/30">
                                                <div className="text-[9px] text-slate-500">Itqoniyyah</div>
                                                <div className="font-mono text-xs font-bold text-amber-700 dark:text-amber-400">{r.total_itqoniyyah}</div>
                                            </div>
                                        </div>
                                        <div className="mt-1.5 text-right font-mono text-[10px] text-slate-500 dark:text-gray-400">
                                            Posisi: {r.juz_saat_ini ? `Juz ${r.juz_saat_ini}` : '-'}
                                            {r.halaman_saat_ini ? ` · Hal ${r.halaman_saat_ini}` : ''}
                                        </div>
                                    </div>
                                ))}
                            </div>

                            {/* Desktop Table (>= md) */}
                            <div className="hidden overflow-hidden rounded-lg border border-slate-200 bg-white md:block dark:border-[#1F2937] dark:bg-[#111827]">
                                <div className="overflow-x-auto">
                                    <table className="w-full text-left text-xs">
                                        <thead className="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#0B0F17] dark:text-gray-400">
                                            <tr className="border-b border-slate-200 dark:border-gray-800">
                                                <th className="hidden w-10 px-3.5 py-2.5 text-center sm:table-cell">No</th>
                                                <th className="px-3.5 py-2.5">Santri / NIS</th>
                                                <th className="px-3.5 py-2.5">Kelas</th>
                                                <th className="px-3.5 py-2.5 text-center">Ziyadah (Hal)</th>
                                                <th className="px-3.5 py-2.5 text-center">Dauriyyah (Hal)</th>
                                                <th className="px-3.5 py-2.5 text-center">Itqoniyyah (Hal)</th>
                                                <th className="px-3.5 py-2.5 text-center">Frekuensi</th>
                                                <th className="px-3.5 py-2.5 text-center">Posisi Terkini</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                            {rekapSantris.map((r) => (
                                                <tr key={r.santri_id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/30">
                                                    <td className="hidden px-3.5 py-2.5 text-center font-mono text-slate-400 sm:table-cell">
                                                        {r.no}
                                                    </td>
                                                    <td className="px-3.5 py-2.5">
                                                        <div className="font-semibold text-slate-900 dark:text-white">{r.nama_lengkap}</div>
                                                        <div className="font-mono text-[10px] text-slate-400">NIS {r.nis}</div>
                                                    </td>
                                                    <td className="px-3.5 py-2.5 whitespace-nowrap">
                                                        <span className="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700 dark:bg-gray-800 dark:text-gray-300">
                                                            {r.kelas_label}
                                                        </span>
                                                    </td>
                                                    <td className="px-3.5 py-2.5 text-center font-mono font-semibold text-emerald-700 dark:text-emerald-400">
                                                        {r.total_ziyadah}
                                                    </td>
                                                    <td className="px-3.5 py-2.5 text-center font-mono font-semibold text-sky-700 dark:text-sky-400">
                                                        {r.total_dauriyyah}
                                                    </td>
                                                    <td className="px-3.5 py-2.5 text-center font-mono font-semibold text-amber-700 dark:text-amber-400">
                                                        {r.total_itqoniyyah}
                                                    </td>
                                                    <td className="px-3.5 py-2.5 text-center font-mono text-slate-700 dark:text-gray-200">
                                                        {r.frekuensi_setoran}x
                                                    </td>
                                                    <td className="px-3.5 py-2.5 text-center font-mono whitespace-nowrap text-slate-600 dark:text-gray-300">
                                                        {r.juz_saat_ini ? `Juz ${r.juz_saat_ini}` : '-'}
                                                        {r.halaman_saat_ini ? ` · Hal ${r.halaman_saat_ini}` : ''}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    ) : (
                        /* Tab 3: Kehadiran Halaqah Bulanan */
                        <div className="space-y-3">
                            <div className="flex flex-col gap-2.5 rounded-lg border border-slate-200 bg-white p-3 md:flex-row md:items-center md:justify-between dark:border-[#1F2937] dark:bg-[#111827]">
                                <div className="flex flex-wrap items-center gap-1.5 text-[11px] text-slate-600 dark:text-gray-300">
                                    {[
                                        { kode: 'A', short: 'Baik', full: 'Baik Tanpa Catatan' },
                                        { kode: 'B', short: 'Cukup', full: 'Cukup' },
                                        { kode: 'C', short: 'Kurang', full: 'Kurang dan Perlu Perbaikan' },
                                        { kode: 'D', short: 'Buruk', full: 'Belum Ujian Kenaikan Juz / Buruk dan Sangat Perlu Perbaikan' },
                                    ].map((l) => (
                                        <span
                                            key={l.kode}
                                            title={l.full}
                                            className="inline-flex items-center gap-1 rounded bg-slate-100 px-2 py-0.5 whitespace-nowrap dark:bg-gray-800"
                                        >
                                            <strong className="font-mono text-slate-900 dark:text-white">{l.kode}</strong>
                                            <span>: {l.short}</span>
                                        </span>
                                    ))}
                                </div>

                                <div className="grid grid-cols-2 gap-2 md:flex md:shrink-0 md:flex-nowrap md:items-center">
                                    {canImportExcel && (
                                        <button
                                            type="button"
                                            onClick={() => setImportModalOpen(true)}
                                            className="inline-flex h-8 items-center justify-center rounded border border-sky-600 bg-sky-50 px-3 text-xs font-semibold whitespace-nowrap text-sky-700 hover:bg-sky-100 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300"
                                        >
                                            Impor Excel
                                        </button>
                                    )}
                                    {isPengampu && (
                                        <Link
                                            href={appUrl(`/tahfidz/absensi?halaqah_id=${activeHalaqah?.id ?? ''}&semester_id=${selectedSemester?.id ?? ''}`)}
                                            className="inline-flex h-8 items-center justify-center rounded border border-emerald-200 bg-emerald-50 px-3 text-xs font-semibold whitespace-nowrap text-emerald-700 hover:bg-emerald-100 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300"
                                        >
                                            Absensi Harian →
                                        </Link>
                                    )}
                                    {canEdit && (
                                        <>
                                            <button
                                                type="button"
                                                onClick={fillAllKehadiranA}
                                                className="inline-flex h-8 items-center justify-center rounded border border-slate-200 bg-white px-3 text-xs font-medium whitespace-nowrap text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-200"
                                            >
                                                Isi Kosong A
                                            </button>
                                            <button
                                                type="button"
                                                disabled={savingKehadiran}
                                                onClick={handleSaveKehadiran}
                                                className="col-span-2 inline-flex h-8 items-center justify-center rounded bg-[#059669] px-3.5 text-xs font-semibold whitespace-nowrap text-white hover:bg-[#047857] disabled:opacity-50 md:col-span-1"
                                            >
                                                {savingKehadiran ? 'Menyimpan...' : 'Simpan Kehadiran'}
                                            </button>
                                        </>
                                    )}
                                </div>
                            </div>

                            {/* Mobile Compact 3-Column Grid (< md) agar tidak panjang ke bawah */}
                            <div className="space-y-2 md:hidden">
                                {kehadiranRows.map((row) => (
                                    <div key={row.santri_id} className="rounded-lg border border-slate-200 bg-white p-2.5 dark:border-[#1F2937] dark:bg-[#111827]">
                                        <div className="mb-2 flex items-center justify-between gap-2">
                                            <div className="min-w-0 truncate text-xs font-semibold text-slate-900 dark:text-white">
                                                {row.no}. {row.nama_lengkap}
                                            </div>
                                            <span className="shrink-0 font-mono text-[10px] text-slate-400">
                                                {row.nis}
                                            </span>
                                        </div>
                                        <div className="grid grid-cols-3 gap-1.5">
                                            {bulanHeaders.map((bh) => {
                                                const key = `${bh.tahun}-${bh.bulan}`;
                                                const val = gridValues[row.santri_id]?.[key] ?? '';
                                                const meta = row.meta?.[key];
                                                const metaTooltip = meta?.total_sesi > 0
                                                    ? `Hadir ${meta.hadir}/${meta.total_sesi} (${Math.round((meta.hadir / meta.total_sesi) * 100)}%) · S:${meta.sakit} I:${meta.izin} A:${meta.alpa} T:${meta.terlambat}`
                                                    : undefined;
                                                return (
                                                    <div key={key} title={metaTooltip} className="flex items-center justify-between gap-1 rounded border border-slate-100 bg-slate-50/70 px-1.5 py-1 dark:border-gray-800 dark:bg-[#0B0F17]">
                                                        <span className="text-[10px] font-medium text-slate-500 dark:text-gray-400">
                                                            {bh.short_label}
                                                        </span>
                                                        <select
                                                            disabled={!canEdit || row.is_raport_locked}
                                                            aria-label={`Kehadiran ${row.nama_lengkap} ${bh.label}`}
                                                            value={val}
                                                            onChange={(e) => setKehadiranCell(row.santri_id, key, e.target.value)}
                                                            className="h-6 w-11 rounded border border-slate-200 bg-white px-1 text-center font-mono text-[11px] font-bold text-slate-800 disabled:opacity-60 dark:border-gray-700 dark:bg-[#111827] dark:text-white"
                                                        >
                                                            <option value="">-</option>
                                                            <option value="A">A</option>
                                                            <option value="B">B</option>
                                                            <option value="C">C</option>
                                                            <option value="D">D</option>
                                                        </select>
                                                    </div>
                                                );
                                            })}
                                        </div>
                                    </div>
                                ))}
                            </div>

                            {/* Desktop & HD Table (>= md) */}
                            <div className="hidden overflow-hidden rounded-lg border border-slate-200 bg-white md:block dark:border-[#1F2937] dark:bg-[#111827]">
                                <div className="overflow-x-auto">
                                    <table className="w-full text-left text-xs">
                                        <thead className="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#0B0F17] dark:text-gray-400">
                                            <tr className="border-b border-slate-200 dark:border-gray-800">
                                                <th className="w-10 px-3 py-2.5 text-center">No</th>
                                                <th className="px-3.5 py-2.5">Santri / NIS</th>
                                                {bulanHeaders.map((bh) => (
                                                    <th key={`${bh.tahun}-${bh.bulan}`} className="px-2.5 py-2.5 text-center whitespace-nowrap">
                                                        {bh.short_label} {bh.tahun}
                                                    </th>
                                                ))}
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                            {kehadiranRows.map((row) => (
                                                <tr key={row.santri_id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/30">
                                                    <td className="px-3 py-2 text-center font-mono text-slate-400">
                                                        {row.no}
                                                    </td>
                                                    <td className="px-3.5 py-2">
                                                        <div className="font-semibold text-slate-900 dark:text-white">{row.nama_lengkap}</div>
                                                        <div className="font-mono text-[10px] text-slate-400">
                                                            NIS {row.nis} · {row.kelas_label}
                                                        </div>
                                                    </td>
                                                    {bulanHeaders.map((bh) => {
                                                        const key = `${bh.tahun}-${bh.bulan}`;
                                                        const val = gridValues[row.santri_id]?.[key] ?? '';
                                                        const meta = row.meta?.[key];
                                                        const metaTooltip = meta?.total_sesi > 0
                                                            ? `Hadir ${meta.hadir}/${meta.total_sesi} (${Math.round((meta.hadir / meta.total_sesi) * 100)}%) · S:${meta.sakit} I:${meta.izin} A:${meta.alpa} T:${meta.terlambat}`
                                                            : undefined;
                                                        return (
                                                            <td key={key} className="px-2 py-2 text-center align-middle">
                                                                <select
                                                                    disabled={!canEdit || row.is_raport_locked}
                                                                    title={metaTooltip}
                                                                    aria-label={`Kehadiran ${row.nama_lengkap} ${bh.label}`}
                                                                    value={val}
                                                                    onChange={(e) => setKehadiranCell(row.santri_id, key, e.target.value)}
                                                                    className="h-8 w-16 rounded border border-slate-200 bg-white px-1.5 text-center font-mono text-xs font-semibold text-slate-800 disabled:opacity-60 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                                >
                                                                    <option value="">-</option>
                                                                    <option value="A">A</option>
                                                                    <option value="B">B</option>
                                                                    <option value="C">C</option>
                                                                    <option value="D">D</option>
                                                                </select>
                                                            </td>
                                                        );
                                                    })}
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    )}
                </div>
            </ZenithShell>

            {/* Modal Catat / Edit Setoran */}
            <ModalDialog
                open={modalOpen}
                onClose={() => setModalOpen(false)}
                title={editingSetoran ? 'Edit Setoran Harian' : 'Catat Setoran Harian'}
                maxWidthClass="max-w-lg"
            >
                <form ref={formRef} onSubmit={handleSaveSetoran} className="space-y-3">
                    <FormErrorAlert errors={form.errors} />

                    {!editingSetoran && (
                        <div>
                            <label htmlFor="st-santri" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Santri
                            </label>
                            <select
                                id="st-santri"
                                value={form.data.santri_id}
                                onChange={(e) => form.setData('santri_id', e.target.value)}
                                className={`mt-1 h-9 w-full rounded-lg border bg-white px-3 text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.santri_id))}`}
                            >
                                {rekapSantris.map((s) => (
                                    <option key={s.santri_id} value={String(s.santri_id)}>
                                        {s.nis} — {s.nama_lengkap}
                                    </option>
                                ))}
                            </select>
                            <FieldError message={form.errors.santri_id} />
                        </div>
                    )}

                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label htmlFor="st-tgl" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Tanggal Setoran
                            </label>
                            <input
                                id="st-tgl"
                                type="date"
                                value={form.data.tanggal_setor}
                                onChange={(e) => form.setData('tanggal_setor', e.target.value)}
                                className={`mt-1 h-9 w-full rounded-lg border bg-white px-3 text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.tanggal_setor))}`}
                            />
                            <FieldError message={form.errors.tanggal_setor} />
                        </div>

                        <div>
                            <label htmlFor="st-jenis" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Jenis Setoran
                            </label>
                            <select
                                id="st-jenis"
                                value={form.data.jenis_setoran}
                                onChange={(e) => form.setData('jenis_setoran', e.target.value)}
                                className={`mt-1 h-9 w-full rounded-lg border bg-white px-3 text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.jenis_setoran))}`}
                            >
                                <option value="ziyadah">Ziyadah (Hafalan Baru)</option>
                                <option value="dauriyyah">Dauriyyah (Muraja&apos;ah Rutin)</option>
                                <option value="itqoniyyah">Itqoniyyah (Pemantapan)</option>
                            </select>
                            <FieldError message={form.errors.jenis_setoran} />
                        </div>
                    </div>

                    <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div>
                            <label htmlFor="st-juz-mulai" className="block text-[11px] font-medium text-slate-700 dark:text-gray-300">Juz Mulai</label>
                            <input
                                id="st-juz-mulai"
                                type="number"
                                min="1"
                                max="30"
                                placeholder="1–30"
                                value={form.data.juz_mulai}
                                onChange={(e) => form.setData('juz_mulai', e.target.value)}
                                className={`mt-1 h-9 w-full rounded-lg border bg-white px-2.5 font-mono text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.juz_mulai))}`}
                            />
                            <FieldError message={form.errors.juz_mulai} />
                        </div>
                        <div>
                            <label htmlFor="st-juz-sampai" className="block text-[11px] font-medium text-slate-700 dark:text-gray-300">Juz Sampai</label>
                            <input
                                id="st-juz-sampai"
                                type="number"
                                min="1"
                                max="30"
                                placeholder="Opsional"
                                value={form.data.juz_sampai}
                                onChange={(e) => form.setData('juz_sampai', e.target.value)}
                                className={`mt-1 h-9 w-full rounded-lg border bg-white px-2.5 font-mono text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.juz_sampai))}`}
                            />
                            <FieldError message={form.errors.juz_sampai} />
                        </div>
                        <div>
                            <label htmlFor="st-hal-mulai" className="block text-[11px] font-medium text-slate-700 dark:text-gray-300">Hal. Mulai</label>
                            <input
                                id="st-hal-mulai"
                                type="number"
                                min="1"
                                max="604"
                                placeholder="1–604"
                                value={form.data.halaman_mulai}
                                onChange={(e) => handleHalamanRangeChange('halaman_mulai', e.target.value)}
                                className={`mt-1 h-9 w-full rounded-lg border bg-white px-2.5 font-mono text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.halaman_mulai))}`}
                            />
                            <FieldError message={form.errors.halaman_mulai} />
                        </div>
                        <div>
                            <label htmlFor="st-hal-sampai" className="block text-[11px] font-medium text-slate-700 dark:text-gray-300">Hal. Sampai</label>
                            <input
                                id="st-hal-sampai"
                                type="number"
                                min="1"
                                max="604"
                                placeholder="Opsional"
                                value={form.data.halaman_sampai}
                                onChange={(e) => handleHalamanRangeChange('halaman_sampai', e.target.value)}
                                className={`mt-1 h-9 w-full rounded-lg border bg-white px-2.5 font-mono text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.halaman_sampai))}`}
                            />
                            <FieldError message={form.errors.halaman_sampai} />
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label htmlFor="st-jml" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Jumlah Halaman
                            </label>
                            <input
                                id="st-jml"
                                type="number"
                                min="1"
                                max="604"
                                value={form.data.jumlah_halaman}
                                onChange={(e) => form.setData('jumlah_halaman', e.target.value)}
                                className={`mt-1 h-9 w-full rounded-lg border bg-white px-3 font-mono text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.jumlah_halaman))}`}
                            />
                            <FieldError message={form.errors.jumlah_halaman} />
                        </div>

                        <div>
                            <label htmlFor="st-predikat" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Predikat
                            </label>
                            <select
                                id="st-predikat"
                                value={form.data.predikat}
                                onChange={(e) => form.setData('predikat', e.target.value)}
                                className={`mt-1 h-9 w-full rounded-lg border bg-white px-3 text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.predikat))}`}
                            >
                                <option value="">-- Tanpa Predikat --</option>
                                {PREDIKAT_OPTIONS.map((p) => (
                                    <option key={p} value={p}>
                                        {p}
                                    </option>
                                ))}
                            </select>
                            <FieldError message={form.errors.predikat} />
                        </div>
                    </div>

                    <div>
                        <label htmlFor="st-catatan" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Catatan / Kendala Setoran
                        </label>
                        <textarea
                            id="st-catatan"
                            rows={2}
                            placeholder="Contoh: Perhatikan mad wajib dan ghunnah..."
                            value={form.data.catatan_kendala}
                            onChange={(e) => form.setData('catatan_kendala', e.target.value)}
                            className={`mt-1 w-full rounded-lg border bg-white p-2.5 text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.catatan_kendala))}`}
                        />
                        <FieldError message={form.errors.catatan_kendala} />
                    </div>

                    <div className="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            onClick={() => setModalOpen(false)}
                            className="h-9 rounded-lg border border-slate-200 px-3 text-xs font-medium text-slate-700 dark:border-gray-700 dark:text-gray-200"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="h-9 rounded-lg bg-[#059669] px-4 text-xs font-semibold text-white hover:bg-[#047857] disabled:opacity-50"
                        >
                            {form.processing ? 'Menyimpan...' : 'Simpan Setoran'}
                        </button>
                    </div>
                </form>
            </ModalDialog>

            {/* Konfirmasi Hapus Setoran */}
            <ModalDialog
                open={Boolean(deletingSetoran)}
                onClose={() => setDeletingSetoran(null)}
                title="Hapus Data Setoran?"
                maxWidthClass="max-w-md"
            >
                <p className="text-xs text-slate-600 dark:text-gray-300">
                    Hapus catatan setoran <strong>{deletingSetoran?.santri_nama}</strong> ({deletingSetoran?.tanggal_setor})? Total rekap halaman akan otomatis dihitung ulang.
                </p>
                <div className="mt-4 flex justify-end gap-2">
                    <button
                        type="button"
                        onClick={() => setDeletingSetoran(null)}
                        className="h-8 rounded border border-slate-200 px-3 text-xs font-medium text-slate-700 dark:border-gray-700 dark:text-gray-200"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        onClick={handleConfirmDelete}
                        className="h-8 rounded bg-rose-600 px-3 text-xs font-semibold text-white hover:bg-rose-700"
                    >
                        Ya, Hapus
                    </button>
                </div>
            </ModalDialog>

            {/* Modal Impor Rekap Kehadiran Excel / CSV (Admin) */}
            <ModalDialog
                open={importModalOpen}
                onClose={() => setImportModalOpen(false)}
                title="Impor Rekap Kehadiran Halaqah (Excel / CSV)"
                maxWidthClass="max-w-3xl"
            >
                <div className="space-y-3">
                    <p className="text-[11px] text-slate-500 dark:text-gray-400">
                        Gunakan impor Excel apabila pengampu lupa mengisi absensi harian atau pencatatan masih dilakukan secara manual.
                    </p>

                    <div className="flex flex-col gap-2.5 rounded-lg border border-slate-200 bg-slate-50/70 p-3 sm:flex-row sm:items-end sm:justify-between dark:border-gray-800 dark:bg-[#0B0F17]">
                        <div className="flex-1">
                            <label className="block text-[11px] font-medium text-slate-600 dark:text-gray-300">
                                Bulan Target Default
                            </label>
                            <select
                                value={importBulanKey}
                                onChange={(e) => setImportBulanKey(e.target.value)}
                                className="mt-1 h-8 w-full rounded border border-slate-200 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#111827] dark:text-white"
                            >
                                {bulanHeaders.map((bh) => (
                                    <option key={`${bh.tahun}-${bh.bulan}`} value={`${bh.tahun}-${bh.bulan}`}>
                                        {bh.label}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <a
                            href={templateDownloadUrl}
                            className="inline-flex h-8 shrink-0 items-center justify-center rounded border border-emerald-600 bg-emerald-50 px-3 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-950/40 dark:text-emerald-300"
                        >
                            Unduh Template (.xlsx)
                        </a>
                    </div>

                    <form onSubmit={handlePreviewImport} className="flex flex-col gap-2 sm:flex-row sm:items-end">
                        <div className="flex-1">
                            <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Pilih File Rekap (.xlsx / .csv)
                            </label>
                            <input
                                type="file"
                                accept=".xlsx,.csv"
                                onChange={(e) => setImportFile(e.target.files?.[0] ?? null)}
                                className="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                        </div>
                        <button
                            type="submit"
                            disabled={!importFile || importLoading}
                            className="h-9 shrink-0 rounded-lg bg-slate-900 px-4 text-xs font-semibold text-white hover:bg-slate-800 disabled:opacity-50 dark:bg-emerald-600"
                        >
                            {importLoading ? 'Memproses...' : 'Pratinjau & Validasi'}
                        </button>
                    </form>

                    {importError && (
                        <div className="rounded border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300">
                            {importError}
                        </div>
                    )}

                    {importPreview && (
                        <div className="space-y-2 rounded-lg border border-slate-200 p-3 dark:border-gray-800">
                            <div className="flex flex-wrap items-center justify-between gap-2 text-xs">
                                <div className="flex items-center gap-2">
                                    <span>Total: <strong className="font-mono">{importPreview.total}</strong></span>
                                    <span className="text-emerald-700">Valid: <strong className="font-mono">{importPreview.valid}</strong></span>
                                    <span className="text-rose-700">Bermasalah: <strong className="font-mono">{importPreview.invalid}</strong></span>
                                </div>
                                <button
                                    type="button"
                                    disabled={importPreview.valid === 0 || committingImport || selectedSemester?.is_locked}
                                    onClick={handleCommitImport}
                                    className="h-8 rounded bg-[#059669] px-3.5 text-xs font-semibold text-white hover:bg-[#047857] disabled:opacity-50"
                                >
                                    {committingImport ? 'Menyimpan...' : `Simpan ${importPreview.valid} Baris Valid`}
                                </button>
                            </div>

                            <div className="max-h-60 overflow-auto">
                                <table className="w-full text-left text-[11px]">
                                    <thead className="bg-slate-50 text-[10px] uppercase text-slate-500 dark:bg-[#0B0F17] dark:text-gray-400">
                                        <tr className="border-b border-slate-200 dark:border-gray-800">
                                            <th className="px-2 py-1.5">Santri</th>
                                            <th className="px-2 py-1.5 text-center">Bln/Thn</th>
                                            <th className="px-2 py-1.5 text-center">H/S/I/A/T</th>
                                            <th className="px-2 py-1.5 text-center">Predikat</th>
                                            <th className="px-2 py-1.5">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                        {importRows.map((r) => (
                                            <tr key={r.row_number} className={!r.is_valid ? 'bg-rose-50/40 dark:bg-rose-950/20' : ''}>
                                                <td className="px-2 py-1.5">
                                                    <div className="font-semibold text-slate-800 dark:text-gray-200">{r.nama_santri || '-'}</div>
                                                    <div className="font-mono text-[10px] text-slate-400">{r.nis}</div>
                                                </td>
                                                <td className="px-2 py-1.5 text-center font-mono">{r.bulan}/{r.tahun}</td>
                                                <td className="px-2 py-1.5 text-center font-mono">
                                                    {r.total_sesi !== null
                                                        ? `${r.jumlah_hadir}/${r.jumlah_sakit}/${r.jumlah_izin}/${r.jumlah_alpa}/${r.jumlah_terlambat}`
                                                        : '-'}
                                                </td>
                                                <td className="px-2 py-1.5 text-center font-mono font-bold">{r.predikat || '-'}</td>
                                                <td className="px-2 py-1.5">
                                                    {r.is_valid ? (
                                                        <span className="text-emerald-700 font-semibold">Valid</span>
                                                    ) : (
                                                        <span className="text-rose-600">{r.error}</span>
                                                    )}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    )}
                </div>
            </ModalDialog>
        </>
    );
}
