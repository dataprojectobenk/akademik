// resources/js/Pages/Master/KenaikanKelas/Index.jsx
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import { FormErrorAlert } from '../../../Components/FormErrorFeedback';
import ModalDialog from '../../../Components/ModalDialog';
import ZenithShell from '../../../Components/ZenithShell';
import { appUrl } from '../../../lib/url';

const AKSI_OPTIONS = [
    { value: 'naik_kelas', label: 'Naik Kelas' },
    { value: 'tinggal_kelas', label: 'Tinggal Kelas' },
    { value: 'lulus', label: 'Lulus' },
    { value: 'pengabdian', label: 'Pengabdian (13)' },
    { value: 'lewati', label: 'Lewati' },
];

export default function KenaikanKelasIndex({
    tahunAjarans = [],
    sourceTa = null,
    targetTa = null,
    sourceKelasList = [],
    activeSourceKelas = null,
    targetKelasList = [],
    santriRows = [],
    periodeAktif = null,
}) {
    const { auth, errors: pageErrors = {} } = usePage().props;
    const user = auth?.user;

    const [rowPlans, setRowPlans] = useState({});
    const [selectedIds, setSelectedIds] = useState([]);
    const [bulkAction, setBulkAction] = useState('naik_kelas');
    const [bulkTargetKelasId, setBulkTargetKelasId] = useState('');
    const [confirmOpen, setConfirmOpen] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    const [cloningRombel, setCloningRombel] = useState(false);

    useEffect(() => {
        const nextPlans = {};
        const nextSelected = [];
        santriRows.forEach((r) => {
            nextPlans[r.santri_id] = {
                aksi: r.default_aksi ?? 'naik_kelas',
                target_kelas_id: r.suggested_target_kelas_id ? String(r.suggested_target_kelas_id) : '',
            };
            if (r.default_aksi !== 'lewati') {
                nextSelected.push(r.santri_id);
            }
        });
        setRowPlans(nextPlans);
        setSelectedIds(nextSelected);

        const defaultTarget = targetKelasList.find(
            (tk) =>
                activeSourceKelas &&
                Number(tk.tingkat_kelas) === Number(activeSourceKelas.tingkat_kelas) + 1 &&
                (tk.jenis_kelamin ?? 'L') === (activeSourceKelas.jenis_kelamin ?? 'L'),
        );
        setBulkTargetKelasId(defaultTarget ? String(defaultTarget.id) : (targetKelasList[0]?.id ? String(targetKelasList[0].id) : ''));
    }, [santriRows, activeSourceKelas?.id, targetTa?.id]);

    const navigateContext = (overrides = {}) => {
        const params = {
            source_tahun_ajaran_id: overrides.source_tahun_ajaran_id ?? sourceTa?.id ?? '',
            source_kelas_id: overrides.source_kelas_id !== undefined ? overrides.source_kelas_id : (activeSourceKelas?.id ?? ''),
            target_tahun_ajaran_id: overrides.target_tahun_ajaran_id ?? targetTa?.id ?? '',
        };
        const clean = {};
        Object.entries(params).forEach(([k, v]) => {
            if (v !== '' && v !== null && v !== undefined) {
                clean[k] = v;
            }
        });
        router.get(appUrl('/kenaikan-kelas'), clean, {
            preserveState: true,
            replace: true,
        });
    };

    const targetKelasById = useMemo(() => {
        const map = new Map();
        targetKelasList.forEach((k) => map.set(String(k.id), k));
        return map;
    }, [targetKelasList]);

    const updateRowPlan = (santriId, patch) => {
        setRowPlans((prev) => ({
            ...prev,
            [santriId]: {
                ...(prev[santriId] ?? { aksi: 'lewati', target_kelas_id: '' }),
                ...patch,
            },
        }));
    };

    const toggleSelectAll = (checked) => {
        setSelectedIds(checked ? santriRows.map((r) => r.santri_id) : []);
    };

    const toggleSelectOne = (santriId) => {
        setSelectedIds((prev) =>
            prev.includes(santriId) ? prev.filter((id) => id !== santriId) : [...prev, santriId],
        );
    };

    const applyBulkToSelected = () => {
        if (selectedIds.length === 0) return;
        setRowPlans((prev) => {
            const next = { ...prev };
            selectedIds.forEach((id) => {
                next[id] = {
                    aksi: bulkAction,
                    target_kelas_id:
                        bulkAction === 'naik_kelas' || bulkAction === 'tinggal_kelas'
                            ? bulkTargetKelasId
                            : '',
                };
            });
            return next;
        });
    };

    const handleCloneRombelToTargetTa = () => {
        if (!sourceTa || !targetTa || sourceTa.id === targetTa.id) return;
        setCloningRombel(true);
        router.post(
            appUrl('/kurikulum/rombel/clone'),
            {
                source_tahun_ajaran_id: sourceTa.id,
                target_tahun_ajaran_id: targetTa.id,
                include_mapels: true,
            },
            {
                preserveScroll: true,
                onFinish: () => setCloningRombel(false),
            },
        );
    };

    const summaryCounts = useMemo(() => {
        const counts = { naik_kelas: 0, tinggal_kelas: 0, lulus: 0, pengabdian: 0, lewati: 0 };
        let missingTarget = 0;
        let genderMismatch = 0;

        santriRows.forEach((r) => {
            const plan = rowPlans[r.santri_id] ?? { aksi: 'lewati', target_kelas_id: '' };
            counts[plan.aksi] = (counts[plan.aksi] ?? 0) + 1;
            if (plan.aksi === 'naik_kelas' || plan.aksi === 'tinggal_kelas') {
                if (!plan.target_kelas_id) {
                    missingTarget++;
                } else {
                    const tk = targetKelasById.get(String(plan.target_kelas_id));
                    if (tk && (tk.jenis_kelamin ?? 'L') !== r.jenis_kelamin) {
                        genderMismatch++;
                    }
                }
            }
        });

        return { counts, missingTarget, genderMismatch };
    }, [santriRows, rowPlans, targetKelasById]);

    const actionableCount =
        summaryCounts.counts.naik_kelas +
        summaryCounts.counts.tinggal_kelas +
        summaryCounts.counts.lulus +
        summaryCounts.counts.pengabdian;

    const handleExecute = () => {
        if (!activeSourceKelas || !targetTa) return;
        const items = santriRows.map((r) => {
            const plan = rowPlans[r.santri_id] ?? { aksi: 'lewati', target_kelas_id: '' };
            return {
                santri_id: r.santri_id,
                aksi: plan.aksi,
                target_kelas_id:
                    plan.aksi === 'naik_kelas' || plan.aksi === 'tinggal_kelas'
                        ? (plan.target_kelas_id ? Number(plan.target_kelas_id) : null)
                        : null,
            };
        });

        setSubmitting(true);
        router.post(
            appUrl('/kenaikan-kelas/execute'),
            {
                source_kelas_id: activeSourceKelas.id,
                target_tahun_ajaran_id: targetTa.id,
                items,
            },
            {
                preserveScroll: true,
                onFinish: () => {
                    setSubmitting(false);
                    setConfirmOpen(false);
                },
            },
        );
    };

    return (
        <>
            <Head title="Kenaikan Kelas Massal" />

            <ZenithShell
                activeNav="kenaikan-kelas"
                user={user}
                periodeLabel={
                    periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum Ada Periode'
                }
            >
                <div className="mx-auto max-w-7xl space-y-4">
                    {/* Header */}
                    <div className="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
                        <div className="min-w-0">
                            <h1 className="text-lg font-bold tracking-tight text-slate-900 sm:text-xl dark:text-white">
                                Kenaikan Kelas Massal
                            </h1>
                            <p className="mt-0.5 hidden text-xs text-slate-500 sm:block dark:text-gray-400">
                                Pindahkan satu rombel sekaligus ke Tahun Ajaran baru (Naik Kelas, Tinggal Kelas, Lulus, atau Pengabdian 13) dengan menjaga arsip nilai lama.
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <Link
                                href={appUrl('/rombel')}
                                className="inline-flex h-9 items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200"
                            >
                                &larr; Rombel &amp; Wali Kelas
                            </Link>
                            <button
                                type="button"
                                disabled={
                                    submitting ||
                                    actionableCount === 0 ||
                                    summaryCounts.missingTarget > 0 ||
                                    summaryCounts.genderMismatch > 0
                                }
                                onClick={() => setConfirmOpen(true)}
                                className="inline-flex h-9 items-center rounded-lg bg-[#059669] px-4 text-xs font-semibold text-white hover:bg-[#047857] disabled:opacity-50"
                            >
                                Proses Kenaikan ({actionableCount})
                            </button>
                        </div>
                    </div>

                    <FormErrorAlert errors={pageErrors} />

                    {/* Context Selector */}
                    <div className="rounded-xl border border-slate-200 bg-white p-3.5 dark:border-[#1F2937] dark:bg-[#111827]">
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div>
                                <label htmlFor="kk-src-ta" className="block text-[11px] font-medium text-slate-500 dark:text-gray-400">
                                    Tahun Ajaran Asal
                                </label>
                                <select
                                    id="kk-src-ta"
                                    value={sourceTa?.id ? String(sourceTa.id) : ''}
                                    onChange={(e) =>
                                        navigateContext({
                                            source_tahun_ajaran_id: e.target.value,
                                            source_kelas_id: '',
                                        })
                                    }
                                    className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-medium text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    {tahunAjarans.map((ta) => (
                                        <option key={ta.id} value={String(ta.id)}>
                                            {ta.nama} {ta.is_active ? '(Aktif)' : ''} ({ta.kelas_count} kelas)
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label htmlFor="kk-src-kelas" className="block text-[11px] font-medium text-slate-500 dark:text-gray-400">
                                    Kelas Asal
                                </label>
                                <select
                                    id="kk-src-kelas"
                                    value={activeSourceKelas?.id ? String(activeSourceKelas.id) : ''}
                                    onChange={(e) => navigateContext({ source_kelas_id: e.target.value })}
                                    className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-medium text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    {sourceKelasList.length === 0 ? (
                                        <option value="">-- Belum ada rombel di TA asal --</option>
                                    ) : (
                                        sourceKelasList.map((k) => (
                                            <option key={k.id} value={String(k.id)}>
                                                {k.nama_kelas} ({k.jenis_kelamin === 'P' ? 'Akhwat' : 'Ikhwan'} · {k.santri_count} santri aktif)
                                            </option>
                                        ))
                                    )}
                                </select>
                            </div>

                            <div>
                                <label htmlFor="kk-dst-ta" className="block text-[11px] font-medium text-slate-500 dark:text-gray-400">
                                    Tahun Ajaran Tujuan
                                </label>
                                <select
                                    id="kk-dst-ta"
                                    value={targetTa?.id ? String(targetTa.id) : ''}
                                    onChange={(e) => navigateContext({ target_tahun_ajaran_id: e.target.value })}
                                    className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-medium text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    {tahunAjarans.map((ta) => (
                                        <option key={ta.id} value={String(ta.id)}>
                                            {ta.nama} {ta.is_active ? '(Aktif)' : ''} ({ta.kelas_count} kelas)
                                        </option>
                                    ))}
                                </select>
                            </div>
                        </div>

                        {targetTa && sourceTa && targetTa.id !== sourceTa.id && targetKelasList.length === 0 && (
                            <div className="mt-3 flex flex-col gap-2 rounded-lg border border-amber-200 bg-amber-50/80 p-3 sm:flex-row sm:items-center sm:justify-between dark:border-amber-900/60 dark:bg-amber-950/30">
                                <p className="text-xs text-amber-800 dark:text-amber-300">
                                    Tahun Ajaran tujuan <strong>{targetTa.nama}</strong> belum memiliki struktur kelas/rombel.
                                </p>
                                <button
                                    type="button"
                                    disabled={cloningRombel}
                                    onClick={handleCloneRombelToTargetTa}
                                    className="inline-flex h-8 shrink-0 items-center rounded-lg bg-amber-600 px-3 text-xs font-semibold text-white hover:bg-amber-700 disabled:opacity-50"
                                >
                                    {cloningRombel ? 'Menyalin...' : `Salin Rombel & Mapel dari ${sourceTa.nama}`}
                                </button>
                            </div>
                        )}
                    </div>

                    {/* Bulk Toolbar */}
                    {santriRows.length > 0 && (
                        <div className="flex flex-col gap-2.5 rounded-xl border border-slate-200 bg-white p-3 sm:flex-row sm:items-center sm:justify-between dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="flex items-center gap-3 text-xs">
                                <label className="flex cursor-pointer items-center gap-2 font-semibold text-slate-700 dark:text-gray-200">
                                    <input
                                        type="checkbox"
                                        checked={selectedIds.length === santriRows.length && santriRows.length > 0}
                                        onChange={(e) => toggleSelectAll(e.target.checked)}
                                        className="h-4 w-4 rounded border-slate-300 accent-emerald-600"
                                    />
                                    Pilih Semua ({selectedIds.length}/{santriRows.length})
                                </label>
                                {summaryCounts.missingTarget > 0 && (
                                    <span className="text-[11px] font-medium text-amber-600">
                                        {summaryCounts.missingTarget} santri belum dipilih kelas tujuannya
                                    </span>
                                )}
                                {summaryCounts.genderMismatch > 0 && (
                                    <span className="text-[11px] font-medium text-rose-600">
                                        {summaryCounts.genderMismatch} santri beda kelompok Ikhwan/Akhwat dengan kelas tujuan
                                    </span>
                                )}
                            </div>

                            <div className="flex flex-wrap items-center gap-2">
                                <select
                                    aria-label="Aksi massal"
                                    value={bulkAction}
                                    onChange={(e) => setBulkAction(e.target.value)}
                                    className="h-8 rounded-lg border border-slate-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    {AKSI_OPTIONS.map((opt) => (
                                        <option key={opt.value} value={opt.value}>
                                            {opt.label}
                                        </option>
                                    ))}
                                </select>

                                {(bulkAction === 'naik_kelas' || bulkAction === 'tinggal_kelas') && (
                                    <select
                                        aria-label="Kelas tujuan massal"
                                        value={bulkTargetKelasId}
                                        onChange={(e) => setBulkTargetKelasId(e.target.value)}
                                        className="h-8 rounded-lg border border-slate-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                    >
                                        <option value="">-- Pilih Kelas Tujuan --</option>
                                        {targetKelasList.map((k) => (
                                            <option key={k.id} value={String(k.id)}>
                                                {k.nama_kelas} ({k.jenis_kelamin === 'P' ? 'Akhwat' : 'Ikhwan'})
                                            </option>
                                        ))}
                                    </select>
                                )}

                                <button
                                    type="button"
                                    disabled={selectedIds.length === 0}
                                    onClick={applyBulkToSelected}
                                    className="h-8 rounded-lg border border-slate-300 bg-slate-50 px-3 text-xs font-semibold text-slate-700 hover:bg-slate-100 disabled:opacity-50 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-200"
                                >
                                    Terapkan ke Terpilih
                                </button>
                            </div>
                        </div>
                    )}

                    {/* Santri List */}
                    {!activeSourceKelas || santriRows.length === 0 ? (
                        <div className="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-xs text-slate-500 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-400">
                            {activeSourceKelas
                                ? `Tidak ada santri berstatus aktif pada kelas ${activeSourceKelas.nama_kelas}.`
                                : 'Pilih kelas asal untuk memproses kenaikan kelas massal.'}
                        </div>
                    ) : (
                        <div className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-xs">
                                    <thead className="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#0B0F17] dark:text-gray-400">
                                        <tr className="border-b border-slate-200 dark:border-gray-800">
                                            <th className="w-10 px-3 py-2.5 text-center">Pilih</th>
                                            <th className="w-10 px-2 py-2.5 text-center">No</th>
                                            <th className="px-3.5 py-2.5">Santri / NIS</th>
                                            <th className="px-3 py-2.5 text-center">JK</th>
                                            <th className="px-3 py-2.5 text-center">Raport TA Asal</th>
                                            <th className="w-44 px-3 py-2.5">Keputusan / Aksi</th>
                                            <th className="w-56 px-3.5 py-2.5">Kelas Tujuan ({targetTa?.nama ?? '-'})</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                        {santriRows.map((r) => {
                                            const plan = rowPlans[r.santri_id] ?? { aksi: 'lewati', target_kelas_id: '' };
                                            const needsTarget = plan.aksi === 'naik_kelas' || plan.aksi === 'tinggal_kelas';
                                            const pickedTarget = targetKelasById.get(String(plan.target_kelas_id));
                                            const mismatch =
                                                needsTarget && pickedTarget && (pickedTarget.jenis_kelamin ?? 'L') !== r.jenis_kelamin;

                                            return (
                                                <tr key={r.santri_id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/30">
                                                    <td className="px-3 py-2 text-center">
                                                        <input
                                                            type="checkbox"
                                                            checked={selectedIds.includes(r.santri_id)}
                                                            onChange={() => toggleSelectOne(r.santri_id)}
                                                            className="h-4 w-4 rounded border-slate-300 accent-emerald-600"
                                                        />
                                                    </td>
                                                    <td className="px-2 py-2 text-center font-mono text-slate-400">{r.no}</td>
                                                    <td className="px-3.5 py-2">
                                                        <div className="font-semibold text-slate-900 dark:text-white">{r.nama_lengkap}</div>
                                                        <div className="font-mono text-[10px] text-slate-400">
                                                            NIS {r.nis}
                                                            {r.existing_target_kelas && (
                                                                <span className="ml-2 rounded bg-sky-100 px-1.5 py-0.5 font-sans text-[9px] font-semibold text-sky-800">
                                                                    Sudah di {r.existing_target_kelas}
                                                                </span>
                                                            )}
                                                        </div>
                                                    </td>
                                                    <td className="px-3 py-2 text-center font-mono font-semibold">
                                                        {r.jenis_kelamin}
                                                    </td>
                                                    <td className="px-3 py-2 text-center">
                                                        {r.rata_rata_nilai !== null ? (
                                                            <span className="font-mono font-semibold text-slate-800 dark:text-gray-200">
                                                                {r.rata_rata_nilai}
                                                            </span>
                                                        ) : (
                                                            <span className="text-slate-400">-</span>
                                                        )}
                                                        {r.keputusan_naik === false && (
                                                            <span className="ml-1.5 rounded bg-rose-100 px-1.5 py-0.5 text-[9px] font-semibold text-rose-700">
                                                                Tinggal
                                                            </span>
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-2">
                                                        <select
                                                            aria-label={`Aksi ${r.nama_lengkap}`}
                                                            value={plan.aksi}
                                                            onChange={(e) => {
                                                                const nextAksi = e.target.value;
                                                                updateRowPlan(r.santri_id, {
                                                                    aksi: nextAksi,
                                                                    target_kelas_id:
                                                                        nextAksi === 'naik_kelas' || nextAksi === 'tinggal_kelas'
                                                                            ? plan.target_kelas_id
                                                                            : '',
                                                                });
                                                            }}
                                                            className="h-8 w-full rounded border border-slate-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                        >
                                                            {AKSI_OPTIONS.map((opt) => (
                                                                <option key={opt.value} value={opt.value}>
                                                                    {opt.label}
                                                                </option>
                                                            ))}
                                                        </select>
                                                    </td>
                                                    <td className="px-3.5 py-2">
                                                        {needsTarget ? (
                                                            <div>
                                                                <select
                                                                    aria-label={`Kelas tujuan ${r.nama_lengkap}`}
                                                                    value={plan.target_kelas_id}
                                                                    onChange={(e) =>
                                                                        updateRowPlan(r.santri_id, {
                                                                            target_kelas_id: e.target.value,
                                                                        })
                                                                    }
                                                                    className={`h-8 w-full rounded border bg-white px-2 text-xs dark:bg-[#0B0F17] dark:text-white ${
                                                                        mismatch || !plan.target_kelas_id
                                                                            ? 'border-rose-400'
                                                                            : 'border-slate-300 dark:border-gray-700'
                                                                    }`}
                                                                >
                                                                    <option value="">-- Pilih Kelas --</option>
                                                                    {targetKelasList.map((k) => (
                                                                        <option key={k.id} value={String(k.id)}>
                                                                            {k.nama_kelas} ({k.jenis_kelamin === 'P' ? 'Akhwat' : 'Ikhwan'})
                                                                        </option>
                                                                    ))}
                                                                </select>
                                                                {mismatch && (
                                                                    <p className="mt-0.5 text-[10px] text-rose-600">
                                                                        Gender kelas tidak sesuai ({r.jenis_kelamin})
                                                                    </p>
                                                                )}
                                                            </div>
                                                        ) : (
                                                            <span className="text-[11px] text-slate-400">
                                                                {plan.aksi === 'lulus'
                                                                    ? 'Status santri → Lulus'
                                                                    : plan.aksi === 'pengabdian'
                                                                      ? 'Jenjang → Pengabdian (13)'
                                                                      : 'Tidak diproses'}
                                                            </span>
                                                        )}
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    )}
                </div>
            </ZenithShell>

            <ModalDialog
                open={confirmOpen}
                onClose={() => !submitting && setConfirmOpen(false)}
                title="Konfirmasi Kenaikan Kelas Massal"
                maxWidthClass="max-w-md"
            >
                <div className="space-y-4">
                    <p className="text-xs text-slate-600 dark:text-gray-300">
                        Proses perpindahan kelas dari <strong>{activeSourceKelas?.nama_kelas}</strong> ({sourceTa?.nama}) ke Tahun Ajaran <strong>{targetTa?.nama}</strong>:
                    </p>
                    <ul className="space-y-1 rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs dark:border-gray-800 dark:bg-[#0B0F17]">
                        <li>Naik Kelas: <strong className="font-mono">{summaryCounts.counts.naik_kelas}</strong> santri</li>
                        <li>Tinggal Kelas: <strong className="font-mono">{summaryCounts.counts.tinggal_kelas}</strong> santri</li>
                        <li>Lulus: <strong className="font-mono">{summaryCounts.counts.lulus}</strong> santri</li>
                        <li>Pengabdian (13): <strong className="font-mono">{summaryCounts.counts.pengabdian}</strong> santri</li>
                        <li>Dilewati: <strong className="font-mono">{summaryCounts.counts.lewati}</strong> santri</li>
                    </ul>
                    <div className="flex justify-end gap-2">
                        <button
                            type="button"
                            disabled={submitting}
                            onClick={() => setConfirmOpen(false)}
                            className="h-9 rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            disabled={submitting}
                            onClick={handleExecute}
                            className="h-9 rounded-lg bg-[#059669] px-4 text-xs font-semibold text-white hover:bg-[#047857] disabled:opacity-50"
                        >
                            {submitting ? 'Memproses...' : 'Ya, Eksekusi Sekarang'}
                        </button>
                    </div>
                </div>
            </ModalDialog>
        </>
    );
}
