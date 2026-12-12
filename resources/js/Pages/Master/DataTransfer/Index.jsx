// resources/js/Pages/Master/DataTransfer/Index.jsx
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useMemo, useRef, useState } from 'react';
import {
    FieldError,
    FormErrorAlert,
    fieldBorderClass,
    scrollToFirstFormError,
} from '../../../Components/FormErrorFeedback';
import ZenithShell from '../../../Components/ZenithShell';
import { appUrl } from '../../../lib/url';

export default function DataTransferIndex({
    kelasOptions = [],
    stats = {},
    isSuperAdmin = false,
    dbSummary = null,
    periodeAktif = null,
}) {
    const { auth } = usePage().props;
    const user = auth?.user;

    const [exportKelasId, setExportKelasId] = useState('all');
    const [exportStatus, setExportStatus] = useState('all');
    const [exportFormat, setExportFormat] = useState('xlsx');
    const importFormRef = useRef(null);

    const [kantinPreview, setKantinPreview] = useState(null);
    const [kantinLoading, setKantinLoading] = useState(false);
    const [kantinFetchError, setKantinFetchError] = useState('');
    const [kantinFilter, setKantinFilter] = useState('all');
    const [kantinOnDuplicate, setKantinOnDuplicate] = useState('skip');
    const [kantinRestoreTrashed, setKantinRestoreTrashed] = useState(false);
    const [genderOverrides, setGenderOverrides] = useState({});
    const [selectedNis, setSelectedNis] = useState(null);
    const [kantinSubmitting, setKantinSubmitting] = useState(false);

    const loadKantinPreview = async () => {
        setKantinLoading(true);
        setKantinFetchError('');
        try {
            const res = await fetch(appUrl('/impor-ekspor/kantin/preview'), {
                headers: { Accept: 'application/json' },
            });
            const data = await res.json();
            if (!res.ok || !data.connected) {
                setKantinPreview(null);
                setKantinFetchError(data.error || 'Gagal memuat pratinjau database kantin.');
                return;
            }
            setKantinPreview(data);
            setGenderOverrides({});
            setSelectedNis(
                data.items.filter((it) => it.status === 'new').map((it) => it.nis),
            );
        } catch {
            setKantinFetchError('Tidak dapat terhubung ke server untuk memuat data kantin.');
        } finally {
            setKantinLoading(false);
        }
    };

    const kantinItemsWithOverrides = useMemo(() => {
        if (!kantinPreview?.items) {
            return [];
        }
        return kantinPreview.items.map((item) => {
            const gender = genderOverrides[item.nis] ?? item.jenis_kelamin;
            const jenjangLabel = item.tingkat_kelas <= 9 ? 'Wustha' : 'Ulya';
            const genderLabel = gender === 'P' ? 'Akhwat' : 'Ikhwan';
            return {
                ...item,
                effective_gender: gender,
                effective_kelas: `${item.tingkat_kelas} ${jenjangLabel} ${genderLabel}`,
            };
        });
    }, [kantinPreview, genderOverrides]);

    const visibleKantinItems = useMemo(() => {
        if (kantinFilter === 'new') {
            return kantinItemsWithOverrides.filter((it) => it.status === 'new');
        }
        if (kantinFilter === 'duplicate') {
            return kantinItemsWithOverrides.filter((it) => it.status !== 'new');
        }
        return kantinItemsWithOverrides;
    }, [kantinItemsWithOverrides, kantinFilter]);

    const toggleNisSelection = (nis) => {
        setSelectedNis((prev) => {
            const current = prev ?? [];
            return current.includes(nis) ? current.filter((n) => n !== nis) : [...current, nis];
        });
    };

    const handleKantinImportSubmit = () => {
        setKantinSubmitting(true);
        router.post(
            appUrl('/impor-ekspor/kantin/import'),
            {
                on_duplicate: kantinOnDuplicate,
                restore_trashed: kantinRestoreTrashed,
                nis_list: selectedNis ?? [],
                gender_overrides: genderOverrides,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    loadKantinPreview();
                },
                onFinish: () => setKantinSubmitting(false),
            },
        );
    };

    const importForm = useForm({
        file: null,
        kelas_id: kelasOptions[0]?.id ? String(kelasOptions[0].id) : '',
    });

    const nilaiImportForm = useForm({
        file: null,
    });

    const nonAkademikImportForm = useForm({
        kelas_id: kelasOptions[0]?.id ? String(kelasOptions[0].id) : '',
        file: null,
    });

    const dbImportForm = useForm({
        file: null,
        confirmation: '',
    });

    const importFieldIds = {
        kelas_id: 'dt-import-kelas',
        file: 'dt-import-file',
    };

    const handleImportSubmit = (e) => {
        e.preventDefault();
        importForm.post(appUrl('/impor-ekspor/santri/import'), {
            forceFormData: true,
            onSuccess: () => {
                importForm.reset('file');
            },
            onError: (errors) => scrollToFirstFormError(errors, importFormRef, importFieldIds),
        });
    };

    const buildExportSantriUrl = () => {
        const params = new URLSearchParams();
        params.set('format', exportFormat);
        if (exportKelasId !== 'all') {
            params.set('kelas_id', exportKelasId);
        }
        if (exportStatus !== 'all') {
            params.set('status_santri', exportStatus);
        }
        return `${appUrl('/impor-ekspor/santri/export')}?${params.toString()}`;
    };

    return (
        <>
            <Head title="Impor & Ekspor Data" />

            <ZenithShell
                activeNav="impor-ekspor"
                user={user}
                periodeLabel={
                    periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum Ada Periode'
                }
            >
                <div className="mx-auto max-w-6xl space-y-6">
                    {/* Header */}
                    <div className="border-b border-slate-200 pb-4 dark:border-[#1F2937]">
                        <p className="text-xs font-medium text-emerald-700 dark:text-emerald-400">
                            Pusat Transfer Data · Excel (.xlsx) &amp; CSV
                        </p>
                        <h1 className="mt-1 text-xl font-bold tracking-tight text-slate-900 dark:text-white">
                            Template, Impor &amp; Ekspor Data
                        </h1>
                        <p className="mt-1 text-xs text-slate-500 dark:text-gray-400">
                            Kelola template unggahan massal, impor data santri dari Excel, dan ekspor data master untuk arsip maupun pembaruan massal.
                        </p>
                    </div>

                    {/* Ringkasan Ringkas */}
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div className="rounded-xl border border-slate-200 bg-white px-4 py-3.5 dark:border-[#1F2937] dark:bg-[#111827]">
                            <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                Total Santri
                            </p>
                            <p className="mt-1 font-mono text-xl font-bold tabular-nums text-slate-900 dark:text-white">
                                {stats.total_santri ?? 0}
                            </p>
                        </div>
                        <div className="rounded-xl border border-slate-200 bg-white px-4 py-3.5 dark:border-[#1F2937] dark:bg-[#111827]">
                            <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                Santri Aktif
                            </p>
                            <p className="mt-1 font-mono text-xl font-bold tabular-nums text-emerald-700 dark:text-emerald-400">
                                {stats.santri_aktif ?? 0}
                            </p>
                        </div>
                        <div className="rounded-xl border border-slate-200 bg-white px-4 py-3.5 dark:border-[#1F2937] dark:bg-[#111827]">
                            <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                Total Asatidz &amp; Staf
                            </p>
                            <p className="mt-1 font-mono text-xl font-bold tabular-nums text-slate-900 dark:text-white">
                                {stats.total_asatidz ?? 0}
                            </p>
                        </div>
                    </div>

                    {/* 3 Panel Utama: Template, Impor, Ekspor */}
                    <div className="grid grid-cols-1 gap-5 lg:grid-cols-12">
                        {/* Panel 1: Download Template */}
                        <section className="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 lg:col-span-4 dark:border-[#1F2937] dark:bg-[#111827]">
                            <div>
                                <span className="inline-block rounded bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                                    Langkah 1 · Template
                                </span>
                                <h2 className="mt-2.5 text-sm font-bold text-slate-900 dark:text-white">
                                    Template Excel Data Santri
                                </h2>
                                <p className="mt-1.5 text-xs leading-relaxed text-slate-500 dark:text-gray-400">
                                    Berkas <span className="font-mono font-semibold">.xlsx</span> resmi dilengkapi contoh baris serta sheet{' '}
                                    <span className="font-medium text-slate-700 dark:text-gray-300">Panduan Pengisian</span>.
                                </p>

                                <ul className="mt-4 space-y-1.5 border-t border-slate-100 pt-3 text-xs text-slate-600 dark:border-gray-800 dark:text-gray-300">
                                    <li>
                                        • Kolom wajib: <span className="font-mono font-semibold">nis</span>,{' '}
                                        <span className="font-mono font-semibold">nisn</span>,{' '}
                                        <span className="font-mono font-semibold">nama_lengkap</span>
                                    </li>
                                    <li>• Tanpa kolom nomor absen/urut</li>
                                    <li>• Simpan NISN &amp; No. HP sebagai Teks agar angka 0 di depan tidak hilang</li>
                                </ul>
                            </div>

                            <div className="mt-5 pt-3 border-t border-slate-100 dark:border-gray-800">
                                <a
                                    href={appUrl('/impor-ekspor/santri/template')}
                                    className="inline-flex h-10 w-full items-center justify-center gap-2 rounded-lg border border-emerald-600 bg-emerald-50/70 px-4 text-xs font-semibold text-emerald-800 transition-colors hover:bg-emerald-100 dark:border-emerald-500/60 dark:bg-emerald-950/40 dark:text-emerald-300 dark:hover:bg-emerald-950/70"
                                >
                                    <svg className="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.8} d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                    </svg>
                                    <span>Unduh Template Excel (.xlsx)</span>
                                </a>
                            </div>
                        </section>

                        {/* Panel 2: Impor Data Santri */}
                        <section className="rounded-xl border border-slate-200 bg-white p-5 lg:col-span-4 dark:border-[#1F2937] dark:bg-[#111827]">
                            <span className="inline-block rounded bg-sky-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-sky-700 dark:bg-sky-950/40 dark:text-sky-300">
                                Langkah 2 · Impor
                            </span>
                            <h2 className="mt-2.5 text-sm font-bold text-slate-900 dark:text-white">
                                Impor Santri (Excel / CSV)
                            </h2>
                            <p className="mt-1.5 text-xs leading-relaxed text-slate-500 dark:text-gray-400">
                                Unggah berkas <span className="font-mono">.xlsx</span> atau <span className="font-mono">.csv</span>. Santri dengan NIS sama akan diperbarui otomatis.
                            </p>

                            <form ref={importFormRef} onSubmit={handleImportSubmit} className="mt-4 space-y-3.5">
                                <div>
                                    <label htmlFor="dt-import-kelas" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                        Tempatkan ke Kelas (Opsional)
                                    </label>
                                    <select
                                        id="dt-import-kelas"
                                        aria-invalid={Boolean(importForm.errors.kelas_id)}
                                        value={importForm.data.kelas_id}
                                        onChange={(e) => importForm.setData('kelas_id', e.target.value)}
                                        className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-xs text-slate-900 dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(importForm.errors.kelas_id))}`}
                                    >
                                        <option value="">-- Tidak langsung ditempatkan --</option>
                                        {kelasOptions.map((k) => (
                                            <option key={k.id} value={String(k.id)}>
                                                {k.nama_kelas}
                                            </option>
                                        ))}
                                    </select>
                                    <FieldError message={importForm.errors.kelas_id} />
                                </div>

                                <div>
                                    <label htmlFor="dt-import-file" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                        Pilih Berkas (.xlsx / .csv) <span className="text-rose-600">*</span>
                                    </label>
                                    <input
                                        id="dt-import-file"
                                        type="file"
                                        accept=".xlsx,.csv,.txt,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv"
                                        required
                                        aria-invalid={Boolean(importForm.errors.file)}
                                        onChange={(e) => importForm.setData('file', e.target.files?.[0] ?? null)}
                                        className="mt-1 block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white dark:text-gray-300 dark:file:bg-emerald-500 dark:file:text-slate-950"
                                    />
                                    <FieldError message={importForm.errors.file} />
                                </div>

                                <FormErrorAlert
                                    errors={importForm.errors}
                                    fieldIds={importFieldIds}
                                    formRef={importFormRef}
                                />

                                <button
                                    type="submit"
                                    disabled={importForm.processing}
                                    className="inline-flex h-10 w-full items-center justify-center gap-2 rounded-lg bg-[#0B1713] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#162C24] disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950 dark:hover:bg-emerald-400"
                                >
                                    {importForm.processing ? 'Memproses Impor...' : 'Mulai Impor Data Santri'}
                                </button>
                            </form>
                        </section>

                        {/* Panel 3: Ekspor Data */}
                        <section className="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 lg:col-span-4 dark:border-[#1F2937] dark:bg-[#111827]">
                            <div>
                                <span className="inline-block rounded bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-slate-600 dark:bg-gray-800 dark:text-gray-300">
                                    Ekspor Data
                                </span>
                                <h2 className="mt-2.5 text-sm font-bold text-slate-900 dark:text-white">
                                    Ekspor Data Santri &amp; Asatidz
                                </h2>
                                <p className="mt-1.5 text-xs leading-relaxed text-slate-500 dark:text-gray-400">
                                    Unduh data lengkap ke format Excel atau CSV berdasarkan kelas dan status.
                                </p>

                                <div className="mt-4 space-y-3">
                                    <div>
                                        <label htmlFor="dt-exp-kelas" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                            Filter Kelas
                                        </label>
                                        <select
                                            id="dt-exp-kelas"
                                            value={exportKelasId}
                                            onChange={(e) => setExportKelasId(e.target.value)}
                                            className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                        >
                                            <option value="all">Semua Kelas</option>
                                            {kelasOptions.map((k) => (
                                                <option key={k.id} value={String(k.id)}>
                                                    {k.nama_kelas}
                                                </option>
                                            ))}
                                        </select>
                                    </div>

                                    <div className="grid grid-cols-2 gap-2">
                                        <div>
                                            <label htmlFor="dt-exp-status" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                                Status
                                            </label>
                                            <select
                                                id="dt-exp-status"
                                                value={exportStatus}
                                                onChange={(e) => setExportStatus(e.target.value)}
                                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                            >
                                                <option value="all">Semua</option>
                                                <option value="aktif">Aktif</option>
                                                <option value="cuti">Cuti</option>
                                                <option value="lulus">Lulus</option>
                                                <option value="pindah">Pindah</option>
                                                <option value="keluar">Keluar</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label htmlFor="dt-exp-fmt" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                                Format
                                            </label>
                                            <select
                                                id="dt-exp-fmt"
                                                value={exportFormat}
                                                onChange={(e) => setExportFormat(e.target.value)}
                                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                            >
                                                <option value="xlsx">Excel (.xlsx)</option>
                                                <option value="csv">CSV (.csv)</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div className="mt-5 space-y-2 border-t border-slate-100 pt-3 dark:border-gray-800">
                                <a
                                    href={buildExportSantriUrl()}
                                    className="inline-flex h-10 w-full items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 text-xs font-semibold text-white transition-colors hover:bg-slate-800 dark:bg-emerald-500 dark:text-slate-950 dark:hover:bg-emerald-400"
                                >
                                    Unduh Data Santri ({exportFormat.toUpperCase()})
                                </a>
                                <a
                                    href={appUrl('/impor-ekspor/asatidz/export')}
                                    className="inline-flex h-9 w-full items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-200 dark:hover:bg-gray-800"
                                >
                                    Unduh Direktori Asatidz (.xlsx)
                                </a>
                            </div>
                        </section>
                    </div>

                    {/* Panel Integrasi Impor dari Aplikasi Kantin (kasa_apps) */}
                    <section className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                        <div className="flex flex-col gap-3 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between dark:border-[#1F2937]">
                            <div>
                                <span className="inline-block rounded bg-amber-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-amber-700 dark:bg-amber-950/40 dark:text-amber-300">
                                    Integrasi kasa_apps · Anti-Duplikasi
                                </span>
                                <h2 className="mt-1.5 text-sm font-bold text-slate-900 dark:text-white">
                                    Impor Data Santri dari Aplikasi Kantin (kasa_apps)
                                </h2>
                                <p className="mt-1 text-xs text-slate-500 dark:text-gray-400">
                                    Menarik santri aktif tingkat 7–12 dari kantin dengan deteksi duplikat NIS &amp; nama serta pemisahan otomatis kelas Ikhwan &amp; Akhwat.
                                </p>
                            </div>
                            <button
                                type="button"
                                disabled={kantinLoading}
                                onClick={loadKantinPreview}
                                className="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-[#0B1713] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#162C24] disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950 dark:hover:bg-emerald-400"
                            >
                                {kantinLoading ? 'Memuat Pratinjau...' : kantinPreview ? 'Muat Ulang Pratinjau' : 'Muat Pratinjau dari kasa_apps'}
                            </button>
                        </div>

                        {kantinFetchError && (
                            <div role="alert" className="border-b border-rose-200 bg-rose-50 px-5 py-3 text-xs text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-300">
                                {kantinFetchError}
                            </div>
                        )}

                        {kantinPreview && (
                            <div className="space-y-4 p-5">
                                <div className="flex flex-wrap items-center justify-between gap-3">
                                    <div className="flex flex-wrap items-center gap-2 text-xs">
                                        <span className="rounded-md bg-emerald-50 px-2.5 py-1 font-medium text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                                            Siap Impor Baru: {kantinPreview.summary.ready_new}
                                        </span>
                                        <span className="rounded-md bg-amber-50 px-2.5 py-1 font-medium text-amber-700 dark:bg-amber-950/40 dark:text-amber-300">
                                            Duplikat NIS: {kantinPreview.summary.duplicate_nis}
                                        </span>
                                        <span className="rounded-md bg-rose-50 px-2.5 py-1 font-medium text-rose-700 dark:bg-rose-950/40 dark:text-rose-300">
                                            Duplikat Nama: {kantinPreview.summary.duplicate_name}
                                        </span>
                                        <span className="rounded-md bg-sky-50 px-2.5 py-1 font-medium text-sky-700 dark:bg-sky-950/40 dark:text-sky-300">
                                            Ikhwan: {kantinItemsWithOverrides.filter((i) => i.effective_gender === 'L').length}
                                        </span>
                                        <span className="rounded-md bg-pink-50 px-2.5 py-1 font-medium text-pink-700 dark:bg-pink-950/40 dark:text-pink-300">
                                            Akhwat: {kantinItemsWithOverrides.filter((i) => i.effective_gender === 'P').length}
                                        </span>
                                    </div>

                                    <div className="flex flex-wrap items-center gap-2">
                                        <select
                                            aria-label="Filter status kantin"
                                            value={kantinFilter}
                                            onChange={(e) => setKantinFilter(e.target.value)}
                                            className="h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                        >
                                            <option value="all">Semua ({kantinItemsWithOverrides.length})</option>
                                            <option value="new">Siap Impor Baru ({kantinPreview.summary.ready_new})</option>
                                            <option value="duplicate">Konflik / Duplikat ({kantinPreview.summary.duplicate_nis + kantinPreview.summary.duplicate_name})</option>
                                        </select>

                                        <select
                                            aria-label="Kebijakan duplikasi"
                                            value={kantinOnDuplicate}
                                            onChange={(e) => setKantinOnDuplicate(e.target.value)}
                                            className="h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                        >
                                            <option value="skip">Lewati Data Duplikat (Aman)</option>
                                            <option value="update">Perbarui Data Jika NIS Cocok</option>
                                        </select>
                                    </div>
                                </div>

                                {kantinOnDuplicate === 'update' && (
                                    <label className="inline-flex cursor-pointer items-center gap-2 text-xs text-slate-600 dark:text-gray-300">
                                        <input
                                            type="checkbox"
                                            checked={kantinRestoreTrashed}
                                            onChange={(e) => setKantinRestoreTrashed(e.target.checked)}
                                            className="h-4 w-4 rounded border-slate-300 accent-emerald-600"
                                        />
                                        Pulihkan juga santri yang ada di Arsip bila NIS cocok
                                    </label>
                                )}

                                <div className="max-h-96 overflow-auto rounded-lg border border-slate-200 dark:border-gray-800">
                                    <table className="w-full border-collapse text-left text-xs">
                                        <thead className="sticky top-0 bg-slate-50 dark:bg-[#0B0F17]">
                                            <tr className="border-b border-slate-200 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:border-gray-800 dark:text-gray-400">
                                                <th scope="col" className="w-8 px-3 py-2">
                                                    <input
                                                        type="checkbox"
                                                        aria-label="Pilih semua santri baru"
                                                        checked={
                                                            visibleKantinItems.length > 0 &&
                                                            visibleKantinItems.every((i) => (selectedNis ?? []).includes(i.nis))
                                                        }
                                                        onChange={(e) => {
                                                            if (e.target.checked) {
                                                                setSelectedNis(visibleKantinItems.map((i) => i.nis));
                                                            } else {
                                                                setSelectedNis([]);
                                                            }
                                                        }}
                                                        className="h-4 w-4 rounded border-slate-300 accent-emerald-600"
                                                    />
                                                </th>
                                                <th scope="col" className="px-3 py-2">NIS</th>
                                                <th scope="col" className="px-3 py-2">Nama Santri</th>
                                                <th scope="col" className="px-3 py-2">Gender (Edit)</th>
                                                <th scope="col" className="px-3 py-2">Kelas Tujuan (Ikhwan / Akhwat)</th>
                                                <th scope="col" className="px-3 py-2">Status Deduplikasi</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100 text-slate-700 dark:divide-gray-800 dark:text-gray-300">
                                            {visibleKantinItems.map((item) => (
                                                <tr key={item.nis} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                                    <td className="px-3 py-2">
                                                        <input
                                                            type="checkbox"
                                                            checked={(selectedNis ?? []).includes(item.nis)}
                                                            onChange={() => toggleNisSelection(item.nis)}
                                                            className="h-4 w-4 rounded border-slate-300 accent-emerald-600"
                                                        />
                                                    </td>
                                                    <td className="px-3 py-2 font-mono">{item.nis}</td>
                                                    <td className="px-3 py-2 font-semibold text-slate-900 dark:text-white">{item.nama_lengkap}</td>
                                                    <td className="px-3 py-2">
                                                        <select
                                                            aria-label={`Gender ${item.nama_lengkap}`}
                                                            value={item.effective_gender}
                                                            onChange={(e) =>
                                                                setGenderOverrides((prev) => ({
                                                                    ...prev,
                                                                    [item.nis]: e.target.value,
                                                                }))
                                                            }
                                                            className="h-8 rounded border border-slate-200 bg-white px-2 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                        >
                                                            <option value="L">Ikhwan (L)</option>
                                                            <option value="P">Akhwat (P)</option>
                                                        </select>
                                                    </td>
                                                    <td className="px-3 py-2 font-medium">{item.effective_kelas}</td>
                                                    <td className="px-3 py-2">
                                                        {item.status === 'new' ? (
                                                            <span className="rounded bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                                                                Siap Impor
                                                            </span>
                                                        ) : (
                                                            <span className="rounded bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700 dark:bg-amber-950/40 dark:text-amber-300">
                                                                {item.conflict_detail}
                                                            </span>
                                                        )}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>

                                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                    <p className="text-[11px] text-slate-500 dark:text-gray-400">
                                        Dipilih: <span className="font-mono font-semibold">{(selectedNis ?? []).length}</span> santri. Data NISN dapat dilengkapi menyusul via halaman Data Santri atau Impor Excel.
                                    </p>
                                    <button
                                        type="button"
                                        disabled={kantinSubmitting || (selectedNis ?? []).length === 0}
                                        onClick={handleKantinImportSubmit}
                                        className="inline-flex h-10 items-center justify-center rounded-lg bg-emerald-600 px-5 text-xs font-semibold text-white transition-colors hover:bg-emerald-700 disabled:opacity-50"
                                    >
                                        {kantinSubmitting ? 'Mengimpor...' : `Impor ${(selectedNis ?? []).length} Santri ke Akademik`}
                                    </button>
                                </div>
                            </div>
                        )}
                    </section>

                    {/* Panel Impor Rekap Nilai Akademik (.xlsx) & Non-Akademik E-Rapor */}
                    <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                        <section className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <span className="inline-block rounded bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                                        E-Rapor · Leger Nilai Akademik
                                    </span>
                                    <h2 className="mt-1.5 text-sm font-bold text-slate-900 dark:text-white">
                                        Impor Rekap Nilai Multi-Sheet (.xlsx)
                                    </h2>
                                    <p className="mt-1 text-xs text-slate-500 dark:text-gray-400">
                                        Mengimpor PTS, UH 1–4, dan PAS dari workbook multi-sheet (Kelas 7–12 Ikhwan &amp; Akhwat) ke periode semester aktif dan menghitung ulang peringkat.
                                    </p>
                                </div>
                                <a
                                    href={appUrl('/impor-ekspor/nilai/template')}
                                    className="inline-flex h-8 shrink-0 items-center rounded-lg border border-emerald-600 bg-emerald-50/70 px-3 text-[11px] font-semibold text-emerald-800 hover:bg-emerald-100 dark:border-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300"
                                >
                                    Unduh Contoh Format (.xlsx)
                                </a>
                            </div>
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    nilaiImportForm.post(appUrl('/impor-ekspor/nilai/import'), {
                                        forceFormData: true,
                                        onSuccess: () => nilaiImportForm.reset('file'),
                                    });
                                }}
                                className="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end"
                            >
                                <div className="flex-1">
                                    <label htmlFor="dt-import-nilai-file" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                        Berkas Rekap Nilai (.xlsx) <span className="text-rose-600">*</span>
                                    </label>
                                    <input
                                        id="dt-import-nilai-file"
                                        type="file"
                                        accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                                        required
                                        onChange={(e) => nilaiImportForm.setData('file', e.target.files?.[0] ?? null)}
                                        className="mt-1 block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white dark:text-gray-300 dark:file:bg-emerald-500 dark:file:text-slate-950"
                                    />
                                    <FieldError message={nilaiImportForm.errors.file} />
                                </div>
                                <button
                                    type="submit"
                                    disabled={nilaiImportForm.processing}
                                    className="inline-flex h-10 shrink-0 items-center justify-center rounded-lg bg-[#0B1713] px-5 text-xs font-semibold text-white transition-colors hover:bg-[#162C24] disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950"
                                >
                                    {nilaiImportForm.processing ? 'Mengimpor...' : 'Impor Nilai Excel'}
                                </button>
                            </form>
                        </section>

                        <section className="rounded-xl border border-slate-200 bg-white p-5 dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <span className="inline-block rounded bg-sky-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-sky-700 dark:bg-sky-950/40 dark:text-sky-300">
                                        E-Rapor · Sikap, Ekskul, Absensi &amp; Catatan
                                    </span>
                                    <h2 className="mt-1.5 text-sm font-bold text-slate-900 dark:text-white">
                                        Template &amp; Impor Non-Akademik Kelas (.xlsx)
                                    </h2>
                                    <p className="mt-1 text-xs text-slate-500 dark:text-gray-400">
                                        Unduh workbook 5 sheet (Absensi &amp; Catatan, 22 Sikap/Perilaku, Ekstrakurikuler, Prestasi, dan Contoh &amp; Panduan) per kelas.
                                    </p>
                                </div>
                                {nonAkademikImportForm.data.kelas_id && (
                                    <a
                                        href={appUrl(`/impor-ekspor/non-akademik/template?kelas_id=${nonAkademikImportForm.data.kelas_id}`)}
                                        className="inline-flex h-8 shrink-0 items-center rounded-lg border border-sky-600 bg-sky-50/70 px-3 text-[11px] font-semibold text-sky-800 hover:bg-sky-100 dark:border-sky-700 dark:bg-sky-950/40 dark:text-sky-300"
                                    >
                                        Unduh Template Contoh (.xlsx)
                                    </a>
                                )}
                            </div>
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    nonAkademikImportForm.post(appUrl('/impor-ekspor/non-akademik/import'), {
                                        forceFormData: true,
                                        onSuccess: () => nonAkademikImportForm.reset('file'),
                                    });
                                }}
                                className="mt-4 space-y-3"
                            >
                                <div>
                                    <label htmlFor="dt-na-kelas" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                        Pilih Kelas Tujuan <span className="text-rose-600">*</span>
                                    </label>
                                    <select
                                        id="dt-na-kelas"
                                        required
                                        value={nonAkademikImportForm.data.kelas_id}
                                        onChange={(e) => nonAkademikImportForm.setData('kelas_id', e.target.value)}
                                        className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                    >
                                        <option value="">-- Pilih Kelas --</option>
                                        {kelasOptions.map((k) => (
                                            <option key={k.id} value={String(k.id)}>
                                                {k.nama_kelas} ({k.jenis_kelamin === 'P' ? 'Akhwat' : 'Ikhwan'})
                                            </option>
                                        ))}
                                    </select>
                                    <FieldError message={nonAkademikImportForm.errors.kelas_id} />
                                </div>
                                <div className="flex flex-col gap-3 sm:flex-row sm:items-end">
                                    <div className="flex-1">
                                        <label htmlFor="dt-na-file" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                            Berkas Non-Akademik (.xlsx) <span className="text-rose-600">*</span>
                                        </label>
                                        <input
                                            id="dt-na-file"
                                            type="file"
                                            accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                                            required
                                            onChange={(e) => nonAkademikImportForm.setData('file', e.target.files?.[0] ?? null)}
                                            className="mt-1 block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white dark:text-gray-300 dark:file:bg-emerald-500 dark:file:text-slate-950"
                                        />
                                        <FieldError message={nonAkademikImportForm.errors.file} />
                                    </div>
                                    <button
                                        type="submit"
                                        disabled={nonAkademikImportForm.processing || !nonAkademikImportForm.data.kelas_id}
                                        className="inline-flex h-10 shrink-0 items-center justify-center rounded-lg bg-[#0B1713] px-5 text-xs font-semibold text-white transition-colors hover:bg-[#162C24] disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950"
                                    >
                                        {nonAkademikImportForm.processing ? 'Mengimpor...' : 'Impor Non-Akademik'}
                                    </button>
                                </div>
                            </form>
                        </section>
                    </div>

                    {/* Panel Cadangan & Pemulihan Database (Khusus Super Admin) */}
                    {isSuperAdmin && (
                        <section className="rounded-xl border border-rose-200 bg-white p-5 dark:border-rose-900/50 dark:bg-[#111827]">
                            <div className="flex flex-col gap-3 border-b border-slate-200 pb-4 sm:flex-row sm:items-center sm:justify-between dark:border-gray-800">
                                <div>
                                    <span className="inline-block rounded bg-rose-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-rose-700 dark:bg-rose-950/40 dark:text-rose-300">
                                        Khusus Super Admin · Cadangan Database
                                    </span>
                                    <h2 className="mt-1.5 text-sm font-bold text-slate-900 dark:text-white">
                                        Ekspor &amp; Impor Database Lengkap (.sql / .json)
                                    </h2>
                                    <p className="mt-1 text-xs text-slate-500 dark:text-gray-400">
                                        {dbSummary
                                            ? `Database aktif: ${dbSummary.database} (${dbSummary.driver}) · ${dbSummary.tables_count} tabel inti · ${dbSummary.total_rows} total baris.`
                                            : 'Cadangkan seluruh data master dan transaksi E-Rapor atau pulihkan dari berkas cadangan.'}
                                    </p>
                                </div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <a
                                        href={appUrl('/impor-ekspor/database/export?format=sql')}
                                        className="inline-flex h-9 items-center rounded-lg bg-[#0B1713] px-3.5 text-xs font-semibold text-white hover:bg-[#162C24] dark:bg-emerald-500 dark:text-slate-950"
                                    >
                                        Ekspor Database (.sql)
                                    </a>
                                    <a
                                        href={appUrl('/impor-ekspor/database/export?format=json')}
                                        className="inline-flex h-9 items-center rounded-lg border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-200"
                                    >
                                        Ekspor Snapshot (.json)
                                    </a>
                                </div>
                            </div>

                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    dbImportForm.post(appUrl('/impor-ekspor/database/import'), {
                                        forceFormData: true,
                                        onSuccess: () => dbImportForm.reset(),
                                    });
                                }}
                                className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-12 sm:items-end"
                            >
                                <div className="sm:col-span-6">
                                    <label htmlFor="dt-db-file" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                        Berkas Cadangan Database (.sql atau .json) <span className="text-rose-600">*</span>
                                    </label>
                                    <input
                                        id="dt-db-file"
                                        type="file"
                                        accept=".sql,.json,application/sql,application/json,text/plain"
                                        required
                                        onChange={(e) => dbImportForm.setData('file', e.target.files?.[0] ?? null)}
                                        className="mt-1 block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white dark:text-gray-300 dark:file:bg-emerald-500 dark:file:text-slate-950"
                                    />
                                    <FieldError message={dbImportForm.errors.file} />
                                </div>
                                <div className="sm:col-span-3">
                                    <label htmlFor="dt-db-confirm" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                        Ketik <span className="font-mono font-bold text-rose-600">PULIHKAN</span> <span className="text-rose-600">*</span>
                                    </label>
                                    <input
                                        id="dt-db-confirm"
                                        type="text"
                                        required
                                        placeholder="PULIHKAN"
                                        value={dbImportForm.data.confirmation}
                                        onChange={(e) => dbImportForm.setData('confirmation', e.target.value)}
                                        className="mt-1 h-10 w-full rounded-lg border border-slate-300 bg-white px-3 font-mono text-xs uppercase dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                    />
                                    <FieldError message={dbImportForm.errors.confirmation} />
                                </div>
                                <div className="sm:col-span-3">
                                    <button
                                        type="submit"
                                        disabled={dbImportForm.processing || dbImportForm.data.confirmation !== 'PULIHKAN' || !dbImportForm.data.file}
                                        className="inline-flex h-10 w-full items-center justify-center rounded-lg bg-rose-600 px-4 text-xs font-semibold text-white transition-colors hover:bg-rose-700 disabled:opacity-50"
                                    >
                                        {dbImportForm.processing ? 'Memulihkan...' : 'Impor & Pulihkan DB'}
                                    </button>
                                </div>
                            </form>
                        </section>
                    )}
                </div>
            </ZenithShell>
        </>
    );
}
