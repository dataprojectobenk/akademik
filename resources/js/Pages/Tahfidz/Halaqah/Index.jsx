// resources/js/Pages/Tahfidz/Halaqah/Index.jsx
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

const HALAQAH_FIELD_IDS = {
    tahun_ajaran_id: 'hq-ta',
    mustawa_id: 'hq-mustawa',
    jenis_kelamin: 'hq-jk',
    nama_halaqah: 'hq-nama',
    muhaffizh_id: 'hq-muhaffizh',
};

function readCookie(name) {
    if (typeof document === 'undefined') return '';
    const match = document.cookie.match(new RegExp(`(?:^|; )${name}=([^;]*)`));
    return match ? decodeURIComponent(match[1]) : '';
}

export default function TahfidzHalaqahIndex({
    tahunAjarans = [],
    selectedTahunAjaranId = null,
    mustawas = [],
    halaqahs = [],
    santriOptions = [],
    asatidzOptions = [],
    periodeAktif = null,
}) {
    const { auth } = usePage().props;
    const user = auth?.user;

    const [activeTab, setActiveTab] = useState('halaqah');
    const [genderFilter, setGenderFilter] = useState('all');
    const [mustawaFilter, setMustawaFilter] = useState('all');
    const [memberSearch, setMemberSearch] = useState('');
    const [selectedHalaqahId, setSelectedHalaqahId] = useState(halaqahs[0]?.id ?? null);

    // Modals
    const [halaqahModalOpen, setHalaqahModalOpen] = useState(false);
    const [editingHalaqah, setEditingHalaqah] = useState(null);
    const [assignModalOpen, setAssignModalOpen] = useState(false);
    const [assignSearch, setAssignSearch] = useState('');
    const [assignOnlyUnplaced, setAssignOnlyUnplaced] = useState(true);
    const [selectedSantriIds, setSelectedSantriIds] = useState([]);
    const [assignSubmitting, setAssignSubmitting] = useState(false);
    const [assignError, setAssignError] = useState('');

    const [profilModalSantri, setProfilModalSantri] = useState(null);
    const [deletingHalaqah, setDeletingHalaqah] = useState(null);
    const [removingMember, setRemovingMember] = useState(null);

    // Import Sheet state
    const [importFile, setImportFile] = useState(null);
    const [importLoading, setImportLoading] = useState(false);
    const [importError, setImportError] = useState('');
    const [importPreview, setImportPreview] = useState(null);
    const [importRows, setImportRows] = useState([]);
    const [importCommitting, setImportCommitting] = useState(false);

    const halaqahFormRef = useRef(null);

    const halaqahForm = useForm({
        tahun_ajaran_id: selectedTahunAjaranId ? String(selectedTahunAjaranId) : '',
        mustawa_id: mustawas[0]?.id ? String(mustawas[0].id) : '',
        nama_halaqah: '',
        jenis_kelamin: 'L',
        muhaffizh_id: '',
        is_active: true,
    });

    const profilForm = useForm({
        total_hafalan_juz: '0',
        rincian_hafalan: '',
        juz_saat_ini: '',
        halaman_saat_ini: '',
        is_khatam: false,
        catatan_umum: '',
    });

    const filteredHalaqahs = useMemo(() => {
        return halaqahs.filter((h) => {
            if (genderFilter !== 'all' && h.jenis_kelamin !== genderFilter) return false;
            if (mustawaFilter !== 'all' && String(h.mustawa_id) !== String(mustawaFilter)) return false;
            return true;
        });
    }, [halaqahs, genderFilter, mustawaFilter]);

    useEffect(() => {
        if (!filteredHalaqahs.some((h) => Number(h.id) === Number(selectedHalaqahId))) {
            setSelectedHalaqahId(filteredHalaqahs[0]?.id ?? null);
        }
    }, [filteredHalaqahs, selectedHalaqahId]);

    const activeHalaqah = useMemo(
        () => filteredHalaqahs.find((h) => Number(h.id) === Number(selectedHalaqahId)) ?? filteredHalaqahs[0] ?? null,
        [filteredHalaqahs, selectedHalaqahId],
    );

    const stats = useMemo(() => {
        const placedCount = santriOptions.filter((s) => s.halaqah_aktif_id !== null).length;
        return {
            halaqahCount: halaqahs.length,
            placedCount,
            unplacedCount: Math.max(0, santriOptions.length - placedCount),
        };
    }, [halaqahs, santriOptions]);

    const candidateSantris = useMemo(() => {
        if (!activeHalaqah) return [];
        const q = assignSearch.trim().toLowerCase();
        return santriOptions.filter((s) => {
            if (s.jenis_kelamin !== activeHalaqah.jenis_kelamin) return false;
            if (Number(s.halaqah_aktif_id) === Number(activeHalaqah.id)) return false;
            if (assignOnlyUnplaced && s.halaqah_aktif_id !== null) return false;
            if (q !== '' && !s.nama_lengkap.toLowerCase().includes(q) && !s.nis.toLowerCase().includes(q)) {
                return false;
            }
            return true;
        });
    }, [activeHalaqah, santriOptions, assignSearch, assignOnlyUnplaced]);

    const filteredAnggota = useMemo(() => {
        if (!activeHalaqah) return [];
        const q = memberSearch.trim().toLowerCase();
        if (q === '') return activeHalaqah.anggota;
        return activeHalaqah.anggota.filter(
            (m) => m.nama_lengkap.toLowerCase().includes(q) || m.nis.toLowerCase().includes(q),
        );
    }, [activeHalaqah, memberSearch]);

    const handleOpenAnggota = (halaqahId) => {
        setSelectedHalaqahId(halaqahId);
        setMemberSearch('');
        setActiveTab('anggota');
    };

    const handleChangeTahunAjaran = (taId) => {
        router.get(appUrl('/tahfidz/halaqah'), { tahun_ajaran_id: taId }, { preserveState: false });
    };

    const openCreateHalaqah = () => {
        setEditingHalaqah(null);
        halaqahForm.clearErrors();
        halaqahForm.setData({
            tahun_ajaran_id: selectedTahunAjaranId ? String(selectedTahunAjaranId) : '',
            mustawa_id: mustawas[0]?.id ? String(mustawas[0].id) : '',
            nama_halaqah: '',
            jenis_kelamin: genderFilter !== 'all' ? genderFilter : 'L',
            muhaffizh_id: '',
            is_active: true,
        });
        setHalaqahModalOpen(true);
    };

    const openEditHalaqah = (h) => {
        setEditingHalaqah(h);
        halaqahForm.clearErrors();
        halaqahForm.setData({
            tahun_ajaran_id: String(h.tahun_ajaran_id),
            mustawa_id: String(h.mustawa_id),
            nama_halaqah: h.nama_halaqah,
            jenis_kelamin: h.jenis_kelamin,
            muhaffizh_id: h.muhaffizh_id ? String(h.muhaffizh_id) : '',
            is_active: Boolean(h.is_active),
        });
        setHalaqahModalOpen(true);
    };

    const handleSaveHalaqah = (e) => {
        e.preventDefault();
        const options = {
            onSuccess: () => setHalaqahModalOpen(false),
            onError: (errors) => scrollToFirstFormError(errors, halaqahFormRef, HALAQAH_FIELD_IDS),
        };
        if (editingHalaqah) {
            halaqahForm.put(appUrl(`/tahfidz/halaqah/${editingHalaqah.id}`), options);
        } else {
            halaqahForm.post(appUrl('/tahfidz/halaqah'), options);
        }
    };

    const handleDeleteHalaqah = () => {
        if (!deletingHalaqah) return;
        router.delete(appUrl(`/tahfidz/halaqah/${deletingHalaqah.id}`), {
            onSuccess: () => setDeletingHalaqah(null),
        });
    };

    const openAssignModal = () => {
        setAssignSearch('');
        setAssignOnlyUnplaced(true);
        setSelectedSantriIds([]);
        setAssignError('');
        setAssignModalOpen(true);
    };

    const toggleSantriPick = (id) => {
        setSelectedSantriIds((prev) =>
            prev.includes(id) ? prev.filter((item) => item !== id) : [...prev, id],
        );
    };

    const handleAssignSubmit = (e) => {
        e.preventDefault();
        if (!activeHalaqah || selectedSantriIds.length === 0) {
            setAssignError('Pilih minimal satu santri.');
            return;
        }
        router.post(
            appUrl(`/tahfidz/halaqah/${activeHalaqah.id}/santri`),
            { santri_ids: selectedSantriIds },
            {
                onStart: () => setAssignSubmitting(true),
                onSuccess: () => setAssignModalOpen(false),
                onError: (errors) => setAssignError(errors.santri_ids || 'Gagal menempatkan santri.'),
                onFinish: () => setAssignSubmitting(false),
            },
        );
    };

    const handleRemoveMember = () => {
        if (!activeHalaqah || !removingMember) return;
        router.delete(appUrl(`/tahfidz/halaqah/${activeHalaqah.id}/santri/${removingMember.id}`), {
            onSuccess: () => setRemovingMember(null),
        });
    };

    const openEditProfil = (member) => {
        setProfilModalSantri(member);
        profilForm.clearErrors();
        profilForm.setData({
            total_hafalan_juz: String(member.profil?.total_hafalan_juz ?? 0),
            rincian_hafalan: member.profil?.rincian_hafalan ?? '',
            juz_saat_ini: member.profil?.juz_saat_ini ? String(member.profil.juz_saat_ini) : '',
            halaman_saat_ini: member.profil?.halaman_saat_ini ? String(member.profil.halaman_saat_ini) : '',
            is_khatam: Boolean(member.profil?.is_khatam ?? false),
            catatan_umum: member.profil?.catatan_umum ?? '',
        });
    };

    const handleSaveProfil = (e) => {
        e.preventDefault();
        if (!profilModalSantri) return;
        profilForm.put(appUrl(`/tahfidz/profil/${profilModalSantri.id}`), {
            preserveScroll: true,
            onSuccess: () => setProfilModalSantri(null),
        });
    };

    const handlePreviewImport = async (e) => {
        e.preventDefault();
        if (!importFile) {
            setImportError('Pilih berkas .xlsx atau .csv terlebih dahulu.');
            return;
        }
        setImportLoading(true);
        setImportError('');
        try {
            const fd = new FormData();
            fd.append('file', importFile);
            const res = await fetch(appUrl('/tahfidz/impor/preview'), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': readCookie('XSRF-TOKEN'),
                },
                body: fd,
            });
            const json = await res.json();
            if (!res.ok || !json.status) {
                setImportError(json.message || 'Gagal membaca file impor.');
                setImportPreview(null);
                return;
            }
            setImportPreview(json.data.summary);
            setImportRows(json.data.rows);
        } catch {
            setImportError('Terjadi kesalahan koneksi saat memproses pratinjau file.');
        } finally {
            setImportLoading(false);
        }
    };

    const updateImportRow = (idx, field, value) => {
        setImportRows((prev) =>
            prev.map((row, i) => (i === idx ? { ...row, [field]: value } : row)),
        );
    };

    const handleCommitImport = () => {
        if (!selectedTahunAjaranId || importRows.length === 0) return;
        router.post(
            appUrl('/tahfidz/impor/commit'),
            {
                tahun_ajaran_id: selectedTahunAjaranId,
                rows: importRows.map((r) => ({
                    santri_id: r.santri_id ? Number(r.santri_id) : null,
                    mustawa_id: r.mustawa_id ? Number(r.mustawa_id) : null,
                    muhaffizh_id: r.muhaffizh_id ? Number(r.muhaffizh_id) : null,
                    total_hafalan_juz: r.total_hafalan_juz ?? 0,
                    rincian_hafalan: r.rincian_hafalan ?? '',
                    juz_saat_ini: r.juz_saat_ini ? Number(r.juz_saat_ini) : null,
                })),
            },
            {
                onStart: () => setImportCommitting(true),
                onSuccess: () => {
                    setImportPreview(null);
                    setImportRows([]);
                    setImportFile(null);
                    setActiveTab('halaqah');
                },
                onFinish: () => setImportCommitting(false),
            },
        );
    };

    return (
        <>
            <Head title="Mustawa & Halaqah Tahfidz" />

            <ZenithShell
                activeNav="tahfidz-halaqah"
                user={user}
                periodeLabel={periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum diatur'}
            >
                <div className="mx-auto max-w-7xl space-y-4">
                    {/* Header */}
                    <div className="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
                        <div className="min-w-0">
                            <h1 className="text-lg font-bold tracking-tight text-slate-900 sm:text-xl dark:text-white">
                                Master Mustawa &amp; Kelompok Halaqah
                            </h1>
                            <p className="mt-0.5 hidden text-xs text-slate-500 sm:block dark:text-gray-400">
                                Penempatan santri Wustha, Ulya, dan Pengabdian ke Mustawa 1 (Tahsin) – Mustawa 6 (Tahfizh).
                            </p>
                        </div>

                        <div className="grid grid-cols-2 gap-2 sm:flex sm:shrink-0 sm:items-center">
                            <Link
                                href={appUrl('/tahfidz/pengaturan')}
                                className="inline-flex h-9 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium whitespace-nowrap text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200 dark:hover:bg-gray-800"
                            >
                                Pengaturan Bobot &amp; KKM
                            </Link>
                            <button
                                type="button"
                                onClick={openCreateHalaqah}
                                className="inline-flex h-9 items-center justify-center rounded-lg bg-[#059669] px-3 text-xs font-semibold whitespace-nowrap text-white hover:bg-[#047857]"
                            >
                                + Tambah Halaqah
                            </button>
                        </div>
                    </div>

                    {/* KPI & Filter Strip */}
                    <div className="grid grid-cols-1 gap-2.5 sm:gap-3 lg:grid-cols-12">
                        <div className="rounded-lg border border-slate-200 bg-white p-3 lg:col-span-4 dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="text-[11px] font-medium text-slate-500 dark:text-gray-400">Tahun Ajaran</div>
                            <select
                                value={selectedTahunAjaranId ? String(selectedTahunAjaranId) : ''}
                                onChange={(e) => handleChangeTahunAjaran(e.target.value)}
                                className="mt-1 h-8 w-full rounded border border-slate-200 bg-white px-2 text-xs font-semibold text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            >
                                {tahunAjarans.map((ta) => (
                                    <option key={ta.id} value={String(ta.id)}>
                                        {ta.nama} {ta.is_active ? '(Aktif)' : ''}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div className="grid grid-cols-3 gap-2.5 sm:gap-3 lg:col-span-8">
                            <div className="rounded-lg border border-slate-200 bg-white p-2.5 sm:p-3 dark:border-[#1F2937] dark:bg-[#111827]">
                                <div className="truncate text-[10px] font-medium text-slate-500 sm:text-[11px] dark:text-gray-400">Total Halaqah</div>
                                <div className="mt-1 font-mono text-lg font-bold text-slate-900 sm:text-xl dark:text-white">
                                    {stats.halaqahCount}
                                </div>
                            </div>
                            <div className="rounded-lg border border-slate-200 bg-white p-2.5 sm:p-3 dark:border-[#1F2937] dark:bg-[#111827]">
                                <div className="truncate text-[10px] font-medium text-slate-500 sm:text-[11px] dark:text-gray-400">Terplotting</div>
                                <div className="mt-1 font-mono text-lg font-bold text-emerald-600 sm:text-xl">
                                    {stats.placedCount}
                                </div>
                            </div>
                            <div className="rounded-lg border border-slate-200 bg-white p-2.5 sm:p-3 dark:border-[#1F2937] dark:bg-[#111827]">
                                <div className="truncate text-[10px] font-medium text-slate-500 sm:text-[11px] dark:text-gray-400">Belum Plotting</div>
                                <div className="mt-1 font-mono text-lg font-bold text-amber-600 sm:text-xl">
                                    {stats.unplacedCount}
                                </div>
                            </div>
                        </div>
                    </div>

                    {/* Tabs */}
                    <div className="flex items-center gap-1 overflow-x-auto border-b border-slate-200 dark:border-gray-800">
                        <button
                            type="button"
                            onClick={() => setActiveTab('halaqah')}
                            className={`border-b-2 px-3 py-2 text-xs font-semibold whitespace-nowrap ${
                                activeTab === 'halaqah'
                                    ? 'border-[#059669] text-[#059669]'
                                    : 'border-transparent text-slate-500 hover:text-slate-700 dark:text-gray-400'
                            }`}
                        >
                            Daftar Halaqah
                        </button>
                        <button
                            type="button"
                            onClick={() => setActiveTab('anggota')}
                            className={`border-b-2 px-3 py-2 text-xs font-semibold whitespace-nowrap ${
                                activeTab === 'anggota'
                                    ? 'border-[#059669] text-[#059669]'
                                    : 'border-transparent text-slate-500 hover:text-slate-700 dark:text-gray-400'
                            }`}
                        >
                            Anggota Halaqah
                        </button>
                        <button
                            type="button"
                            onClick={() => setActiveTab('impor')}
                            className={`border-b-2 px-3 py-2 text-xs font-semibold whitespace-nowrap ${
                                activeTab === 'impor'
                                    ? 'border-[#059669] text-[#059669]'
                                    : 'border-transparent text-slate-500 hover:text-slate-700 dark:text-gray-400'
                            }`}
                        >
                            Impor Data Excel / CSV
                        </button>
                    </div>

                    {activeTab === 'halaqah' ? (
                        <div className="space-y-3">
                            {/* Filter Halaqah */}
                            <div className="grid grid-cols-2 gap-2 rounded-lg border border-slate-200 bg-white p-2.5 sm:flex sm:items-center sm:justify-between dark:border-[#1F2937] dark:bg-[#111827]">
                                <div className="contents sm:flex sm:items-center sm:gap-2">
                                    <select
                                        aria-label="Filter gender halaqah"
                                        value={genderFilter}
                                        onChange={(e) => setGenderFilter(e.target.value)}
                                        className="h-8 w-full min-w-0 rounded border border-slate-200 bg-white px-2 text-xs sm:w-44 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                    >
                                        <option value="all">Semua (Banin &amp; Banat)</option>
                                        <option value="L">Banin (Putra)</option>
                                        <option value="P">Banat (Putri)</option>
                                    </select>
                                    <select
                                        aria-label="Filter Mustawa"
                                        value={mustawaFilter}
                                        onChange={(e) => setMustawaFilter(e.target.value)}
                                        className="h-8 w-full min-w-0 rounded border border-slate-200 bg-white px-2 text-xs sm:w-52 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                    >
                                        <option value="all">Semua Mustawa</option>
                                        {mustawas.map((m) => (
                                            <option key={m.id} value={String(m.id)}>
                                                {m.angka_romawi === '-' ? 'Khatam (30 Juz)' : `Mustawa ${m.angka_romawi}`}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div className="hidden text-[11px] text-slate-500 sm:block dark:text-gray-400">
                                    Menampilkan <span className="font-mono font-semibold text-slate-800 dark:text-gray-200">{filteredHalaqahs.length}</span> halaqah
                                </div>
                            </div>

                            {filteredHalaqahs.length === 0 ? (
                                <div className="rounded-lg border border-dashed border-slate-300 bg-white p-8 text-center text-xs text-slate-500 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-400">
                                    Belum ada halaqah pada filter ini. Klik <strong>+ Tambah Halaqah</strong> atau gunakan tab Impor Data Excel / CSV.
                                </div>
                            ) : (
                                <div className="overflow-hidden rounded-lg border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                                    <div className="overflow-x-auto">
                                        <table className="w-full text-left text-xs">
                                            <thead className="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#0B0F17] dark:text-gray-400">
                                                <tr className="border-b border-slate-200 dark:border-gray-800">
                                                    <th className="hidden w-10 px-3.5 py-2.5 text-center sm:table-cell">No</th>
                                                    <th className="px-3.5 py-2.5">Halaqah &amp; Pembimbing</th>
                                                    <th className="px-3.5 py-2.5">Mustawa</th>
                                                    <th className="px-3.5 py-2.5">Kelompok</th>
                                                    <th className="px-3.5 py-2.5 text-center">Anggota</th>
                                                    <th className="px-3.5 py-2.5 text-right">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                                {filteredHalaqahs.map((h, idx) => (
                                                    <tr key={h.id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/30">
                                                        <td className="hidden px-3.5 py-2.5 text-center font-mono text-slate-400 sm:table-cell">
                                                            {idx + 1}
                                                        </td>
                                                        <td className="px-3.5 py-2.5">
                                                            <div className="font-semibold text-slate-900 dark:text-white">
                                                                {h.nama_halaqah}
                                                            </div>
                                                            <div className="text-[11px] text-slate-500 dark:text-gray-400">
                                                                Pembimbing: {h.muhaffizh_nama}
                                                            </div>
                                                        </td>
                                                        <td className="px-3.5 py-2.5 whitespace-nowrap">
                                                            <span className="rounded bg-slate-900 px-2 py-0.5 font-mono text-[10px] font-semibold text-white dark:bg-emerald-700">
                                                                {h.mustawa_romawi === '-' ? '30 Juz' : `Mustawa ${h.mustawa_romawi}`}
                                                            </span>
                                                        </td>
                                                        <td className="px-3.5 py-2.5 whitespace-nowrap">
                                                            <span
                                                                className={`rounded px-2 py-0.5 text-[10px] font-semibold ${
                                                                    h.jenis_kelamin === 'P'
                                                                        ? 'bg-pink-50 text-pink-700 dark:bg-pink-950/40 dark:text-pink-300'
                                                                        : 'bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300'
                                                                }`}
                                                            >
                                                                {h.gender_label}
                                                            </span>
                                                        </td>
                                                        <td className="px-3.5 py-2.5 text-center whitespace-nowrap">
                                                            <span className="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-slate-700 dark:bg-gray-800 dark:text-gray-200">
                                                                {h.anggota_count}
                                                            </span>
                                                        </td>
                                                        <td className="px-3.5 py-2.5 text-right whitespace-nowrap">
                                                            <div className="inline-flex items-center gap-1.5">
                                                                <button
                                                                    type="button"
                                                                    onClick={() => handleOpenAnggota(h.id)}
                                                                    className="rounded border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 hover:bg-emerald-100 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-300"
                                                                >
                                                                    Anggota
                                                                </button>
                                                                <button
                                                                    type="button"
                                                                    onClick={() => openEditHalaqah(h)}
                                                                    className="rounded border border-slate-200 px-2 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-100 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800"
                                                                >
                                                                    Edit
                                                                </button>
                                                                <button
                                                                    type="button"
                                                                    onClick={() => setDeletingHalaqah(h)}
                                                                    className="rounded border border-rose-200 px-2 py-1 text-[11px] font-medium text-rose-700 hover:bg-rose-50 dark:border-rose-900/60 dark:text-rose-400"
                                                                >
                                                                    Hapus
                                                                </button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            )}
                        </div>
                    ) : activeTab === 'anggota' ? (
                        <div className="space-y-3">
                            {/* Toolbar Pilih Halaqah & Cari Anggota */}
                            <div className="rounded-lg border border-slate-200 bg-white p-3 dark:border-[#1F2937] dark:bg-[#111827]">
                                <div className="grid grid-cols-1 gap-2 sm:grid-cols-12 sm:items-center">
                                    <div className="sm:col-span-5">
                                        <select
                                            aria-label="Pilih halaqah"
                                            value={activeHalaqah ? String(activeHalaqah.id) : ''}
                                            onChange={(e) => setSelectedHalaqahId(Number(e.target.value))}
                                            className="h-9 w-full min-w-0 rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                        >
                                            {halaqahs.length === 0 ? (
                                                <option value="">-- Belum ada halaqah --</option>
                                            ) : (
                                                halaqahs.map((h) => (
                                                    <option key={h.id} value={String(h.id)}>
                                                        {h.nama_halaqah} ({h.anggota_count} santri)
                                                    </option>
                                                ))
                                            )}
                                        </select>
                                    </div>
                                    <div className="sm:col-span-4">
                                        <input
                                            type="search"
                                            placeholder="Cari nama atau NIS santri..."
                                            value={memberSearch}
                                            onChange={(e) => setMemberSearch(e.target.value)}
                                            className="h-9 w-full min-w-0 rounded-lg border border-slate-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                        />
                                    </div>
                                    <div className="sm:col-span-3 sm:flex sm:justify-end">
                                        <button
                                            type="button"
                                            disabled={!activeHalaqah}
                                            onClick={openAssignModal}
                                            className="inline-flex h-9 w-full items-center justify-center rounded-lg bg-[#059669] px-3 text-xs font-semibold whitespace-nowrap text-white hover:bg-[#047857] disabled:opacity-50 sm:w-auto"
                                        >
                                            + Tempatkan Santri
                                        </button>
                                    </div>
                                </div>
                                {activeHalaqah && (
                                    <div className="mt-2 flex flex-wrap items-center gap-2 text-[11px] text-slate-500 dark:text-gray-400">
                                        <span className="font-medium text-slate-700 dark:text-gray-200">{activeHalaqah.mustawa_nama}</span>
                                        <span>·</span>
                                        <span>{activeHalaqah.gender_label}</span>
                                        <span>·</span>
                                        <span>Pembimbing: {activeHalaqah.muhaffizh_nama}</span>
                                    </div>
                                )}
                            </div>

                            {/* Tabel Anggota Halaqah */}
                            {!activeHalaqah ? (
                                <div className="rounded-lg border border-dashed border-slate-300 bg-white p-8 text-center text-xs text-slate-500 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-400">
                                    Buat halaqah terlebih dahulu di tab <strong>Daftar Halaqah</strong>.
                                </div>
                            ) : filteredAnggota.length === 0 ? (
                                <div className="rounded-lg border border-dashed border-slate-300 bg-white p-8 text-center text-xs text-slate-500 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-400">
                                    {activeHalaqah.anggota.length === 0
                                        ? 'Belum ada santri di halaqah ini. Klik + Tempatkan Santri untuk memasukkan anggota.'
                                        : 'Tidak ada santri yang cocok dengan pencarian Anda.'}
                                </div>
                            ) : (
                                <div className="overflow-hidden rounded-lg border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                                    <div className="overflow-x-auto">
                                        <table className="w-full text-left text-xs">
                                            <thead className="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#0B0F17] dark:text-gray-400">
                                                <tr className="border-b border-slate-200 dark:border-gray-800">
                                                    <th className="hidden w-10 px-3.5 py-2.5 text-center sm:table-cell">No</th>
                                                    <th className="px-3.5 py-2.5">Santri / NIS</th>
                                                    <th className="px-3.5 py-2.5">Kelas Formal</th>
                                                    <th className="px-3.5 py-2.5">Total Juz</th>
                                                    <th className="px-3.5 py-2.5">Rincian Hafalan</th>
                                                    <th className="px-3.5 py-2.5 text-right">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                                {filteredAnggota.map((m, idx) => (
                                                    <tr key={m.id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/30">
                                                        <td className="hidden px-3.5 py-2.5 text-center font-mono text-slate-400 sm:table-cell">
                                                            {idx + 1}
                                                        </td>
                                                        <td className="px-3.5 py-2.5">
                                                            <div className="font-semibold text-slate-900 dark:text-white">
                                                                {m.nama_lengkap}
                                                            </div>
                                                            <div className="font-mono text-[10px] text-slate-400 dark:text-gray-500">
                                                                NIS {m.nis}
                                                            </div>
                                                        </td>
                                                        <td className="px-3.5 py-2.5 whitespace-nowrap">
                                                            <span className="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700 dark:bg-gray-800 dark:text-gray-300">
                                                                {m.kelas_label}
                                                            </span>
                                                        </td>
                                                        <td className="px-3.5 py-2.5 font-mono font-semibold whitespace-nowrap text-emerald-700 dark:text-emerald-400">
                                                            {m.profil.total_hafalan_juz} Juz
                                                        </td>
                                                        <td className="px-3.5 py-2.5 text-slate-600 dark:text-gray-300">
                                                            {m.profil.rincian_hafalan || '-'}
                                                        </td>
                                                        <td className="px-3.5 py-2.5 text-right whitespace-nowrap">
                                                            <div className="inline-flex gap-1.5">
                                                                <button
                                                                    type="button"
                                                                    onClick={() => openEditProfil(m)}
                                                                    className="rounded border border-slate-200 px-2.5 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-100 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800"
                                                                >
                                                                    Profil Hafalan
                                                                </button>
                                                                <button
                                                                    type="button"
                                                                    onClick={() => setRemovingMember(m)}
                                                                    className="rounded border border-rose-200 px-2.5 py-1 text-[11px] font-medium text-rose-700 hover:bg-rose-50 dark:border-rose-900/60 dark:text-rose-400"
                                                                >
                                                                    Keluarkan
                                                                </button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            )}
                        </div>
                    ) : (
                        /* Tab 2: Impor Data Excel / CSV */
                        <div className="space-y-4">
                            <section className="rounded-lg border border-slate-200 bg-white p-4 dark:border-[#1F2937] dark:bg-[#111827]">
                                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <h2 className="text-sm font-semibold text-slate-900 dark:text-white">
                                            Impor Penempatan Halaqah &amp; Hafalan Santri
                                        </h2>
                                        <p className="text-xs text-slate-500 dark:text-gray-400">
                                            Unggah berkas .xlsx atau .csv. Sistem akan mencocokkan data santri, Mustawa, dan pembimbing untuk ditinjau sebelum disimpan.
                                        </p>
                                    </div>
                                    <a
                                        href={appUrl('/tahfidz/impor/template')}
                                        className="inline-flex h-8 shrink-0 items-center rounded-md border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-200"
                                    >
                                        Unduh Template (.xlsx)
                                    </a>
                                </div>

                                <form onSubmit={handlePreviewImport} className="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center">
                                    <input
                                        type="file"
                                        accept=".xlsx,.csv"
                                        onChange={(e) => setImportFile(e.target.files?.[0] ?? null)}
                                        className="block w-full max-w-md rounded-lg border border-slate-200 bg-white p-1.5 text-xs text-slate-700 file:mr-3 file:rounded file:border-0 file:bg-slate-100 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-slate-700 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-200"
                                    />
                                    <button
                                        type="submit"
                                        disabled={importLoading}
                                        className="inline-flex h-9 items-center rounded-lg bg-[#059669] px-4 text-xs font-semibold text-white hover:bg-[#047857] disabled:opacity-50"
                                    >
                                        {importLoading ? 'Memproses...' : 'Pratinjau & Cocokkan Nama'}
                                    </button>
                                </form>

                                {importError && (
                                    <div className="mt-3 rounded-lg border border-rose-200 bg-rose-50 p-2.5 text-xs text-rose-700 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300">
                                        {importError}
                                    </div>
                                )}
                            </section>

                            {importPreview && (
                                <section className="rounded-lg border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                                    <div className="flex flex-col gap-2 border-b border-slate-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between dark:border-gray-800">
                                        <div className="flex flex-wrap items-center gap-2 text-xs">
                                            <span className="font-semibold text-slate-900 dark:text-white">
                                                Hasil Pencocokan ({importPreview.total} baris):
                                            </span>
                                            <span className="rounded bg-emerald-50 px-2 py-0.5 font-medium text-emerald-700">
                                                Cocok: {importPreview.matched}
                                            </span>
                                            <span className="rounded bg-amber-50 px-2 py-0.5 font-medium text-amber-700">
                                                Saran Mirip: {importPreview.suggested}
                                            </span>
                                            <span className="rounded bg-rose-50 px-2 py-0.5 font-medium text-rose-700">
                                                Belum Cocok: {importPreview.unmatched}
                                            </span>
                                        </div>

                                        <button
                                            type="button"
                                            disabled={importCommitting}
                                            onClick={handleCommitImport}
                                            className="inline-flex h-8 items-center rounded-md bg-slate-900 px-3 text-xs font-semibold text-white hover:bg-slate-800 disabled:opacity-50 dark:bg-emerald-600 dark:hover:bg-emerald-500"
                                        >
                                            {importCommitting ? 'Menyimpan...' : 'Simpan Hasil Impor'}
                                        </button>
                                    </div>

                                    <div className="overflow-x-auto">
                                        <table className="w-full text-left text-xs">
                                            <thead className="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#0B0F17] dark:text-gray-400">
                                                <tr className="border-b border-slate-200 dark:border-gray-800">
                                                    <th className="px-3 py-2">Nama pada Berkas</th>
                                                    <th className="px-3 py-2">Status</th>
                                                    <th className="px-3 py-2">Santri Aplikasi (NIS)</th>
                                                    <th className="px-3 py-2">Mustawa</th>
                                                    <th className="px-3 py-2">Pembimbing</th>
                                                    <th className="px-3 py-2">Hafalan</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                                {importRows.map((row, idx) => (
                                                    <tr key={`${row.row_number}-${idx}`}>
                                                        <td className="px-3 py-2">
                                                            <div className="font-semibold text-slate-900 dark:text-white">{row.nama_sheet}</div>
                                                            <div className="text-[10px] text-slate-400">
                                                                {row.jenis_kelamin === 'P' ? 'Banat' : 'Banin'} · Kelas {row.kelas_sheet || '-'}
                                                            </div>
                                                        </td>
                                                        <td className="px-3 py-2 whitespace-nowrap">
                                                            <span
                                                                className={`rounded px-1.5 py-0.5 text-[10px] font-semibold ${
                                                                    row.match_status === 'matched'
                                                                        ? 'bg-emerald-50 text-emerald-700'
                                                                        : row.match_status === 'suggested'
                                                                          ? 'bg-amber-50 text-amber-700'
                                                                          : 'bg-rose-50 text-rose-700'
                                                                }`}
                                                            >
                                                                {row.match_status === 'matched'
                                                                    ? 'Cocok'
                                                                    : row.match_status === 'suggested'
                                                                      ? 'Mirip'
                                                                      : 'Belum Cocok'}{' '}
                                                                ({row.similarity}%)
                                                            </span>
                                                        </td>
                                                        <td className="px-3 py-2">
                                                            <select
                                                                value={row.santri_id ? String(row.santri_id) : ''}
                                                                onChange={(e) => updateImportRow(idx, 'santri_id', e.target.value)}
                                                                className="h-8 w-56 rounded border border-slate-200 bg-white px-2 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                            >
                                                                <option value="">-- Lewati baris ini --</option>
                                                                {santriOptions.map((s) => (
                                                                    <option key={s.id} value={String(s.id)}>
                                                                        {s.nis} — {s.nama_lengkap}
                                                                    </option>
                                                                ))}
                                                            </select>
                                                        </td>
                                                        <td className="px-3 py-2">
                                                            <select
                                                                value={row.mustawa_id ? String(row.mustawa_id) : ''}
                                                                onChange={(e) => updateImportRow(idx, 'mustawa_id', e.target.value)}
                                                                className="h-8 w-40 rounded border border-slate-200 bg-white px-2 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                            >
                                                                <option value="">-- Pilih Mustawa --</option>
                                                                {mustawas.map((m) => (
                                                                    <option key={m.id} value={String(m.id)}>
                                                                        {m.nama}
                                                                    </option>
                                                                ))}
                                                            </select>
                                                        </td>
                                                        <td className="px-3 py-2">
                                                            <select
                                                                value={row.muhaffizh_id ? String(row.muhaffizh_id) : ''}
                                                                onChange={(e) => updateImportRow(idx, 'muhaffizh_id', e.target.value)}
                                                                className="h-8 w-44 rounded border border-slate-200 bg-white px-2 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                            >
                                                                <option value="">-- Belum ditetapkan --</option>
                                                                {asatidzOptions.map((u) => (
                                                                    <option key={u.id} value={String(u.id)}>
                                                                        {u.nama_lengkap}
                                                                    </option>
                                                                ))}
                                                            </select>
                                                        </td>
                                                        <td className="px-3 py-2 font-mono text-[11px] text-slate-600 dark:text-gray-300">
                                                            {row.total_hafalan_juz} Juz
                                                            {row.rincian_hafalan ? ` (${row.rincian_hafalan})` : ''}
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                </section>
                            )}
                        </div>
                    )}
                </div>
            </ZenithShell>

            {/* Modal Create / Edit Halaqah */}
            <ModalDialog
                open={halaqahModalOpen}
                onClose={() => setHalaqahModalOpen(false)}
                title={editingHalaqah ? 'Edit Kelompok Halaqah' : 'Tambah Kelompok Halaqah'}
                maxWidthClass="max-w-lg"
            >
                <form ref={halaqahFormRef} onSubmit={handleSaveHalaqah} className="space-y-3">
                    <FormErrorAlert errors={halaqahForm.errors} />

                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label htmlFor="hq-mustawa" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Jenjang Mustawa
                            </label>
                            <select
                                id="hq-mustawa"
                                value={halaqahForm.data.mustawa_id}
                                onChange={(e) => halaqahForm.setData('mustawa_id', e.target.value)}
                                className={`mt-1 h-9 w-full rounded-lg border bg-white px-3 text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(halaqahForm.errors.mustawa_id))}`}
                            >
                                {mustawas.map((m) => (
                                    <option key={m.id} value={String(m.id)}>
                                        {m.nama}
                                    </option>
                                ))}
                            </select>
                            <FieldError message={halaqahForm.errors.mustawa_id} />
                        </div>

                        <div>
                            <label htmlFor="hq-jk" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Kelompok Banin / Banat
                            </label>
                            <select
                                id="hq-jk"
                                value={halaqahForm.data.jenis_kelamin}
                                onChange={(e) => halaqahForm.setData('jenis_kelamin', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            >
                                <option value="L">Banin (Putra)</option>
                                <option value="P">Banat (Putri)</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label htmlFor="hq-nama" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Nama Halaqah
                        </label>
                        <input
                            id="hq-nama"
                            type="text"
                            placeholder="Contoh: Halaqah Ust. Syukron - Mustawa II"
                            value={halaqahForm.data.nama_halaqah}
                            onChange={(e) => halaqahForm.setData('nama_halaqah', e.target.value)}
                            className={`mt-1 h-9 w-full rounded-lg border bg-white px-3 text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(halaqahForm.errors.nama_halaqah))}`}
                        />
                        <FieldError message={halaqahForm.errors.nama_halaqah} />
                    </div>

                    <div>
                        <label htmlFor="hq-muhaffizh" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Muhaffizh / Musyrifah Pembimbing
                        </label>
                        <select
                            id="hq-muhaffizh"
                            value={halaqahForm.data.muhaffizh_id}
                            onChange={(e) => halaqahForm.setData('muhaffizh_id', e.target.value)}
                            className="mt-1 h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        >
                            <option value="">-- Belum ditetapkan --</option>
                            {asatidzOptions.map((u) => (
                                <option key={u.id} value={String(u.id)}>
                                    {u.nama_lengkap}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            onClick={() => setHalaqahModalOpen(false)}
                            className="h-9 rounded-lg border border-slate-200 px-3 text-xs font-medium text-slate-700 dark:border-gray-700 dark:text-gray-200"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={halaqahForm.processing}
                            className="h-9 rounded-lg bg-[#059669] px-4 text-xs font-semibold text-white hover:bg-[#047857] disabled:opacity-50"
                        >
                            {halaqahForm.processing ? 'Menyimpan...' : 'Simpan Halaqah'}
                        </button>
                    </div>
                </form>
            </ModalDialog>

            {/* Modal Assign Santri */}
            <ModalDialog
                open={assignModalOpen}
                onClose={() => setAssignModalOpen(false)}
                title={`Tempatkan Santri ke ${activeHalaqah?.nama_halaqah ?? ''}`}
                maxWidthClass="max-w-xl"
            >
                <form onSubmit={handleAssignSubmit} className="space-y-3">
                    {assignError && (
                        <div className="rounded border border-rose-200 bg-rose-50 p-2 text-xs text-rose-700">
                            {assignError}
                        </div>
                    )}

                    <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <input
                            type="text"
                            placeholder="Cari nama atau NIS santri..."
                            value={assignSearch}
                            onChange={(e) => setAssignSearch(e.target.value)}
                            className="h-9 flex-1 rounded-lg border border-slate-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        />
                        <label className="inline-flex items-center gap-1.5 text-xs text-slate-600 dark:text-gray-300">
                            <input
                                type="checkbox"
                                checked={assignOnlyUnplaced}
                                onChange={(e) => setAssignOnlyUnplaced(e.target.checked)}
                                className="rounded border-slate-300 text-emerald-600"
                            />
                            <span>Hanya yang belum punya halaqah</span>
                        </label>
                    </div>

                    <div className="max-h-72 overflow-y-auto rounded-lg border border-slate-200 divide-y divide-slate-100 dark:border-gray-700 dark:divide-gray-800">
                        {candidateSantris.length === 0 ? (
                            <div className="p-4 text-center text-xs text-slate-500">
                                Tidak ada kandidat santri yang cocok.
                            </div>
                        ) : (
                            candidateSantris.map((s) => (
                                <label
                                    key={s.id}
                                    className="flex cursor-pointer items-center justify-between px-3 py-2 text-xs hover:bg-slate-50 dark:hover:bg-gray-800/40"
                                >
                                    <div className="flex items-center gap-2.5">
                                        <input
                                            type="checkbox"
                                            checked={selectedSantriIds.includes(s.id)}
                                            onChange={() => toggleSantriPick(s.id)}
                                            className="rounded border-slate-300 text-emerald-600"
                                        />
                                        <div>
                                            <div className="font-semibold text-slate-900 dark:text-white">{s.nama_lengkap}</div>
                                            <div className="text-[10px] text-slate-400">
                                                NIS {s.nis} · {s.kelas_label}
                                            </div>
                                        </div>
                                    </div>
                                    {s.halaqah_aktif_nama && (
                                        <span className="rounded bg-amber-50 px-1.5 py-0.5 text-[10px] text-amber-700">
                                            Pindah dari: {s.halaqah_aktif_nama}
                                        </span>
                                    )}
                                </label>
                            ))
                        )}
                    </div>

                    <div className="flex items-center justify-between pt-2">
                        <span className="text-xs text-slate-500">
                            Dipilih: <strong>{selectedSantriIds.length}</strong> santri
                        </span>
                        <div className="flex gap-2">
                            <button
                                type="button"
                                onClick={() => setAssignModalOpen(false)}
                                className="h-9 rounded-lg border border-slate-200 px-3 text-xs font-medium text-slate-700 dark:border-gray-700 dark:text-gray-200"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                disabled={assignSubmitting || selectedSantriIds.length === 0}
                                className="h-9 rounded-lg bg-[#059669] px-4 text-xs font-semibold text-white hover:bg-[#047857] disabled:opacity-50"
                            >
                                {assignSubmitting ? 'Menyimpan...' : 'Tempatkan ke Halaqah'}
                            </button>
                        </div>
                    </div>
                </form>
            </ModalDialog>

            {/* Modal Edit Profil Hafalan */}
            <ModalDialog
                open={Boolean(profilModalSantri)}
                onClose={() => setProfilModalSantri(null)}
                title={`Profil Hafalan — ${profilModalSantri?.nama_lengkap ?? ''}`}
                maxWidthClass="max-w-lg"
            >
                <form onSubmit={handleSaveProfil} className="space-y-3">
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Total Hafalan (Juz)
                            </label>
                            <input
                                type="number"
                                step="0.5"
                                min="0"
                                max="30"
                                value={profilForm.data.total_hafalan_juz}
                                onChange={(e) => profilForm.setData('total_hafalan_juz', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-200 bg-white px-3 font-mono text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                        </div>
                        <div>
                            <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Juz Saat Ini (1–30)
                            </label>
                            <input
                                type="number"
                                min="1"
                                max="30"
                                value={profilForm.data.juz_saat_ini}
                                onChange={(e) => profilForm.setData('juz_saat_ini', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-200 bg-white px-3 font-mono text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                        </div>
                        <div>
                            <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Halaman Saat Ini
                            </label>
                            <input
                                type="number"
                                min="1"
                                max="604"
                                value={profilForm.data.halaman_saat_ini}
                                onChange={(e) => profilForm.setData('halaman_saat_ini', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-200 bg-white px-3 font-mono text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                        </div>
                    </div>

                    <div>
                        <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Rincian Juz Terhafal
                        </label>
                        <input
                            type="text"
                            placeholder="Contoh: 30, 29, 1-11"
                            value={profilForm.data.rincian_hafalan}
                            onChange={(e) => profilForm.setData('rincian_hafalan', e.target.value)}
                            className="mt-1 h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        />
                    </div>

                    <label className="flex items-center gap-2 text-xs text-slate-700 dark:text-gray-300">
                        <input
                            type="checkbox"
                            checked={profilForm.data.is_khatam}
                            onChange={(e) => profilForm.setData('is_khatam', e.target.checked)}
                            className="rounded border-slate-300 text-emerald-600"
                        />
                        <span>Sudah Khatam 30 Juz</span>
                    </label>

                    <div>
                        <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Catatan Umum Muhaffizh
                        </label>
                        <textarea
                            rows={2}
                            value={profilForm.data.catatan_umum}
                            onChange={(e) => profilForm.setData('catatan_umum', e.target.value)}
                            className="mt-1 w-full rounded-lg border border-slate-200 bg-white p-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        />
                    </div>

                    <div className="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            onClick={() => setProfilModalSantri(null)}
                            className="h-9 rounded-lg border border-slate-200 px-3 text-xs font-medium text-slate-700 dark:border-gray-700 dark:text-gray-200"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={profilForm.processing}
                            className="h-9 rounded-lg bg-[#059669] px-4 text-xs font-semibold text-white hover:bg-[#047857] disabled:opacity-50"
                        >
                            {profilForm.processing ? 'Menyimpan...' : 'Simpan Profil'}
                        </button>
                    </div>
                </form>
            </ModalDialog>

            {/* Konfirmasi Hapus Halaqah */}
            <ModalDialog
                open={Boolean(deletingHalaqah)}
                onClose={() => setDeletingHalaqah(null)}
                title="Hapus Halaqah?"
                maxWidthClass="max-w-md"
            >
                <p className="text-xs text-slate-600 dark:text-gray-300">
                    Anda yakin ingin menghapus halaqah <strong>{deletingHalaqah?.nama_halaqah}</strong>?
                </p>
                <div className="mt-4 flex justify-end gap-2">
                    <button
                        type="button"
                        onClick={() => setDeletingHalaqah(null)}
                        className="h-8 rounded border border-slate-200 px-3 text-xs font-medium text-slate-700 dark:border-gray-700 dark:text-gray-200"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        onClick={handleDeleteHalaqah}
                        className="h-8 rounded bg-rose-600 px-3 text-xs font-semibold text-white hover:bg-rose-700"
                    >
                        Ya, Hapus
                    </button>
                </div>
            </ModalDialog>

            {/* Konfirmasi Keluarkan Santri */}
            <ModalDialog
                open={Boolean(removingMember)}
                onClose={() => setRemovingMember(null)}
                title="Keluarkan Santri dari Halaqah?"
                maxWidthClass="max-w-md"
            >
                <p className="text-xs text-slate-600 dark:text-gray-300">
                    Keluarkan <strong>{removingMember?.nama_lengkap}</strong> dari {activeHalaqah?.nama_halaqah}?
                </p>
                <div className="mt-4 flex justify-end gap-2">
                    <button
                        type="button"
                        onClick={() => setRemovingMember(null)}
                        className="h-8 rounded border border-slate-200 px-3 text-xs font-medium text-slate-700 dark:border-gray-700 dark:text-gray-200"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        onClick={handleRemoveMember}
                        className="h-8 rounded bg-rose-600 px-3 text-xs font-semibold text-white hover:bg-rose-700"
                    >
                        Keluarkan
                    </button>
                </div>
            </ModalDialog>
        </>
    );
}
