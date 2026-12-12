// resources/js/Pages/Rapor/Sikap/Index.jsx
import { Head, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import RaporExcelToolbar from '../../../Components/RaporExcelToolbar';
import RaporPeriodKelasBar from '../../../Components/RaporPeriodKelasBar';
import ZenithShell from '../../../Components/ZenithShell';
import { appUrl } from '../../../lib/url';

const PREDIKATS = ['', 'A', 'B', 'C', 'D'];

export default function SikapPerilakuIndex({
    semesters = [],
    selectedSemester = null,
    periodeAktif = null,
    kelasOptions = [],
    activeKelasId = null,
    santriList = [],
    activeSantri = null,
    aspekSikaps = [],
    aspekPerilakus = [],
    totalAspek = 22,
    scores = {},
    canEdit = false,
}) {
    const { auth } = usePage().props;
    const user = auth?.user;

    const [formScores, setFormScores] = useState(scores);
    const [saving, setSaving] = useState(false);

    useEffect(() => {
        setFormScores(scores);
    }, [scores, activeSantri?.id, activeKelasId, selectedSemester?.id]);

    const selectSantri = (santriId) => {
        router.get(
            appUrl('/rapor/sikap'),
            {
                semester_id: selectedSemester?.id,
                kelas_id: activeKelasId,
                santri_id: santriId,
            },
            { preserveState: false, replace: true },
        );
    };

    const handleSaveSantri = (e) => {
        e.preventDefault();
        if (!activeKelasId || !activeSantri || !selectedSemester?.id) {
            return;
        }
        setSaving(true);
        router.put(
            appUrl(`/rapor/sikap/${activeKelasId}/${activeSantri.id}`),
            {
                semester_id: selectedSemester.id,
                scores: formScores,
            },
            { preserveScroll: true, onFinish: () => setSaving(false) },
        );
    };

    const handleFillClassDefault = (predikat) => {
        if (!activeKelasId || !selectedSemester?.id) {
            return;
        }
        setSaving(true);
        router.post(
            appUrl(`/rapor/sikap/${activeKelasId}/batch-default`),
            {
                semester_id: selectedSemester.id,
                predikat,
            },
            { preserveScroll: true, onFinish: () => setSaving(false) },
        );
    };

    return (
        <>
            <Head title="Sikap & Perilaku" />

            <ZenithShell
                activeNav="leger-sp"
                user={user}
                periodeLabel={
                    periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum Ada Periode'
                }
            >
                <div className="mx-auto max-w-7xl space-y-4">
                    <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h1 className="text-lg font-bold tracking-tight text-slate-900 sm:text-xl dark:text-white">
                                Penilaian Sikap &amp; Perilaku
                            </h1>
                            <p className="mt-0.5 text-xs text-slate-500 dark:text-gray-400">
                                Evaluasi 11 indikator Sikap dan 11 indikator Perilaku santri oleh Wali Kelas (skala A/B/C/D atau -).
                            </p>
                        </div>

                        {canEdit && santriList.length > 0 && (
                            <div className="flex flex-wrap items-center gap-2">
                                <button
                                    type="button"
                                    disabled={saving}
                                    onClick={() => handleFillClassDefault('B')}
                                    className="h-9 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200"
                                >
                                    Isi Kosong Kelas = B
                                </button>
                                <button
                                    type="button"
                                    disabled={saving}
                                    onClick={() => handleFillClassDefault('A')}
                                    className="h-9 rounded-lg border border-emerald-300 bg-emerald-50 px-3 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 disabled:opacity-60 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300"
                                >
                                    Isi Kosong Kelas = A
                                </button>
                            </div>
                        )}
                    </div>

                    <RaporPeriodKelasBar
                        basePath="/rapor/sikap"
                        semesters={semesters}
                        selectedSemester={selectedSemester}
                        kelasOptions={kelasOptions}
                        activeKelasId={activeKelasId}
                        extraContent={
                            <div>
                                <label htmlFor="sp-santri" className="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                    Pilih Santri
                                </label>
                                <select
                                    id="sp-santri"
                                    value={activeSantri?.id ? String(activeSantri.id) : ''}
                                    onChange={(e) => selectSantri(e.target.value)}
                                    className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    {santriList.map((s) => (
                                        <option key={s.santri_id} value={String(s.santri_id)}>
                                            {s.no}. {s.nama_lengkap} ({s.filled_count}/{totalAspek})
                                        </option>
                                    ))}
                                </select>
                            </div>
                        }
                    />

                    {activeKelasId && (
                        <RaporExcelToolbar
                            title="Excel Sikap, Ekskul, Absensi & Catatan"
                            templateUrl={`/rapor/kelas/${activeKelasId}/non-akademik/template?semester_id=${selectedSemester?.id ?? ''}`}
                            importUrl={`/rapor/kelas/${activeKelasId}/non-akademik/import`}
                            semesterId={selectedSemester?.id}
                            canEdit={canEdit}
                        />
                    )}

                    {!activeSantri ? (
                        <div className="rounded-xl border border-slate-200 bg-white p-8 text-center text-xs text-slate-500 dark:border-[#1F2937] dark:bg-[#111827] dark:text-gray-400">
                            Belum ada santri atau akses wali kelas pada rombel ini.
                        </div>
                    ) : (
                        <form onSubmit={handleSaveSantri} className="space-y-4">
                            <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                                {[
                                    { title: 'Bagian A — 11 Aspek Sikap', items: aspekSikaps },
                                    { title: 'Bagian B — 11 Aspek Perilaku', items: aspekPerilakus },
                                ].map((group) => (
                                    <section
                                        key={group.title}
                                        className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]"
                                    >
                                        <div className="border-b border-slate-200 bg-slate-50 px-4 py-2.5 dark:border-gray-800 dark:bg-[#0B0F17]">
                                            <h2 className="text-xs font-bold text-slate-800 dark:text-white">{group.title}</h2>
                                        </div>
                                        <div className="divide-y divide-slate-100 dark:divide-gray-800">
                                            {group.items.map((aspek, idx) => (
                                                <div key={aspek.id} className="flex items-center justify-between gap-3 px-4 py-2">
                                                    <span className="text-xs text-slate-700 dark:text-gray-300">
                                                        <span className="mr-1.5 font-mono text-[11px] text-slate-400">{idx + 1}.</span>
                                                        {aspek.nama}
                                                    </span>
                                                    <select
                                                        disabled={!canEdit}
                                                        aria-label={aspek.nama}
                                                        value={formScores[aspek.id] ?? ''}
                                                        onChange={(e) =>
                                                            setFormScores((prev) => ({
                                                                ...prev,
                                                                [aspek.id]: e.target.value,
                                                            }))
                                                        }
                                                        className="h-8 w-20 shrink-0 rounded border border-slate-200 bg-white px-2 text-center text-xs font-semibold disabled:bg-slate-100 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white dark:disabled:bg-gray-800"
                                                    >
                                                        {PREDIKATS.map((p) => (
                                                            <option key={p || 'none'} value={p}>
                                                                {p || '-'}
                                                            </option>
                                                        ))}
                                                    </select>
                                                </div>
                                            ))}
                                        </div>
                                    </section>
                                ))}
                            </div>

                            {canEdit && (
                                <div className="flex items-center justify-between rounded-xl border border-slate-200 bg-white px-4 py-3 dark:border-[#1F2937] dark:bg-[#111827]">
                                    <p className="text-xs text-slate-600 dark:text-gray-300">
                                        Santri aktif: <strong className="text-slate-900 dark:text-white">{activeSantri.nama_lengkap}</strong> ({activeSantri.nis})
                                    </p>
                                    <button
                                        type="submit"
                                        disabled={saving}
                                        className="inline-flex h-10 items-center justify-center rounded-lg bg-[#0B1713] px-5 text-xs font-semibold text-white hover:bg-[#162C24] disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950"
                                    >
                                        {saving ? 'Menyimpan...' : 'Simpan Sikap & Perilaku'}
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
