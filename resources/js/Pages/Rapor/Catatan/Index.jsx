// resources/js/Pages/Rapor/Catatan/Index.jsx
import { Head, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import RaporExcelToolbar from '../../../Components/RaporExcelToolbar';
import RaporPeriodKelasBar from '../../../Components/RaporPeriodKelasBar';
import ZenithShell from '../../../Components/ZenithShell';
import { appUrl } from '../../../lib/url';

export default function CatatanAsatidzIndex({
    semesters = [],
    selectedSemester = null,
    periodeAktif = null,
    kelasOptions = [],
    activeKelasId = null,
    rows = [],
    canEdit = false,
}) {
    const { auth } = usePage().props;
    const user = auth?.user;

    const [entries, setEntries] = useState(rows);
    const [saving, setSaving] = useState(false);

    useEffect(() => {
        setEntries(rows);
    }, [rows, activeKelasId, selectedSemester?.id]);

    const updateField = (raportId, field, value) => {
        setEntries((prev) =>
            prev.map((r) => (r.raport_id === raportId ? { ...r, [field]: value } : r)),
        );
    };

    const handleSave = (e) => {
        e.preventDefault();
        if (!activeKelasId || !selectedSemester?.id) {
            return;
        }
        setSaving(true);
        router.put(
            appUrl(`/rapor/catatan/${activeKelasId}`),
            {
                semester_id: selectedSemester.id,
                entries: entries.map((r) => ({
                    raport_id: r.raport_id,
                    catatan_asatidz: r.catatan_asatidz,
                    tanggapan_orang_tua: r.tanggapan_orang_tua,
                })),
            },
            { preserveScroll: true, onFinish: () => setSaving(false) },
        );
    };

    return (
        <>
            <Head title="Catatan Asatidz" />

            <ZenithShell
                activeNav="catatan"
                user={user}
                periodeLabel={
                    periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum Ada Periode'
                }
            >
                <div className="mx-auto max-w-7xl space-y-4">
                    <div>
                        <h1 className="text-lg font-bold tracking-tight text-slate-900 sm:text-xl dark:text-white">
                            Catatan Asatidz &amp; Wali Kelas
                        </h1>
                        <p className="mt-0.5 text-xs text-slate-500 dark:text-gray-400">
                            Narasi pembinaan akademik, ibadah, dan akhlak untuk dicetak di lembar akhir e-rapor.
                        </p>
                    </div>

                    <RaporPeriodKelasBar
                        basePath="/rapor/catatan"
                        semesters={semesters}
                        selectedSemester={selectedSemester}
                        kelasOptions={kelasOptions}
                        activeKelasId={activeKelasId}
                    />

                    {activeKelasId && (
                        <RaporExcelToolbar
                            title="Excel Non-Akademik (Catatan, Absensi, Sikap, Ekskul)"
                            templateUrl={`/rapor/kelas/${activeKelasId}/non-akademik/template?semester_id=${selectedSemester?.id ?? ''}`}
                            importUrl={`/rapor/kelas/${activeKelasId}/non-akademik/import`}
                            semesterId={selectedSemester?.id}
                            canEdit={canEdit}
                        />
                    )}

                    {entries.length === 0 ? (
                        <div className="rounded-xl border border-slate-200 bg-white p-8 text-center text-xs text-slate-500 dark:border-[#1F2937] dark:bg-[#111827] dark:text-gray-400">
                            Belum ada santri aktif pada rombel ini.
                        </div>
                    ) : (
                        <form onSubmit={handleSave} className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="divide-y divide-slate-100 dark:divide-gray-800">
                                {entries.map((row) => {
                                    const ro = !canEdit || row.raport_status !== 'draft';
                                    return (
                                        <div key={row.raport_id} className="grid grid-cols-1 gap-3 p-4 md:grid-cols-12">
                                            <div className="md:col-span-3">
                                                <p className="text-xs font-bold text-slate-900 dark:text-white">
                                                    {row.no}. {row.nama_lengkap}
                                                </p>
                                                <p className="font-mono text-[11px] text-slate-400">{row.nis}</p>
                                            </div>
                                            <div className="md:col-span-6">
                                                <label className="block text-[11px] font-medium text-slate-600 dark:text-gray-300">
                                                    Catatan Asatidz / Wali Kelas
                                                </label>
                                                <textarea
                                                    rows={2}
                                                    disabled={ro}
                                                    value={row.catatan_asatidz}
                                                    onChange={(e) => updateField(row.raport_id, 'catatan_asatidz', e.target.value)}
                                                    placeholder="Tuliskan motivasi, catatan perkembangan ibadah, atau arahan belajar..."
                                                    className="mt-1 w-full rounded-lg border border-slate-200 bg-white p-2 text-xs disabled:bg-slate-100 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white dark:disabled:bg-gray-800"
                                                />
                                            </div>
                                            <div className="md:col-span-3">
                                                <label className="block text-[11px] font-medium text-slate-600 dark:text-gray-300">
                                                    Tanggapan Orang Tua (Opsional)
                                                </label>
                                                <textarea
                                                    rows={2}
                                                    disabled={ro}
                                                    value={row.tanggapan_orang_tua}
                                                    onChange={(e) => updateField(row.raport_id, 'tanggapan_orang_tua', e.target.value)}
                                                    className="mt-1 w-full rounded-lg border border-slate-200 bg-white p-2 text-xs disabled:bg-slate-100 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white dark:disabled:bg-gray-800"
                                                />
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>

                            {canEdit && (
                                <div className="flex justify-end border-t border-slate-200 bg-slate-50/70 px-4 py-3 dark:border-[#1F2937] dark:bg-[#0B0F17]/60">
                                    <button
                                        type="submit"
                                        disabled={saving}
                                        className="inline-flex h-10 items-center justify-center rounded-lg bg-[#0B1713] px-5 text-xs font-semibold text-white hover:bg-[#162C24] disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950"
                                    >
                                        {saving ? 'Menyimpan...' : 'Simpan Catatan Asatidz'}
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
