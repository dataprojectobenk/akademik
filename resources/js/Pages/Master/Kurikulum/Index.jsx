// resources/js/Pages/Master/Kurikulum/Index.jsx
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useRef, useState } from 'react';
import {
    FieldError,
    FormErrorAlert,
    fieldBorderClass,
    scrollToFirstFormError,
} from '../../../Components/FormErrorFeedback';
import ModalDialog from '../../../Components/ModalDialog';
import SearchableSelect from '../../../Components/SearchableSelect';
import ZenithShell from '../../../Components/ZenithShell';
import { appUrl } from '../../../lib/url';

const STATUS_MAPEL_LABEL = {
    belum_mulai: 'Belum Mulai',
    proses: 'Proses',
    selesai: 'Selesai',
    terkunci: 'Terkunci',
};

const LEMBAGA_FIELD_IDS = {
    nama_mahad: 'lb-nama',
    kota: 'lb-kota',
    mudir_aktif_id: 'lb-mudir',
    alamat: 'lb-alamat',
    bobot_uh_default: 'lb-uh',
    bobot_pts_default: 'lb-pts',
    bobot_pas_default: 'lb-pas',
    jp_per_hari: 'lb-jp-hari',
    ambang_jp_tidak_masuk: 'lb-ambang-jp',
};

const PERIODE_FIELD_IDS = {
    tahun_mulai: 'pm-mulai',
    tahun_selesai: 'pm-selesai',
    semester_nama: 'pm-sem',
    titimangsa_raport: 'pm-titi',
    kota_titimangsa: 'pm-kota',
};

const SEMESTER_META_FIELD_IDS = {
    titimangsa_raport: 'sm-titi',
    kota_titimangsa: 'sm-kota',
    mudir_nama_snapshot: 'sm-mudir',
};

const MAPEL_FIELD_IDS = {
    kode: 'mp-kode',
    nama: 'mp-nama',
    kategori: 'mp-kat',
};

const EKSKUL_FIELD_IDS = {
    nama: 'ek-nama',
    pembina_id: 'ek-pembina',
};

export default function KurikulumIndex({
    lembaga = null,
    tahunAjarans = [],
    selectedSemester = null,
    sourceCloneSemesters = [],
    selectedKelasId = null,
    kelasList = [],
    mataPelajarans = [],
    ekstrakurikulers = [],
    asatidzOptions = [],
    periodeAktif = null,
}) {
    const { auth } = usePage().props;
    const user = auth?.user;

    const [activeTab, setActiveTab] = useState('rombel');
    const [activeKelasId, setActiveKelasId] = useState(selectedKelasId ?? kelasList[0]?.id ?? null);

    const activeKelas = useMemo(
        () => kelasList.find((k) => Number(k.id) === Number(activeKelasId)) ?? kelasList[0] ?? null,
        [kelasList, activeKelasId],
    );

    const [plottingRows, setPlottingRows] = useState(() => activeKelas?.mapels ?? []);
    const [plottingSaving, setPlottingSaving] = useState(false);

    useEffect(() => {
        setPlottingRows(activeKelas?.mapels ?? []);
    }, [activeKelas]);

    // Modals state
    const [selectMapelModalOpen, setSelectMapelModalOpen] = useState(false);
    const [cloneMapelModalOpen, setCloneMapelModalOpen] = useState(false);
    const [detachingId, setDetachingId] = useState(null);
    const [periodeModalOpen, setPeriodeModalOpen] = useState(false);
    const [editingSemester, setEditingSemester] = useState(null);
    const [mapelModalOpen, setMapelModalOpen] = useState(false);
    const [editingMapel, setEditingMapel] = useState(null);
    const [ekskulModalOpen, setEkskulModalOpen] = useState(false);
    const [editingEkskul, setEditingEkskul] = useState(null);

    const lembagaFormRef = useRef(null);
    const selectMapelFormRef = useRef(null);
    const periodeFormRef = useRef(null);
    const semesterMetaFormRef = useRef(null);
    const mapelFormRef = useRef(null);
    const ekskulFormRef = useRef(null);

    const lembagaForm = useForm({
        nama_mahad: lembaga?.nama_mahad ?? 'Mafatih Purwakarta',
        kota: lembaga?.kota ?? 'Purwakarta',
        alamat: lembaga?.alamat ?? '',
        mudir_aktif_id: lembaga?.mudir_aktif_id ? String(lembaga.mudir_aktif_id) : '',
        bobot_uh_default: lembaga?.bobot_uh_default ?? 40,
        bobot_pts_default: lembaga?.bobot_pts_default ?? 30,
        bobot_pas_default: lembaga?.bobot_pas_default ?? 30,
        jp_per_hari: lembaga?.jp_per_hari ?? 6,
        ambang_jp_tidak_masuk: lembaga?.ambang_jp_tidak_masuk ?? 4,
        kbm_terlambat_dihitung_hadir: lembaga?.kbm_terlambat_dihitung_hadir ?? true,
    });

    const selectMapelForm = useForm({
        semester_id: selectedSemester?.id ?? '',
        mata_pelajaran_ids: [],
    });

    const defaultSourceCloneSem = useMemo(() => {
        if (!sourceCloneSemesters.length) return '';
        const sameTaGanjil = sourceCloneSemesters.find(
            (s) => Number(s.tahun_ajaran_id) === Number(selectedSemester?.tahun_ajaran_id) && Number(s.kode_angka) === 1,
        );
        return String((sameTaGanjil ?? sourceCloneSemesters[0]).id);
    }, [sourceCloneSemesters, selectedSemester]);

    const cloneMapelForm = useForm({
        source_semester_id: defaultSourceCloneSem,
        kelas_id: '',
        sync_unstarted: false,
    });

    const periodeForm = useForm({
        tahun_mulai: new Date().getFullYear(),
        tahun_selesai: new Date().getFullYear() + 1,
        semester_nama: 'Ganjil',
        titimangsa_raport: '',
        kota_titimangsa: lembaga?.kota ?? 'Purwakarta',
        set_active: true,
        clone_rombel: false,
        source_tahun_ajaran_id: tahunAjarans[0]?.id ? String(tahunAjarans[0].id) : '',
        auto_clone_from_ganjil: true,
    });

    const semesterMetaForm = useForm({
        titimangsa_raport: '',
        kota_titimangsa: 'Purwakarta',
        mudir_nama_snapshot: '',
        is_locked: false,
    });

    const mapelForm = useForm({
        kode: '',
        nama: '',
        kategori: 'pokok',
        is_active: true,
    });

    const ekskulForm = useForm({
        nama: '',
        pembina_id: '',
        is_active: true,
    });

    const pengajarList = useMemo(
        () => asatidzOptions.filter((u) => u.is_pengajar),
        [asatidzOptions],
    );

    const handlePlottingField = (id, field, value) => {
        setPlottingRows((prev) =>
            prev.map((row) => (row.id === id ? { ...row, [field]: value } : row)),
        );
    };

    const hasInvalidBobot = useMemo(
        () =>
            plottingRows.some(
                (row) => Number(row.bobot_uh) + Number(row.bobot_pts) + Number(row.bobot_pas) !== 100,
            ),
        [plottingRows],
    );

    const handleSavePlotting = (e) => {
        e.preventDefault();
        if (!activeKelas || hasInvalidBobot) {
            return;
        }
        setPlottingSaving(true);
        router.put(
            appUrl(`/kurikulum/kelas/${activeKelas.id}/mapel`),
            {
                items: plottingRows.map((row) => ({
                    id: row.id,
                    guru_pengampu_id: row.guru_pengampu_id ? Number(row.guru_pengampu_id) : null,
                    kkm: Number(row.kkm),
                    bobot_uh: Number(row.bobot_uh),
                    bobot_pts: Number(row.bobot_pts),
                    bobot_pas: Number(row.bobot_pas),
                    urutan: Number(row.urutan),
                })),
            },
            {
                preserveScroll: true,
                onFinish: () => setPlottingSaving(false),
            },
        );
    };

    const attachedMapelIds = useMemo(
        () => new Set(plottingRows.map((row) => Number(row.mata_pelajaran_id))),
        [plottingRows],
    );

    const availableMapelsToAdd = useMemo(
        () => mataPelajarans.filter((m) => m.is_active && !attachedMapelIds.has(Number(m.id))),
        [mataPelajarans, attachedMapelIds],
    );

    const openSelectMapelModal = () => {
        if (!activeKelas) {
            return;
        }
        selectMapelForm.clearErrors();
        selectMapelForm.setData({
            semester_id: selectedSemester?.id ?? '',
            mata_pelajaran_ids: [],
        });
        setSelectMapelModalOpen(true);
    };

    const openCloneMapelModal = () => {
        cloneMapelForm.clearErrors();
        cloneMapelForm.setData({
            source_semester_id: defaultSourceCloneSem,
            kelas_id: '',
            sync_unstarted: false,
        });
        setCloneMapelModalOpen(true);
    };

    const submitCloneMapel = (e) => {
        e.preventDefault();
        if (!selectedSemester) return;
        cloneMapelForm.post(appUrl(`/kurikulum/semester/${selectedSemester.id}/clone-mapel`), {
            preserveScroll: true,
            onSuccess: () => setCloneMapelModalOpen(false),
        });
    };

    const toggleSelectMapelId = (mapelId) => {
        const idNum = Number(mapelId);
        const current = selectMapelForm.data.mata_pelajaran_ids ?? [];
        if (current.includes(idNum)) {
            selectMapelForm.setData(
                'mata_pelajaran_ids',
                current.filter((id) => id !== idNum),
            );
        } else {
            selectMapelForm.setData('mata_pelajaran_ids', [...current, idNum]);
        }
    };

    const submitSelectMapel = (e) => {
        e.preventDefault();
        if (!activeKelas) {
            return;
        }
        selectMapelForm.post(appUrl(`/kurikulum/kelas/${activeKelas.id}/sync-mapel`), {
            preserveScroll: true,
            onSuccess: () => setSelectMapelModalOpen(false),
            onError: (errors) => scrollToFirstFormError(errors, selectMapelFormRef, { mata_pelajaran_ids: 'sm-mapel-list' }),
        });
    };

    const handleDetachMapel = (row) => {
        if (!activeKelas || detachingId !== null) {
            return;
        }
        router.delete(appUrl(`/kurikulum/kelas/${activeKelas.id}/mapel/${row.id}`), {
            preserveScroll: true,
            onStart: () => setDetachingId(row.id),
            onFinish: () => setDetachingId(null),
        });
    };

    const openEditSemester = (sem) => {
        setEditingSemester(sem);
        semesterMetaForm.clearErrors();
        semesterMetaForm.setData({
            titimangsa_raport: sem.titimangsa_raport ?? '',
            kota_titimangsa: sem.kota_titimangsa ?? 'Purwakarta',
            mudir_nama_snapshot: sem.mudir_nama_snapshot ?? '',
            is_locked: Boolean(sem.is_locked),
        });
    };

    const openCreateMapel = () => {
        setEditingMapel(null);
        mapelForm.clearErrors();
        mapelForm.setData({ kode: '', nama: '', kategori: 'pokok', is_active: true });
        setMapelModalOpen(true);
    };

    const openEditMapel = (m) => {
        setEditingMapel(m);
        mapelForm.clearErrors();
        mapelForm.setData({
            kode: m.kode ?? '',
            nama: m.nama,
            kategori: m.kategori,
            is_active: Boolean(m.is_active),
        });
        setMapelModalOpen(true);
    };

    const openCreateEkskul = () => {
        setEditingEkskul(null);
        ekskulForm.clearErrors();
        ekskulForm.setData({ nama: '', pembina_id: '', is_active: true });
        setEkskulModalOpen(true);
    };

    const openEditEkskul = (ek) => {
        setEditingEkskul(ek);
        ekskulForm.clearErrors();
        ekskulForm.setData({
            nama: ek.nama,
            pembina_id: ek.pembina_id ? String(ek.pembina_id) : '',
            is_active: Boolean(ek.is_active),
        });
        setEkskulModalOpen(true);
    };

    const lembagaBobotTotal =
        Number(lembagaForm.data.bobot_uh_default) +
        Number(lembagaForm.data.bobot_pts_default) +
        Number(lembagaForm.data.bobot_pas_default);

    return (
        <>
            <Head title="Kurikulum, Rombel & KKM" />

            <ZenithShell
                activeNav="kurikulum"
                user={user}
                periodeLabel={
                    periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum Ada Periode'
                }
            >
                <div className="mx-auto max-w-7xl space-y-4">
                    {/* Compact Page Header */}
                    <div className="flex items-center justify-between gap-2">
                        <div className="min-w-0">
                            <h1 className="truncate text-lg font-bold tracking-tight text-slate-900 sm:text-xl dark:text-white">
                                Kurikulum &amp; Plotting Mapel
                            </h1>
                            <p className="mt-0.5 hidden text-xs text-slate-500 sm:block dark:text-gray-400">
                                Pilih mapel per kelas, plot guru pengampu, KKM, periode aktif, serta master mapel &amp; ekskul.
                            </p>
                        </div>

                        <Link
                            href={appUrl('/rombel')}
                            className="inline-flex h-9 shrink-0 items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold whitespace-nowrap text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200 dark:hover:bg-gray-800"
                        >
                            <span className="sm:hidden">Rombel &amp; Wali</span>
                            <span className="hidden sm:inline">Rombel &amp; Wali Kelas &rarr;</span>
                        </Link>
                    </div>

                    {/* Compact Tabs */}
                    <div
                        role="tablist"
                        aria-label="Bagian Pengaturan Kurikulum"
                        className="flex flex-wrap items-center gap-1 border-b border-slate-200 dark:border-[#1F2937]"
                    >
                        {[
                            { id: 'rombel', label: 'Plotting Mapel' },
                            { id: 'periode', label: 'Periode & Lembaga' },
                            { id: 'master-mapel', label: 'Mapel & Ekskul' },
                        ].map((tab) => {
                            const selected = activeTab === tab.id;
                            return (
                                <button
                                    key={tab.id}
                                    type="button"
                                    role="tab"
                                    id={`tab-${tab.id}`}
                                    aria-selected={selected}
                                    onClick={() => setActiveTab(tab.id)}
                                    className={`relative px-3 py-2 text-xs font-semibold transition-colors ${
                                        selected
                                            ? 'text-emerald-700 after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:bg-emerald-600 dark:text-emerald-400 dark:after:bg-emerald-400'
                                            : 'text-slate-500 hover:text-slate-800 dark:text-gray-400 dark:hover:text-gray-200'
                                    }`}
                                >
                                    {tab.label}
                                </button>
                            );
                        })}
                    </div>

                    {/* TAB 1: Plotting Mapel Kelas */}
                    <div role="tabpanel" aria-labelledby="tab-rombel" hidden={activeTab !== 'rombel'}>
                        {kelasList.length === 0 ? (
                            <div className="rounded-xl border border-slate-200 bg-white p-8 text-center dark:border-[#1F2937] dark:bg-[#111827]">
                                <p className="text-xs text-slate-500 dark:text-gray-400">
                                    Belum ada kelas/rombel untuk periode{' '}
                                    <span className="font-semibold text-slate-700 dark:text-gray-200">
                                        {selectedSemester ? `${selectedSemester.tahun_ajaran} (${selectedSemester.nama})` : 'berjalan'}
                                    </span>.
                                </p>
                                <Link
                                    href={appUrl('/rombel')}
                                    className="mt-3 inline-flex h-9 items-center rounded-lg bg-[#0B1713] px-4 text-xs font-semibold text-white hover:bg-[#162C24] dark:bg-emerald-500 dark:text-slate-950"
                                >
                                    + Buat Kelas &amp; Wali Kelas
                                </Link>
                            </div>
                        ) : (
                            <form
                                onSubmit={handleSavePlotting}
                                className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]"
                            >
                                {/* Integrated Class Selector & Action Bar */}
                                <div className="flex flex-col gap-2.5 border-b border-slate-200 bg-slate-50/60 p-3.5 sm:flex-row sm:items-center sm:justify-between dark:border-[#1F2937] dark:bg-[#0B0F17]/60">
                                    <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-3">
                                        <div className="flex items-center gap-2">
                                            <label htmlFor="kur-sem-select" className="text-xs font-semibold text-slate-700 dark:text-gray-200">
                                                Semester:
                                            </label>
                                            <select
                                                id="kur-sem-select"
                                                value={selectedSemester?.id ? String(selectedSemester.id) : ''}
                                                onChange={(e) =>
                                                    router.get(
                                                        appUrl('/kurikulum'),
                                                        { semester_id: e.target.value },
                                                        { preserveState: true, replace: true },
                                                    )
                                                }
                                                className="h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-medium text-slate-800 dark:border-gray-700 dark:bg-[#111827] dark:text-white"
                                            >
                                                {tahunAjarans.flatMap((ta) =>
                                                    ta.semesters.map((sem) => (
                                                        <option key={sem.id} value={String(sem.id)}>
                                                            {sem.nama} · {ta.nama} {sem.is_active ? '(Aktif)' : ''}
                                                        </option>
                                                    )),
                                                )}
                                            </select>
                                        </div>

                                        <div className="flex items-center gap-2">
                                            <label htmlFor="kur-kelas-select" className="text-xs font-semibold text-slate-700 dark:text-gray-200">
                                                Kelas:
                                            </label>
                                            <select
                                                id="kur-kelas-select"
                                                value={activeKelas ? String(activeKelas.id) : ''}
                                                onChange={(e) => setActiveKelasId(Number(e.target.value))}
                                                className="h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-medium text-slate-800 focus:border-emerald-600 focus-visible:outline-2 focus-visible:outline-emerald-600 sm:min-w-56 dark:border-gray-700 dark:bg-[#111827] dark:text-white"
                                            >
                                                {kelasList.map((k) => (
                                                    <option key={k.id} value={String(k.id)}>
                                                        {k.nama_kelas} ({k.jenis_kelamin === 'P' ? 'Akhwat' : 'Ikhwan'}) · Wali: {k.wali_kelas_nama} ({k.mapels.length} mapel)
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                    </div>

                                    <div className="flex flex-wrap items-center gap-2">
                                        {sourceCloneSemesters.length > 0 && !selectedSemester?.is_locked && (
                                            <button
                                                type="button"
                                                onClick={openCloneMapelModal}
                                                className="inline-flex h-9 items-center rounded-lg border border-emerald-600 bg-emerald-50 px-3 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300"
                                            >
                                                Salin dari Semester...
                                            </button>
                                        )}
                                        <button
                                            type="button"
                                            onClick={openSelectMapelModal}
                                            className="inline-flex h-9 items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200 dark:hover:bg-gray-800"
                                        >
                                            + Pilih Mapel Kelas
                                        </button>
                                        <button
                                            type="submit"
                                            disabled={plottingSaving || hasInvalidBobot || plottingRows.length === 0}
                                            className="inline-flex h-9 items-center rounded-lg bg-[#0B1713] px-4 text-xs font-semibold text-white hover:bg-[#162C24] disabled:opacity-50 dark:bg-emerald-500 dark:text-slate-950"
                                        >
                                            {plottingSaving ? 'Menyimpan...' : 'Simpan Plotting'}
                                        </button>
                                    </div>
                                </div>

                                {hasInvalidBobot && (
                                    <div role="alert" className="border-b border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-300">
                                        Ada mata pelajaran yang jumlah bobotnya (UH + PTS + PAS) belum 100%. Mohon sesuaikan sebelum menyimpan.
                                    </div>
                                )}

                                {plottingRows.length === 0 ? (
                                    <div className="px-4 py-10 text-center text-xs text-slate-400 dark:text-gray-500">
                                        Belum ada mapel dipilih untuk kelas <span className="font-semibold text-slate-600 dark:text-gray-300">{activeKelas?.nama_kelas}</span>.
                                        Klik <span className="font-semibold">&ldquo;+ Pilih Mapel Kelas&rdquo;</span> untuk menambahkan mapel khusus kelas ini.
                                    </div>
                                ) : (
                                    <>
                                        {/* Mobile Compact Cards (< md) */}
                                        <ul className="divide-y divide-slate-100 md:hidden dark:divide-gray-800">
                                            {plottingRows.map((row) => {
                                                const totalBobot = Number(row.bobot_uh) + Number(row.bobot_pts) + Number(row.bobot_pas);
                                                const bobotValid = totalBobot === 100;
                                                return (
                                                    <li key={row.id} className="space-y-2.5 px-3.5 py-3">
                                                        <div className="flex items-start justify-between gap-2">
                                                            <div className="min-w-0">
                                                                <p className="text-xs font-bold text-slate-900 dark:text-white">{row.nama}</p>
                                                                <p className="text-[10px] uppercase text-slate-400 dark:text-gray-500">
                                                                    {row.kode ? `${row.kode} · ` : ''}{row.kategori} · {STATUS_MAPEL_LABEL[row.status_input] ?? row.status_input}
                                                                </p>
                                                            </div>
                                                            <button
                                                                type="button"
                                                                disabled={detachingId === row.id}
                                                                onClick={() => handleDetachMapel(row)}
                                                                className="rounded border border-rose-200 px-2 py-0.5 text-[11px] font-medium text-rose-700 hover:bg-rose-50 disabled:opacity-50 dark:border-rose-900/60 dark:text-rose-400"
                                                            >
                                                                {detachingId === row.id ? '...' : 'Lepas'}
                                                            </button>
                                                        </div>

                                                        <select
                                                            aria-label={`Pengampu ${row.nama}`}
                                                            value={row.guru_pengampu_id ?? ''}
                                                            onChange={(e) => handlePlottingField(row.id, 'guru_pengampu_id', e.target.value)}
                                                            className="h-9 w-full rounded-lg border border-slate-200 bg-white px-2.5 text-xs text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-200"
                                                        >
                                                            <option value="">-- Guru Pengampu Belum Ditetapkan --</option>
                                                            {pengajarList.map((u) => (
                                                                <option key={u.id} value={u.id}>
                                                                    {u.nama_lengkap}
                                                                </option>
                                                            ))}
                                                        </select>

                                                        <div className="grid grid-cols-5 gap-1.5 text-center">
                                                            <div>
                                                                <span className="block text-[10px] text-slate-400">Urut</span>
                                                                <input
                                                                    type="number"
                                                                    min={1}
                                                                    max={100}
                                                                    value={row.urutan}
                                                                    onChange={(e) => handlePlottingField(row.id, 'urutan', e.target.value)}
                                                                    className="mt-0.5 h-8 w-full rounded border border-slate-200 bg-slate-50 px-1 text-center font-mono text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                                />
                                                            </div>
                                                            <div>
                                                                <span className="block text-[10px] text-slate-400">KKM</span>
                                                                <input
                                                                    type="number"
                                                                    min={0}
                                                                    max={100}
                                                                    step="0.5"
                                                                    value={row.kkm}
                                                                    onChange={(e) => handlePlottingField(row.id, 'kkm', e.target.value)}
                                                                    className="mt-0.5 h-8 w-full rounded border border-slate-200 bg-slate-50 px-1 text-center font-mono text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                                />
                                                            </div>
                                                            <div>
                                                                <span className="block text-[10px] text-slate-400">UH%</span>
                                                                <input
                                                                    type="number"
                                                                    min={0}
                                                                    max={100}
                                                                    value={row.bobot_uh}
                                                                    onChange={(e) => handlePlottingField(row.id, 'bobot_uh', e.target.value)}
                                                                    className="mt-0.5 h-8 w-full rounded border border-slate-200 bg-slate-50 px-1 text-center font-mono text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                                />
                                                            </div>
                                                            <div>
                                                                <span className="block text-[10px] text-slate-400">PTS%</span>
                                                                <input
                                                                    type="number"
                                                                    min={0}
                                                                    max={100}
                                                                    value={row.bobot_pts}
                                                                    onChange={(e) => handlePlottingField(row.id, 'bobot_pts', e.target.value)}
                                                                    className="mt-0.5 h-8 w-full rounded border border-slate-200 bg-slate-50 px-1 text-center font-mono text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                                />
                                                            </div>
                                                            <div>
                                                                <span className="block text-[10px] text-slate-400">PAS%</span>
                                                                <input
                                                                    type="number"
                                                                    min={0}
                                                                    max={100}
                                                                    value={row.bobot_pas}
                                                                    onChange={(e) => handlePlottingField(row.id, 'bobot_pas', e.target.value)}
                                                                    className="mt-0.5 h-8 w-full rounded border border-slate-200 bg-slate-50 px-1 text-center font-mono text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                                />
                                                            </div>
                                                        </div>
                                                        <p className={`text-right font-mono text-[11px] font-semibold ${bobotValid ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'}`}>
                                                            Total Bobot: {totalBobot}%
                                                        </p>
                                                    </li>
                                                );
                                            })}
                                        </ul>

                                        {/* Desktop Compact Table (>= md) */}
                                        <div
                                            tabIndex={0}
                                            role="region"
                                            aria-labelledby="plotting-table-caption"
                                            className="hidden overflow-x-auto md:block"
                                        >
                                            <table className="w-full border-collapse text-left text-xs">
                                                <caption id="plotting-table-caption" className="sr-only">
                                                    Plotting guru pengampu dan KKM untuk kelas terpilih
                                                </caption>
                                                <thead className="bg-slate-50 dark:bg-[#0B0F17]">
                                                    <tr className="border-b border-slate-200 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:border-gray-800 dark:text-gray-400">
                                                        <th scope="col" className="px-2.5 py-2.5 w-14 text-center">Urut</th>
                                                        <th scope="col" className="px-3 py-2.5">Mata Pelajaran</th>
                                                        <th scope="col" className="px-3 py-2.5">Guru Pengampu</th>
                                                        <th scope="col" className="px-2 py-2.5 text-center w-20">KKM</th>
                                                        <th scope="col" className="px-2 py-2.5 text-center w-16">UH %</th>
                                                        <th scope="col" className="px-2 py-2.5 text-center w-16">PTS %</th>
                                                        <th scope="col" className="px-2 py-2.5 text-center w-16">PAS %</th>
                                                        <th scope="col" className="px-2 py-2.5 text-center w-16">Total</th>
                                                        <th scope="col" className="px-3 py-2.5 text-right whitespace-nowrap">Status / Aksi</th>
                                                    </tr>
                                                </thead>
                                                <tbody className="divide-y divide-slate-100 text-slate-700 dark:divide-gray-800 dark:text-gray-300">
                                                    {plottingRows.map((row) => {
                                                        const totalBobot = Number(row.bobot_uh) + Number(row.bobot_pts) + Number(row.bobot_pas);
                                                        const bobotValid = totalBobot === 100;
                                                        return (
                                                            <tr key={row.id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                                                <td className="px-2 py-2 text-center">
                                                                    <input
                                                                        type="number"
                                                                        min={1}
                                                                        max={100}
                                                                        aria-label={`Urutan ${row.nama}`}
                                                                        value={row.urutan}
                                                                        onChange={(e) => handlePlottingField(row.id, 'urutan', e.target.value)}
                                                                        className="h-8 w-12 rounded border border-slate-200 bg-slate-50 px-1 text-center font-mono text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                                    />
                                                                </td>
                                                                <td className="px-3 py-2">
                                                                    <div className="font-semibold text-slate-900 dark:text-white">{row.nama}</div>
                                                                    <div className="text-[10px] uppercase text-slate-400 dark:text-gray-500">
                                                                        {row.kode ? `${row.kode} · ` : ''}{row.kategori}
                                                                    </div>
                                                                </td>
                                                                <td className="px-3 py-2">
                                                                    <select
                                                                        aria-label={`Pengampu ${row.nama}`}
                                                                        value={row.guru_pengampu_id ?? ''}
                                                                        onChange={(e) => handlePlottingField(row.id, 'guru_pengampu_id', e.target.value)}
                                                                        className="h-8 w-full min-w-44 rounded border border-slate-200 bg-white px-2 text-xs text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-200"
                                                                    >
                                                                        <option value="">-- Belum ditetapkan --</option>
                                                                        {pengajarList.map((u) => (
                                                                            <option key={u.id} value={u.id}>
                                                                                {u.nama_lengkap}
                                                                            </option>
                                                                        ))}
                                                                    </select>
                                                                </td>
                                                                <td className="px-1.5 py-2 text-center">
                                                                    <input
                                                                        type="number"
                                                                        min={0}
                                                                        max={100}
                                                                        step="0.5"
                                                                        aria-label={`KKM ${row.nama}`}
                                                                        value={row.kkm}
                                                                        onChange={(e) => handlePlottingField(row.id, 'kkm', e.target.value)}
                                                                        className="h-8 w-16 rounded border border-slate-200 bg-slate-50 px-1 text-center font-mono text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                                    />
                                                                </td>
                                                                <td className="px-1.5 py-2 text-center">
                                                                    <input
                                                                        type="number"
                                                                        min={0}
                                                                        max={100}
                                                                        aria-label={`Bobot UH ${row.nama}`}
                                                                        value={row.bobot_uh}
                                                                        onChange={(e) => handlePlottingField(row.id, 'bobot_uh', e.target.value)}
                                                                        className="h-8 w-14 rounded border border-slate-200 bg-slate-50 px-1 text-center font-mono text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                                    />
                                                                </td>
                                                                <td className="px-1.5 py-2 text-center">
                                                                    <input
                                                                        type="number"
                                                                        min={0}
                                                                        max={100}
                                                                        aria-label={`Bobot PTS ${row.nama}`}
                                                                        value={row.bobot_pts}
                                                                        onChange={(e) => handlePlottingField(row.id, 'bobot_pts', e.target.value)}
                                                                        className="h-8 w-14 rounded border border-slate-200 bg-slate-50 px-1 text-center font-mono text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                                    />
                                                                </td>
                                                                <td className="px-1.5 py-2 text-center">
                                                                    <input
                                                                        type="number"
                                                                        min={0}
                                                                        max={100}
                                                                        aria-label={`Bobot PAS ${row.nama}`}
                                                                        value={row.bobot_pas}
                                                                        onChange={(e) => handlePlottingField(row.id, 'bobot_pas', e.target.value)}
                                                                        className="h-8 w-14 rounded border border-slate-200 bg-slate-50 px-1 text-center font-mono text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                                    />
                                                                </td>
                                                                <td className="px-2 py-2 text-center font-mono font-semibold">
                                                                    <span className={bobotValid ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'}>
                                                                        {totalBobot}%
                                                                    </span>
                                                                </td>
                                                                <td className="px-3 py-2 text-right whitespace-nowrap">
                                                                    <div className="inline-flex items-center gap-2">
                                                                        <span className="text-[11px] text-slate-500 dark:text-gray-400">
                                                                            {STATUS_MAPEL_LABEL[row.status_input] ?? row.status_input}
                                                                        </span>
                                                                        <button
                                                                            type="button"
                                                                            disabled={detachingId === row.id}
                                                                            onClick={() => handleDetachMapel(row)}
                                                                            title="Lepas mapel dari kelas ini"
                                                                            className="rounded border border-rose-200 px-2 py-0.5 text-[11px] font-medium text-rose-700 hover:bg-rose-50 disabled:opacity-50 dark:border-rose-900/60 dark:text-rose-400"
                                                                        >
                                                                            {detachingId === row.id ? '...' : 'Lepas'}
                                                                        </button>
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                        );
                                                    })}
                                                </tbody>
                                            </table>
                                        </div>
                                    </>
                                )}
                            </form>
                        )}
                    </div>

                    {/* TAB 2: Periode & Pengaturan Lembaga */}
                    <div role="tabpanel" aria-labelledby="tab-periode" hidden={activeTab !== 'periode'}>
                        <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                            {/* Periode Tahun Ajaran & Semester */}
                            <section className="space-y-4 rounded-xl border border-slate-200 bg-white p-5 lg:col-span-7 dark:border-[#1F2937] dark:bg-[#111827]">
                                <div className="flex items-center justify-between gap-2">
                                    <div>
                                        <h2 className="text-sm font-bold text-slate-900 dark:text-white">
                                            Tahun Ajaran &amp; Semester
                                        </h2>
                                        <p className="text-xs text-slate-500 dark:text-gray-400">
                                            Tetapkan periode aktif dan tanggal titimangsa cetak raport.
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => {
                                            periodeForm.clearErrors();
                                            setPeriodeModalOpen(true);
                                        }}
                                        className="min-h-9 rounded-lg bg-[#0B1713] px-3 text-xs font-semibold text-white hover:bg-[#162C24] dark:bg-emerald-500 dark:text-slate-950"
                                    >
                                        + Periode Baru
                                    </button>
                                </div>

                                <div className="space-y-4">
                                    {tahunAjarans.map((ta) => (
                                        <div key={ta.id} className="rounded-lg border border-slate-200 p-4 dark:border-gray-800">
                                            <div className="flex items-center justify-between">
                                                <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                                                    Tahun Ajaran {ta.nama}
                                                </h3>
                                                {ta.is_active && (
                                                    <span className="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-semibold text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
                                                        Aktif
                                                    </span>
                                                )}
                                            </div>

                                            <div className="mt-3 space-y-2">
                                                {ta.semesters.map((sem) => (
                                                    <div
                                                        key={sem.id}
                                                        className="flex flex-col gap-2 rounded-lg border border-slate-100 bg-slate-50/70 px-3 py-2.5 sm:flex-row sm:items-center sm:justify-between dark:border-gray-800 dark:bg-[#0B0F17]"
                                                    >
                                                        <div>
                                                            <p className="text-xs font-semibold text-slate-800 dark:text-gray-200">
                                                                Semester {sem.nama}
                                                                {sem.is_active && (
                                                                    <span className="ml-2 text-[10px] font-semibold text-emerald-700 dark:text-emerald-400">
                                                                        (Berjalan)
                                                                    </span>
                                                                )}
                                                                {sem.is_locked && (
                                                                    <span className="ml-2 text-[10px] font-semibold text-amber-600">
                                                                        (Terkunci)
                                                                    </span>
                                                                )}
                                                            </p>
                                                            <p className="text-[11px] text-slate-500 dark:text-gray-400">
                                                                Titimangsa: {sem.titimangsa_raport ?? 'Belum diatur'} · {sem.kota_titimangsa}
                                                            </p>
                                                        </div>
                                                        <div className="flex items-center gap-2">
                                                            <button
                                                                type="button"
                                                                onClick={() => openEditSemester(sem)}
                                                                className="rounded border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-300"
                                                            >
                                                                Atur Titimangsa
                                                            </button>
                                                            {!sem.is_active && (
                                                                <button
                                                                    type="button"
                                                                    onClick={() => router.patch(appUrl(`/kurikulum/semester/${sem.id}/activate`))}
                                                                    className="rounded bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700"
                                                                >
                                                                    Aktifkan
                                                                </button>
                                                            )}
                                                        </div>
                                                    </div>
                                                ))}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </section>

                            {/* Pengaturan Lembaga */}
                            <section className="rounded-xl border border-slate-200 bg-white p-5 lg:col-span-5 dark:border-[#1F2937] dark:bg-[#111827]">
                                <h2 className="text-sm font-bold text-slate-900 dark:text-white">
                                    Identitas Lembaga &amp; Bobot Default
                                </h2>
                                <p className="mt-0.5 text-xs text-slate-500 dark:text-gray-400">
                                    Digunakan pada kop raport, pengesahan mudir, dan bobot bawaan rombel baru.
                                </p>

                                <form
                                    ref={lembagaFormRef}
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        lembagaForm.put(appUrl('/kurikulum/lembaga'), {
                                            onError: (errors) => scrollToFirstFormError(errors, lembagaFormRef, LEMBAGA_FIELD_IDS),
                                        });
                                    }}
                                    className="mt-4 space-y-3"
                                >
                                    <div>
                                        <label htmlFor="lb-nama" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                            Nama Ma&apos;had
                                        </label>
                                        <input
                                            id="lb-nama"
                                            type="text"
                                            required
                                            aria-invalid={Boolean(lembagaForm.errors.nama_mahad)}
                                            value={lembagaForm.data.nama_mahad}
                                            onChange={(e) => lembagaForm.setData('nama_mahad', e.target.value)}
                                            className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(lembagaForm.errors.nama_mahad))}`}
                                        />
                                        <FieldError message={lembagaForm.errors.nama_mahad} />
                                    </div>
                                    <div>
                                        <label htmlFor="lb-kota" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                            Kota
                                        </label>
                                        <input
                                            id="lb-kota"
                                            type="text"
                                            required
                                            aria-invalid={Boolean(lembagaForm.errors.kota)}
                                            value={lembagaForm.data.kota}
                                            onChange={(e) => lembagaForm.setData('kota', e.target.value)}
                                            className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(lembagaForm.errors.kota))}`}
                                        />
                                        <FieldError message={lembagaForm.errors.kota} />
                                    </div>
                                    <div>
                                        <label htmlFor="lb-mudir" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                            Mudir Aktif
                                        </label>
                                        <SearchableSelect
                                            id="lb-mudir"
                                            value={lembagaForm.data.mudir_aktif_id}
                                            emptyOptionLabel="-- Pilih Mudir --"
                                            placeholder="Ketik nama mudir..."
                                            heightClass="h-10"
                                            ariaInvalid={Boolean(lembagaForm.errors.mudir_aktif_id)}
                                            hasError={Boolean(lembagaForm.errors.mudir_aktif_id)}
                                            options={asatidzOptions.map((u) => ({
                                                value: String(u.id),
                                                label: u.nama_lengkap,
                                                sublabel: u.niy ?? '',
                                            }))}
                                            onChange={(val) => lembagaForm.setData('mudir_aktif_id', val)}
                                        />
                                        <FieldError message={lembagaForm.errors.mudir_aktif_id} />
                                    </div>
                                    <div>
                                        <label htmlFor="lb-alamat" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                            Alamat Lembaga
                                        </label>
                                        <textarea
                                            id="lb-alamat"
                                            rows={2}
                                            aria-invalid={Boolean(lembagaForm.errors.alamat)}
                                            value={lembagaForm.data.alamat}
                                            onChange={(e) => lembagaForm.setData('alamat', e.target.value)}
                                            className={`mt-1 w-full rounded-lg border bg-white p-2.5 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(lembagaForm.errors.alamat))}`}
                                        />
                                        <FieldError message={lembagaForm.errors.alamat} />
                                    </div>

                                    <div className="grid grid-cols-3 gap-2 pt-1">
                                        <div>
                                            <label htmlFor="lb-uh" className="block text-[11px] font-medium text-slate-700 dark:text-gray-300">
                                                UH 1–4 (%)
                                            </label>
                                            <input
                                                id="lb-uh"
                                                type="number"
                                                min={0}
                                                max={100}
                                                aria-invalid={Boolean(lembagaForm.errors.bobot_uh_default)}
                                                value={lembagaForm.data.bobot_uh_default}
                                                onChange={(e) => lembagaForm.setData('bobot_uh_default', e.target.value)}
                                                className={`mt-1 h-9 w-full rounded-lg border bg-white px-2 text-center font-mono text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(lembagaForm.errors.bobot_uh_default))}`}
                                            />
                                        </div>
                                        <div>
                                            <label htmlFor="lb-pts" className="block text-[11px] font-medium text-slate-700 dark:text-gray-300">
                                                PTS (%)
                                            </label>
                                            <input
                                                id="lb-pts"
                                                type="number"
                                                min={0}
                                                max={100}
                                                aria-invalid={Boolean(lembagaForm.errors.bobot_pts_default)}
                                                value={lembagaForm.data.bobot_pts_default}
                                                onChange={(e) => lembagaForm.setData('bobot_pts_default', e.target.value)}
                                                className={`mt-1 h-9 w-full rounded-lg border bg-white px-2 text-center font-mono text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(lembagaForm.errors.bobot_pts_default))}`}
                                            />
                                        </div>
                                        <div>
                                            <label htmlFor="lb-pas" className="block text-[11px] font-medium text-slate-700 dark:text-gray-300">
                                                PAS (%)
                                            </label>
                                            <input
                                                id="lb-pas"
                                                type="number"
                                                min={0}
                                                max={100}
                                                aria-invalid={Boolean(lembagaForm.errors.bobot_pas_default)}
                                                value={lembagaForm.data.bobot_pas_default}
                                                onChange={(e) => lembagaForm.setData('bobot_pas_default', e.target.value)}
                                                className={`mt-1 h-9 w-full rounded-lg border bg-white px-2 text-center font-mono text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(lembagaForm.errors.bobot_pas_default))}`}
                                            />
                                        </div>
                                    </div>
                                    <p className={`text-[11px] font-mono ${lembagaBobotTotal === 100 ? 'text-emerald-600' : 'text-rose-600'}`}>
                                        Total bobot: {lembagaBobotTotal}% (wajib 100%)
                                    </p>
                                    <FieldError message={lembagaForm.errors.bobot_uh_default} />
                                    <FieldError message={lembagaForm.errors.bobot_pts_default} />
                                    <FieldError message={lembagaForm.errors.bobot_pas_default} />

                                    <div className="space-y-2.5 rounded-lg border border-slate-200 bg-slate-50/70 p-3 dark:border-gray-800 dark:bg-[#0B0F17]">
                                        <p className="text-[11px] font-semibold text-slate-700 dark:text-gray-200">
                                            Aturan Konversi Absensi KBM ke Raport
                                        </p>
                                        <div className="grid grid-cols-2 gap-2">
                                            <div>
                                                <label htmlFor="lb-jp-hari" className="block text-[11px] font-medium text-slate-600 dark:text-gray-400">
                                                    Standar JP / Hari
                                                </label>
                                                <input
                                                    id="lb-jp-hari"
                                                    type="number"
                                                    min={1}
                                                    max={12}
                                                    value={lembagaForm.data.jp_per_hari}
                                                    onChange={(e) => lembagaForm.setData('jp_per_hari', e.target.value)}
                                                    className="mt-1 h-9 w-full rounded-lg border border-slate-200 bg-white px-2 text-center font-mono text-xs dark:border-gray-700 dark:bg-[#111827] dark:text-white"
                                                />
                                            </div>
                                            <div>
                                                <label htmlFor="lb-ambang-jp" className="block text-[11px] font-medium text-slate-600 dark:text-gray-400">
                                                    Ambang Tidak Masuk (JP)
                                                </label>
                                                <input
                                                    id="lb-ambang-jp"
                                                    type="number"
                                                    min={1}
                                                    max={12}
                                                    value={lembagaForm.data.ambang_jp_tidak_masuk}
                                                    onChange={(e) => lembagaForm.setData('ambang_jp_tidak_masuk', e.target.value)}
                                                    className="mt-1 h-9 w-full rounded-lg border border-slate-200 bg-white px-2 text-center font-mono text-xs dark:border-gray-700 dark:bg-[#111827] dark:text-white"
                                                />
                                            </div>
                                        </div>
                                        <FieldError message={lembagaForm.errors.ambang_jp_tidak_masuk} />
                                        <label className="flex cursor-pointer items-center gap-2 text-[11px] text-slate-600 dark:text-gray-300">
                                            <input
                                                type="checkbox"
                                                checked={Boolean(lembagaForm.data.kbm_terlambat_dihitung_hadir)}
                                                onChange={(e) => lembagaForm.setData('kbm_terlambat_dihitung_hadir', e.target.checked)}
                                                className="h-4 w-4 rounded border-slate-300 accent-emerald-600"
                                            />
                                            Status Terlambat tetap dihitung hadir pada konversi raport
                                        </label>
                                    </div>

                                    <FormErrorAlert
                                        errors={lembagaForm.errors}
                                        fieldIds={LEMBAGA_FIELD_IDS}
                                        formRef={lembagaFormRef}
                                    />

                                    <button
                                        type="submit"
                                        disabled={lembagaForm.processing || lembagaBobotTotal !== 100}
                                        className="mt-2 min-h-10 w-full rounded-lg bg-[#0B1713] text-xs font-semibold text-white hover:bg-[#162C24] disabled:opacity-50 dark:bg-emerald-500 dark:text-slate-950"
                                    >
                                        {lembagaForm.processing ? 'Menyimpan...' : 'Simpan Pengaturan Lembaga'}
                                    </button>
                                </form>
                            </section>
                        </div>
                    </div>

                    {/* TAB 3: Master Mapel & Ekskul */}
                    <div role="tabpanel" aria-labelledby="tab-master-mapel" hidden={activeTab !== 'master-mapel'}>
                        <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                            {/* Master Mapel */}
                            <section className="rounded-xl border border-slate-200 bg-white p-5 lg:col-span-7 dark:border-[#1F2937] dark:bg-[#111827]">
                                <div className="flex items-center justify-between gap-2">
                                    <div>
                                        <h2 className="text-sm font-bold text-slate-900 dark:text-white">
                                            Master Mata Pelajaran
                                        </h2>
                                        <p className="text-xs text-slate-500 dark:text-gray-400">
                                            Daftar mapel pokok (pondok) &amp; tambahan yang dapat disinkronkan ke rombel.
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={openCreateMapel}
                                        className="min-h-9 rounded-lg bg-[#0B1713] px-3 text-xs font-semibold text-white hover:bg-[#162C24] dark:bg-emerald-500 dark:text-slate-950"
                                    >
                                        + Mapel
                                    </button>
                                </div>

                                <div className="mt-4 overflow-auto rounded-lg border border-slate-100 dark:border-gray-800">
                                    <table className="w-full border-collapse text-left text-xs">
                                        <thead className="bg-slate-50 dark:bg-[#0B0F17]">
                                            <tr className="border-b border-slate-200 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:border-gray-800 dark:text-gray-400">
                                                <th scope="col" className="px-3 py-2.5">Kode</th>
                                                <th scope="col" className="px-3 py-2.5">Nama Mapel</th>
                                                <th scope="col" className="px-3 py-2.5">Kategori</th>
                                                <th scope="col" className="px-3 py-2.5">Status</th>
                                                <th scope="col" className="px-3 py-2.5 text-right">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100 text-slate-700 dark:divide-gray-800 dark:text-gray-300">
                                            {mataPelajarans.map((m) => (
                                                <tr key={m.id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                                    <td className="px-3 py-2.5 font-mono text-slate-500">{m.kode ?? '-'}</td>
                                                    <td className="px-3 py-2.5 font-semibold text-slate-900 dark:text-white">{m.nama}</td>
                                                    <td className="px-3 py-2.5 capitalize">{m.kategori}</td>
                                                    <td className="px-3 py-2.5">
                                                        <span className={`text-[11px] font-medium ${m.is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400'}`}>
                                                            {m.is_active ? 'Aktif' : 'Nonaktif'}
                                                        </span>
                                                    </td>
                                                    <td className="px-3 py-2.5 text-right">
                                                        <button
                                                            type="button"
                                                            onClick={() => openEditMapel(m)}
                                                            className="rounded border border-slate-200 px-2.5 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-100 dark:border-gray-700 dark:text-gray-300"
                                                        >
                                                            Edit
                                                        </button>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </section>

                            {/* Ekstrakurikuler */}
                            <section className="rounded-xl border border-slate-200 bg-white p-5 lg:col-span-5 dark:border-[#1F2937] dark:bg-[#111827]">
                                <div className="flex items-center justify-between gap-2">
                                    <div>
                                        <h2 className="text-sm font-bold text-slate-900 dark:text-white">
                                            Ekstrakurikuler &amp; Pengampu
                                        </h2>
                                        <p className="text-xs text-slate-500 dark:text-gray-400">
                                            Atur pembina/pengampu agar hanya guru terkait dan wali kelas yang melihat nilai ekskul.
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={openCreateEkskul}
                                        className="min-h-9 shrink-0 rounded-lg bg-[#0B1713] px-3 text-xs font-semibold text-white hover:bg-[#162C24] dark:bg-emerald-500 dark:text-slate-950"
                                    >
                                        + Ekskul
                                    </button>
                                </div>

                                <div className="mt-4 space-y-2.5">
                                    {ekstrakurikulers.map((ek) => (
                                        <div
                                            key={ek.id}
                                            className="flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50/70 px-3.5 py-3 dark:border-gray-800 dark:bg-[#0B0F17]"
                                        >
                                            <div className="min-w-0">
                                                <p className="text-xs font-semibold text-slate-900 dark:text-white">
                                                    {ek.nama}
                                                    {!ek.is_active && (
                                                        <span className="ml-2 text-[10px] font-normal text-slate-400">(Nonaktif)</span>
                                                    )}
                                                </p>
                                                <div className="mt-1 flex flex-wrap items-center gap-1.5 text-[11px]">
                                                    <span className="text-slate-500 dark:text-gray-400">
                                                        Pengampu / Pembina:
                                                    </span>
                                                    {ek.pembina_id ? (
                                                        <span className="font-medium text-slate-800 dark:text-gray-200">
                                                            {ek.pembina_nama}
                                                        </span>
                                                    ) : (
                                                        <span className="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                                                            Pengampu belum diatur
                                                        </span>
                                                    )}
                                                </div>
                                            </div>
                                            <button
                                                type="button"
                                                onClick={() => openEditEkskul(ek)}
                                                className="shrink-0 rounded border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-300"
                                            >
                                                {ek.pembina_id ? 'Edit' : 'Atur Pengampu'}
                                            </button>
                                        </div>
                                    ))}
                                </div>
                            </section>
                        </div>
                    </div>
                </div>
            </ZenithShell>

            {/* Modal Pilih Mapel untuk Kelas */}
            <ModalDialog
                open={selectMapelModalOpen}
                onClose={() => setSelectMapelModalOpen(false)}
                titleId="select-mapel-title"
                title={`Pilih Mata Pelajaran — ${activeKelas?.nama_kelas ?? ''}`}
                subtitle="Hanya mata pelajaran yang Anda centang yang akan ditambahkan ke kelas ini."
                maxWidthClass="max-w-lg"
            >
                <form ref={selectMapelFormRef} onSubmit={submitSelectMapel} className="space-y-4">
                    {availableMapelsToAdd.length === 0 ? (
                        <p className="rounded-lg border border-slate-200 bg-slate-50 px-3 py-4 text-center text-xs text-slate-500 dark:border-gray-800 dark:bg-[#0B0F17] dark:text-gray-400">
                            Semua mata pelajaran aktif sudah terpasang di kelas ini. Tambahkan mapel baru di tab{' '}
                            <span className="font-semibold">Mapel &amp; Ekskul</span> bila diperlukan.
                        </p>
                    ) : (
                        <>
                            <div className="flex items-center justify-between text-xs">
                                <span className="text-slate-500 dark:text-gray-400">
                                    Dipilih: <span className="font-mono font-semibold text-slate-900 dark:text-white">{selectMapelForm.data.mata_pelajaran_ids.length}</span> dari {availableMapelsToAdd.length} mapel tersedia
                                </span>
                                <div className="flex items-center gap-3">
                                    <button
                                        type="button"
                                        onClick={() =>
                                            selectMapelForm.setData(
                                                'mata_pelajaran_ids',
                                                availableMapelsToAdd.map((m) => Number(m.id)),
                                            )
                                        }
                                        className="font-medium text-emerald-700 hover:underline dark:text-emerald-400"
                                    >
                                        Pilih semua
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => selectMapelForm.setData('mata_pelajaran_ids', [])}
                                        className="font-medium text-slate-500 hover:underline dark:text-gray-400"
                                    >
                                        Kosongkan
                                    </button>
                                </div>
                            </div>

                            <div
                                id="sm-mapel-list"
                                className="max-h-72 divide-y divide-slate-100 overflow-y-auto rounded-lg border border-slate-200 dark:divide-gray-800 dark:border-gray-800"
                            >
                                {availableMapelsToAdd.map((m) => {
                                    const checked = selectMapelForm.data.mata_pelajaran_ids.includes(Number(m.id));
                                    return (
                                        <label
                                            key={m.id}
                                            className="flex cursor-pointer items-center justify-between gap-3 px-3 py-2.5 text-xs hover:bg-slate-50 dark:hover:bg-gray-800/40"
                                        >
                                            <span className="flex items-center gap-2.5">
                                                <input
                                                    type="checkbox"
                                                    checked={checked}
                                                    onChange={() => toggleSelectMapelId(m.id)}
                                                    className="h-4 w-4 rounded border-slate-300 accent-emerald-600"
                                                />
                                                <span className="font-semibold text-slate-900 dark:text-white">{m.nama}</span>
                                            </span>
                                            <span className="shrink-0 font-mono text-[10px] uppercase text-slate-400 dark:text-gray-500">
                                                {m.kode ? `${m.kode} · ` : ''}{m.kategori}
                                            </span>
                                        </label>
                                    );
                                })}
                            </div>
                            <FieldError message={selectMapelForm.errors.mata_pelajaran_ids} />
                        </>
                    )}

                    <div className="space-y-3 border-t border-slate-200 pt-4 dark:border-[#1F2937]">
                        <FormErrorAlert
                            errors={selectMapelForm.errors}
                            fieldIds={{ mata_pelajaran_ids: 'sm-mapel-list' }}
                            formRef={selectMapelFormRef}
                        />
                        <div className="flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setSelectMapelModalOpen(false)}
                                className="min-h-10 rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300"
                            >
                                Batal
                            </button>
                            {availableMapelsToAdd.length > 0 && (
                                <button
                                    type="submit"
                                    disabled={selectMapelForm.processing || selectMapelForm.data.mata_pelajaran_ids.length === 0}
                                    className="min-h-10 rounded-lg bg-[#0B1713] px-5 text-xs font-semibold text-white hover:bg-[#162C24] disabled:opacity-50 dark:bg-emerald-500 dark:text-slate-950"
                                >
                                    {selectMapelForm.processing ? 'Menambahkan...' : 'Tambahkan ke Kelas'}
                                </button>
                            )}
                        </div>
                    </div>
                </form>
            </ModalDialog>

            {/* Modal Periode Baru */}
            <ModalDialog
                open={periodeModalOpen}
                onClose={() => setPeriodeModalOpen(false)}
                titleId="periode-modal-title"
                title="Tambah Tahun Ajaran / Semester"
                maxWidthClass="max-w-lg"
            >
                <form
                    ref={periodeFormRef}
                    onSubmit={(e) => {
                        e.preventDefault();
                        periodeForm.post(appUrl('/kurikulum/periode'), {
                            onSuccess: () => setPeriodeModalOpen(false),
                            onError: (errors) => scrollToFirstFormError(errors, periodeFormRef, PERIODE_FIELD_IDS),
                        });
                    }}
                    className="space-y-4"
                >
                    <div className="grid grid-cols-2 gap-3">
                        <div>
                            <label htmlFor="pm-mulai" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Tahun Mulai
                            </label>
                            <input
                                id="pm-mulai"
                                type="number"
                                required
                                aria-invalid={Boolean(periodeForm.errors.tahun_mulai)}
                                value={periodeForm.data.tahun_mulai}
                                onChange={(e) => periodeForm.setData('tahun_mulai', e.target.value)}
                                className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(periodeForm.errors.tahun_mulai))}`}
                            />
                            <FieldError message={periodeForm.errors.tahun_mulai} />
                        </div>
                        <div>
                            <label htmlFor="pm-selesai" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Tahun Selesai
                            </label>
                            <input
                                id="pm-selesai"
                                type="number"
                                required
                                aria-invalid={Boolean(periodeForm.errors.tahun_selesai)}
                                value={periodeForm.data.tahun_selesai}
                                onChange={(e) => periodeForm.setData('tahun_selesai', e.target.value)}
                                className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(periodeForm.errors.tahun_selesai))}`}
                            />
                            <FieldError message={periodeForm.errors.tahun_selesai} />
                        </div>
                        <div>
                            <label htmlFor="pm-sem" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Semester
                            </label>
                            <select
                                id="pm-sem"
                                aria-invalid={Boolean(periodeForm.errors.semester_nama)}
                                value={periodeForm.data.semester_nama}
                                onChange={(e) => periodeForm.setData('semester_nama', e.target.value)}
                                className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(periodeForm.errors.semester_nama))}`}
                            >
                                <option value="Ganjil">Ganjil</option>
                                <option value="Genap">Genap</option>
                            </select>
                            <FieldError message={periodeForm.errors.semester_nama} />
                        </div>
                        <div>
                            <label htmlFor="pm-titi" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Tanggal Titimangsa Raport
                            </label>
                            <input
                                id="pm-titi"
                                type="date"
                                aria-invalid={Boolean(periodeForm.errors.titimangsa_raport)}
                                value={periodeForm.data.titimangsa_raport}
                                onChange={(e) => periodeForm.setData('titimangsa_raport', e.target.value)}
                                className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(periodeForm.errors.titimangsa_raport))}`}
                            />
                            <FieldError message={periodeForm.errors.titimangsa_raport} />
                        </div>
                        <div className="col-span-2">
                            <label htmlFor="pm-kota" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Kota Titimangsa
                            </label>
                            <input
                                id="pm-kota"
                                type="text"
                                required
                                aria-invalid={Boolean(periodeForm.errors.kota_titimangsa)}
                                value={periodeForm.data.kota_titimangsa}
                                onChange={(e) => periodeForm.setData('kota_titimangsa', e.target.value)}
                                className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(periodeForm.errors.kota_titimangsa))}`}
                            />
                            <FieldError message={periodeForm.errors.kota_titimangsa} />
                        </div>
                    </div>

                    <div className="space-y-2.5 rounded-lg border border-slate-200 bg-slate-50/70 p-3 dark:border-gray-800 dark:bg-[#0B0F17]">
                        <label className="flex cursor-pointer items-center gap-2 text-xs text-slate-700 dark:text-gray-300">
                            <input
                                type="checkbox"
                                checked={periodeForm.data.set_active}
                                onChange={(e) => periodeForm.setData('set_active', e.target.checked)}
                                className="h-4 w-4 rounded border-slate-300 accent-emerald-600"
                            />
                            Langsung jadikan periode aktif
                        </label>

                        {periodeForm.data.semester_nama === 'Genap' && (
                            <label className="flex cursor-pointer items-center gap-2 text-xs text-slate-700 dark:text-gray-300">
                                <input
                                    type="checkbox"
                                    checked={periodeForm.data.auto_clone_from_ganjil}
                                    onChange={(e) => periodeForm.setData('auto_clone_from_ganjil', e.target.checked)}
                                    className="h-4 w-4 rounded border-slate-300 accent-emerald-600"
                                />
                                Salin otomatis plotting mapel dari Semester Ganjil pada TA yang sama
                            </label>
                        )}

                        {tahunAjarans.length > 0 && (
                            <div className="space-y-2 border-t border-slate-200 pt-2 dark:border-gray-800">
                                <label className="flex cursor-pointer items-center gap-2 text-xs text-slate-700 dark:text-gray-300">
                                    <input
                                        type="checkbox"
                                        checked={periodeForm.data.clone_rombel}
                                        onChange={(e) => periodeForm.setData('clone_rombel', e.target.checked)}
                                        className="h-4 w-4 rounded border-slate-300 accent-emerald-600"
                                    />
                                    Salin struktur rombel &amp; plotting mapel dari TA sebelumnya (untuk TA baru)
                                </label>
                                {periodeForm.data.clone_rombel && (
                                    <select
                                        value={periodeForm.data.source_tahun_ajaran_id}
                                        onChange={(e) => periodeForm.setData('source_tahun_ajaran_id', e.target.value)}
                                        className="h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#111827] dark:text-white"
                                    >
                                        {tahunAjarans.map((ta) => (
                                            <option key={ta.id} value={String(ta.id)}>
                                                Sumber: TA {ta.nama}
                                            </option>
                                        ))}
                                    </select>
                                )}
                            </div>
                        )}
                    </div>

                    <div className="space-y-3 border-t border-slate-200 pt-4 dark:border-[#1F2937]">
                        <FormErrorAlert errors={periodeForm.errors} fieldIds={PERIODE_FIELD_IDS} formRef={periodeFormRef} />
                        <div className="flex justify-end gap-2">
                            <button type="button" onClick={() => setPeriodeModalOpen(false)} className="min-h-10 rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300">
                                Batal
                            </button>
                            <button type="submit" disabled={periodeForm.processing} className="min-h-10 rounded-lg bg-[#0B1713] px-5 text-xs font-semibold text-white dark:bg-emerald-500 dark:text-slate-950">
                                Simpan Periode
                            </button>
                        </div>
                    </div>
                </form>
            </ModalDialog>

            {/* Modal Edit Titimangsa Semester */}
            <ModalDialog
                open={Boolean(editingSemester)}
                onClose={() => setEditingSemester(null)}
                titleId="sem-meta-title"
                title={`Pengaturan Semester ${editingSemester?.nama ?? ''}`}
                maxWidthClass="max-w-md"
            >
                <form
                    ref={semesterMetaFormRef}
                    onSubmit={(e) => {
                        e.preventDefault();
                        if (!editingSemester) {
                            return;
                        }
                        semesterMetaForm.put(appUrl(`/kurikulum/semester/${editingSemester.id}`), {
                            onSuccess: () => setEditingSemester(null),
                            onError: (errors) => scrollToFirstFormError(errors, semesterMetaFormRef, SEMESTER_META_FIELD_IDS),
                        });
                    }}
                    className="space-y-4"
                >
                    <div>
                        <label htmlFor="sm-titi" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Tanggal Titimangsa Raport
                        </label>
                        <input
                            id="sm-titi"
                            type="date"
                            aria-invalid={Boolean(semesterMetaForm.errors.titimangsa_raport)}
                            value={semesterMetaForm.data.titimangsa_raport}
                            onChange={(e) => semesterMetaForm.setData('titimangsa_raport', e.target.value)}
                            className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(semesterMetaForm.errors.titimangsa_raport))}`}
                        />
                        <FieldError message={semesterMetaForm.errors.titimangsa_raport} />
                    </div>
                    <div>
                        <label htmlFor="sm-kota" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Kota Titimangsa
                        </label>
                        <input
                            id="sm-kota"
                            type="text"
                            required
                            aria-invalid={Boolean(semesterMetaForm.errors.kota_titimangsa)}
                            value={semesterMetaForm.data.kota_titimangsa}
                            onChange={(e) => semesterMetaForm.setData('kota_titimangsa', e.target.value)}
                            className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(semesterMetaForm.errors.kota_titimangsa))}`}
                        />
                        <FieldError message={semesterMetaForm.errors.kota_titimangsa} />
                    </div>
                    <div>
                        <label htmlFor="sm-mudir" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Nama Mudir (Snapshot Cetak)
                        </label>
                        <input
                            id="sm-mudir"
                            type="text"
                            aria-invalid={Boolean(semesterMetaForm.errors.mudir_nama_snapshot)}
                            value={semesterMetaForm.data.mudir_nama_snapshot}
                            onChange={(e) => semesterMetaForm.setData('mudir_nama_snapshot', e.target.value)}
                            className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(semesterMetaForm.errors.mudir_nama_snapshot))}`}
                        />
                        <FieldError message={semesterMetaForm.errors.mudir_nama_snapshot} />
                    </div>
                    <label className="flex cursor-pointer items-center gap-2 text-xs text-slate-700 dark:text-gray-300">
                        <input
                            type="checkbox"
                            checked={semesterMetaForm.data.is_locked}
                            onChange={(e) => semesterMetaForm.setData('is_locked', e.target.checked)}
                            className="h-4 w-4 rounded border-slate-300 accent-emerald-600"
                        />
                        Kunci semester (finalisasi nilai)
                    </label>
                    <div className="space-y-3 border-t border-slate-200 pt-4 dark:border-[#1F2937]">
                        <FormErrorAlert errors={semesterMetaForm.errors} fieldIds={SEMESTER_META_FIELD_IDS} formRef={semesterMetaFormRef} />
                        <div className="flex justify-end gap-2">
                            <button type="button" onClick={() => setEditingSemester(null)} className="min-h-10 rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300">
                                Batal
                            </button>
                            <button type="submit" disabled={semesterMetaForm.processing} className="min-h-10 rounded-lg bg-[#0B1713] px-5 text-xs font-semibold text-white dark:bg-emerald-500 dark:text-slate-950">
                                Simpan
                            </button>
                        </div>
                    </div>
                </form>
            </ModalDialog>

            {/* Modal Mapel */}
            <ModalDialog
                open={mapelModalOpen}
                onClose={() => setMapelModalOpen(false)}
                titleId="mapel-modal-title"
                title={editingMapel ? `Edit Mapel — ${editingMapel.nama}` : 'Tambah Mata Pelajaran'}
                maxWidthClass="max-w-md"
            >
                <form
                    ref={mapelFormRef}
                    onSubmit={(e) => {
                        e.preventDefault();
                        const options = {
                            onSuccess: () => setMapelModalOpen(false),
                            onError: (errors) => scrollToFirstFormError(errors, mapelFormRef, MAPEL_FIELD_IDS),
                        };
                        if (editingMapel) {
                            mapelForm.put(appUrl(`/kurikulum/mapel/${editingMapel.id}`), options);
                        } else {
                            mapelForm.post(appUrl('/kurikulum/mapel'), options);
                        }
                    }}
                    className="space-y-4"
                >
                    <div>
                        <label htmlFor="mp-kode" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Kode Mapel (Opsional)
                        </label>
                        <input
                            id="mp-kode"
                            type="text"
                            aria-invalid={Boolean(mapelForm.errors.kode)}
                            value={mapelForm.data.kode}
                            onChange={(e) => mapelForm.setData('kode', e.target.value)}
                            placeholder="Contoh: FKH"
                            className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(mapelForm.errors.kode))}`}
                        />
                        <FieldError message={mapelForm.errors.kode} />
                    </div>
                    <div>
                        <label htmlFor="mp-nama" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Nama Mata Pelajaran <span className="text-rose-600">*</span>
                        </label>
                        <input
                            id="mp-nama"
                            type="text"
                            required
                            aria-invalid={Boolean(mapelForm.errors.nama)}
                            value={mapelForm.data.nama}
                            onChange={(e) => mapelForm.setData('nama', e.target.value)}
                            className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(mapelForm.errors.nama))}`}
                        />
                        <FieldError message={mapelForm.errors.nama} />
                    </div>
                    <div>
                        <label htmlFor="mp-kat" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Kategori
                        </label>
                        <select
                            id="mp-kat"
                            aria-invalid={Boolean(mapelForm.errors.kategori)}
                            value={mapelForm.data.kategori}
                            onChange={(e) => mapelForm.setData('kategori', e.target.value)}
                            className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(mapelForm.errors.kategori))}`}
                        >
                            <option value="pokok">Pokok (Pondok)</option>
                            <option value="tambahan">Tambahan</option>
                        </select>
                        <FieldError message={mapelForm.errors.kategori} />
                    </div>
                    <label className="flex cursor-pointer items-center gap-2 text-xs text-slate-700 dark:text-gray-300">
                        <input
                            type="checkbox"
                            checked={mapelForm.data.is_active}
                            onChange={(e) => mapelForm.setData('is_active', e.target.checked)}
                            className="h-4 w-4 rounded border-slate-300 accent-emerald-600"
                        />
                        Mata pelajaran aktif
                    </label>
                    <div className="space-y-3 border-t border-slate-200 pt-4 dark:border-[#1F2937]">
                        <FormErrorAlert errors={mapelForm.errors} fieldIds={MAPEL_FIELD_IDS} formRef={mapelFormRef} />
                        <div className="flex justify-end gap-2">
                            <button type="button" onClick={() => setMapelModalOpen(false)} className="min-h-10 rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300">
                                Batal
                            </button>
                            <button type="submit" disabled={mapelForm.processing} className="min-h-10 rounded-lg bg-[#0B1713] px-5 text-xs font-semibold text-white dark:bg-emerald-500 dark:text-slate-950">
                                Simpan Mapel
                            </button>
                        </div>
                    </div>
                </form>
            </ModalDialog>

            {/* Modal Ekskul */}
            <ModalDialog
                open={ekskulModalOpen}
                onClose={() => setEkskulModalOpen(false)}
                titleId="ekskul-modal-title"
                title={editingEkskul ? `Edit Ekskul — ${editingEkskul.nama}` : 'Tambah Ekstrakurikuler'}
                maxWidthClass="max-w-md"
            >
                <form
                    ref={ekskulFormRef}
                    onSubmit={(e) => {
                        e.preventDefault();
                        const options = {
                            onSuccess: () => setEkskulModalOpen(false),
                            onError: (errors) => scrollToFirstFormError(errors, ekskulFormRef, EKSKUL_FIELD_IDS),
                        };
                        if (editingEkskul) {
                            ekskulForm.put(appUrl(`/kurikulum/ekskul/${editingEkskul.id}`), options);
                        } else {
                            ekskulForm.post(appUrl('/kurikulum/ekskul'), options);
                        }
                    }}
                    className="space-y-4"
                >
                    <div>
                        <label htmlFor="ek-nama" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Nama Ekstrakurikuler <span className="text-rose-600">*</span>
                        </label>
                        <input
                            id="ek-nama"
                            type="text"
                            required
                            aria-invalid={Boolean(ekskulForm.errors.nama)}
                            value={ekskulForm.data.nama}
                            onChange={(e) => ekskulForm.setData('nama', e.target.value)}
                            className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(ekskulForm.errors.nama))}`}
                        />
                        <FieldError message={ekskulForm.errors.nama} />
                    </div>
                    <div>
                        <label htmlFor="ek-pembina" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Pembina / Pengampu Ekskul
                        </label>
                        <SearchableSelect
                            id="ek-pembina"
                            value={ekskulForm.data.pembina_id}
                            emptyOptionLabel="-- Belum ditetapkan --"
                            placeholder="Ketik nama pembina ekskul..."
                            heightClass="h-10"
                            ariaInvalid={Boolean(ekskulForm.errors.pembina_id)}
                            hasError={Boolean(ekskulForm.errors.pembina_id)}
                            options={asatidzOptions.map((u) => ({
                                value: String(u.id),
                                label: u.nama_lengkap,
                                sublabel: u.niy ?? '',
                            }))}
                            onChange={(val) => ekskulForm.setData('pembina_id', val)}
                        />
                        <FieldError message={ekskulForm.errors.pembina_id} />
                        <p className="mt-1 text-[11px] text-slate-500 dark:text-gray-400">
                            Hanya pengampu yang dipilih di sini (beserta wali kelas rombel terkait dan Super Admin) yang dapat melihat serta menginput nilai ekskul ini.
                        </p>
                    </div>
                    <label className="flex cursor-pointer items-center gap-2 text-xs text-slate-700 dark:text-gray-300">
                        <input
                            type="checkbox"
                            checked={ekskulForm.data.is_active}
                            onChange={(e) => ekskulForm.setData('is_active', e.target.checked)}
                            className="h-4 w-4 rounded border-slate-300 accent-emerald-600"
                        />
                        Ekstrakurikuler aktif
                    </label>
                    <div className="space-y-3 border-t border-slate-200 pt-4 dark:border-[#1F2937]">
                        <FormErrorAlert errors={ekskulForm.errors} fieldIds={EKSKUL_FIELD_IDS} formRef={ekskulFormRef} />
                        <div className="flex justify-end gap-2">
                            <button type="button" onClick={() => setEkskulModalOpen(false)} className="min-h-10 rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300">
                                Batal
                            </button>
                            <button type="submit" disabled={ekskulForm.processing} className="min-h-10 rounded-lg bg-[#0B1713] px-5 text-xs font-semibold text-white dark:bg-emerald-500 dark:text-slate-950">
                                Simpan Ekskul
                            </button>
                        </div>
                    </div>
                </form>
            </ModalDialog>

            {/* Modal Salin Plotting Mapel dari Semester Lain */}
            <ModalDialog
                open={cloneMapelModalOpen}
                onClose={() => setCloneMapelModalOpen(false)}
                titleId="clone-mapel-title"
                title={`Salin Plotting Mapel ke ${selectedSemester?.nama ?? ''} (${selectedSemester?.tahun_ajaran ?? ''})`}
                maxWidthClass="max-w-md"
            >
                <form onSubmit={submitCloneMapel} className="space-y-4">
                    <p className="text-xs text-slate-500 dark:text-gray-400">
                        Salin daftar mata pelajaran, guru pengampu, KKM, bobot UH/PTS/PAS, dan urutan dari semester sebelumnya tanpa menimpa mapel yang sudah dinilai.
                    </p>

                    <div>
                        <label htmlFor="cm-src" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Semester Sumber
                        </label>
                        <select
                            id="cm-src"
                            value={cloneMapelForm.data.source_semester_id}
                            onChange={(e) => cloneMapelForm.setData('source_semester_id', e.target.value)}
                            className="mt-1 h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        >
                            {sourceCloneSemesters.map((s) => (
                                <option key={s.id} value={String(s.id)}>
                                    {s.label}
                                </option>
                            ))}
                        </select>
                        <FieldError message={cloneMapelForm.errors.source_semester_id} />
                    </div>

                    <div>
                        <label htmlFor="cm-scope" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Cakupan Kelas
                        </label>
                        <select
                            id="cm-scope"
                            value={cloneMapelForm.data.kelas_id}
                            onChange={(e) => cloneMapelForm.setData('kelas_id', e.target.value)}
                            className="mt-1 h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        >
                            <option value="">Semua Kelas ({kelasList.length} rombel)</option>
                            {activeKelas && (
                                <option value={String(activeKelas.id)}>Hanya Kelas: {activeKelas.nama_kelas}</option>
                            )}
                        </select>
                    </div>

                    <label className="flex cursor-pointer items-start gap-2 text-xs text-slate-700 dark:text-gray-300">
                        <input
                            type="checkbox"
                            checked={cloneMapelForm.data.sync_unstarted}
                            onChange={(e) => cloneMapelForm.setData('sync_unstarted', e.target.checked)}
                            className="mt-0.5 h-4 w-4 rounded border-slate-300 accent-emerald-600"
                        />
                        <span>
                            Perbarui pengampu, KKM &amp; bobot untuk mapel yang sudah ada namun statusnya masih <strong>Belum Mulai</strong>
                        </span>
                    </label>

                    <FormErrorAlert errors={cloneMapelForm.errors} />

                    <div className="flex justify-end gap-2 border-t border-slate-200 pt-3 dark:border-[#1F2937]">
                        <button
                            type="button"
                            onClick={() => setCloneMapelModalOpen(false)}
                            className="min-h-9 rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={cloneMapelForm.processing || !cloneMapelForm.data.source_semester_id}
                            className="min-h-9 rounded-lg bg-[#059669] px-4 text-xs font-semibold text-white hover:bg-[#047857] disabled:opacity-50"
                        >
                            {cloneMapelForm.processing ? 'Menyalin...' : 'Salin Plotting'}
                        </button>
                    </div>
                </form>
            </ModalDialog>
        </>
    );
}
