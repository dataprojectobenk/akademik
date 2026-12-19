// resources/js/Pages/Tahfidz/Sertifikasi/Index.jsx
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

const STATUS_BADGE = {
    draft: 'border-slate-200 bg-slate-100 text-slate-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300',
    terbit: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300',
    remedial: 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300',
};

const SERTIFIKAT_FIELD_IDS = {
    santri_id: 'sf-santri',
    mustawa_id: 'sf-mustawa',
    jenis_ujian: 'sf-jenis',
    status: 'sf-status',
    no_sertifikat: 'sf-no',
    no_bulan_keluar: 'sf-bulan',
    tanggal_sertifikat: 'sf-tgl',
    juzs: 'sf-juzs',
};

function makeEmptySlots(count, existing = []) {
    const slots = [];
    for (let i = 0; i < count; i++) {
        const cur = existing[i];
        slots.push({
            juz_ke: cur?.juz_ke ? String(cur.juz_ke) : String(i + 1),
            nilai_tasmi: cur?.nilai_tasmi ?? '',
            nilai_munaqosyah: cur?.nilai_munaqosyah ?? '',
            penguji_id: cur?.penguji_id ?? '',
            tanggal_ujian: cur?.tanggal_ujian ?? '',
        });
    }
    return slots;
}

function previewSertifikatScores(juzs, calc) {
    const tasmi = [];
    const munaqosyah = [];
    (juzs ?? []).forEach((s) => {
        if (s.nilai_tasmi !== '' && s.nilai_tasmi !== null && s.nilai_tasmi !== undefined) {
            tasmi.push(Number(s.nilai_tasmi));
        }
        if (s.nilai_munaqosyah !== '' && s.nilai_munaqosyah !== null && s.nilai_munaqosyah !== undefined) {
            munaqosyah.push(Number(s.nilai_munaqosyah));
        }
    });

    const rataTasmi = tasmi.length > 0 ? Math.round((tasmi.reduce((a, b) => a + b, 0) / tasmi.length) * 100) / 100 : null;
    const rataMunaqosyah = munaqosyah.length > 0 ? Math.round((munaqosyah.reduce((a, b) => a + b, 0) / munaqosyah.length) * 100) / 100 : null;

    let nilaiAkhir = null;
    if (rataTasmi !== null && rataMunaqosyah !== null) {
        const bT = Number(calc?.tahfizh_bobot_tasmi ?? 50);
        const bM = Number(calc?.tahfizh_bobot_munaqosyah ?? 50);
        const raw = ((rataTasmi * bT) + (rataMunaqosyah * bM)) / 100;
        nilaiAkhir = calc?.pembulatan_nilai === 'round_integer' ? Math.round(raw) : Math.round(raw * 100) / 100;
    }

    return { rataTasmi, rataMunaqosyah, nilaiAkhir };
}

export default function TahfidzSertifikasiIndex({
    semesters = [],
    selectedSemester = null,
    sertifikats = null,
    stats = {},
    santriOptions = [],
    mustawas = [],
    asatidzOptions = [],
    pengaturanCalc = {},
    filters = {},
    canEdit = false,
    periodeAktif = null,
}) {
    const { auth } = usePage().props;
    const user = auth?.user;

    const [jenisFilter, setJenisFilter] = useState(filters.jenis_ujian ?? 'all');
    const [statusFilter, setStatusFilter] = useState(filters.status ?? 'all');
    const [mustawaFilter, setMustawaFilter] = useState(filters.mustawa_id ?? '');
    const [searchText, setSearchText] = useState(filters.q ?? '');

    const [modalOpen, setModalOpen] = useState(false);
    const [editingRow, setEditingRow] = useState(null);
    const [deletingRow, setDeletingRow] = useState(null);
    const formRef = useRef(null);

    const tahfizhMustawas = useMemo(
        () => mustawas.filter((m) => m.tipe === 'tahfizh'),
        [mustawas],
    );

    const defaultMustawaId = useMemo(
        () => (tahfizhMustawas[0]?.id ? String(tahfizhMustawas[0].id) : mustawas[0]?.id ? String(mustawas[0].id) : ''),
        [tahfizhMustawas, mustawas],
    );

    const todayStr = useMemo(() => new Date().toISOString().slice(0, 10), []);

    const form = useForm({
        semester_id: selectedSemester?.id ? String(selectedSemester.id) : '',
        santri_id: santriOptions[0]?.id ? String(santriOptions[0].id) : '',
        mustawa_id: defaultMustawaId,
        jenis_ujian: 'PTM',
        no_sertifikat: '',
        no_bulan_keluar: '',
        tanggal_sertifikat: todayStr,
        status: 'draft',
        catatan: '',
        juzs: makeEmptySlots(3),
    });

    const navigateFilters = (overrides = {}) => {
        const params = {
            semester_id: overrides.semester_id ?? selectedSemester?.id ?? '',
            jenis_ujian: overrides.jenis_ujian ?? jenisFilter,
            status: overrides.status ?? statusFilter,
            mustawa_id: overrides.mustawa_id ?? mustawaFilter,
            q: overrides.q ?? searchText,
        };
        const clean = {};
        Object.entries(params).forEach(([k, v]) => {
            if (
                v !== ''
                && v !== null
                && v !== undefined
                && !(k === 'jenis_ujian' && v === 'all')
                && !(k === 'status' && v === 'all')
            ) {
                clean[k] = v;
            }
        });
        router.get(appUrl('/tahfidz/sertifikasi'), clean, {
            preserveState: true,
            replace: true,
        });
    };

    const openCreateModal = () => {
        setEditingRow(null);
        form.clearErrors();
        const firstSantri = santriOptions[0];
        form.setData({
            semester_id: selectedSemester?.id ? String(selectedSemester.id) : '',
            santri_id: firstSantri?.id ? String(firstSantri.id) : '',
            mustawa_id: firstSantri?.mustawa_id ? String(firstSantri.mustawa_id) : defaultMustawaId,
            jenis_ujian: 'PTM',
            no_sertifikat: '',
            no_bulan_keluar: '',
            tanggal_sertifikat: todayStr,
            status: 'draft',
            catatan: '',
            juzs: makeEmptySlots(3),
        });
        setModalOpen(true);
    };

    const openEditModal = (row) => {
        setEditingRow(row);
        form.clearErrors();
        const count = row.jenis_ujian === 'PAM' ? 6 : 3;
        form.setData({
            semester_id: selectedSemester?.id ? String(selectedSemester.id) : '',
            santri_id: String(row.santri_id),
            mustawa_id: String(row.mustawa_id),
            jenis_ujian: row.jenis_ujian,
            no_sertifikat: row.no_sertifikat ?? '',
            no_bulan_keluar: row.no_bulan_keluar ?? '',
            tanggal_sertifikat: row.tanggal_sertifikat ?? '',
            status: row.status ?? 'draft',
            catatan: row.catatan ?? '',
            juzs: makeEmptySlots(count, row.juzs ?? []),
        });
        setModalOpen(true);
    };

    const handleSantriChange = (santriId) => {
        const picked = santriOptions.find((s) => String(s.id) === String(santriId));
        form.setData((prev) => ({
            ...prev,
            santri_id: santriId,
            mustawa_id: picked?.mustawa_id ? String(picked.mustawa_id) : prev.mustawa_id,
        }));
    };

    const handleJenisChange = (jenis) => {
        const count = jenis === 'PAM' ? 6 : 3;
        form.setData((prev) => ({
            ...prev,
            jenis_ujian: jenis,
            juzs: makeEmptySlots(count, prev.juzs),
        }));
    };

    const updateJuzSlot = (idx, field, value) => {
        form.setData((prev) => {
            const next = [...prev.juzs];
            next[idx] = { ...next[idx], [field]: value };
            return { ...prev, juzs: next };
        });
    };

    const handleSave = (e) => {
        e.preventDefault();
        const options = {
            preserveScroll: true,
            onSuccess: () => setModalOpen(false),
            onError: (errors) => scrollToFirstFormError(errors, formRef, SERTIFIKAT_FIELD_IDS),
        };

        if (editingRow) {
            form.put(appUrl(`/tahfidz/sertifikasi/${editingRow.id}`), options);
        } else {
            form.post(appUrl('/tahfidz/sertifikasi'), options);
        }
    };

    const handleConfirmDelete = () => {
        if (!deletingRow) return;
        router.delete(appUrl(`/tahfidz/sertifikasi/${deletingRow.id}`), {
            preserveScroll: true,
            onSuccess: () => setDeletingRow(null),
        });
    };

    const livePreview = previewSertifikatScores(form.data.juzs, pengaturanCalc);
    const list = sertifikats?.data ?? [];

    return (
        <>
            <Head title="Ujian PTM, PAM & Sertifikat Tahfidz" />

            <ZenithShell
                activeNav="tahfidz-sertifikat"
                user={user}
                periodeLabel={periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum diatur'}
            >
                <div className="mx-auto max-w-7xl space-y-2.5 sm:space-y-4">
                    {/* Header */}
                    <div className="flex items-center justify-between gap-2">
                        <div className="min-w-0">
                            <h1 className="truncate text-base font-bold tracking-tight text-slate-900 sm:text-xl dark:text-white">
                                Ujian PTM, PAM &amp; Sertifikat
                            </h1>
                            <p className="mt-0.5 hidden text-xs text-slate-500 sm:block dark:text-gray-400">
                                Pengelolaan paket ujian 3 Juz (PTM) dan 6 Juz (PAM) dengan kalkulasi otomatis tanpa error formula serta penomoran sertifikat.
                            </p>
                        </div>

                        {canEdit && (
                            <button
                                type="button"
                                onClick={openCreateModal}
                                disabled={santriOptions.length === 0}
                                className="inline-flex h-8 shrink-0 items-center justify-center rounded-lg bg-[#059669] px-3 text-[11px] font-semibold whitespace-nowrap text-white hover:bg-[#047857] disabled:opacity-50 sm:h-9 sm:px-3.5 sm:text-xs"
                            >
                                + PTM / PAM
                            </button>
                        )}
                    </div>

                    {/* KPI Strip (1 baris ringkas di mobile) */}
                    <div className="grid grid-cols-5 gap-1.5 sm:gap-3">
                        <div className="rounded-lg border border-slate-200 bg-white px-1.5 py-1.5 text-center sm:p-3 sm:text-left dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="truncate text-[10px] font-medium text-slate-500 sm:text-[11px] dark:text-gray-400">
                                <span className="sm:hidden">Total</span>
                                <span className="hidden sm:inline">Total Ujian</span>
                            </div>
                            <div className="mt-0.5 font-mono text-sm font-bold text-slate-900 sm:mt-1 sm:text-xl dark:text-white">{stats.total ?? 0}</div>
                        </div>
                        <div className="rounded-lg border border-slate-200 bg-white px-1.5 py-1.5 text-center sm:p-3 sm:text-left dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="truncate text-[10px] font-medium text-slate-500 sm:text-[11px] dark:text-gray-400">
                                <span className="sm:hidden">PTM</span>
                                <span className="hidden sm:inline">PTM (3 Juz)</span>
                            </div>
                            <div className="mt-0.5 font-mono text-sm font-bold text-sky-600 sm:mt-1 sm:text-xl">{stats.ptm_count ?? 0}</div>
                        </div>
                        <div className="rounded-lg border border-slate-200 bg-white px-1.5 py-1.5 text-center sm:p-3 sm:text-left dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="truncate text-[10px] font-medium text-slate-500 sm:text-[11px] dark:text-gray-400">
                                <span className="sm:hidden">PAM</span>
                                <span className="hidden sm:inline">PAM (6 Juz)</span>
                            </div>
                            <div className="mt-0.5 font-mono text-sm font-bold text-indigo-600 sm:mt-1 sm:text-xl">{stats.pam_count ?? 0}</div>
                        </div>
                        <div className="rounded-lg border border-slate-200 bg-white px-1.5 py-1.5 text-center sm:p-3 sm:text-left dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="truncate text-[10px] font-medium text-slate-500 sm:text-[11px] dark:text-gray-400">
                                <span className="sm:hidden">Terbit</span>
                                <span className="hidden sm:inline">Sertifikat Terbit</span>
                            </div>
                            <div className="mt-0.5 font-mono text-sm font-bold text-emerald-600 sm:mt-1 sm:text-xl">{stats.terbit_count ?? 0}</div>
                        </div>
                        <div className="rounded-lg border border-slate-200 bg-white px-1.5 py-1.5 text-center sm:p-3 sm:text-left dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="truncate text-[10px] font-medium text-slate-500 sm:text-[11px] dark:text-gray-400">
                                <span className="sm:hidden">Draft</span>
                                <span className="hidden sm:inline">Draft / Remedial</span>
                            </div>
                            <div className="mt-0.5 font-mono text-sm font-bold text-amber-600 sm:mt-1 sm:text-xl">{stats.draft_remedial_count ?? 0}</div>
                        </div>
                    </div>

                    {/* Filter Bar */}
                    <div className="grid grid-cols-2 gap-2 rounded-lg border border-slate-200 bg-white p-2.5 sm:grid-cols-12 sm:gap-2.5 sm:p-3 dark:border-[#1F2937] dark:bg-[#111827]">
                        <div className="sm:col-span-3">
                            <select
                                aria-label="Filter semester"
                                value={selectedSemester?.id ? String(selectedSemester.id) : ''}
                                onChange={(e) => navigateFilters({ semester_id: e.target.value })}
                                className="h-8 w-full rounded-lg border border-slate-200 bg-white px-2 text-[11px] sm:h-9 sm:px-2.5 sm:text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            >
                                {semesters.map((s) => (
                                    <option key={s.id} value={String(s.id)}>
                                        {s.nama} · {s.tahun_ajaran} {s.is_active ? '(Aktif)' : ''}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div className="sm:col-span-2">
                            <select
                                aria-label="Filter jenis ujian"
                                value={jenisFilter}
                                onChange={(e) => {
                                    setJenisFilter(e.target.value);
                                    navigateFilters({ jenis_ujian: e.target.value });
                                }}
                                className="h-8 w-full rounded-lg border border-slate-200 bg-white px-2 text-[11px] sm:h-9 sm:px-2.5 sm:text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            >
                                <option value="all">Semua Ujian</option>
                                <option value="PTM">PTM (3 Juz)</option>
                                <option value="PAM">PAM (6 Juz)</option>
                            </select>
                        </div>
                        <div className="sm:col-span-2">
                            <select
                                aria-label="Filter status sertifikat"
                                value={statusFilter}
                                onChange={(e) => {
                                    setStatusFilter(e.target.value);
                                    navigateFilters({ status: e.target.value });
                                }}
                                className="h-8 w-full rounded-lg border border-slate-200 bg-white px-2 text-[11px] sm:h-9 sm:px-2.5 sm:text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            >
                                <option value="all">Semua Status</option>
                                <option value="draft">Draft</option>
                                <option value="terbit">Terbit</option>
                                <option value="remedial">Remedial</option>
                            </select>
                        </div>
                        <div className="sm:col-span-2">
                            <select
                                aria-label="Filter mustawa"
                                value={mustawaFilter}
                                onChange={(e) => {
                                    setMustawaFilter(e.target.value);
                                    navigateFilters({ mustawa_id: e.target.value });
                                }}
                                className="h-8 w-full rounded-lg border border-slate-200 bg-white px-2 text-[11px] sm:h-9 sm:px-2.5 sm:text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            >
                                <option value="">Semua Mustawa</option>
                                {mustawas.map((m) => (
                                    <option key={m.id} value={String(m.id)}>
                                        {m.nama}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div className="col-span-2 flex gap-1.5 sm:col-span-3">
                            <input
                                type="search"
                                placeholder="Cari santri, NIS, no. sertifikat..."
                                value={searchText}
                                onChange={(e) => setSearchText(e.target.value)}
                                onKeyDown={(e) => {
                                    if (e.key === 'Enter') {
                                        e.preventDefault();
                                        navigateFilters({ q: searchText });
                                    }
                                }}
                                className="h-8 w-full min-w-0 rounded-lg border border-slate-200 bg-white px-2.5 text-xs sm:h-9 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                            <button
                                type="button"
                                onClick={() => navigateFilters({ q: searchText })}
                                className="h-8 shrink-0 rounded-lg border border-slate-200 bg-slate-50 px-3 text-xs font-medium text-slate-700 hover:bg-slate-100 sm:h-9 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-200"
                            >
                                Cari
                            </button>
                        </div>
                    </div>

                    {/* Table */}
                    {list.length === 0 ? (
                        <div className="rounded-lg border border-dashed border-slate-300 bg-white p-8 text-center text-xs text-slate-500 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-400">
                            Belum ada data ujian PTM / PAM pada filter ini.
                        </div>
                    ) : (
                        <div className="overflow-hidden rounded-lg border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-xs">
                                    <thead className="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#0B0F17] dark:text-gray-400">
                                        <tr className="border-b border-slate-200 dark:border-gray-800">
                                            <th className="px-3.5 py-2.5">Santri / NIS</th>
                                            <th className="px-3.5 py-2.5">Ujian &amp; Mustawa</th>
                                            <th className="px-3.5 py-2.5">Paket Juz</th>
                                            <th className="px-3 py-2.5 text-center">Rata Tasmi&apos;</th>
                                            <th className="px-3 py-2.5 text-center">Rata Munaqosyah</th>
                                            <th className="px-3 py-2.5 text-center">Nilai Akhir</th>
                                            <th className="px-3.5 py-2.5">No. Sertifikat / Bulan</th>
                                            <th className="px-3.5 py-2.5">Status</th>
                                            {canEdit && <th className="px-3.5 py-2.5 text-right">Aksi</th>}
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                        {list.map((row) => (
                                            <tr key={row.id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/30">
                                                <td className="px-3.5 py-2.5">
                                                    <div className="font-semibold text-slate-900 dark:text-white">{row.santri_nama}</div>
                                                    <div className="font-mono text-[10px] text-slate-400">NIS {row.santri_nis}</div>
                                                </td>
                                                <td className="px-3.5 py-2.5 whitespace-nowrap">
                                                    <span className={`inline-flex rounded border px-2 py-0.5 text-[10px] font-bold ${
                                                        row.jenis_ujian === 'PAM'
                                                            ? 'border-indigo-200 bg-indigo-50 text-indigo-700 dark:border-indigo-900 dark:bg-indigo-950/40 dark:text-indigo-300'
                                                            : 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300'
                                                    }`}>
                                                        {row.jenis_ujian}
                                                    </span>
                                                    <div className="mt-0.5 text-[10px] text-slate-500">{row.mustawa_nama}</div>
                                                </td>
                                                <td className="px-3.5 py-2.5 font-mono text-slate-700 dark:text-gray-200">
                                                    Juz {row.paket_juz}
                                                </td>
                                                <td className="px-3 py-2.5 text-center font-mono">{row.rata_rata_tasmi ?? '-'}</td>
                                                <td className="px-3 py-2.5 text-center font-mono">{row.rata_rata_munaqosyah ?? '-'}</td>
                                                <td className="px-3 py-2.5 text-center font-mono font-bold text-slate-900 dark:text-white">
                                                    {row.nilai_akhir ?? '-'}
                                                </td>
                                                <td className="px-3.5 py-2.5">
                                                    <div className="font-mono text-[11px] text-slate-800 dark:text-gray-200">
                                                        {row.no_sertifikat || '-'}
                                                    </div>
                                                    {(row.no_bulan_keluar || row.tanggal_sertifikat) && (
                                                        <div className="font-mono text-[10px] text-slate-400">
                                                            {row.no_bulan_keluar ? `Bln: ${row.no_bulan_keluar}` : ''}
                                                            {row.no_bulan_keluar && row.tanggal_sertifikat ? ' · ' : ''}
                                                            {row.tanggal_sertifikat}
                                                        </div>
                                                    )}
                                                </td>
                                                <td className="px-3.5 py-2.5 whitespace-nowrap">
                                                    <span className={`inline-flex rounded border px-2 py-0.5 text-[10px] font-semibold capitalize ${STATUS_BADGE[row.status] ?? STATUS_BADGE.draft}`}>
                                                        {row.status}
                                                    </span>
                                                </td>
                                                {canEdit && (
                                                    <td className="px-3.5 py-2.5 text-right whitespace-nowrap">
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
                                                                onClick={() => setDeletingRow(row)}
                                                                className="rounded border border-rose-200 px-2 py-1 text-[11px] font-medium text-rose-700 hover:bg-rose-50 dark:border-rose-900/60 dark:text-rose-400"
                                                            >
                                                                Hapus
                                                            </button>
                                                        </div>
                                                    </td>
                                                )}
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>

                            {sertifikats?.last_page > 1 && (
                                <div className="flex items-center justify-between border-t border-slate-200 px-3.5 py-2.5 text-[11px] text-slate-500 dark:border-gray-800">
                                    <span>
                                        Menampilkan {sertifikats.from ?? 0}–{sertifikats.to ?? 0} dari {sertifikats.total} sertifikat
                                    </span>
                                    <div className="flex gap-1">
                                        {sertifikats.links.map((link, idx) => (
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
                        </div>
                    )}
                </div>
            </ZenithShell>

            {/* Modal Tambah / Edit PTM & PAM */}
            <ModalDialog
                open={modalOpen}
                onClose={() => setModalOpen(false)}
                title={editingRow ? `Edit Ujian ${editingRow.jenis_ujian} — ${editingRow.santri_nama}` : 'Catat Ujian PTM / PAM'}
                maxWidthClass="max-w-3xl"
            >
                <form ref={formRef} onSubmit={handleSave} className="space-y-4 p-6">
                    <FormErrorAlert errors={form.errors} />

                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        {!editingRow && (
                            <div>
                                <label htmlFor="sf-santri" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                    Santri
                                </label>
                                <select
                                    id="sf-santri"
                                    value={form.data.santri_id}
                                    onChange={(e) => handleSantriChange(e.target.value)}
                                    className={`mt-1 h-9 w-full rounded-lg border bg-white px-2.5 text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.santri_id))}`}
                                >
                                    {santriOptions.map((s) => (
                                        <option key={s.id} value={String(s.id)}>
                                            {s.nis} — {s.nama_lengkap}
                                        </option>
                                    ))}
                                </select>
                                <FieldError message={form.errors.santri_id} />
                            </div>
                        )}

                        <div>
                            <label htmlFor="sf-mustawa" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Mustawa
                            </label>
                            <select
                                id="sf-mustawa"
                                value={form.data.mustawa_id}
                                onChange={(e) => form.setData('mustawa_id', e.target.value)}
                                className={`mt-1 h-9 w-full rounded-lg border bg-white px-2.5 text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.mustawa_id))}`}
                            >
                                {mustawas.map((m) => (
                                    <option key={m.id} value={String(m.id)}>
                                        {m.nama}
                                    </option>
                                ))}
                            </select>
                            <FieldError message={form.errors.mustawa_id} />
                        </div>

                        <div>
                            <label htmlFor="sf-jenis" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Jenis Ujian
                            </label>
                            <select
                                id="sf-jenis"
                                value={form.data.jenis_ujian}
                                onChange={(e) => handleJenisChange(e.target.value)}
                                className={`mt-1 h-9 w-full rounded-lg border bg-white px-2.5 text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.jenis_ujian))}`}
                            >
                                <option value="PTM">PTM (3 Juz)</option>
                                <option value="PAM">PAM (6 Juz)</option>
                            </select>
                            <FieldError message={form.errors.jenis_ujian} />
                        </div>
                    </div>

                    {/* Rincian Slot Juz */}
                    <div id="sf-juzs" className="space-y-2 rounded-lg border border-slate-200 p-3 dark:border-gray-800">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <span className="text-xs font-semibold text-slate-800 dark:text-gray-200">
                                Rincian Slot Juz ({form.data.jenis_ujian === 'PAM' ? '6 Juz' : '3 Juz'})
                            </span>
                            <div className="flex gap-3 text-[11px] text-slate-500">
                                <span>Rata Tasmi&apos;: <strong className="font-mono text-slate-900 dark:text-white">{livePreview.rataTasmi ?? '-'}</strong></span>
                                <span>Rata Munaqosyah: <strong className="font-mono text-slate-900 dark:text-white">{livePreview.rataMunaqosyah ?? '-'}</strong></span>
                                <span>Nilai Akhir: <strong className="font-mono text-emerald-600">{livePreview.nilaiAkhir ?? '-'}</strong></span>
                            </div>
                        </div>
                        <FieldError message={form.errors.juzs} />

                        <div className="space-y-2">
                            {form.data.juzs.map((slot, idx) => (
                                <div key={idx} className="grid grid-cols-2 gap-2 rounded border border-slate-100 bg-slate-50/70 p-2 sm:grid-cols-12 sm:items-center dark:border-gray-800 dark:bg-[#0B0F17]">
                                    <div className="sm:col-span-2">
                                        <label className="block text-[10px] text-slate-500">Juz #{idx + 1}</label>
                                        <input
                                            type="number"
                                            min="1"
                                            max="30"
                                            value={slot.juz_ke}
                                            onChange={(e) => updateJuzSlot(idx, 'juz_ke', e.target.value)}
                                            className="mt-0.5 h-8 w-full rounded border border-slate-200 bg-white px-2 text-center font-mono text-xs dark:border-gray-700 dark:bg-[#111827] dark:text-white"
                                        />
                                        <FieldError message={form.errors[`juzs.${idx}.juz_ke`]} />
                                    </div>
                                    <div className="sm:col-span-2">
                                        <label className="block text-[10px] text-slate-500">Tasmi&apos;</label>
                                        <input
                                            type="number"
                                            min="0"
                                            max="100"
                                            step="0.01"
                                            placeholder="0–100"
                                            value={slot.nilai_tasmi}
                                            onChange={(e) => updateJuzSlot(idx, 'nilai_tasmi', e.target.value)}
                                            className="mt-0.5 h-8 w-full rounded border border-slate-200 bg-white px-2 text-center font-mono text-xs dark:border-gray-700 dark:bg-[#111827] dark:text-white"
                                        />
                                    </div>
                                    <div className="sm:col-span-2">
                                        <label className="block text-[10px] text-slate-500">Munaqosyah</label>
                                        <input
                                            type="number"
                                            min="0"
                                            max="100"
                                            step="0.01"
                                            placeholder="0–100"
                                            value={slot.nilai_munaqosyah}
                                            onChange={(e) => updateJuzSlot(idx, 'nilai_munaqosyah', e.target.value)}
                                            className="mt-0.5 h-8 w-full rounded border border-slate-200 bg-white px-2 text-center font-mono text-xs dark:border-gray-700 dark:bg-[#111827] dark:text-white"
                                        />
                                    </div>
                                    <div className="sm:col-span-3">
                                        <label className="block text-[10px] text-slate-500">Penguji</label>
                                        <select
                                            value={slot.penguji_id}
                                            onChange={(e) => updateJuzSlot(idx, 'penguji_id', e.target.value)}
                                            className="mt-0.5 h-8 w-full rounded border border-slate-200 bg-white px-2 text-xs dark:border-gray-700 dark:bg-[#111827] dark:text-white"
                                        >
                                            <option value="">-- Penguji --</option>
                                            {asatidzOptions.map((u) => (
                                                <option key={u.id} value={String(u.id)}>
                                                    {u.nama_lengkap}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                    <div className="sm:col-span-3">
                                        <label className="block text-[10px] text-slate-500">Tgl Ujian</label>
                                        <input
                                            type="date"
                                            value={slot.tanggal_ujian}
                                            onChange={(e) => updateJuzSlot(idx, 'tanggal_ujian', e.target.value)}
                                            className="mt-0.5 h-8 w-full rounded border border-slate-200 bg-white px-2 text-xs dark:border-gray-700 dark:bg-[#111827] dark:text-white"
                                        />
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>

                    {/* Metadata Sertifikat */}
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-4">
                        <div>
                            <label htmlFor="sf-no" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                No. Sertifikat
                            </label>
                            <input
                                id="sf-no"
                                type="text"
                                placeholder="Contoh: 012/PTM/2025"
                                value={form.data.no_sertifikat}
                                onChange={(e) => form.setData('no_sertifikat', e.target.value)}
                                className={`mt-1 h-9 w-full rounded-lg border bg-white px-2.5 font-mono text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.no_sertifikat))}`}
                            />
                            <FieldError message={form.errors.no_sertifikat} />
                        </div>

                        <div>
                            <label htmlFor="sf-bulan" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                No. Bulan Keluar
                            </label>
                            <input
                                id="sf-bulan"
                                type="text"
                                placeholder="Contoh: IX / 2025"
                                value={form.data.no_bulan_keluar}
                                onChange={(e) => form.setData('no_bulan_keluar', e.target.value)}
                                className={`mt-1 h-9 w-full rounded-lg border bg-white px-2.5 font-mono text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.no_bulan_keluar))}`}
                            />
                            <FieldError message={form.errors.no_bulan_keluar} />
                        </div>

                        <div>
                            <label htmlFor="sf-tgl" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Tanggal Sertifikat
                            </label>
                            <input
                                id="sf-tgl"
                                type="date"
                                value={form.data.tanggal_sertifikat}
                                onChange={(e) => form.setData('tanggal_sertifikat', e.target.value)}
                                className={`mt-1 h-9 w-full rounded-lg border bg-white px-2.5 text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.tanggal_sertifikat))}`}
                            />
                            <FieldError message={form.errors.tanggal_sertifikat} />
                        </div>

                        <div>
                            <label htmlFor="sf-status" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Status
                            </label>
                            <select
                                id="sf-status"
                                value={form.data.status}
                                onChange={(e) => form.setData('status', e.target.value)}
                                className={`mt-1 h-9 w-full rounded-lg border bg-white px-2.5 text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.status))}`}
                            >
                                <option value="draft">Draft</option>
                                <option value="terbit">Terbit</option>
                                <option value="remedial">Remedial</option>
                            </select>
                            <FieldError message={form.errors.status} />
                        </div>
                    </div>

                    <div>
                        <label htmlFor="sf-catatan" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Catatan
                        </label>
                        <textarea
                            id="sf-catatan"
                            rows={2}
                            value={form.data.catatan}
                            onChange={(e) => form.setData('catatan', e.target.value)}
                            className="mt-1 w-full rounded-lg border border-slate-200 bg-white p-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        />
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
                            {form.processing ? 'Menyimpan...' : 'Simpan Sertifikat'}
                        </button>
                    </div>
                </form>
            </ModalDialog>

            {/* Konfirmasi Hapus Sertifikat */}
            <ModalDialog
                open={Boolean(deletingRow)}
                onClose={() => setDeletingRow(null)}
                title="Hapus Data PTM / PAM?"
                maxWidthClass="max-w-md"
            >
                <div className="space-y-4 p-6">
                    <p className="text-xs text-slate-600 dark:text-gray-300">
                        Hapus data ujian <strong>{deletingRow?.jenis_ujian}</strong> milik <strong>{deletingRow?.santri_nama}</strong> (Juz {deletingRow?.paket_juz})?
                    </p>
                    <div className="flex justify-end gap-2">
                        <button
                            type="button"
                            onClick={() => setDeletingRow(null)}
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
                </div>
            </ModalDialog>
        </>
    );
}
