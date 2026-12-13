// resources/js/Pages/Rapor/Nilai/Index.jsx
import { Head, router, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import RaporExcelToolbar from '../../../Components/RaporExcelToolbar';
import ZenithShell from '../../../Components/ZenithShell';
import { appUrl } from '../../../lib/url';

const STATUS_BADGE = {
    belum_mulai: 'border-slate-200 bg-slate-100 text-slate-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300',
    proses: 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
    selesai: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300',
    terkunci: 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300',
};

const STATUS_LABEL = {
    belum_mulai: 'Belum Mulai',
    proses: 'Dalam Proses',
    selesai: 'Selesai',
    terkunci: 'Terkunci',
};

function parseScore(val) {
    if (val === '' || val === null || val === undefined) {
        return null;
    }
    const num = Number(val);
    return Number.isNaN(num) ? null : Math.min(100, Math.max(0, num));
}

function computeRowPreview(row, mapel) {
    if (!mapel) {
        return { murni: null, final: null, isRemedial: false, tuntas: null };
    }
    const pts = parseScore(row.nilai_pts);
    const uh1 = parseScore(row.uh_1);
    const uh2 = parseScore(row.uh_2);
    const uh3 = parseScore(row.uh_3);
    const uh4 = parseScore(row.uh_4);
    const pas = parseScore(row.nilai_pas);
    const rem = parseScore(row.nilai_remedial);

    const hasAny = pts !== null || uh1 !== null || uh2 !== null || uh3 !== null || uh4 !== null || pas !== null;
    if (!hasAny && rem === null) {
        return { murni: null, final: null, isRemedial: false, tuntas: null };
    }

    const bobotPerUh = Number(mapel.bobot_uh) / 4;
    const total =
        ((pts ?? 0) * Number(mapel.bobot_pts)) +
        (((uh1 ?? 0) + (uh2 ?? 0) + (uh3 ?? 0) + (uh4 ?? 0)) * bobotPerUh) +
        ((pas ?? 0) * Number(mapel.bobot_pas));
    const murni = Math.round((total / 100) * 100) / 100;

    const kkm = Number(mapel.kkm);
    if (rem === null) {
        return { murni, final: murni, isRemedial: false, tuntas: murni >= kkm };
    }

    const finalScore = rem >= kkm ? kkm : Math.max(murni, rem);
    const roundedFinal = Math.round(finalScore * 100) / 100;
    return { murni, final: roundedFinal, isRemedial: true, tuntas: roundedFinal >= kkm };
}

export default function LegerNilaiIndex({
    semesters = [],
    selectedSemester = null,
    periodeAktif = null,
    kelasOptions = [],
    activeKelasId = null,
    mapelOptions = [],
    activeMapel = null,
    canEditMapel = false,
    isSuperAdmin = false,
    rows = [],
}) {
    const { auth } = usePage().props;
    const user = auth?.user;

    const [entries, setEntries] = useState(rows);
    const [saving, setSaving] = useState(false);
    const [statusSaving, setStatusSaving] = useState(false);

    useEffect(() => {
        setEntries(rows);
    }, [rows, activeMapel?.id, activeKelasId, selectedSemester?.id]);

    const navigateFilter = (params) => {
        router.get(appUrl('/rapor/nilai'), params, {
            preserveState: false,
            replace: true,
        });
    };

    const updateEntry = (raportId, field, value) => {
        setEntries((prev) =>
            prev.map((row) => (row.raport_id === raportId ? { ...row, [field]: value } : row)),
        );
    };

    const handleSave = (e) => {
        e.preventDefault();
        if (!activeMapel || !canEditMapel || entries.length === 0) {
            return;
        }
        setSaving(true);
        router.put(
            appUrl(`/rapor/nilai/${activeMapel.id}`),
            {
                entries: entries.map((r) => ({
                    raport_id: r.raport_id,
                    nilai_pts: r.nilai_pts === '' ? null : r.nilai_pts,
                    uh_1: r.uh_1 === '' ? null : r.uh_1,
                    uh_2: r.uh_2 === '' ? null : r.uh_2,
                    uh_3: r.uh_3 === '' ? null : r.uh_3,
                    uh_4: r.uh_4 === '' ? null : r.uh_4,
                    nilai_pas: r.nilai_pas === '' ? null : r.nilai_pas,
                    nilai_remedial: r.nilai_remedial === '' ? null : r.nilai_remedial,
                    predikat_minat: r.predikat_minat || null,
                })),
            },
            {
                preserveScroll: true,
                onFinish: () => setSaving(false),
            },
        );
    };

    const handleStatusChange = (nextStatus) => {
        if (!activeMapel) {
            return;
        }
        setStatusSaving(true);
        router.patch(
            appUrl(`/rapor/nilai/${activeMapel.id}/status`),
            { status_input: nextStatus },
            {
                preserveScroll: true,
                onFinish: () => setStatusSaving(false),
            },
        );
    };

    const stats = useMemo(() => {
        let filled = 0;
        let tuntas = 0;
        let remedialNeeded = 0;
        for (const row of entries) {
            const calc = computeRowPreview(row, activeMapel);
            if (calc.final !== null) {
                filled++;
                if (calc.tuntas) {
                    tuntas++;
                } else {
                    remedialNeeded++;
                }
            }
        }
        return { total: entries.length, filled, tuntas, remedialNeeded };
    }, [entries, activeMapel]);

    return (
        <>
            <Head title="Leger Nilai Akademik" />

            <ZenithShell
                activeNav="leger-nilai"
                user={user}
                periodeLabel={
                    periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum Ada Periode'
                }
            >
                <div className="mx-auto max-w-7xl space-y-4">
                    {/* Header */}
                    <div className="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h1 className="text-lg font-bold tracking-tight text-slate-900 sm:text-xl dark:text-white">
                                Leger Nilai Akademik
                            </h1>
                            <p className="mt-0.5 text-xs text-slate-500 dark:text-gray-400">
                                Input PTS, UH 1–4, PAS, remedial (otomatis cap KKM), serta predikat minat mata pelajaran.
                            </p>
                        </div>

                        {activeMapel && (
                            <div className="flex flex-wrap items-center gap-2">
                                <a
                                    href={appUrl(
                                        `/rapor/remedial/export?semester_id=${selectedSemester?.id ?? ''}&kelas_id=${activeKelasId ?? ''}`,
                                    )}
                                    className="inline-flex h-9 items-center rounded-lg border border-rose-300 bg-rose-50 px-3 text-xs font-semibold text-rose-800 hover:bg-rose-100 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300"
                                >
                                    Ekspor Excel Remedial
                                </a>
                                <span
                                    className={`inline-flex rounded-full border px-2.5 py-1 text-[11px] font-semibold ${STATUS_BADGE[activeMapel.status_input] ?? STATUS_BADGE.belum_mulai}`}
                                >
                                    {STATUS_LABEL[activeMapel.status_input] ?? activeMapel.status_input}
                                </span>
                                {canEditMapel && activeMapel.status_input !== 'selesai' && (
                                    <button
                                        type="button"
                                        disabled={statusSaving}
                                        onClick={() => handleStatusChange('selesai')}
                                        className="h-9 rounded-lg border border-emerald-300 bg-emerald-50 px-3 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 disabled:opacity-60 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300"
                                    >
                                        Tandai Selesai
                                    </button>
                                )}
                                {isSuperAdmin && !selectedSemester?.is_locked && (
                                    <button
                                        type="button"
                                        disabled={statusSaving}
                                        onClick={() =>
                                            handleStatusChange(activeMapel.status_input === 'terkunci' ? 'selesai' : 'terkunci')
                                        }
                                        className="h-9 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200"
                                    >
                                        {activeMapel.status_input === 'terkunci' ? 'Buka Kunci Mapel' : 'Kunci Mapel'}
                                    </button>
                                )}
                            </div>
                        )}
                    </div>

                    {/* Filter Bar */}
                    <section className="rounded-xl border border-slate-200 bg-white p-3.5 dark:border-[#1F2937] dark:bg-[#111827]">
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div>
                                <label htmlFor="rn-sem" className="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                    Periode Semester
                                </label>
                                <select
                                    id="rn-sem"
                                    value={selectedSemester?.id ? String(selectedSemester.id) : ''}
                                    onChange={(e) => navigateFilter({ semester_id: e.target.value })}
                                    className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    {semesters.map((s) => (
                                        <option key={s.id} value={String(s.id)}>
                                            {s.tahun_ajaran} · {s.nama} {s.is_active ? '(Aktif)' : ''} {s.is_locked ? '[Terkunci]' : ''}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label htmlFor="rn-kelas" className="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                    Rombel / Kelas
                                </label>
                                <select
                                    id="rn-kelas"
                                    value={activeKelasId ? String(activeKelasId) : ''}
                                    onChange={(e) =>
                                        navigateFilter({
                                            semester_id: selectedSemester?.id,
                                            kelas_id: e.target.value,
                                        })
                                    }
                                    className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    {kelasOptions.length === 0 ? (
                                        <option value="">Tidak ada rombel tersedia</option>
                                    ) : (
                                        kelasOptions.map((k) => (
                                            <option key={k.id} value={String(k.id)}>
                                                {k.nama_kelas} ({k.jenis_kelamin === 'P' ? 'Akhwat' : 'Ikhwan'}) · {k.santri_count} santri
                                            </option>
                                        ))
                                    )}
                                </select>
                            </div>

                            <div>
                                <label htmlFor="rn-mapel" className="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                    Mata Pelajaran
                                </label>
                                <select
                                    id="rn-mapel"
                                    value={activeMapel?.id ? String(activeMapel.id) : ''}
                                    onChange={(e) =>
                                        navigateFilter({
                                            semester_id: selectedSemester?.id,
                                            kelas_id: activeKelasId,
                                            kelas_mata_pelajaran_id: e.target.value,
                                        })
                                    }
                                    className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    {mapelOptions.length === 0 ? (
                                        <option value="">Belum ada mapel diplot pada rombel ini</option>
                                    ) : (
                                        mapelOptions.map((m) => (
                                            <option key={m.id} value={String(m.id)}>
                                                {m.nama} (KKM {m.kkm}) {!m.can_edit ? '[Baca Saja]' : ''}
                                            </option>
                                        ))
                                    )}
                                </select>
                            </div>
                        </div>

                        {activeMapel && (
                            <div className="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-2.5 text-[11px] text-slate-600 dark:border-gray-800 dark:text-gray-300">
                                <div className="flex flex-wrap items-center gap-3">
                                    <span>Pengampu: <strong className="text-slate-900 dark:text-white">{activeMapel.pengampu}</strong></span>
                                    <span className="font-mono">KKM: <strong>{activeMapel.kkm}</strong></span>
                                    <span className="font-mono">Bobot: PTS {activeMapel.bobot_pts}% · UH {activeMapel.bobot_uh}% · PAS {activeMapel.bobot_pas}%</span>
                                </div>
                                <div className="flex items-center gap-3 font-mono">
                                    <span>Terisi: {stats.filled}/{stats.total}</span>
                                    <span className="text-emerald-700 dark:text-emerald-400">Tuntas: {stats.tuntas}</span>
                                    <span className="text-rose-700 dark:text-rose-400">Di Bawah KKM: {stats.remedialNeeded}</span>
                                </div>
                            </div>
                        )}
                    </section>

                    {activeMapel && (
                        <RaporExcelToolbar
                            title="Excel Leger Nilai Mapel Ini"
                            templateUrl={`/rapor/nilai/${activeMapel.id}/template`}
                            importUrl={`/rapor/nilai/${activeMapel.id}/import`}
                            canEdit={canEditMapel}
                        />
                    )}

                    {!activeMapel || entries.length === 0 ? (
                        <div className="rounded-xl border border-slate-200 bg-white p-8 text-center text-xs text-slate-500 dark:border-[#1F2937] dark:bg-[#111827] dark:text-gray-400">
                            {kelasOptions.length === 0
                                ? 'Anda belum memiliki akses rombel atau mata pelajaran pengampuan pada periode ini.'
                                : mapelOptions.length === 0
                                  ? 'Belum ada mata pelajaran yang diplot pada rombel ini. Tambahkan mapel di menu Kurikulum & KKM.'
                                  : 'Belum ada santri aktif pada rombel ini.'}
                        </div>
                    ) : (
                        <form onSubmit={handleSave} className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                            {!canEditMapel && (
                                <div className="border-b border-amber-200 bg-amber-50 px-4 py-2 text-xs text-amber-800 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-300">
                                    Mode baca saja — {selectedSemester?.is_locked ? 'semester dikunci' : activeMapel.status_input === 'terkunci' ? 'mapel sudah dikunci' : 'hanya pengampu mapel atau Super Admin yang dapat menyimpan nilai'}.
                                </div>
                            )}

                            {/* Mobile Cards (< md) */}
                            <ul className="divide-y divide-slate-100 md:hidden dark:divide-gray-800">
                                {entries.map((row) => {
                                    const calc = computeRowPreview(row, activeMapel);
                                    const rowReadOnly = !canEditMapel || row.raport_status !== 'draft';
                                    return (
                                        <li key={row.raport_id} className="space-y-2.5 p-3.5">
                                            <div className="flex items-start justify-between gap-2">
                                                <div>
                                                    <p className="text-xs font-bold text-slate-900 dark:text-white">
                                                        {row.no}. {row.nama_lengkap}
                                                    </p>
                                                    <p className="font-mono text-[11px] text-slate-400">{row.nis}</p>
                                                </div>
                                                <div className="text-right">
                                                    <p className="font-mono text-sm font-bold text-slate-900 dark:text-white">
                                                        {calc.final !== null ? calc.final.toFixed(2) : '-'}
                                                    </p>
                                                    {calc.tuntas !== null && (
                                                        <span
                                                            className={`inline-block rounded px-1.5 py-0.5 text-[10px] font-semibold ${
                                                                calc.tuntas
                                                                    ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300'
                                                                    : 'bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300'
                                                            }`}
                                                        >
                                                            {calc.tuntas ? 'Tuntas' : 'Belum Tuntas'}
                                                        </span>
                                                    )}
                                                </div>
                                            </div>

                                            <div className="grid grid-cols-4 gap-1.5">
                                                {[
                                                    ['nilai_pts', 'PTS'],
                                                    ['uh_1', 'UH 1'],
                                                    ['uh_2', 'UH 2'],
                                                    ['uh_3', 'UH 3'],
                                                    ['uh_4', 'UH 4'],
                                                    ['nilai_pas', 'PAS'],
                                                    ['nilai_remedial', 'Rem'],
                                                ].map(([field, label]) => (
                                                    <div key={field}>
                                                        <label className="block text-[10px] text-slate-400">{label}</label>
                                                        <input
                                                            type="number"
                                                            min={0}
                                                            max={100}
                                                            step="0.01"
                                                            disabled={rowReadOnly}
                                                            value={row[field]}
                                                            onChange={(e) => updateEntry(row.raport_id, field, e.target.value)}
                                                            className="mt-0.5 h-8 w-full rounded border border-slate-200 bg-white px-1.5 text-center font-mono text-xs disabled:bg-slate-100 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white dark:disabled:bg-gray-800"
                                                        />
                                                    </div>
                                                ))}
                                                <div>
                                                    <label className="block text-[10px] text-slate-400">Minat</label>
                                                    <select
                                                        disabled={rowReadOnly}
                                                        value={row.predikat_minat}
                                                        onChange={(e) => updateEntry(row.raport_id, 'predikat_minat', e.target.value)}
                                                        className="mt-0.5 h-8 w-full rounded border border-slate-200 bg-white px-1 text-center text-xs disabled:bg-slate-100 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white dark:disabled:bg-gray-800"
                                                    >
                                                        <option value="">-</option>
                                                        <option value="A">A</option>
                                                        <option value="B">B</option>
                                                        <option value="C">C</option>
                                                        <option value="D">D</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </li>
                                    );
                                })}
                            </ul>

                            {/* Desktop Leger Table (>= md) */}
                            <div className="hidden overflow-x-auto md:block">
                                <table className="w-full border-collapse text-left text-xs">
                                    <thead className="bg-slate-50 dark:bg-[#0B0F17]">
                                        <tr className="border-b border-slate-200 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:border-gray-800 dark:text-gray-400">
                                            <th className="w-10 px-3 py-2.5 text-center">No</th>
                                            <th className="px-3 py-2.5">Santri</th>
                                            <th className="w-16 px-2 py-2.5 text-center">PTS</th>
                                            <th className="w-16 px-2 py-2.5 text-center">UH 1</th>
                                            <th className="w-16 px-2 py-2.5 text-center">UH 2</th>
                                            <th className="w-16 px-2 py-2.5 text-center">UH 3</th>
                                            <th className="w-16 px-2 py-2.5 text-center">UH 4</th>
                                            <th className="w-16 px-2 py-2.5 text-center">PAS</th>
                                            <th className="w-16 px-2 py-2.5 text-center">Murni</th>
                                            <th className="w-16 px-2 py-2.5 text-center">Rem</th>
                                            <th className="w-20 px-2 py-2.5 text-center">NA Final</th>
                                            <th className="w-16 px-2 py-2.5 text-center">Minat</th>
                                            <th className="px-3 py-2.5 text-center">Ket.</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 text-slate-700 dark:divide-gray-800 dark:text-gray-300">
                                        {entries.map((row) => {
                                            const calc = computeRowPreview(row, activeMapel);
                                            const rowReadOnly = !canEditMapel || row.raport_status !== 'draft';
                                            return (
                                                <tr key={row.raport_id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                                    <td className="px-3 py-2 text-center font-mono text-slate-400">{row.no}</td>
                                                    <td className="px-3 py-2">
                                                        <div className="font-semibold text-slate-900 dark:text-white">{row.nama_lengkap}</div>
                                                        <div className="font-mono text-[10px] text-slate-400">{row.nis}</div>
                                                    </td>
                                                    {['nilai_pts', 'uh_1', 'uh_2', 'uh_3', 'uh_4', 'nilai_pas'].map((field) => (
                                                        <td key={field} className="px-1.5 py-2 text-center">
                                                            <input
                                                                type="number"
                                                                min={0}
                                                                max={100}
                                                                step="0.01"
                                                                disabled={rowReadOnly}
                                                                aria-label={`${field} ${row.nama_lengkap}`}
                                                                value={row[field]}
                                                                onChange={(e) => updateEntry(row.raport_id, field, e.target.value)}
                                                                className="h-8 w-14 rounded border border-slate-200 bg-white px-1 text-center font-mono text-xs focus:border-emerald-600 focus:outline-none disabled:bg-slate-100 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white dark:disabled:bg-gray-800"
                                                            />
                                                        </td>
                                                    ))}
                                                    <td className="px-2 py-2 text-center font-mono text-slate-500 dark:text-gray-400">
                                                        {calc.murni !== null ? calc.murni.toFixed(2) : '-'}
                                                    </td>
                                                    <td className="px-1.5 py-2 text-center">
                                                        <input
                                                            type="number"
                                                            min={0}
                                                            max={100}
                                                            step="0.01"
                                                            disabled={rowReadOnly}
                                                            aria-label={`nilai_remedial ${row.nama_lengkap}`}
                                                            value={row.nilai_remedial}
                                                            onChange={(e) => updateEntry(row.raport_id, 'nilai_remedial', e.target.value)}
                                                            className="h-8 w-14 rounded border border-amber-200 bg-amber-50/40 px-1 text-center font-mono text-xs focus:border-emerald-600 focus:outline-none disabled:bg-slate-100 dark:border-amber-900/50 dark:bg-[#0B0F17] dark:text-white dark:disabled:bg-gray-800"
                                                        />
                                                    </td>
                                                    <td className="px-2 py-2 text-center font-mono font-bold text-slate-900 dark:text-white">
                                                        {calc.final !== null ? calc.final.toFixed(2) : '-'}
                                                        {calc.isRemedial && (
                                                            <span className="ml-1 rounded bg-amber-100 px-1 text-[9px] font-semibold text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">
                                                                R
                                                            </span>
                                                        )}
                                                    </td>
                                                    <td className="px-1.5 py-2 text-center">
                                                        <select
                                                            disabled={rowReadOnly}
                                                            aria-label={`predikat_minat ${row.nama_lengkap}`}
                                                            value={row.predikat_minat}
                                                            onChange={(e) => updateEntry(row.raport_id, 'predikat_minat', e.target.value)}
                                                            className="h-8 w-14 rounded border border-slate-200 bg-white px-1 text-center text-xs disabled:bg-slate-100 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white dark:disabled:bg-gray-800"
                                                        >
                                                            <option value="">-</option>
                                                            <option value="A">A</option>
                                                            <option value="B">B</option>
                                                            <option value="C">C</option>
                                                            <option value="D">D</option>
                                                        </select>
                                                    </td>
                                                    <td className="px-3 py-2 text-center whitespace-nowrap">
                                                        {calc.tuntas === null ? (
                                                            <span className="text-[11px] text-slate-400">-</span>
                                                        ) : (
                                                            <span
                                                                className={`inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold ${
                                                                    calc.tuntas
                                                                        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300'
                                                                        : 'bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300'
                                                                }`}
                                                            >
                                                                {calc.tuntas ? 'Tuntas' : 'Perlu Rem'}
                                                            </span>
                                                        )}
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            </div>

                            {canEditMapel && (
                                <div className="flex flex-col gap-2 border-t border-slate-200 bg-slate-50/70 px-4 py-3 sm:flex-row sm:items-center sm:justify-between dark:border-[#1F2937] dark:bg-[#0B0F17]/60">
                                    <p className="text-[11px] text-slate-500 dark:text-gray-400">
                                        Komponen kosong dihitung 0 saat kalkulasi nilai murni. Nilai remedial $\ge$ KKM ({activeMapel.kkm}) otomatis dikunci di KKM.
                                    </p>
                                    <button
                                        type="submit"
                                        disabled={saving}
                                        className="inline-flex h-10 items-center justify-center rounded-lg bg-[#0B1713] px-5 text-xs font-semibold text-white transition-colors hover:bg-[#162C24] disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950 dark:hover:bg-emerald-400"
                                    >
                                        {saving ? 'Menyimpan...' : 'Simpan Leger Nilai'}
                                    </button>
                                </div>
                            )}
                        </form>
                    )}
                </div>
            </ZenithShell>
        </>
    );
}
