// resources/js/Pages/Tahfidz/Penilaian/Index.jsx
import { Head, router, useForm, usePage } from '@inertiajs/react';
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

const JUZ_FIELD_IDS = {
    santri_id: 'tj-santri',
    juz_ke: 'tj-juz-ke',
    nilai_tasmi: 'tj-tasmi',
    nilai_munaqosyah: 'tj-munaqosyah',
    penguji_id: 'tj-penguji',
    tanggal_ujian: 'tj-tgl',
    catatan: 'tj-catatan',
};

function readCookie(name) {
    const match = document.cookie.match(new RegExp(`(^| )${name}=([^;]+)`));
    return match ? decodeURIComponent(match[2]) : '';
}

function applyCalcRounding(val, pembulatan) {
    if (pembulatan === 'round_integer') {
        return Math.round(val);
    }
    return Math.round(val * 100) / 100;
}

function previewTahsinScore(entry, calc) {
    const raw = [
        entry?.nilai_bacaan_halaman_acak,
        entry?.nilai_halaman_talaqqi,
        entry?.nilai_lainnya,
    ];
    const nums = raw.map((v) => (v !== '' && v !== null && v !== undefined ? Number(v) : null));
    const filled = nums.filter((n) => n !== null && !Number.isNaN(n));
    if (filled.length === 0) return null;

    if (calc?.tahsin_mode_hitung === 'bobot_persen') {
        const pairs = [
            [nums[0], Number(calc.tahsin_bobot_acak ?? 34)],
            [nums[1], Number(calc.tahsin_bobot_talaqqi ?? 33)],
            [nums[2], Number(calc.tahsin_bobot_lainnya ?? 33)],
        ];
        let weightedSum = 0;
        let filledWeight = 0;
        pairs.forEach(([val, weight]) => {
            if (val !== null && !Number.isNaN(val) && weight > 0) {
                weightedSum += val * weight;
                filledWeight += weight;
            }
        });
        if (filledWeight > 0) {
            return applyCalcRounding(weightedSum / filledWeight, calc.pembulatan_nilai);
        }
    }

    const avg = filled.reduce((a, b) => a + b, 0) / filled.length;
    return applyCalcRounding(avg, calc?.pembulatan_nilai);
}

function determinePredikatClient(nilai, kkm) {
    if (nilai === null || nilai === undefined) return '-';
    if (nilai >= 90) return 'Mumtaz';
    if (nilai >= 80) return 'Jayyid Jiddan';
    if (nilai >= kkm) return 'Jayyid';
    if (nilai >= Math.max(0, kkm - 10)) return 'Maqbul';
    return 'Rosib';
}

export default function TahfidzPenilaianIndex({
    semesters = [],
    selectedSemester = null,
    halaqahOptions = [],
    activeHalaqah = null,
    mode = 'tahfizh',
    kkm = 70,
    pengaturanCalc = {},
    rows = [],
    stats = {},
    asatidzOptions = [],
    filters = {},
    canEdit = false,
    canImportExcel = false,
    isMonitorOnly = false,
    periodeAktif = null,
}) {
    const { auth, errors: pageErrors = {} } = usePage().props;
    const user = auth?.user;

    const [searchText, setSearchText] = useState(filters.q ?? '');
    const [savingBulk, setSavingBulk] = useState(false);

    // State leger Tahsin (Mustawa 1)
    const [tahsinMap, setTahsinMap] = useState({});
    // State rekap Tahfizh (Mustawa 2-6)
    const [tahfizhMap, setTahfizhMap] = useState({});
    const dirtySantriRef = useRef(new Set());

    useEffect(() => {
        dirtySantriRef.current.clear();
    }, [selectedSemester?.id, activeHalaqah?.id]);

    useEffect(() => {
        setTahsinMap((prev) => {
            const next = {};
            rows.forEach((r) => {
                if (dirtySantriRef.current.has(r.santri_id) && prev[r.santri_id]) {
                    next[r.santri_id] = prev[r.santri_id];
                    return;
                }
                next[r.santri_id] = {
                    nilai_bacaan_halaman_acak: r.tahsin?.nilai_bacaan_halaman_acak ?? '',
                    nilai_halaman_talaqqi: r.tahsin?.nilai_halaman_talaqqi ?? '',
                    nilai_lainnya: r.tahsin?.nilai_lainnya ?? '',
                    catatan: r.tahsin?.catatan ?? '',
                    rekomendasi_kenaikan_mustawa: r.rekomendasi_kenaikan_mustawa,
                };
            });
            return next;
        });
        setTahfizhMap((prev) => {
            const next = {};
            rows.forEach((r) => {
                if (dirtySantriRef.current.has(r.santri_id) && prev[r.santri_id]) {
                    next[r.santri_id] = prev[r.santri_id];
                    return;
                }
                next[r.santri_id] = {
                    total_juz_akhir: r.total_juz_akhir !== null && r.total_juz_akhir !== undefined ? String(r.total_juz_akhir) : '',
                    rincian_hafalan_snapshot: r.rincian_hafalan ?? '',
                    catatan_muhaffizh: r.catatan_muhaffizh ?? '',
                    rekomendasi_kenaikan_mustawa: r.rekomendasi_kenaikan_mustawa,
                };
            });
            return next;
        });
    }, [rows]);

    // Modal Juz Ujian (Tahfizh)
    const [juzModalOpen, setJuzModalOpen] = useState(false);
    const [targetSantri, setTargetSantri] = useState(null);
    const [editingJuz, setEditingJuz] = useState(null);
    const [deletingJuz, setDeletingJuz] = useState(null);
    const juzFormRef = useRef(null);

    // Modal Impor Excel (Admin & PJ Tahfidz)
    const [importModalOpen, setImportModalOpen] = useState(false);
    const [importMode, setImportMode] = useState(mode);
    const [importScopeAll, setImportScopeAll] = useState(false);
    const [importFile, setImportFile] = useState(null);
    const [importLoading, setImportLoading] = useState(false);
    const [importError, setImportError] = useState('');
    const [importPreview, setImportPreview] = useState(null);
    const [importRows, setImportRows] = useState([]);
    const [committingImport, setCommittingImport] = useState(false);

    useEffect(() => {
        setImportMode(mode);
    }, [mode]);

    const todayStr = useMemo(() => new Date().toISOString().slice(0, 10), []);

    const juzForm = useForm({
        semester_id: selectedSemester?.id ? String(selectedSemester.id) : '',
        santri_id: '',
        juz_ke: '1',
        nilai_tasmi: '',
        nilai_munaqosyah: '',
        penguji_id: '',
        tanggal_ujian: todayStr,
        is_remedial: false,
        catatan: '',
    });

    const navigateFilters = (overrides = {}) => {
        const params = {
            semester_id: overrides.semester_id ?? selectedSemester?.id ?? '',
            halaqah_id: overrides.halaqah_id ?? activeHalaqah?.id ?? '',
            q: overrides.q ?? searchText,
        };
        const clean = {};
        Object.entries(params).forEach(([k, v]) => {
            if (v !== '' && v !== null && v !== undefined) {
                clean[k] = v;
            }
        });
        router.get(appUrl('/tahfidz/penilaian'), clean, {
            preserveState: true,
            replace: true,
        });
    };

    const setTahsinField = (santriId, field, value) => {
        dirtySantriRef.current.add(santriId);
        setTahsinMap((prev) => ({
            ...prev,
            [santriId]: {
                ...(prev[santriId] ?? {}),
                [field]: value,
            },
        }));
    };

    const setTahfizhField = (santriId, field, value) => {
        dirtySantriRef.current.add(santriId);
        setTahfizhMap((prev) => ({
            ...prev,
            [santriId]: {
                ...(prev[santriId] ?? {}),
                [field]: value,
            },
        }));
    };

    const handleSaveTahsin = () => {
        if (!activeHalaqah || !selectedSemester) return;
        const entries = rows
            .filter((r) => !r.is_raport_locked)
            .map((r) => {
                const item = tahsinMap[r.santri_id] ?? {};
                return {
                    santri_id: r.santri_id,
                    nilai_bacaan_halaman_acak: item.nilai_bacaan_halaman_acak === '' ? null : item.nilai_bacaan_halaman_acak,
                    nilai_halaman_talaqqi: item.nilai_halaman_talaqqi === '' ? null : item.nilai_halaman_talaqqi,
                    nilai_lainnya: item.nilai_lainnya === '' ? null : item.nilai_lainnya,
                    catatan: item.catatan ?? '',
                    rekomendasi_kenaikan_mustawa: item.rekomendasi_kenaikan_mustawa ?? null,
                };
            });

        if (entries.length === 0) return;

        router.put(
            appUrl(`/tahfidz/penilaian/${activeHalaqah.id}/tahsin`),
            {
                semester_id: selectedSemester.id,
                entries,
            },
            {
                preserveScroll: true,
                onStart: () => setSavingBulk(true),
                onSuccess: () => dirtySantriRef.current.clear(),
                onFinish: () => setSavingBulk(false),
            },
        );
    };

    const handleSaveTahfizh = () => {
        if (!activeHalaqah || !selectedSemester) return;
        const entries = rows
            .filter((r) => !r.is_raport_locked)
            .map((r) => {
                const item = tahfizhMap[r.santri_id] ?? {};
                return {
                    santri_id: r.santri_id,
                    total_juz_akhir: item.total_juz_akhir === '' ? null : item.total_juz_akhir,
                    rincian_hafalan_snapshot: item.rincian_hafalan_snapshot ?? '',
                    catatan_muhaffizh: item.catatan_muhaffizh ?? '',
                    rekomendasi_kenaikan_mustawa: item.rekomendasi_kenaikan_mustawa ?? null,
                };
            });

        if (entries.length === 0) return;

        router.put(
            appUrl(`/tahfidz/penilaian/${activeHalaqah.id}/tahfizh`),
            {
                semester_id: selectedSemester.id,
                entries,
            },
            {
                preserveScroll: true,
                onStart: () => setSavingBulk(true),
                onSuccess: () => dirtySantriRef.current.clear(),
                onFinish: () => setSavingBulk(false),
            },
        );
    };

    const openCreateJuzModal = (santriRow) => {
        setTargetSantri(santriRow);
        setEditingJuz(null);
        juzForm.clearErrors();
        const usedJuzs = (santriRow.juzs ?? []).map((j) => Number(j.juz_ke));
        let suggestJuz = 1;
        while (usedJuzs.includes(suggestJuz) && suggestJuz < 30) {
            suggestJuz++;
        }
        juzForm.setData({
            semester_id: selectedSemester?.id ? String(selectedSemester.id) : '',
            santri_id: String(santriRow.santri_id),
            juz_ke: String(suggestJuz),
            nilai_tasmi: '',
            nilai_munaqosyah: '',
            penguji_id: user?.id ? String(user.id) : '',
            tanggal_ujian: todayStr,
            is_remedial: false,
            catatan: '',
        });
        setJuzModalOpen(true);
    };

    const openEditJuzModal = (santriRow, juzRow) => {
        setTargetSantri(santriRow);
        setEditingJuz(juzRow);
        juzForm.clearErrors();
        juzForm.setData({
            semester_id: selectedSemester?.id ? String(selectedSemester.id) : '',
            santri_id: String(santriRow.santri_id),
            juz_ke: String(juzRow.juz_ke),
            nilai_tasmi: juzRow.nilai_tasmi !== null && juzRow.nilai_tasmi !== undefined ? String(juzRow.nilai_tasmi) : '',
            nilai_munaqosyah: juzRow.nilai_munaqosyah !== null && juzRow.nilai_munaqosyah !== undefined ? String(juzRow.nilai_munaqosyah) : '',
            penguji_id: juzRow.penguji_id ? String(juzRow.penguji_id) : '',
            tanggal_ujian: juzRow.tanggal_ujian ?? todayStr,
            is_remedial: Boolean(juzRow.is_remedial),
            catatan: juzRow.catatan ?? '',
        });
        setJuzModalOpen(true);
    };

    const handleSaveJuz = (e) => {
        e.preventDefault();
        if (!activeHalaqah) return;

        const options = {
            preserveScroll: true,
            onSuccess: () => setJuzModalOpen(false),
            onError: (errors) => scrollToFirstFormError(errors, juzFormRef, JUZ_FIELD_IDS),
        };

        if (editingJuz) {
            juzForm.put(appUrl(`/tahfidz/penilaian/juz/${editingJuz.id}`), options);
        } else {
            juzForm.post(appUrl(`/tahfidz/penilaian/${activeHalaqah.id}/juz`), options);
        }
    };

    const handleConfirmDeleteJuz = () => {
        if (!deletingJuz) return;
        router.delete(appUrl(`/tahfidz/penilaian/juz/${deletingJuz.id}`), {
            preserveScroll: true,
            onSuccess: () => setDeletingJuz(null),
        });
    };

    const templateDownloadUrl = appUrl(
        `/tahfidz/penilaian/impor/template?semester_id=${selectedSemester?.id ?? ''}&mode=${importMode}${!importScopeAll && activeHalaqah?.id ? `&halaqah_id=${activeHalaqah.id}` : ''}`,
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
            fd.append('mode', importMode);
            if (!importScopeAll && activeHalaqah?.id) {
                fd.append('halaqah_id', String(activeHalaqah.id));
            }

            const res = await fetch(appUrl('/tahfidz/penilaian/impor/preview'), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': readCookie('XSRF-TOKEN'),
                },
                body: fd,
            });
            const json = await res.json();
            if (!res.ok || !json.status) {
                setImportError(json.message || 'Gagal membaca file Excel penilaian.');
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
            appUrl('/tahfidz/penilaian/impor/commit'),
            {
                semester_id: selectedSemester.id,
                mode: importMode,
                rows: validRows,
            },
            {
                preserveScroll: true,
                onStart: () => setCommittingImport(true),
                onFinish: () => setCommittingImport(false),
                onError: (errors) => {
                    const firstMsg = Object.values(errors ?? {})[0];
                    setImportError(firstMsg || 'Gagal menyimpan data impor penilaian.');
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
            <Head title="Penilaian Mustawa Tahfidz & Tahsin" />

            <ZenithShell
                activeNav="tahfidz-penilaian"
                user={user}
                periodeLabel={periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum diatur'}
            >
                <div className="mx-auto max-w-7xl space-y-2.5 sm:space-y-4">
                    {/* Header */}
                    <div className="flex items-center justify-between gap-2">
                        <div className="min-w-0">
                            <h1 className="truncate text-base font-bold tracking-tight text-slate-900 sm:text-xl dark:text-white">
                                Penilaian Raport Mustawa
                            </h1>
                            <p className="mt-0.5 hidden text-xs text-slate-500 sm:block dark:text-gray-400">
                                Leger penilaian adaptif: Mustawa 1 (Tahsin) vs Mustawa 2–6 (Ujian Kenaikan Juz Tasmi&apos; &amp; Munaqosyah).
                            </p>
                        </div>

                        <div className="flex shrink-0 items-center gap-1.5 sm:gap-2">
                            {canImportExcel && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setImportMode(mode);
                                        setImportError('');
                                        setImportPreview(null);
                                        setImportRows([]);
                                        setImportModalOpen(true);
                                    }}
                                    className="inline-flex h-8 shrink-0 items-center justify-center rounded-lg border border-sky-600 bg-sky-50 px-2.5 text-[11px] font-semibold whitespace-nowrap text-sky-700 hover:bg-sky-100 sm:h-9 sm:px-3.5 sm:text-xs dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300"
                                >
                                    Impor Excel
                                </button>
                            )}
                            {canEdit && activeHalaqah && rows.length > 0 && (
                                <button
                                    type="button"
                                    disabled={savingBulk}
                                    onClick={mode === 'tahsin' ? handleSaveTahsin : handleSaveTahfizh}
                                    className="inline-flex h-8 shrink-0 items-center justify-center rounded-lg bg-[#059669] px-3 text-[11px] font-semibold whitespace-nowrap text-white hover:bg-[#047857] disabled:opacity-50 sm:h-9 sm:px-4 sm:text-xs"
                                >
                                    {savingBulk
                                        ? 'Menyimpan...'
                                        : mode === 'tahsin'
                                          ? 'Simpan Nilai'
                                          : 'Simpan Rekap'}
                                </button>
                            )}
                        </div>
                    </div>

                    {!juzModalOpen && <FormErrorAlert errors={pageErrors} />}

                    {isMonitorOnly && (
                        <div className="rounded-lg border border-sky-200 bg-sky-50/80 px-2.5 py-1.5 text-[11px] leading-snug text-sky-800 sm:px-3.5 sm:py-2 sm:text-xs dark:border-sky-900/60 dark:bg-sky-950/30 dark:text-sky-200">
                            <strong>{canImportExcel ? 'Mode Monitoring & Impor:' : 'Mode Baca-Saja:'}</strong>{' '}
                            Nilai diisi langsung oleh Pengampu Tahfidz.
                            {canImportExcel ? ' Admin/PJ hanya dapat melihat atau impor Excel.' : ''}
                        </div>
                    )}

                    {/* Filter Bar */}
                    <div className="rounded-lg border border-slate-200 bg-white p-2.5 sm:p-3 dark:border-[#1F2937] dark:bg-[#111827]">
                        <div className="grid grid-cols-2 gap-2 sm:grid-cols-3 sm:gap-2.5">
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
                                        <option value="">-- Belum ada halaqah --</option>
                                    ) : (
                                        halaqahOptions.map((h) => (
                                            <option key={h.id} value={String(h.id)}>
                                                {h.nama_halaqah} ({h.mustawa_romawi} · {h.anggota_count} santri)
                                            </option>
                                        ))
                                    )}
                                </select>
                            </div>

                            <div className="col-span-2 sm:col-span-1">
                                <label className="hidden text-[11px] font-medium text-slate-500 sm:block dark:text-gray-400">
                                    Cari Santri
                                </label>
                                <div className="flex gap-1.5 sm:mt-1">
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
                        </div>

                        {activeHalaqah && (
                            <div className="mt-2 flex flex-wrap items-center gap-x-1.5 gap-y-1 text-[10px] text-slate-500 sm:mt-2.5 sm:gap-2 sm:text-[11px] dark:text-gray-400">
                                <span className={`inline-flex items-center rounded border px-1.5 py-0.5 text-[10px] font-semibold ${
                                    mode === 'tahsin'
                                        ? 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300'
                                        : 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300'
                                }`}>
                                    {mode === 'tahsin' ? 'Tahsin M1' : 'Tahfizh M2–6'}
                                </span>
                                <span className="font-medium text-slate-700 dark:text-gray-200">{activeHalaqah.mustawa_nama}</span>
                                <span>·</span>
                                <span>{activeHalaqah.gender_label}</span>
                                <span>·</span>
                                <span>{activeHalaqah.muhaffizh_nama}</span>
                                <span>·</span>
                                <span>KKM <strong className="font-mono text-slate-700 dark:text-gray-200">{kkm}</strong></span>
                                <span className="hidden sm:inline">·</span>
                                <span className="hidden sm:inline">
                                    {mode === 'tahsin'
                                        ? pengaturanCalc.tahsin_mode_hitung === 'bobot_persen'
                                            ? `Bobot ${pengaturanCalc.tahsin_bobot_acak}% / ${pengaturanCalc.tahsin_bobot_talaqqi}% / ${pengaturanCalc.tahsin_bobot_lainnya}%`
                                            : 'Rata-rata setara 3 komponen'
                                        : `Bobot ${pengaturanCalc.tahfizh_bobot_tasmi}% Tasmi' + ${pengaturanCalc.tahfizh_bobot_munaqosyah}% Munaqosyah`}
                                </span>
                            </div>
                        )}
                    </div>

                    {/* KPI Strip (1 baris 4 kolom ringkas di mobile) */}
                    <div className="grid grid-cols-4 gap-1.5 sm:gap-3">
                        <div className="rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-center sm:p-3 sm:text-left dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="truncate text-[10px] font-medium text-slate-500 sm:text-[11px] dark:text-gray-400">
                                <span className="sm:hidden">Santri</span>
                                <span className="hidden sm:inline">Anggota Halaqah</span>
                            </div>
                            <div className="mt-0.5 font-mono text-base font-bold text-slate-900 sm:mt-1 sm:text-xl dark:text-white">
                                {stats.total_santri ?? 0}
                            </div>
                        </div>
                        <div className="rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-center sm:p-3 sm:text-left dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="truncate text-[10px] font-medium text-slate-500 sm:text-[11px] dark:text-gray-400">
                                <span className="sm:hidden">Dinilai</span>
                                <span className="hidden sm:inline">Sudah Dinilai</span>
                            </div>
                            <div className="mt-0.5 font-mono text-base font-bold text-sky-600 sm:mt-1 sm:text-xl">
                                {stats.sudah_dinilai ?? 0}
                            </div>
                        </div>
                        <div className="rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-center sm:p-3 sm:text-left dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="truncate text-[10px] font-medium text-slate-500 sm:text-[11px] dark:text-gray-400">
                                <span className="sm:hidden">Tuntas</span>
                                <span className="hidden sm:inline">Tuntas KKM ({kkm})</span>
                            </div>
                            <div className="mt-0.5 font-mono text-base font-bold text-emerald-600 sm:mt-1 sm:text-xl">
                                {stats.tuntas_kkm ?? 0}
                            </div>
                        </div>
                        <div className="rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-center sm:p-3 sm:text-left dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="truncate text-[10px] font-medium text-slate-500 sm:text-[11px] dark:text-gray-400">
                                <span className="sm:hidden">Rata NA</span>
                                <span className="hidden sm:inline">Rata-Rata NA</span>
                            </div>
                            <div className="mt-0.5 font-mono text-base font-bold text-slate-900 sm:mt-1 sm:text-xl dark:text-white">
                                {stats.rata_nilai_akhir !== null && stats.rata_nilai_akhir !== undefined ? stats.rata_nilai_akhir : '-'}
                            </div>
                        </div>
                    </div>

                    {/* Content */}
                    {!activeHalaqah || rows.length === 0 ? (
                        <div className="rounded-lg border border-dashed border-slate-300 bg-white p-8 text-center text-xs text-slate-500 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-400">
                            {activeHalaqah
                                ? 'Belum ada santri aktif pada halaqah ini (atau tidak cocok dengan pencarian).'
                                : 'Belum ada halaqah aktif yang tersedia untuk akun Anda pada periode ini.'}
                        </div>
                    ) : mode === 'tahsin' ? (
                        /* MODE 1: TAHSIN (MUSTAWA 1) */
                        <div className="space-y-3">
                            {/* Mobile Cards */}
                            <div className="space-y-2.5 md:hidden">
                                {rows.map((r) => {
                                    const entry = tahsinMap[r.santri_id] ?? {};
                                    const na = previewTahsinScore(entry, pengaturanCalc);
                                    const predikat = determinePredikatClient(na, kkm);
                                    const rowDisabled = !canEdit || r.is_raport_locked;

                                    return (
                                        <div key={r.santri_id} className="space-y-2.5 rounded-lg border border-slate-200 bg-white p-3 dark:border-[#1F2937] dark:bg-[#111827]">
                                            <div className="flex items-start justify-between gap-2">
                                                <div>
                                                    <div className="text-xs font-semibold text-slate-900 dark:text-white">
                                                        {r.no}. {r.nama_lengkap}
                                                    </div>
                                                    <div className="font-mono text-[10px] text-slate-400">
                                                        NIS {r.nis} · {r.kelas_label}
                                                    </div>
                                                </div>
                                                <div className="text-right">
                                                    <div className={`font-mono text-sm font-bold ${na !== null && na >= kkm ? 'text-emerald-600' : 'text-slate-700 dark:text-gray-200'}`}>
                                                        {na !== null ? na : '-'}
                                                    </div>
                                                    <div className="text-[10px] text-slate-500">{predikat}</div>
                                                </div>
                                            </div>

                                            <div className="grid grid-cols-3 gap-2">
                                                <div>
                                                    <label className="block text-[10px] font-medium text-slate-500">Hal. Acak</label>
                                                    <input
                                                        type="number"
                                                        min="0"
                                                        max="100"
                                                        step="0.01"
                                                        disabled={rowDisabled}
                                                        value={entry.nilai_bacaan_halaman_acak ?? ''}
                                                        onChange={(e) => setTahsinField(r.santri_id, 'nilai_bacaan_halaman_acak', e.target.value)}
                                                        className="mt-1 h-8 w-full rounded border border-slate-200 bg-white px-2 text-center font-mono text-xs disabled:opacity-60 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                    />
                                                </div>
                                                <div>
                                                    <label className="block text-[10px] font-medium text-slate-500">Hal. Talaqqi</label>
                                                    <input
                                                        type="number"
                                                        min="0"
                                                        max="100"
                                                        step="0.01"
                                                        disabled={rowDisabled}
                                                        value={entry.nilai_halaman_talaqqi ?? ''}
                                                        onChange={(e) => setTahsinField(r.santri_id, 'nilai_halaman_talaqqi', e.target.value)}
                                                        className="mt-1 h-8 w-full rounded border border-slate-200 bg-white px-2 text-center font-mono text-xs disabled:opacity-60 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                    />
                                                </div>
                                                <div>
                                                    <label className="block text-[10px] font-medium text-slate-500">Lainnya</label>
                                                    <input
                                                        type="number"
                                                        min="0"
                                                        max="100"
                                                        step="0.01"
                                                        disabled={rowDisabled}
                                                        value={entry.nilai_lainnya ?? ''}
                                                        onChange={(e) => setTahsinField(r.santri_id, 'nilai_lainnya', e.target.value)}
                                                        className="mt-1 h-8 w-full rounded border border-slate-200 bg-white px-2 text-center font-mono text-xs disabled:opacity-60 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                    />
                                                </div>
                                            </div>

                                            <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                                <input
                                                    type="text"
                                                    placeholder="Catatan Tahsin..."
                                                    disabled={rowDisabled}
                                                    value={entry.catatan ?? ''}
                                                    onChange={(e) => setTahsinField(r.santri_id, 'catatan', e.target.value)}
                                                    className="h-8 w-full rounded border border-slate-200 bg-white px-2.5 text-xs disabled:opacity-60 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                />
                                                <select
                                                    disabled={rowDisabled}
                                                    aria-label={`Rekomendasi naik Mustawa 2 ${r.nama_lengkap}`}
                                                    value={
                                                        entry.rekomendasi_kenaikan_mustawa === true
                                                            ? '1'
                                                            : entry.rekomendasi_kenaikan_mustawa === false
                                                              ? '0'
                                                              : ''
                                                    }
                                                    onChange={(e) => {
                                                        const v = e.target.value;
                                                        setTahsinField(r.santri_id, 'rekomendasi_kenaikan_mustawa', v === '' ? null : v === '1');
                                                    }}
                                                    className="h-8 w-full rounded border border-slate-200 bg-white px-2 text-[11px] disabled:opacity-60 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                >
                                                    <option value="">Naik M2: Otomatis</option>
                                                    <option value="1">Naik M2: Ya</option>
                                                    <option value="0">Naik M2: Belum</option>
                                                </select>
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>

                            {/* Desktop Table */}
                            <div className="hidden overflow-hidden rounded-lg border border-slate-200 bg-white md:block dark:border-[#1F2937] dark:bg-[#111827]">
                                <div className="overflow-x-auto">
                                    <table className="w-full text-left text-xs">
                                        <thead className="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#0B0F17] dark:text-gray-400">
                                            <tr className="border-b border-slate-200 dark:border-gray-800">
                                                <th className="w-10 px-3 py-2.5 text-center">No</th>
                                                <th className="px-3.5 py-2.5">Santri / NIS</th>
                                                <th className="w-28 px-2.5 py-2.5 text-center">Bacaan Hal. Acak</th>
                                                <th className="w-28 px-2.5 py-2.5 text-center">Hal. Talaqqi</th>
                                                <th className="w-28 px-2.5 py-2.5 text-center">Nilai Lainnya</th>
                                                <th className="w-24 px-2.5 py-2.5 text-center">NA / Predikat</th>
                                                <th className="px-3 py-2.5">Catatan Tahsin</th>
                                                <th className="w-28 px-3 py-2.5 text-center">Naik M2</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                            {rows.map((r) => {
                                                const entry = tahsinMap[r.santri_id] ?? {};
                                                const na = previewTahsinScore(entry, pengaturanCalc);
                                                const predikat = determinePredikatClient(na, kkm);
                                                const rowDisabled = !canEdit || r.is_raport_locked;

                                                return (
                                                    <tr key={r.santri_id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/30">
                                                        <td className="px-3 py-2 text-center font-mono text-slate-400">{r.no}</td>
                                                        <td className="px-3.5 py-2">
                                                            <div className="font-semibold text-slate-900 dark:text-white">{r.nama_lengkap}</div>
                                                            <div className="font-mono text-[10px] text-slate-400">
                                                                NIS {r.nis} · {r.kelas_label}
                                                                {r.is_raport_locked && <span className="ml-1.5 rounded bg-amber-100 px-1.5 py-0.5 text-[9px] text-amber-800">Dikunci</span>}
                                                            </div>
                                                        </td>
                                                        <td className="px-2.5 py-2 text-center">
                                                            <input
                                                                type="number"
                                                                min="0"
                                                                max="100"
                                                                step="0.01"
                                                                disabled={rowDisabled}
                                                                aria-label={`Nilai Halaman Acak ${r.nama_lengkap}`}
                                                                value={entry.nilai_bacaan_halaman_acak ?? ''}
                                                                onChange={(e) => setTahsinField(r.santri_id, 'nilai_bacaan_halaman_acak', e.target.value)}
                                                                className="h-8 w-20 rounded border border-slate-200 bg-white px-2 text-center font-mono text-xs disabled:opacity-60 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                            />
                                                        </td>
                                                        <td className="px-2.5 py-2 text-center">
                                                            <input
                                                                type="number"
                                                                min="0"
                                                                max="100"
                                                                step="0.01"
                                                                disabled={rowDisabled}
                                                                aria-label={`Nilai Halaman Talaqqi ${r.nama_lengkap}`}
                                                                value={entry.nilai_halaman_talaqqi ?? ''}
                                                                onChange={(e) => setTahsinField(r.santri_id, 'nilai_halaman_talaqqi', e.target.value)}
                                                                className="h-8 w-20 rounded border border-slate-200 bg-white px-2 text-center font-mono text-xs disabled:opacity-60 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                            />
                                                        </td>
                                                        <td className="px-2.5 py-2 text-center">
                                                            <input
                                                                type="number"
                                                                min="0"
                                                                max="100"
                                                                step="0.01"
                                                                disabled={rowDisabled}
                                                                aria-label={`Nilai Lainnya ${r.nama_lengkap}`}
                                                                value={entry.nilai_lainnya ?? ''}
                                                                onChange={(e) => setTahsinField(r.santri_id, 'nilai_lainnya', e.target.value)}
                                                                className="h-8 w-20 rounded border border-slate-200 bg-white px-2 text-center font-mono text-xs disabled:opacity-60 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                            />
                                                        </td>
                                                        <td className="px-2.5 py-2 text-center">
                                                            <div className={`font-mono text-xs font-bold ${na !== null && na >= kkm ? 'text-emerald-600' : na !== null ? 'text-rose-600' : 'text-slate-400'}`}>
                                                                {na !== null ? na : '-'}
                                                            </div>
                                                            <div className="text-[10px] text-slate-500">{predikat}</div>
                                                        </td>
                                                        <td className="px-3 py-2">
                                                            <input
                                                                type="text"
                                                                disabled={rowDisabled}
                                                                placeholder="Catatan pembinaan..."
                                                                value={entry.catatan ?? ''}
                                                                onChange={(e) => setTahsinField(r.santri_id, 'catatan', e.target.value)}
                                                                className="h-8 w-full rounded border border-slate-200 bg-white px-2.5 text-xs disabled:opacity-60 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                            />
                                                        </td>
                                                        <td className="px-3 py-2 text-center">
                                                            <select
                                                                disabled={rowDisabled}
                                                                aria-label={`Rekomendasi naik Mustawa 2 ${r.nama_lengkap}`}
                                                                value={
                                                                    entry.rekomendasi_kenaikan_mustawa === true
                                                                        ? '1'
                                                                        : entry.rekomendasi_kenaikan_mustawa === false
                                                                          ? '0'
                                                                          : ''
                                                                }
                                                                onChange={(e) => {
                                                                    const v = e.target.value;
                                                                    setTahsinField(r.santri_id, 'rekomendasi_kenaikan_mustawa', v === '' ? null : v === '1');
                                                                }}
                                                                className="h-8 rounded border border-slate-200 bg-white px-2 text-[11px] disabled:opacity-60 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                            >
                                                                <option value="">Otomatis</option>
                                                                <option value="1">Ya</option>
                                                                <option value="0">Belum</option>
                                                            </select>
                                                        </td>
                                                    </tr>
                                                );
                                            })}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    ) : (
                        /* MODE 2: TAHFIZH (MUSTAWA 2-6) */
                        <div className="space-y-3">
                            {rows.map((r) => {
                                const entry = tahfizhMap[r.santri_id] ?? {};
                                const rowDisabled = !canEdit || r.is_raport_locked;

                                return (
                                    <div key={r.santri_id} className="rounded-lg border border-slate-200 bg-white p-3.5 dark:border-[#1F2937] dark:bg-[#111827]">
                                        {/* Santri Header */}
                                        <div className="flex flex-col gap-2 border-b border-slate-100 pb-3 sm:flex-row sm:items-center sm:justify-between dark:border-gray-800">
                                            <div>
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <span className="text-sm font-bold text-slate-900 dark:text-white">
                                                        {r.no}. {r.nama_lengkap}
                                                    </span>
                                                    <span className="font-mono text-[11px] text-slate-400">NIS {r.nis}</span>
                                                    <span className="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-700 dark:bg-gray-800 dark:text-gray-300">
                                                        {r.kelas_label}
                                                    </span>
                                                    {r.is_raport_locked && (
                                                        <span className="rounded bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800">
                                                            Raport {r.raport_status}
                                                        </span>
                                                    )}
                                                </div>
                                                <div className="mt-1 flex flex-wrap gap-3 text-[11px] text-slate-500 dark:text-gray-400">
                                                    <span>Ziyadah: <strong className="font-mono text-emerald-600">{r.total_ziyadah} hal</strong></span>
                                                    <span>Dauriyyah: <strong className="font-mono text-sky-600">{r.total_dauriyyah} hal</strong></span>
                                                    <span>Itqoniyyah: <strong className="font-mono text-amber-600">{r.total_itqoniyyah} hal</strong></span>
                                                    <span>Setoran: <strong className="font-mono">{r.frekuensi_setoran}x</strong></span>
                                                </div>
                                            </div>

                                            <div className="flex flex-wrap items-center gap-2">
                                                <div className="flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-[11px] dark:border-gray-800 dark:bg-[#0B0F17]">
                                                    <span className="text-slate-500">Tasmi&apos;: <strong className="font-mono text-slate-800 dark:text-gray-200">{r.rata_rata_tasmi ?? '-'}</strong></span>
                                                    <span>·</span>
                                                    <span className="text-slate-500">Munaqosyah: <strong className="font-mono text-slate-800 dark:text-gray-200">{r.rata_rata_munaqosyah ?? '-'}</strong></span>
                                                    <span>·</span>
                                                    <span className="text-slate-500">
                                                        NA: <strong className={`font-mono ${r.nilai_akhir !== null && r.nilai_akhir >= kkm ? 'text-emerald-600' : 'text-slate-900 dark:text-white'}`}>{r.nilai_akhir ?? '-'}</strong>
                                                        {r.predikat_akhir ? ` (${r.predikat_akhir})` : ''}
                                                    </span>
                                                </div>

                                                {!rowDisabled && (
                                                    <button
                                                        type="button"
                                                        onClick={() => openCreateJuzModal(r)}
                                                        className="inline-flex h-8 items-center rounded-lg border border-emerald-600 bg-emerald-50 px-3 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-950/40 dark:text-emerald-300"
                                                    >
                                                        + Tambah Juz Ujian
                                                    </button>
                                                )}
                                            </div>
                                        </div>

                                        {/* Tabel Ujian Kenaikan Juz */}
                                        <div className="mt-3">
                                            {r.juzs.length === 0 ? (
                                                <div className="rounded border border-dashed border-slate-200 px-3 py-2 text-[11px] text-slate-400 dark:border-gray-800">
                                                    Belum ada ujian kenaikan juz tercatat pada semester ini.
                                                </div>
                                            ) : (
                                                <div className="overflow-x-auto rounded border border-slate-200 dark:border-gray-800">
                                                    <table className="w-full text-left text-xs">
                                                        <thead className="bg-slate-50 text-[10px] font-semibold uppercase text-slate-500 dark:bg-[#0B0F17] dark:text-gray-400">
                                                            <tr className="border-b border-slate-200 dark:border-gray-800">
                                                                <th className="px-3 py-1.5">Juz</th>
                                                                <th className="px-3 py-1.5 text-center">Tasmi&apos;</th>
                                                                <th className="px-3 py-1.5 text-center">Munaqosyah</th>
                                                                <th className="px-3 py-1.5 text-center">NA Juz</th>
                                                                <th className="px-3 py-1.5">Penguji</th>
                                                                <th className="px-3 py-1.5">Tanggal</th>
                                                                <th className="px-3 py-1.5">Catatan</th>
                                                                {!rowDisabled && <th className="px-3 py-1.5 text-right">Aksi</th>}
                                                            </tr>
                                                        </thead>
                                                        <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                                            {r.juzs.map((j) => (
                                                                <tr key={j.id}>
                                                                    <td className="px-3 py-1.5 font-mono font-bold text-slate-900 dark:text-white">
                                                                        Juz {j.juz_ke}
                                                                        {j.is_remedial && (
                                                                            <span className="ml-1.5 rounded bg-amber-100 px-1.5 py-0.5 font-sans text-[9px] font-semibold text-amber-800">
                                                                                Remedial
                                                                            </span>
                                                                        )}
                                                                    </td>
                                                                    <td className="px-3 py-1.5 text-center font-mono">{j.nilai_tasmi ?? '-'}</td>
                                                                    <td className="px-3 py-1.5 text-center font-mono">{j.nilai_munaqosyah ?? '-'}</td>
                                                                    <td className={`px-3 py-1.5 text-center font-mono font-bold ${
                                                                        j.nilai_akhir_juz !== null && j.nilai_akhir_juz >= kkm ? 'text-emerald-600' : 'text-slate-700 dark:text-gray-200'
                                                                    }`}>
                                                                        {j.nilai_akhir_juz ?? '-'}
                                                                    </td>
                                                                    <td className="px-3 py-1.5 text-slate-600 dark:text-gray-300">{j.penguji_nama}</td>
                                                                    <td className="px-3 py-1.5 font-mono text-slate-500">{j.tanggal_ujian || '-'}</td>
                                                                    <td className="max-w-44 truncate px-3 py-1.5 text-slate-500">{j.catatan || '-'}</td>
                                                                    {!rowDisabled && (
                                                                        <td className="px-3 py-1.5 text-right whitespace-nowrap">
                                                                            <div className="inline-flex gap-1">
                                                                                <button
                                                                                    type="button"
                                                                                    onClick={() => openEditJuzModal(r, j)}
                                                                                    className="rounded border border-slate-200 px-2 py-0.5 text-[11px] font-medium text-slate-700 hover:bg-slate-100 dark:border-gray-700 dark:text-gray-200"
                                                                                >
                                                                                    Edit
                                                                                </button>
                                                                                <button
                                                                                    type="button"
                                                                                    onClick={() => setDeletingJuz(j)}
                                                                                    className="rounded border border-rose-200 px-2 py-0.5 text-[11px] font-medium text-rose-700 hover:bg-rose-50 dark:border-rose-900/60 dark:text-rose-400"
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
                                            )}
                                        </div>

                                        {/* Input Rekap Hafalan & Catatan Muhaffizh */}
                                        <div className="mt-3 grid grid-cols-1 gap-2.5 sm:grid-cols-12">
                                            <div className="sm:col-span-2">
                                                <label className="block text-[10px] font-medium text-slate-500">Total Hafalan (Juz)</label>
                                                <input
                                                    type="number"
                                                    min="0"
                                                    max="30"
                                                    step="0.5"
                                                    disabled={rowDisabled}
                                                    value={entry.total_juz_akhir ?? ''}
                                                    onChange={(e) => setTahfizhField(r.santri_id, 'total_juz_akhir', e.target.value)}
                                                    className="mt-1 h-8 w-full rounded border border-slate-200 bg-white px-2 font-mono text-xs disabled:opacity-60 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                />
                                            </div>
                                            <div className="sm:col-span-3">
                                                <label className="block text-[10px] font-medium text-slate-500">Rincian Hafalan</label>
                                                <input
                                                    type="text"
                                                    placeholder="Contoh: 30, 29, 1-4"
                                                    disabled={rowDisabled}
                                                    value={entry.rincian_hafalan_snapshot ?? ''}
                                                    onChange={(e) => setTahfizhField(r.santri_id, 'rincian_hafalan_snapshot', e.target.value)}
                                                    className="mt-1 h-8 w-full rounded border border-slate-200 bg-white px-2.5 text-xs disabled:opacity-60 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                />
                                            </div>
                                            <div className="sm:col-span-5">
                                                <label className="block text-[10px] font-medium text-slate-500">Catatan Muhaffizh</label>
                                                <input
                                                    type="text"
                                                    placeholder="Catatan capaian hafalan semester ini..."
                                                    disabled={rowDisabled}
                                                    value={entry.catatan_muhaffizh ?? ''}
                                                    onChange={(e) => setTahfizhField(r.santri_id, 'catatan_muhaffizh', e.target.value)}
                                                    className="mt-1 h-8 w-full rounded border border-slate-200 bg-white px-2.5 text-xs disabled:opacity-60 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                />
                                            </div>
                                            <div className="sm:col-span-2">
                                                <label className="block text-[10px] font-medium text-slate-500">Naik Mustawa</label>
                                                <select
                                                    disabled={rowDisabled}
                                                    value={
                                                        entry.rekomendasi_kenaikan_mustawa === true
                                                            ? '1'
                                                            : entry.rekomendasi_kenaikan_mustawa === false
                                                              ? '0'
                                                              : ''
                                                    }
                                                    onChange={(e) => {
                                                        const v = e.target.value;
                                                        setTahfizhField(r.santri_id, 'rekomendasi_kenaikan_mustawa', v === '' ? null : v === '1');
                                                    }}
                                                    className="mt-1 h-8 w-full rounded border border-slate-200 bg-white px-2 text-xs disabled:opacity-60 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                >
                                                    <option value="">Belum ditetapkan</option>
                                                    <option value="1">Naik Mustawa</option>
                                                    <option value="0">Tetap</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    )}
                </div>
            </ZenithShell>

            {/* Modal Tambah / Edit Juz Ujian */}
            <ModalDialog
                open={juzModalOpen}
                onClose={() => setJuzModalOpen(false)}
                title={editingJuz ? `Edit Ujian Juz ${editingJuz.juz_ke}` : 'Tambah Ujian Kenaikan Juz'}
                subtitle={targetSantri ? `${targetSantri.nama_lengkap} (NIS ${targetSantri.nis})` : null}
                maxWidthClass="max-w-lg"
            >
                <form ref={juzFormRef} onSubmit={handleSaveJuz} className="space-y-3">
                    <FormErrorAlert errors={juzForm.errors} />

                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label htmlFor="tj-juz-ke" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Juz ke-
                            </label>
                            <input
                                id="tj-juz-ke"
                                type="number"
                                min="1"
                                max="30"
                                value={juzForm.data.juz_ke}
                                onChange={(e) => juzForm.setData('juz_ke', e.target.value)}
                                className={`mt-1 h-9 w-full rounded-lg border bg-white px-3 font-mono text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(juzForm.errors.juz_ke))}`}
                            />
                            <FieldError message={juzForm.errors.juz_ke} />
                        </div>

                        <div>
                            <label htmlFor="tj-tasmi" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Nilai Tasmi&apos;
                            </label>
                            <input
                                id="tj-tasmi"
                                type="number"
                                min="0"
                                max="100"
                                step="0.01"
                                placeholder="0–100"
                                value={juzForm.data.nilai_tasmi}
                                onChange={(e) => juzForm.setData('nilai_tasmi', e.target.value)}
                                className={`mt-1 h-9 w-full rounded-lg border bg-white px-3 font-mono text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(juzForm.errors.nilai_tasmi))}`}
                            />
                            <FieldError message={juzForm.errors.nilai_tasmi} />
                        </div>

                        <div>
                            <label htmlFor="tj-munaqosyah" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Nilai Munaqosyah
                            </label>
                            <input
                                id="tj-munaqosyah"
                                type="number"
                                min="0"
                                max="100"
                                step="0.01"
                                placeholder="0–100"
                                value={juzForm.data.nilai_munaqosyah}
                                onChange={(e) => juzForm.setData('nilai_munaqosyah', e.target.value)}
                                className={`mt-1 h-9 w-full rounded-lg border bg-white px-3 font-mono text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(juzForm.errors.nilai_munaqosyah))}`}
                            />
                            <FieldError message={juzForm.errors.nilai_munaqosyah} />
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label htmlFor="tj-penguji" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Penguji
                            </label>
                            <select
                                id="tj-penguji"
                                value={juzForm.data.penguji_id}
                                onChange={(e) => juzForm.setData('penguji_id', e.target.value)}
                                className={`mt-1 h-9 w-full rounded-lg border bg-white px-2.5 text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(juzForm.errors.penguji_id))}`}
                            >
                                <option value="">-- Pilih Penguji --</option>
                                {asatidzOptions.map((u) => (
                                    <option key={u.id} value={String(u.id)}>
                                        {u.nama_lengkap}
                                    </option>
                                ))}
                            </select>
                            <FieldError message={juzForm.errors.penguji_id} />
                        </div>

                        <div>
                            <label htmlFor="tj-tgl" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Tanggal Ujian
                            </label>
                            <input
                                id="tj-tgl"
                                type="date"
                                value={juzForm.data.tanggal_ujian}
                                onChange={(e) => juzForm.setData('tanggal_ujian', e.target.value)}
                                className={`mt-1 h-9 w-full rounded-lg border bg-white px-3 text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(juzForm.errors.tanggal_ujian))}`}
                            />
                            <FieldError message={juzForm.errors.tanggal_ujian} />
                        </div>
                    </div>

                    <label className="flex items-center gap-2 text-xs text-slate-700 dark:text-gray-300">
                        <input
                            type="checkbox"
                            checked={juzForm.data.is_remedial}
                            onChange={(e) => juzForm.setData('is_remedial', e.target.checked)}
                            className="rounded border-slate-300 text-emerald-600"
                        />
                        Ujian Remedial
                    </label>

                    <div>
                        <label htmlFor="tj-catatan" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Catatan Ujian
                        </label>
                        <textarea
                            id="tj-catatan"
                            rows={2}
                            value={juzForm.data.catatan}
                            onChange={(e) => juzForm.setData('catatan', e.target.value)}
                            className={`mt-1 w-full rounded-lg border bg-white p-2.5 text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(juzForm.errors.catatan))}`}
                        />
                        <FieldError message={juzForm.errors.catatan} />
                    </div>

                    <div className="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            onClick={() => setJuzModalOpen(false)}
                            className="h-9 rounded-lg border border-slate-200 px-3 text-xs font-medium text-slate-700 dark:border-gray-700 dark:text-gray-200"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={juzForm.processing}
                            className="h-9 rounded-lg bg-[#059669] px-4 text-xs font-semibold text-white hover:bg-[#047857] disabled:opacity-50"
                        >
                            {juzForm.processing ? 'Menyimpan...' : 'Simpan Nilai Juz'}
                        </button>
                    </div>
                </form>
            </ModalDialog>

            {/* Konfirmasi Hapus Juz Ujian */}
            <ModalDialog
                open={Boolean(deletingJuz)}
                onClose={() => setDeletingJuz(null)}
                title="Hapus Ujian Kenaikan Juz?"
                maxWidthClass="max-w-md"
            >
                <div className="space-y-4">
                    <p className="text-xs text-slate-600 dark:text-gray-300">
                        Hapus nilai ujian <strong>Juz {deletingJuz?.juz_ke}</strong>? Rata-rata Tasmi&apos;, Munaqosyah, dan Nilai Akhir raport akan dihitung ulang secara otomatis.
                    </p>
                    <div className="flex justify-end gap-2">
                        <button
                            type="button"
                            onClick={() => setDeletingJuz(null)}
                            className="h-8 rounded border border-slate-200 px-3 text-xs font-medium text-slate-700 dark:border-gray-700 dark:text-gray-200"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            onClick={handleConfirmDeleteJuz}
                            className="h-8 rounded bg-rose-600 px-3 text-xs font-semibold text-white hover:bg-rose-700"
                        >
                            Ya, Hapus
                        </button>
                    </div>
                </div>
            </ModalDialog>

            {/* Modal Impor Nilai Excel / CSV (Admin & PJ Tahfidz) */}
            <ModalDialog
                open={importModalOpen}
                onClose={() => setImportModalOpen(false)}
                title="Impor Penilaian Mustawa (Excel / CSV)"
                subtitle="Khusus Admin & PJ Tahfidz untuk mengimpor nilai Tahsin (Mustawa 1) atau Tahfizh (Mustawa 2–6)."
                maxWidthClass="max-w-4xl"
            >
                <div className="space-y-3">
                    <div className="grid grid-cols-1 gap-2.5 rounded-lg border border-slate-200 bg-slate-50/70 p-3 sm:grid-cols-12 sm:items-end dark:border-gray-800 dark:bg-[#0B0F17]">
                        <div className="sm:col-span-4">
                            <label className="block text-[11px] font-medium text-slate-600 dark:text-gray-300">
                                Format Penilaian
                            </label>
                            <select
                                value={importMode}
                                onChange={(e) => {
                                    setImportMode(e.target.value);
                                    setImportPreview(null);
                                    setImportRows([]);
                                    setImportError('');
                                }}
                                className="mt-1 h-8 w-full rounded border border-slate-200 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#111827] dark:text-white"
                            >
                                <option value="tahsin">Mustawa 1 (Tahsin)</option>
                                <option value="tahfizh">Mustawa 2–6 (Tahfizh)</option>
                            </select>
                        </div>

                        <div className="sm:col-span-4">
                            <label className="block text-[11px] font-medium text-slate-600 dark:text-gray-300">
                                Cakupan Halaqah
                            </label>
                            <select
                                value={importScopeAll ? 'all' : 'active'}
                                onChange={(e) => setImportScopeAll(e.target.value === 'all')}
                                className="mt-1 h-8 w-full rounded border border-slate-200 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#111827] dark:text-white"
                            >
                                {activeHalaqah && (
                                    <option value="active">Halaqah: {activeHalaqah.nama_halaqah}</option>
                                )}
                                <option value="all">Semua Halaqah ({importMode === 'tahsin' ? 'Tahsin' : 'Tahfizh'})</option>
                            </select>
                        </div>

                        <div className="sm:col-span-4 sm:text-right">
                            <a
                                href={templateDownloadUrl}
                                className="inline-flex h-8 w-full items-center justify-center rounded border border-emerald-600 bg-emerald-50 px-3 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 sm:w-auto dark:bg-emerald-950/40 dark:text-emerald-300"
                            >
                                Unduh Template (.xlsx)
                            </a>
                        </div>
                    </div>

                    <form onSubmit={handlePreviewImport} className="flex flex-col gap-2 sm:flex-row sm:items-end">
                        <div className="flex-1">
                            <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Pilih File Nilai (.xlsx / .csv)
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
                                <div className="flex items-center gap-3">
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

                            <div className="max-h-64 overflow-auto">
                                <table className="w-full text-left text-[11px]">
                                    <thead className="bg-slate-50 text-[10px] uppercase text-slate-500 dark:bg-[#0B0F17] dark:text-gray-400">
                                        <tr className="border-b border-slate-200 dark:border-gray-800">
                                            <th className="px-2 py-1.5">Santri</th>
                                            {importMode === 'tahsin' ? (
                                                <>
                                                    <th className="px-2 py-1.5 text-center">Acak</th>
                                                    <th className="px-2 py-1.5 text-center">Talaqqi</th>
                                                    <th className="px-2 py-1.5 text-center">Lainnya</th>
                                                    <th className="px-2 py-1.5 text-center">NA</th>
                                                </>
                                            ) : (
                                                <>
                                                    <th className="px-2 py-1.5 text-center">Juz</th>
                                                    <th className="px-2 py-1.5 text-center">Tasmi&apos;</th>
                                                    <th className="px-2 py-1.5 text-center">Munaqosyah</th>
                                                    <th className="px-2 py-1.5 text-center">Tot. Juz</th>
                                                </>
                                            )}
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
                                                {importMode === 'tahsin' ? (
                                                    <>
                                                        <td className="px-2 py-1.5 text-center font-mono">{r.nilai_bacaan_halaman_acak ?? '-'}</td>
                                                        <td className="px-2 py-1.5 text-center font-mono">{r.nilai_halaman_talaqqi ?? '-'}</td>
                                                        <td className="px-2 py-1.5 text-center font-mono">{r.nilai_lainnya ?? '-'}</td>
                                                        <td className="px-2 py-1.5 text-center font-mono font-bold">{r.nilai_akhir_preview ?? '-'}</td>
                                                    </>
                                                ) : (
                                                    <>
                                                        <td className="px-2 py-1.5 text-center font-mono">{r.juz_ke ? `Juz ${r.juz_ke}` : '-'}</td>
                                                        <td className="px-2 py-1.5 text-center font-mono">{r.nilai_tasmi ?? '-'}</td>
                                                        <td className="px-2 py-1.5 text-center font-mono">{r.nilai_munaqosyah ?? '-'}</td>
                                                        <td className="px-2 py-1.5 text-center font-mono">{r.total_juz_akhir ?? '-'}</td>
                                                    </>
                                                )}
                                                <td className="px-2 py-1.5">
                                                    {r.is_valid ? (
                                                        <span className="font-semibold text-emerald-700">Valid</span>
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
