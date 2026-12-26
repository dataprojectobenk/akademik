// resources/js/Pages/Master/ManajemenKelas/Index.jsx
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import { FormErrorAlert } from '../../../Components/FormErrorFeedback';
import ModalDialog from '../../../Components/ModalDialog';
import ZenithShell from '../../../Components/ZenithShell';
import { appUrl } from '../../../lib/url';

const SOURCE_OPTIONS = [
    { value: 'unplaced', label: 'Belum Punya Kelas' },
    { value: 'kelas', label: 'Dari Kelas Lain' },
    { value: 'all', label: 'Semua Santri Aktif' },
];

export default function ManajemenKelasIndex({
    tahunAjarans = [],
    selectedTa = null,
    kelasList = [],
    activeTargetKelas = null,
    currentMembers = [],
    candidateSantris = [],
    sourceKelasOptions = [],
    filters = {},
    periodeAktif = null,
}) {
    const { auth, errors: pageErrors = {} } = usePage().props;
    const user = auth?.user;

    const [selectedCandidateIds, setSelectedCandidateIds] = useState([]);
    const [selectedMemberIds, setSelectedMemberIds] = useState([]);
    const [searchText, setSearchText] = useState(filters.q ?? '');
    const [memberSearch, setMemberSearch] = useState('');
    const [exitStatus, setExitStatus] = useState('mutasi');
    const [migrateModalOpen, setMigrateModalOpen] = useState(false);
    const [removeModalOpen, setRemoveModalOpen] = useState(false);
    const [submitting, setSubmitting] = useState(false);

    useEffect(() => {
        setSelectedCandidateIds([]);
    }, [
        activeTargetKelas?.id,
        selectedTa?.id,
        filters.source,
        filters.source_kelas_id,
        filters.gender,
        filters.q,
    ]);

    useEffect(() => {
        setSelectedMemberIds([]);
        setMemberSearch('');
    }, [activeTargetKelas?.id, currentMembers.length]);

    const navigateContext = (overrides = {}) => {
        const params = {
            tahun_ajaran_id: overrides.tahun_ajaran_id ?? selectedTa?.id ?? '',
            kelas_id: overrides.kelas_id !== undefined ? overrides.kelas_id : (activeTargetKelas?.id ?? ''),
            source: overrides.source ?? filters.source ?? 'unplaced',
            source_kelas_id:
                overrides.source_kelas_id !== undefined
                    ? overrides.source_kelas_id
                    : (filters.source_kelas_id ?? ''),
            gender: overrides.gender ?? filters.gender ?? 'match',
            q: overrides.q !== undefined ? overrides.q : (filters.q ?? ''),
        };

        const clean = {};
        Object.entries(params).forEach(([k, v]) => {
            if (v !== '' && v !== null && v !== undefined) {
                clean[k] = v;
            }
        });

        router.get(appUrl('/manajemen-kelas'), clean, {
            preserveState: true,
            replace: true,
        });
    };

    const selectableCandidates = useMemo(
        () =>
            candidateSantris.filter(
                (s) =>
                    (!activeTargetKelas || s.jenis_kelamin === activeTargetKelas.jenis_kelamin) &&
                    (s.blocked_final_semesters?.length ?? 0) === 0,
            ),
        [candidateSantris, activeTargetKelas],
    );

    const selectedCandidates = useMemo(() => {
        const idSet = new Set(selectedCandidateIds);
        return candidateSantris.filter((s) => idSet.has(s.id));
    }, [candidateSantris, selectedCandidateIds]);

    const candidatesWithGrades = useMemo(
        () => selectedCandidates.filter((s) => (s.filled_nilai_count ?? 0) > 0),
        [selectedCandidates],
    );

    const blockedSelected = useMemo(
        () => selectedCandidates.filter((s) => (s.blocked_final_semesters?.length ?? 0) > 0),
        [selectedCandidates],
    );

    const filteredMembers = useMemo(() => {
        const term = memberSearch.trim().toLowerCase();
        if (!term) return currentMembers;
        return currentMembers.filter(
            (m) =>
                m.nama_lengkap.toLowerCase().includes(term) ||
                String(m.nis ?? '').toLowerCase().includes(term),
        );
    }, [currentMembers, memberSearch]);

    const toggleCandidate = (id) => {
        setSelectedCandidateIds((prev) =>
            prev.includes(id) ? prev.filter((item) => item !== id) : [...prev, id],
        );
    };

    const toggleAllCandidates = (checked) => {
        setSelectedCandidateIds(checked ? selectableCandidates.map((s) => s.id) : []);
    };

    const toggleMember = (id) => {
        setSelectedMemberIds((prev) =>
            prev.includes(id) ? prev.filter((item) => item !== id) : [...prev, id],
        );
    };

    const toggleAllMembers = (checked) => {
        setSelectedMemberIds(checked ? filteredMembers.map((m) => m.santri_id) : []);
    };

    const submitAssign = (confirmMigrateGrades = false) => {
        if (!activeTargetKelas || selectedCandidateIds.length === 0) return;

        setSubmitting(true);
        router.post(
            appUrl('/manajemen-kelas/assign'),
            {
                target_kelas_id: activeTargetKelas.id,
                santri_ids: selectedCandidateIds,
                confirm_migrate_grades: confirmMigrateGrades,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setSelectedCandidateIds([]);
                    setMigrateModalOpen(false);
                },
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const handleClickAssign = () => {
        if (!activeTargetKelas || selectedCandidateIds.length === 0 || blockedSelected.length > 0) {
            return;
        }
        if (candidatesWithGrades.length > 0) {
            setMigrateModalOpen(true);
            return;
        }
        submitAssign(false);
    };

    const submitRemoveMembers = () => {
        if (!activeTargetKelas || selectedMemberIds.length === 0) return;

        setSubmitting(true);
        router.post(
            appUrl('/manajemen-kelas/remove'),
            {
                kelas_id: activeTargetKelas.id,
                santri_ids: selectedMemberIds,
                exit_status: exitStatus,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setSelectedMemberIds([]);
                    setRemoveModalOpen(false);
                },
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const targetGenderMismatchCount = useMemo(() => {
        if (!activeTargetKelas) return 0;
        return selectedCandidates.filter((s) => s.jenis_kelamin !== activeTargetKelas.jenis_kelamin).length;
    }, [selectedCandidates, activeTargetKelas]);

    return (
        <>
            <Head title="Manajemen Kelas" />

            <ZenithShell
                activeNav="manajemen-kelas"
                user={user}
                periodeLabel={
                    periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum Ada Periode'
                }
            >
                <div className="mx-auto max-w-7xl space-y-4">
                    {/* Header */}
                    <div className="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-2">
                                <h1 className="text-lg font-bold tracking-tight text-slate-900 sm:text-xl dark:text-white">
                                    Manajemen Kelas &amp; Anggota Rombel
                                </h1>
                                {selectedTa?.is_active && (
                                    <span className="rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-300">
                                        Tertaut Tahun Aktif
                                    </span>
                                )}
                            </div>
                            <p className="mt-0.5 hidden text-xs text-slate-500 sm:block dark:text-gray-400">
                                Masukkan dan kelola banyak santri sekaligus ke kelas pada Tahun Ajaran aktif (berlaku untuk Semester Ganjil &amp; Genap berjalan).
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <Link
                                href={appUrl('/rombel')}
                                className="inline-flex h-9 items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200"
                            >
                                &larr; Rombel &amp; Wali Kelas
                            </Link>
                            <Link
                                href={appUrl('/santri')}
                                className="inline-flex h-9 items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200"
                            >
                                Data Santri
                            </Link>
                        </div>
                    </div>

                    <FormErrorAlert errors={pageErrors} />

                    {/* Selector Tahun Ajaran & Kelas Target */}
                    <div className="rounded-xl border border-slate-200 bg-white p-3.5 dark:border-[#1F2937] dark:bg-[#111827]">
                        <div className="grid grid-cols-1 gap-3 md:grid-cols-12">
                            <div className="md:col-span-4">
                                <label htmlFor="mk-ta" className="block text-[11px] font-medium text-slate-500 dark:text-gray-400">
                                    Tahun Ajaran
                                </label>
                                <select
                                    id="mk-ta"
                                    value={selectedTa?.id ? String(selectedTa.id) : ''}
                                    onChange={(e) =>
                                        navigateContext({
                                            tahun_ajaran_id: e.target.value,
                                            kelas_id: '',
                                        })
                                    }
                                    className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-medium text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    {tahunAjarans.map((ta) => (
                                        <option key={ta.id} value={String(ta.id)}>
                                            {ta.nama} {ta.is_active ? '(Tahun Aktif)' : ''} · {ta.kelas_count} kelas
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div className="md:col-span-5">
                                <label htmlFor="mk-kelas" className="block text-[11px] font-medium text-slate-500 dark:text-gray-400">
                                    Kelas Target Dikelola
                                </label>
                                <select
                                    id="mk-kelas"
                                    value={activeTargetKelas?.id ? String(activeTargetKelas.id) : ''}
                                    onChange={(e) => navigateContext({ kelas_id: e.target.value })}
                                    className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-medium text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    {kelasList.length === 0 ? (
                                        <option value="">-- Belum ada kelas di Tahun Ajaran ini --</option>
                                    ) : (
                                        kelasList.map((k) => (
                                            <option key={k.id} value={String(k.id)}>
                                                {k.nama_kelas} ({k.jenis_kelamin === 'P' ? 'Akhwat' : 'Ikhwan'} · {k.santri_count} santri)
                                            </option>
                                        ))
                                    )}
                                </select>
                            </div>

                            <div className="flex flex-col justify-end md:col-span-3">
                                {activeTargetKelas ? (
                                    <div className="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-[11px] dark:border-gray-800 dark:bg-[#0B0F17]">
                                        <div className="font-semibold text-slate-800 dark:text-gray-200">
                                            Wali: {activeTargetKelas.wali_kelas_nama}
                                        </div>
                                        <div className="text-slate-500 dark:text-gray-400">
                                            {activeTargetKelas.jenjang.toUpperCase()} · Tingkat {activeTargetKelas.tingkat_kelas} ·{' '}
                                            {activeTargetKelas.jenis_kelamin === 'P' ? 'Akhwat' : 'Ikhwan'}
                                        </div>
                                    </div>
                                ) : (
                                    <Link
                                        href={appUrl('/rombel')}
                                        className="inline-flex h-9 items-center justify-center rounded-lg bg-[#059669] px-3 text-xs font-semibold text-white hover:bg-[#047857]"
                                    >
                                        + Buat Kelas di Rombel
                                    </Link>
                                )}
                            </div>
                        </div>
                    </div>

                    {!activeTargetKelas ? (
                        <div className="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-xs text-slate-500 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-400">
                            Belum ada rombel/kelas pada Tahun Ajaran terpilih. Buat kelas terlebih dahulu di menu{' '}
                            <Link href={appUrl('/rombel')} className="font-semibold text-emerald-600 underline">
                                Rombel &amp; Wali Kelas
                            </Link>
                            .
                        </div>
                    ) : (
                        <div className="grid grid-cols-1 gap-4 lg:grid-cols-12">
                            {/* Panel Kiri: Masukkan Santri Secara Massal */}
                            <section className="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white lg:col-span-7 dark:border-[#1F2937] dark:bg-[#111827]">
                                <div className="border-b border-slate-200 bg-slate-50/70 p-3.5 dark:border-[#1F2937] dark:bg-[#0B0F17]/60">
                                    <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                        <div>
                                            <h2 className="text-sm font-bold text-slate-900 dark:text-white">
                                                Tambahkan Santri ke {activeTargetKelas.nama_kelas}
                                            </h2>
                                            <p className="text-[11px] text-slate-500 dark:text-gray-400">
                                                Pilih sumber santri, centang peserta didik, lalu masukkan secara massal.
                                            </p>
                                        </div>

                                        <button
                                            type="button"
                                            disabled={
                                                submitting ||
                                                selectedCandidateIds.length === 0 ||
                                                targetGenderMismatchCount > 0 ||
                                                blockedSelected.length > 0
                                            }
                                            onClick={handleClickAssign}
                                            className="inline-flex h-9 shrink-0 items-center justify-center rounded-lg bg-[#059669] px-3.5 text-xs font-semibold text-white hover:bg-[#047857] disabled:opacity-50"
                                        >
                                            + Masukkan ({selectedCandidateIds.length}) Santri
                                        </button>
                                    </div>

                                    {/* Filter Sumber & Cari */}
                                    <div className="mt-3 space-y-2.5">
                                        <div className="flex flex-wrap items-center gap-1.5">
                                            {SOURCE_OPTIONS.map((opt) => (
                                                <button
                                                    key={opt.value}
                                                    type="button"
                                                    onClick={() =>
                                                        navigateContext({
                                                            source: opt.value,
                                                            source_kelas_id: opt.value === 'kelas' ? filters.source_kelas_id : '',
                                                        })
                                                    }
                                                    className={`rounded-lg border px-2.5 py-1 text-[11px] font-semibold transition-colors ${
                                                        (filters.source ?? 'unplaced') === opt.value
                                                            ? 'border-emerald-600 bg-emerald-600 text-white'
                                                            : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-300'
                                                    }`}
                                                >
                                                    {opt.label}
                                                </button>
                                            ))}
                                        </div>

                                        <div className="grid grid-cols-1 gap-2 sm:grid-cols-12">
                                            {filters.source === 'kelas' && (
                                                <div className="sm:col-span-5">
                                                    <select
                                                        aria-label="Pilih kelas sumber"
                                                        value={filters.source_kelas_id ? String(filters.source_kelas_id) : ''}
                                                        onChange={(e) =>
                                                            navigateContext({
                                                                source: 'kelas',
                                                                source_kelas_id: e.target.value,
                                                            })
                                                        }
                                                        className="h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                    >
                                                        <option value="">-- Pilih Kelas Sumber --</option>
                                                        {sourceKelasOptions.map((sk) => (
                                                            <option key={sk.id} value={String(sk.id)}>
                                                                {sk.nama_kelas} ({sk.tahun_ajaran_nama} · {sk.santri_count} santri)
                                                            </option>
                                                        ))}
                                                    </select>
                                                </div>
                                            )}

                                            <div className={filters.source === 'kelas' ? 'sm:col-span-4' : 'sm:col-span-8'}>
                                                <form
                                                    onSubmit={(e) => {
                                                        e.preventDefault();
                                                        navigateContext({ q: searchText });
                                                    }}
                                                    className="flex gap-1.5"
                                                >
                                                    <input
                                                        type="text"
                                                        value={searchText}
                                                        onChange={(e) => setSearchText(e.target.value)}
                                                        placeholder="Cari nama atau NIS..."
                                                        className="h-8 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                    />
                                                    <button
                                                        type="submit"
                                                        className="h-8 shrink-0 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-200"
                                                    >
                                                        Cari
                                                    </button>
                                                </form>
                                            </div>

                                            <div className={filters.source === 'kelas' ? 'sm:col-span-3' : 'sm:col-span-4'}>
                                                <select
                                                    aria-label="Filter gender kandidat"
                                                    value={filters.gender ?? 'match'}
                                                    onChange={(e) => navigateContext({ gender: e.target.value })}
                                                    className="h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                >
                                                    <option value="match">
                                                        Sesuai Kelas ({activeTargetKelas.jenis_kelamin === 'P' ? 'Akhwat' : 'Ikhwan'})
                                                    </option>
                                                    <option value="all">Semua JK</option>
                                                    <option value="L">Ikhwan (L)</option>
                                                    <option value="P">Akhwat (P)</option>
                                                </select>
                                            </div>
                                        </div>

                                        {(targetGenderMismatchCount > 0 || blockedSelected.length > 0) && (
                                            <div className="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] font-medium text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-300">
                                                {targetGenderMismatchCount > 0 && (
                                                    <p>
                                                        {targetGenderMismatchCount} santri terpilih berbeda kelompok Ikhwan/Akhwat dengan kelas tujuan.
                                                    </p>
                                                )}
                                                {blockedSelected.length > 0 && (
                                                    <p>
                                                        {blockedSelected.map((s) => s.nama_lengkap).join(', ')} sudah berstatus Final/Published pada semester aktif. Buka ke Draft di Cetak E-Rapor terlebih dahulu.
                                                    </p>
                                                )}
                                            </div>
                                        )}
                                    </div>
                                </div>

                                <div className="flex items-center justify-between border-b border-slate-100 px-3.5 py-2 text-xs dark:border-gray-800">
                                    <label className="flex cursor-pointer items-center gap-2 font-semibold text-slate-700 dark:text-gray-200">
                                        <input
                                            type="checkbox"
                                            checked={
                                                selectableCandidates.length > 0 &&
                                                selectedCandidateIds.length === selectableCandidates.length
                                            }
                                            onChange={(e) => toggleAllCandidates(e.target.checked)}
                                            className="h-4 w-4 rounded border-slate-300 accent-emerald-600"
                                        />
                                        Pilih Semua ({selectedCandidateIds.length}/{selectableCandidates.length})
                                    </label>
                                    <span className="text-[11px] text-slate-400">
                                        Total tampil: {candidateSantris.length}
                                    </span>
                                </div>

                                {candidateSantris.length === 0 ? (
                                    <div className="p-8 text-center text-xs text-slate-500 dark:text-gray-400">
                                        {filters.source === 'unplaced'
                                            ? 'Tidak ada santri aktif yang belum memiliki kelas pada filter ini. Gunakan "Dari Kelas Lain" atau "Semua Santri Aktif" untuk memindahkan santri.'
                                            : filters.source === 'kelas' && !filters.source_kelas_id
                                              ? 'Pilih kelas sumber di atas untuk menampilkan santri yang akan dipindahkan.'
                                              : 'Tidak ada kandidat santri yang cocok dengan filter.'}
                                    </div>
                                ) : (
                                    <ul className="max-h-[32rem] divide-y divide-slate-100 overflow-y-auto dark:divide-gray-800">
                                        {candidateSantris.map((s) => {
                                            const isMismatch = s.jenis_kelamin !== activeTargetKelas.jenis_kelamin;
                                            const isBlocked = (s.blocked_final_semesters?.length ?? 0) > 0;
                                            const checked = selectedCandidateIds.includes(s.id);

                                            return (
                                                <li
                                                    key={s.id}
                                                    className={`flex items-start justify-between gap-3 px-3.5 py-2.5 text-xs ${
                                                        checked ? 'bg-emerald-50/50 dark:bg-emerald-950/20' : 'hover:bg-slate-50/70 dark:hover:bg-gray-800/30'
                                                    }`}
                                                >
                                                    <label className="flex min-w-0 flex-1 cursor-pointer items-start gap-2.5">
                                                        <input
                                                            type="checkbox"
                                                            disabled={isMismatch || isBlocked}
                                                            checked={checked}
                                                            onChange={() => toggleCandidate(s.id)}
                                                            className="mt-0.5 h-4 w-4 rounded border-slate-300 accent-emerald-600 disabled:opacity-40"
                                                        />
                                                        <div className="min-w-0">
                                                            <div className="flex flex-wrap items-center gap-1.5">
                                                                <span className="font-semibold text-slate-900 dark:text-white">
                                                                    {s.nama_lengkap}
                                                                </span>
                                                                <span className="font-mono text-[10px] text-slate-400">
                                                                    NIS {s.nis}
                                                                </span>
                                                                <span
                                                                    className={`rounded px-1.5 py-0.5 text-[10px] font-semibold ${
                                                                        s.jenis_kelamin === 'P'
                                                                            ? 'bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300'
                                                                            : 'bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300'
                                                                    }`}
                                                                >
                                                                    {s.jenis_kelamin === 'P' ? 'Akhwat' : 'Ikhwan'}
                                                                </span>
                                                            </div>
                                                            <div className="mt-1 flex flex-wrap items-center gap-1.5 text-[10px]">
                                                                {s.current_kelas_nama ? (
                                                                    <span className="rounded bg-slate-100 px-1.5 py-0.5 font-medium text-slate-600 dark:bg-gray-800 dark:text-gray-300">
                                                                        Saat ini: {s.current_kelas_nama}
                                                                    </span>
                                                                ) : (
                                                                    <span className="rounded bg-amber-50 px-1.5 py-0.5 font-medium text-amber-700 dark:bg-amber-950/40 dark:text-amber-300">
                                                                        Belum punya kelas
                                                                    </span>
                                                                )}

                                                                {s.filled_nilai_count > 0 && (
                                                                    <span className="rounded border border-amber-200 bg-amber-50 px-1.5 py-0.5 font-semibold text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-300">
                                                                        Punya {s.filled_nilai_count} nilai mapel ({s.matched_nilai_count} cocok)
                                                                    </span>
                                                                )}

                                                                {isBlocked && (
                                                                    <span className="rounded border border-rose-200 bg-rose-50 px-1.5 py-0.5 font-semibold text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300">
                                                                        Raport {s.blocked_final_semesters.join(', ')}
                                                                    </span>
                                                                )}
                                                            </div>
                                                        </div>
                                                    </label>
                                                </li>
                                            );
                                        })}
                                    </ul>
                                )}
                            </section>

                            {/* Panel Kanan: Anggota Kelas Saat Ini */}
                            <section className="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white lg:col-span-5 dark:border-[#1F2937] dark:bg-[#111827]">
                                <div className="border-b border-slate-200 bg-slate-50/70 p-3.5 dark:border-[#1F2937] dark:bg-[#0B0F17]/60">
                                    <div className="flex items-center justify-between gap-2">
                                        <div>
                                            <h2 className="text-sm font-bold text-slate-900 dark:text-white">
                                                Anggota {activeTargetKelas.nama_kelas}
                                            </h2>
                                            <p className="text-[11px] text-slate-500 dark:text-gray-400">
                                                {currentMembers.length} santri aktif terdaftar di kelas ini.
                                            </p>
                                        </div>
                                    </div>

                                    <div className="mt-2.5 flex flex-col gap-2 sm:flex-row">
                                        <input
                                            type="text"
                                            value={memberSearch}
                                            onChange={(e) => setMemberSearch(e.target.value)}
                                            placeholder="Filter anggota kelas..."
                                            className="h-8 flex-1 rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                        />
                                        {selectedMemberIds.length > 0 && (
                                            <div className="flex items-center gap-1.5">
                                                <select
                                                    aria-label="Status keluar kelas"
                                                    value={exitStatus}
                                                    onChange={(e) => setExitStatus(e.target.value)}
                                                    className="h-8 rounded-lg border border-slate-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                >
                                                    <option value="mutasi">Keluarkan (Mutasi)</option>
                                                    <option value="lulus">Tandai Lulus</option>
                                                    <option value="pengabdian">Pengabdian (13)</option>
                                                </select>
                                                <button
                                                    type="button"
                                                    onClick={() => setRemoveModalOpen(true)}
                                                    className="h-8 shrink-0 rounded-lg border border-rose-300 bg-rose-50 px-2.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300"
                                                >
                                                    Proses ({selectedMemberIds.length})
                                                </button>
                                            </div>
                                        )}
                                    </div>
                                </div>

                                <div className="flex items-center justify-between border-b border-slate-100 px-3.5 py-2 text-xs dark:border-gray-800">
                                    <label className="flex cursor-pointer items-center gap-2 font-semibold text-slate-700 dark:text-gray-200">
                                        <input
                                            type="checkbox"
                                            checked={
                                                filteredMembers.length > 0 &&
                                                selectedMemberIds.length === filteredMembers.length
                                            }
                                            onChange={(e) => toggleAllMembers(e.target.checked)}
                                            className="h-4 w-4 rounded border-slate-300 accent-emerald-600"
                                        />
                                        Pilih Anggota ({selectedMemberIds.length}/{filteredMembers.length})
                                    </label>
                                </div>

                                {filteredMembers.length === 0 ? (
                                    <div className="p-8 text-center text-xs text-slate-500 dark:text-gray-400">
                                        Belum ada santri aktif pada kelas ini.
                                    </div>
                                ) : (
                                    <ul className="max-h-[32rem] divide-y divide-slate-100 overflow-y-auto dark:divide-gray-800">
                                        {filteredMembers.map((m) => (
                                            <li
                                                key={m.santri_id}
                                                className="flex items-center justify-between gap-2 px-3.5 py-2 text-xs hover:bg-slate-50/70 dark:hover:bg-gray-800/30"
                                            >
                                                <label className="flex min-w-0 flex-1 cursor-pointer items-center gap-2.5">
                                                    <input
                                                        type="checkbox"
                                                        checked={selectedMemberIds.includes(m.santri_id)}
                                                        onChange={() => toggleMember(m.santri_id)}
                                                        className="h-4 w-4 rounded border-slate-300 accent-emerald-600"
                                                    />
                                                    <span className="w-5 shrink-0 font-mono text-[11px] text-slate-400">
                                                        {m.no}
                                                    </span>
                                                    <div className="min-w-0">
                                                        <div className="truncate font-semibold text-slate-900 dark:text-white">
                                                            {m.nama_lengkap}
                                                        </div>
                                                        <div className="font-mono text-[10px] text-slate-400">
                                                            NIS {m.nis}
                                                        </div>
                                                    </div>
                                                </label>
                                                <div className="shrink-0 text-right">
                                                    {m.raport_status && (
                                                        <span className="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium uppercase text-slate-600 dark:bg-gray-800 dark:text-gray-300">
                                                            {m.raport_status}
                                                        </span>
                                                    )}
                                                    {m.rata_rata_nilai !== null && (
                                                        <div className="mt-0.5 font-mono text-[10px] font-semibold text-slate-700 dark:text-gray-200">
                                                            Avg {m.rata_rata_nilai}
                                                        </div>
                                                    )}
                                                </div>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </section>
                        </div>
                    )}
                </div>
            </ZenithShell>

            {/* Modal Peringatan Migrasi Nilai */}
            <ModalDialog
                open={migrateModalOpen}
                onClose={() => !submitting && setMigrateModalOpen(false)}
                title="Peringatan: Santri Sudah Memiliki Nilai Raport"
                maxWidthClass="max-w-lg"
            >
                <div className="space-y-3 text-xs text-slate-600 dark:text-gray-300">
                    <div className="rounded-lg border border-amber-200 bg-amber-50 p-3 text-amber-900 dark:border-amber-900/60 dark:bg-amber-950/35 dark:text-amber-200">
                        Sebagian santri yang akan dimasukkan ke <strong>{activeTargetKelas?.nama_kelas}</strong> sudah memiliki nilai draft pada semester aktif di kelas asalnya. Jika Anda menyetujui, nilai pada mata pelajaran yang sama akan <strong>otomatis dipindahkan</strong> ke kelas tujuan.
                    </div>

                    <ul className="max-h-56 space-y-2 overflow-y-auto rounded-lg border border-slate-200 bg-slate-50 p-3 dark:border-gray-800 dark:bg-[#0B0F17]">
                        {candidatesWithGrades.map((s) => (
                            <li key={s.id} className="space-y-0.5 border-b border-slate-200 pb-1.5 last:border-0 last:pb-0 dark:border-gray-800">
                                <div className="font-semibold text-slate-900 dark:text-white">
                                    {s.nama_lengkap} <span className="font-normal text-slate-500">({s.current_kelas_nama})</span>
                                </div>
                                <div className="text-[11px]">
                                    <strong>{s.matched_nilai_count}</strong> dari <strong>{s.filled_nilai_count}</strong> nilai mapel cocok &amp; akan otomatis dipindahkan.
                                </div>
                                {(s.unmatched_mapels?.length ?? 0) > 0 && (
                                    <div className="text-[11px] font-medium text-rose-600 dark:text-rose-400">
                                        Belum di-plot di kelas tujuan: {s.unmatched_mapels.join(', ')}
                                    </div>
                                )}
                            </li>
                        ))}
                    </ul>

                    <div className="flex justify-end gap-2 pt-1">
                        <button
                            type="button"
                            disabled={submitting}
                            onClick={() => setMigrateModalOpen(false)}
                            className="h-9 rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            disabled={submitting}
                            onClick={() => submitAssign(true)}
                            className="h-9 rounded-lg bg-[#059669] px-4 text-xs font-semibold text-white hover:bg-[#047857] disabled:opacity-50"
                        >
                            {submitting ? 'Memindahkan...' : 'Setujui & Pindahkan Santri + Nilai'}
                        </button>
                    </div>
                </div>
            </ModalDialog>

            {/* Modal Konfirmasi Keluarkan Anggota */}
            <ModalDialog
                open={removeModalOpen}
                onClose={() => !submitting && setRemoveModalOpen(false)}
                title="Konfirmasi Perubahan Anggota Kelas"
                maxWidthClass="max-w-md"
            >
                <div className="space-y-4 text-xs text-slate-600 dark:text-gray-300">
                    <p>
                        Proses <strong>{selectedMemberIds.length} santri</strong> dari kelas{' '}
                        <strong>{activeTargetKelas?.nama_kelas}</strong> sebagai{' '}
                        <strong>
                            {exitStatus === 'lulus'
                                ? 'Lulus'
                                : exitStatus === 'pengabdian'
                                  ? 'Pengabdian (13)'
                                  : 'Mutasi / Keluar Kelas'}
                        </strong>
                        ?
                    </p>
                    <div className="flex justify-end gap-2">
                        <button
                            type="button"
                            disabled={submitting}
                            onClick={() => setRemoveModalOpen(false)}
                            className="h-9 rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            disabled={submitting}
                            onClick={submitRemoveMembers}
                            className="h-9 rounded-lg bg-rose-600 px-4 text-xs font-semibold text-white hover:bg-rose-700 disabled:opacity-50"
                        >
                            {submitting ? 'Memproses...' : 'Ya, Proses'}
                        </button>
                    </div>
                </div>
            </ModalDialog>
        </>
    );
}
