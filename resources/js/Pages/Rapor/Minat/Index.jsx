// resources/js/Pages/Rapor/Minat/Index.jsx
import { Head, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import RaporExcelToolbar from '../../../Components/RaporExcelToolbar';
import RaporPeriodKelasBar from '../../../Components/RaporPeriodKelasBar';
import ZenithShell from '../../../Components/ZenithShell';
import { appUrl } from '../../../lib/url';

const PREDIKATS = ['', 'A', 'B', 'C', 'D'];

export default function MinatEkskulIndex({
    semesters = [],
    selectedSemester = null,
    periodeAktif = null,
    kelasOptions = [],
    activeKelasId = null,
    ekskulOptions = [],
    activeEkskulId = null,
    ekskulRows = [],
    canEditEkskul = false,
    canManageNonAkademik = false,
    mapelOptions = [],
    activeKmId = null,
    mapelRows = [],
    canEditMapelMinat = false,
}) {
    const { auth } = usePage().props;
    const user = auth?.user;

    const [activeTab, setActiveTab] = useState(() => (ekskulOptions.length === 0 && mapelOptions.length > 0 ? 'mapel' : 'ekskul'));
    const [ekskulEntries, setEkskulEntries] = useState(ekskulRows);
    const [mapelEntries, setMapelEntries] = useState(mapelRows);
    const [saving, setSaving] = useState(false);

    useEffect(() => {
        setEkskulEntries(ekskulRows);
    }, [ekskulRows, activeEkskulId, activeKelasId, selectedSemester?.id]);

    useEffect(() => {
        setMapelEntries(mapelRows);
    }, [mapelRows, activeKmId, activeKelasId, selectedSemester?.id]);

    const updateFilter = (extra) => {
        router.get(
            appUrl('/rapor/minat'),
            {
                semester_id: selectedSemester?.id,
                kelas_id: activeKelasId,
                ekstrakurikuler_id: activeEkskulId,
                kelas_mata_pelajaran_id: activeKmId,
                ...extra,
            },
            { preserveState: false, replace: true },
        );
    };

    const handleSaveEkskul = (e) => {
        e.preventDefault();
        if (!activeKelasId || !activeEkskulId || !selectedSemester?.id) {
            return;
        }
        setSaving(true);
        router.put(
            appUrl(`/rapor/minat/${activeKelasId}/ekskul`),
            {
                semester_id: selectedSemester.id,
                ekstrakurikuler_id: activeEkskulId,
                entries: ekskulEntries.map((r) => ({
                    raport_id: r.raport_id,
                    nilai_minat: r.nilai_minat || null,
                    nilai_kesungguhan: r.nilai_kesungguhan || null,
                    nilai_inovasi: r.nilai_inovasi || null,
                })),
            },
            { preserveScroll: true, onFinish: () => setSaving(false) },
        );
    };

    const handleSaveMapelMinat = (e) => {
        e.preventDefault();
        if (!activeKelasId || !activeKmId) {
            return;
        }
        setSaving(true);
        router.put(
            appUrl(`/rapor/minat/${activeKelasId}/mapel`),
            {
                kelas_mata_pelajaran_id: activeKmId,
                entries: mapelEntries.map((r) => ({
                    raport_id: r.raport_id,
                    predikat_minat: r.predikat_minat || null,
                })),
            },
            { preserveScroll: true, onFinish: () => setSaving(false) },
        );
    };

    return (
        <>
            <Head title="Minat & Ekstrakurikuler" />

            <ZenithShell
                activeNav="leger-minat"
                user={user}
                periodeLabel={
                    periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum Ada Periode'
                }
            >
                <div className="mx-auto max-w-7xl space-y-4">
                    <div>
                        <h1 className="text-lg font-bold tracking-tight text-slate-900 sm:text-xl dark:text-white">
                            Minat &amp; Ekstrakurikuler
                        </h1>
                        <p className="mt-0.5 text-xs text-slate-500 dark:text-gray-400">
                            Penilaian kegiatan ekstrakurikuler (Minat, Kesungguhan, Kreativitas/Inovasi) dan predikat minat mapel (A/B/C/D atau -).
                        </p>
                    </div>

                    <RaporPeriodKelasBar
                        basePath="/rapor/minat"
                        semesters={semesters}
                        selectedSemester={selectedSemester}
                        kelasOptions={kelasOptions}
                        activeKelasId={activeKelasId}
                        extraContent={
                            activeTab === 'ekskul' ? (
                                <div>
                                    <label htmlFor="rm-ekskul" className="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                        Ekstrakurikuler
                                    </label>
                                    <select
                                        id="rm-ekskul"
                                        value={activeEkskulId ? String(activeEkskulId) : ''}
                                        onChange={(e) => updateFilter({ ekstrakurikuler_id: e.target.value })}
                                        className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                    >
                                        {ekskulOptions.length === 0 ? (
                                            <option value="">Tidak ada ekskul yang diampu</option>
                                        ) : (
                                            ekskulOptions.map((ek) => (
                                                <option key={ek.id} value={String(ek.id)}>
                                                    {ek.nama} (Pembina: {ek.pembina}) {!ek.can_edit ? '[Baca Saja]' : ''}
                                                </option>
                                            ))
                                        )}
                                    </select>
                                </div>
                            ) : (
                                <div>
                                    <label htmlFor="rm-mapel" className="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                        Mata Pelajaran
                                    </label>
                                    <select
                                        id="rm-mapel"
                                        value={activeKmId ? String(activeKmId) : ''}
                                        onChange={(e) => updateFilter({ kelas_mata_pelajaran_id: e.target.value })}
                                        className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                    >
                                        {mapelOptions.length === 0 ? (
                                            <option value="">Belum ada mapel tersedia</option>
                                        ) : (
                                            mapelOptions.map((m) => (
                                                <option key={m.id} value={String(m.id)}>
                                                    {m.nama} ({m.pengampu}) {!m.can_edit ? '[Baca Saja]' : ''}
                                                </option>
                                            ))
                                        )}
                                    </select>
                                </div>
                            )
                        }
                    />

                    {activeKelasId && canManageNonAkademik && (
                        <RaporExcelToolbar
                            title="Excel Ekstrakurikuler & Non-Akademik"
                            templateUrl={`/rapor/kelas/${activeKelasId}/non-akademik/template?semester_id=${selectedSemester?.id ?? ''}`}
                            importUrl={`/rapor/kelas/${activeKelasId}/non-akademik/import`}
                            semesterId={selectedSemester?.id}
                            canEdit={canManageNonAkademik}
                        />
                    )}

                    {/* Tabs */}
                    <div className="flex flex-wrap gap-1 border-b border-slate-200 dark:border-[#1F2937]">
                        {[
                            { id: 'ekskul', label: 'Nilai Ekstrakurikuler' },
                            { id: 'mapel', label: 'Predikat Minat Mapel' },
                        ].map((tab) => (
                            <button
                                key={tab.id}
                                type="button"
                                onClick={() => setActiveTab(tab.id)}
                                className={`relative px-3.5 py-2.5 text-xs font-semibold ${
                                    activeTab === tab.id
                                        ? 'text-emerald-700 after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:bg-emerald-600 dark:text-emerald-400'
                                        : 'text-slate-500 hover:text-slate-800 dark:text-gray-400'
                                }`}
                            >
                                {tab.label}
                            </button>
                        ))}
                    </div>

                    {activeTab === 'ekskul' ? (
                        ekskulOptions.length === 0 ? (
                            <div className="rounded-xl border border-slate-200 bg-white p-8 text-center text-xs text-slate-500 dark:border-[#1F2937] dark:bg-[#111827] dark:text-gray-400">
                                Anda belum ditetapkan sebagai pengampu/pembina ekstrakurikuler pada sistem. Nilai ekskul hanya dapat dilihat dan diisi oleh pengampu ekskul terkait, wali kelas rombel, atau admin.
                            </div>
                        ) : ekskulEntries.length === 0 ? (
                            <div className="rounded-xl border border-slate-200 bg-white p-8 text-center text-xs text-slate-500 dark:border-[#1F2937] dark:bg-[#111827] dark:text-gray-400">
                                Belum ada santri aktif atau ekstrakurikuler aktif pada rombel ini.
                            </div>
                        ) : (
                            <form onSubmit={handleSaveEkskul} className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                                {!canEditEkskul && (
                                    <div className="border-b border-amber-200 bg-amber-50 px-4 py-2 text-xs text-amber-800 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-300">
                                        Mode baca saja — {selectedSemester?.is_locked ? 'semester dikunci' : 'hanya pengampu ekskul ini, wali kelas rombel, atau Super Admin yang dapat menyimpan nilai ekskul'}.
                                    </div>
                                )}
                                <div className="overflow-x-auto">
                                    <table className="w-full border-collapse text-left text-xs">
                                        <thead className="bg-slate-50 dark:bg-[#0B0F17]">
                                            <tr className="border-b border-slate-200 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:border-gray-800 dark:text-gray-400">
                                                <th className="w-10 px-3.5 py-2.5 text-center">No</th>
                                                <th className="px-3.5 py-2.5">Santri</th>
                                                <th className="px-3 py-2.5 text-center">Minat</th>
                                                <th className="px-3 py-2.5 text-center">Kesungguhan</th>
                                                <th className="px-3 py-2.5 text-center">Kreativitas / Inovasi</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                            {ekskulEntries.map((row) => {
                                                const ro = !canEditEkskul || row.raport_status !== 'draft';
                                                return (
                                                    <tr key={row.raport_id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                                        <td className="px-3.5 py-2 text-center font-mono text-slate-400">{row.no}</td>
                                                        <td className="px-3.5 py-2">
                                                            <div className="font-semibold text-slate-900 dark:text-white">{row.nama_lengkap}</div>
                                                            <div className="font-mono text-[10px] text-slate-400">{row.nis}</div>
                                                        </td>
                                                        {['nilai_minat', 'nilai_kesungguhan', 'nilai_inovasi'].map((field) => (
                                                            <td key={field} className="px-3 py-2 text-center">
                                                                <select
                                                                    disabled={ro}
                                                                    value={row[field]}
                                                                    onChange={(e) =>
                                                                        setEkskulEntries((prev) =>
                                                                            prev.map((item) =>
                                                                                item.raport_id === row.raport_id
                                                                                    ? { ...item, [field]: e.target.value }
                                                                                    : item,
                                                                            ),
                                                                        )
                                                                    }
                                                                    className="h-8 w-20 rounded border border-slate-200 bg-white px-2 text-center text-xs disabled:bg-slate-100 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white dark:disabled:bg-gray-800"
                                                                >
                                                                    {PREDIKATS.map((p) => (
                                                                        <option key={p || 'none'} value={p}>
                                                                            {p || '-'}
                                                                        </option>
                                                                    ))}
                                                                </select>
                                                            </td>
                                                        ))}
                                                    </tr>
                                                );
                                            })}
                                        </tbody>
                                    </table>
                                </div>

                                {canEditEkskul && (
                                    <div className="flex flex-col gap-2 border-t border-slate-200 bg-slate-50/70 px-4 py-3 sm:flex-row sm:items-center sm:justify-between dark:border-[#1F2937] dark:bg-[#0B0F17]/60">
                                        <p className="text-[11px] text-slate-500 dark:text-gray-400">
                                            Kosongkan ketiga predikat (`-`) bagi santri yang tidak mengikuti ekstrakurikuler ini.
                                        </p>
                                        <button
                                            type="submit"
                                            disabled={saving}
                                            className="inline-flex h-10 items-center justify-center rounded-lg bg-[#0B1713] px-5 text-xs font-semibold text-white hover:bg-[#162C24] disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950"
                                        >
                                            {saving ? 'Menyimpan...' : 'Simpan Nilai Ekskul'}
                                        </button>
                                    </div>
                                )}
                            </form>
                        )
                    ) : mapelEntries.length === 0 ? (
                        <div className="rounded-xl border border-slate-200 bg-white p-8 text-center text-xs text-slate-500 dark:border-[#1F2937] dark:bg-[#111827] dark:text-gray-400">
                            Belum ada mata pelajaran terplot pada rombel ini.
                        </div>
                    ) : (
                        <form onSubmit={handleSaveMapelMinat} className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                            {!canEditMapelMinat && (
                                <div className="border-b border-amber-200 bg-amber-50 px-4 py-2 text-xs text-amber-800 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-300">
                                    Mode baca saja — {selectedSemester?.is_locked ? 'semester dikunci' : 'hanya pengampu mata pelajaran ini, wali kelas rombel, atau Super Admin yang dapat menyimpan predikat minat'}.
                                </div>
                            )}
                            <div className="overflow-x-auto">
                                <table className="w-full border-collapse text-left text-xs">
                                    <thead className="bg-slate-50 dark:bg-[#0B0F17]">
                                        <tr className="border-b border-slate-200 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:border-gray-800 dark:text-gray-400">
                                            <th className="w-10 px-3.5 py-2.5 text-center">No</th>
                                            <th className="px-3.5 py-2.5">Santri</th>
                                            <th className="px-3.5 py-2.5 text-center">Predikat Minat Mapel</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                        {mapelEntries.map((row) => {
                                            const ro = !canEditMapelMinat || row.raport_status !== 'draft';
                                            return (
                                                <tr key={row.raport_id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                                    <td className="px-3.5 py-2 text-center font-mono text-slate-400">{row.no}</td>
                                                    <td className="px-3.5 py-2">
                                                        <div className="font-semibold text-slate-900 dark:text-white">{row.nama_lengkap}</div>
                                                        <div className="font-mono text-[10px] text-slate-400">{row.nis}</div>
                                                    </td>
                                                    <td className="px-3.5 py-2 text-center">
                                                        <select
                                                            disabled={ro}
                                                            value={row.predikat_minat}
                                                            onChange={(e) =>
                                                                setMapelEntries((prev) =>
                                                                    prev.map((item) =>
                                                                        item.raport_id === row.raport_id
                                                                            ? { ...item, predikat_minat: e.target.value }
                                                                            : item,
                                                                    ),
                                                                )
                                                            }
                                                            className="h-8 w-24 rounded border border-slate-200 bg-white px-2 text-center text-xs disabled:bg-slate-100 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white dark:disabled:bg-gray-800"
                                                        >
                                                            {PREDIKATS.map((p) => (
                                                                <option key={p || 'none'} value={p}>
                                                                    {p || '-'}
                                                                </option>
                                                            ))}
                                                        </select>
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            </div>
                            {canEditMapelMinat && (
                                <div className="flex justify-end border-t border-slate-200 bg-slate-50/70 px-4 py-3 dark:border-[#1F2937] dark:bg-[#0B0F17]/60">
                                    <button
                                        type="submit"
                                        disabled={saving}
                                        className="inline-flex h-10 items-center justify-center rounded-lg bg-[#0B1713] px-5 text-xs font-semibold text-white hover:bg-[#162C24] disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950"
                                    >
                                        {saving ? 'Menyimpan...' : 'Simpan Predikat Minat'}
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
