// resources/js/Pages/Rapor/Absensi/Index.jsx
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import ModalDialog from '../../../Components/ModalDialog';
import RaporExcelToolbar from '../../../Components/RaporExcelToolbar';
import RaporPeriodKelasBar from '../../../Components/RaporPeriodKelasBar';
import ZenithShell from '../../../Components/ZenithShell';
import { appUrl } from '../../../lib/url';

export default function AbsensiPrestasiIndex({
    semesters = [],
    selectedSemester = null,
    periodeAktif = null,
    kelasOptions = [],
    activeKelasId = null,
    rows = [],
    canEdit = false,
    kbmStats = null,
}) {
    const { auth } = usePage().props;
    const user = auth?.user;

    const [entries, setEntries] = useState(rows);
    const [saving, setSaving] = useState(false);
    const [prestasiRaport, setPrestasiRaport] = useState(null);
    const prestasiForm = useForm({
        jenis_kegiatan: '',
        keterangan_nilai: '',
    });

    useEffect(() => {
        setEntries(rows);
    }, [rows, activeKelasId, selectedSemester?.id]);

    const updateAbsensi = (raportId, field, value) => {
        setEntries((prev) =>
            prev.map((r) => (r.raport_id === raportId ? { ...r, [field]: value } : r)),
        );
    };

    const handleSaveAbsensi = (e) => {
        e.preventDefault();
        if (!activeKelasId || !selectedSemester?.id) {
            return;
        }
        setSaving(true);
        router.put(
            appUrl(`/rapor/absensi/${activeKelasId}`),
            {
                semester_id: selectedSemester.id,
                entries: entries.map((r) => ({
                    raport_id: r.raport_id,
                    sakit: Number(r.sakit || 0),
                    izin: Number(r.izin || 0),
                    tanpa_keterangan: Number(r.tanpa_keterangan || 0),
                })),
            },
            { preserveScroll: true, onFinish: () => setSaving(false) },
        );
    };

    const openPrestasiModal = (row) => {
        setPrestasiRaport(row);
        prestasiForm.reset();
        prestasiForm.clearErrors();
    };

    const handleAddPrestasi = (e) => {
        e.preventDefault();
        if (!prestasiRaport) {
            return;
        }
        prestasiForm.post(appUrl(`/rapor/absensi/${prestasiRaport.raport_id}/prestasi`), {
            preserveScroll: true,
            onSuccess: () => {
                prestasiForm.reset();
                setPrestasiRaport(null);
            },
        });
    };

    const handleDeletePrestasi = (raportId, prestasiId) => {
        router.delete(appUrl(`/rapor/absensi/${raportId}/prestasi/${prestasiId}`), {
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title="Absensi & Prestasi" />

            <ZenithShell
                activeNav="absensi-prestasi"
                user={user}
                periodeLabel={
                    periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum Ada Periode'
                }
            >
                <div className="mx-auto max-w-7xl space-y-4">
                    <div>
                        <h1 className="text-lg font-bold tracking-tight text-slate-900 sm:text-xl dark:text-white">
                            Absensi &amp; Prestasi Santri
                        </h1>
                        <p className="mt-0.5 text-xs text-slate-500 dark:text-gray-400">
                            Rekap ketidakhadiran (Sakit, Izin, Tanpa Keterangan) serta pencatatan prestasi untuk lembar raport.
                        </p>
                    </div>

                    <RaporPeriodKelasBar
                        basePath="/rapor/absensi"
                        semesters={semesters}
                        selectedSemester={selectedSemester}
                        kelasOptions={kelasOptions}
                        activeKelasId={activeKelasId}
                    />

                    {activeKelasId && (
                        <RaporExcelToolbar
                            title="Excel Non-Akademik (Absensi, Prestasi, Sikap, Ekskul, Catatan)"
                            templateUrl={`/rapor/kelas/${activeKelasId}/non-akademik/template?semester_id=${selectedSemester?.id ?? ''}`}
                            importUrl={`/rapor/kelas/${activeKelasId}/non-akademik/import`}
                            semesterId={selectedSemester?.id}
                            canEdit={canEdit}
                        />
                    )}

                    {activeKelasId && canEdit && kbmStats && (
                        <div className="flex flex-col gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/60 px-4 py-3 sm:flex-row sm:items-center sm:justify-between dark:border-emerald-900/50 dark:bg-emerald-950/20">
                            <div className="text-xs text-emerald-900 dark:text-emerald-200">
                                <span className="font-semibold">Sinkronisasi Jurnal &amp; Absensi KBM:</span>{' '}
                                {kbmStats.jurnal_count > 0
                                    ? `Tercatat ${kbmStats.jurnal_count} pertemuan pada kelas ini (aturan ${kbmStats.jp_per_hari} JP/hari, absen >= ${kbmStats.ambang_jp_tidak_masuk} JP = 1 hari tidak masuk).`
                                    : 'Belum ada jurnal pembelajaran KBM yang dicatat untuk kelas pada semester ini.'}
                            </div>
                            {kbmStats.jurnal_count > 0 && (
                                <button
                                    type="button"
                                    disabled={saving}
                                    onClick={() => {
                                        setSaving(true);
                                        router.post(
                                            appUrl(`/rapor/absensi/${activeKelasId}/sync-kbm`),
                                            { semester_id: selectedSemester?.id },
                                            { preserveScroll: true, onFinish: () => setSaving(false) },
                                        );
                                    }}
                                    className="inline-flex h-8 shrink-0 items-center rounded-lg bg-emerald-700 px-3 text-xs font-semibold text-white hover:bg-emerald-800 disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950"
                                >
                                    Tarik Rekap KBM ke Raport
                                </button>
                            )}
                        </div>
                    )}

                    {entries.length === 0 ? (
                        <div className="rounded-xl border border-slate-200 bg-white p-8 text-center text-xs text-slate-500 dark:border-[#1F2937] dark:bg-[#111827] dark:text-gray-400">
                            Belum ada santri aktif pada rombel ini.
                        </div>
                    ) : (
                        <form onSubmit={handleSaveAbsensi} className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="overflow-x-auto">
                                <table className="w-full border-collapse text-left text-xs">
                                    <thead className="bg-slate-50 dark:bg-[#0B0F17]">
                                        <tr className="border-b border-slate-200 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:border-gray-800 dark:text-gray-400">
                                            <th className="w-10 px-3.5 py-2.5 text-center">No</th>
                                            <th className="px-3.5 py-2.5">Santri</th>
                                            <th className="w-24 px-2 py-2.5 text-center">Sakit</th>
                                            <th className="w-24 px-2 py-2.5 text-center">Izin</th>
                                            <th className="w-24 px-2 py-2.5 text-center">Alpha</th>
                                            <th className="px-3.5 py-2.5">Daftar Prestasi</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                        {entries.map((row) => {
                                            const ro = !canEdit || row.raport_status !== 'draft';
                                            return (
                                                <tr key={row.raport_id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                                    <td className="px-3.5 py-2 text-center font-mono text-slate-400">{row.no}</td>
                                                    <td className="px-3.5 py-2">
                                                        <div className="font-semibold text-slate-900 dark:text-white">{row.nama_lengkap}</div>
                                                        <div className="font-mono text-[10px] text-slate-400">{row.nis}</div>
                                                    </td>
                                                    {['sakit', 'izin', 'tanpa_keterangan'].map((field) => (
                                                        <td key={field} className="px-2 py-2 text-center">
                                                            <input
                                                                type="number"
                                                                min={0}
                                                                max={200}
                                                                disabled={ro}
                                                                value={row[field]}
                                                                onChange={(e) => updateAbsensi(row.raport_id, field, e.target.value)}
                                                                className="h-8 w-16 rounded border border-slate-200 bg-white px-2 text-center font-mono text-xs disabled:bg-slate-100 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white dark:disabled:bg-gray-800"
                                                            />
                                                        </td>
                                                    ))}
                                                    <td className="px-3.5 py-2">
                                                        <div className="flex flex-wrap items-center gap-1.5">
                                                            {row.prestasis.map((p) => (
                                                                <span
                                                                    key={p.id}
                                                                    className="inline-flex items-center gap-1 rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[11px] text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-300"
                                                                >
                                                                    <span>
                                                                        {p.jenis_kegiatan} ({p.keterangan_nilai})
                                                                    </span>
                                                                    {!ro && (
                                                                        <button
                                                                            type="button"
                                                                            onClick={() => handleDeletePrestasi(row.raport_id, p.id)}
                                                                            aria-label={`Hapus prestasi ${p.jenis_kegiatan}`}
                                                                            className="ml-0.5 text-rose-600 hover:text-rose-800"
                                                                        >
                                                                            &times;
                                                                        </button>
                                                                    )}
                                                                </span>
                                                            ))}
                                                            {!ro && (
                                                                <button
                                                                    type="button"
                                                                    onClick={() => openPrestasiModal(row)}
                                                                    className="rounded border border-slate-300 px-2 py-0.5 text-[11px] font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-300"
                                                                >
                                                                    + Prestasi
                                                                </button>
                                                            )}
                                                        </div>
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            </div>

                            {canEdit && (
                                <div className="flex justify-end border-t border-slate-200 bg-slate-50/70 px-4 py-3 dark:border-[#1F2937] dark:bg-[#0B0F17]/60">
                                    <button
                                        type="submit"
                                        disabled={saving}
                                        className="inline-flex h-10 items-center justify-center rounded-lg bg-[#0B1713] px-5 text-xs font-semibold text-white hover:bg-[#162C24] disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950"
                                    >
                                        {saving ? 'Menyimpan...' : 'Simpan Absensi'}
                                    </button>
                                </div>
                            )}
                        </form>
                    )}
                </div>
            </ZenithShell>

            <ModalDialog
                open={Boolean(prestasiRaport)}
                onClose={() => setPrestasiRaport(null)}
                titleId="prestasi-modal-title"
                title={`Tambah Prestasi — ${prestasiRaport?.nama_lengkap ?? ''}`}
                maxWidthClass="max-w-md"
            >
                <form onSubmit={handleAddPrestasi} className="space-y-4">
                    <div>
                        <label htmlFor="pr-jenis" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Jenis Kegiatan / Lomba
                        </label>
                        <input
                            id="pr-jenis"
                            type="text"
                            required
                            placeholder="Contoh: Musabaqah Hifzhil Qur'an 5 Juz"
                            value={prestasiForm.data.jenis_kegiatan}
                            onChange={(e) => prestasiForm.setData('jenis_kegiatan', e.target.value)}
                            className="mt-1 h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        />
                    </div>
                    <div>
                        <label htmlFor="pr-ket" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Keterangan / Peringkat / Nilai
                        </label>
                        <input
                            id="pr-ket"
                            type="text"
                            required
                            placeholder="Contoh: Juara 1 Tingkat Kabupaten"
                            value={prestasiForm.data.keterangan_nilai}
                            onChange={(e) => prestasiForm.setData('keterangan_nilai', e.target.value)}
                            className="mt-1 h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        />
                    </div>
                    <div className="flex justify-end gap-2 border-t border-slate-200 pt-3 dark:border-[#1F2937]">
                        <button
                            type="button"
                            onClick={() => setPrestasiRaport(null)}
                            className="min-h-10 rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={prestasiForm.processing}
                            className="min-h-10 rounded-lg bg-[#0B1713] px-5 text-xs font-semibold text-white hover:bg-[#162C24] disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950"
                        >
                            {prestasiForm.processing ? 'Menyimpan...' : 'Simpan Prestasi'}
                        </button>
                    </div>
                </form>
            </ModalDialog>
        </>
    );
}
