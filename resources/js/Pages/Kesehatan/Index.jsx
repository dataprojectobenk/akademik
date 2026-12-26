// resources/js/Pages/Kesehatan/Index.jsx
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import ModalDialog from '../../Components/ModalDialog';
import SantriSearchSelect from '../../Components/SantriSearchSelect';
import ZenithShell from '../../Components/ZenithShell';
import { appUrl } from '../../lib/url';

const STATUS_VERIF_BADGE = {
    pending: 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
    approved: 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300',
    rejected: 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300',
};

export default function KesehatanIndex({
    semesters = [],
    selectedSemester = null,
    periodeAktif = null,
    pendingReports = [],
    activeCases = [],
    historyCases = [],
    santriOptions = [],
    canManage = false,
    searchQuery = '',
    today = '',
    summary = { pending_count: 0, active_count: 0, history_count: 0 },
}) {
    const { auth } = usePage().props;
    const user = auth?.user;

    const [activeTab, setActiveTab] = useState(summary.pending_count > 0 ? 'pending' : 'active');
    const [searchText, setSearchText] = useState(searchQuery);
    const [createModalOpen, setCreateModalOpen] = useState(false);
    const [verifyTarget, setVerifyTarget] = useState(null);
    const [verifyDecision, setVerifyDecision] = useState('approved');
    const [recoverTarget, setRecoverTarget] = useState(null);

    const createForm = useForm({
        semester_id: selectedSemester?.id ? String(selectedSemester.id) : '',
        santri_id: santriOptions[0]?.id ? String(santriOptions[0].id) : '',
        tanggal_mulai: today,
        tanggal_selesai: '',
        status_perawatan: 'dirawat_uks',
        keluhan_awal: '',
        tindakan_medis: '',
        catatan_verifikasi: '',
    });

    const verifyForm = useForm({
        decision: 'approved',
        status_perawatan: 'dirawat_uks',
        tanggal_selesai: '',
        tindakan_medis: '',
        tindak_lanjut_ditolak: 'hadir',
        catatan_verifikasi: '',
    });

    const recoverForm = useForm({
        tanggal_selesai: today,
        tindakan_medis: '',
    });

    const applyFilter = (overrides = {}) => {
        router.get(
            appUrl('/kesehatan'),
            {
                semester_id: overrides.semester_id ?? selectedSemester?.id ?? '',
                q: overrides.q !== undefined ? overrides.q : searchText,
            },
            { preserveState: false, replace: true },
        );
    };

    const openVerifyModal = (record, decision) => {
        setVerifyTarget(record);
        setVerifyDecision(decision);
        verifyForm.clearErrors();
        verifyForm.setData({
            decision,
            status_perawatan: 'dirawat_uks',
            tanggal_selesai: '',
            tindakan_medis: '',
            tindak_lanjut_ditolak: 'hadir',
            catatan_verifikasi: '',
        });
    };

    const submitVerify = (e) => {
        e.preventDefault();
        if (!verifyTarget) return;
        verifyForm.patch(appUrl(`/kesehatan/${verifyTarget.id}/verify`), {
            preserveScroll: true,
            onSuccess: () => setVerifyTarget(null),
        });
    };

    const openRecoverModal = (record) => {
        setRecoverTarget(record);
        recoverForm.clearErrors();
        recoverForm.setData({
            tanggal_selesai: today,
            tindakan_medis: record.tindakan_medis ?? '',
        });
    };

    const submitRecover = (e) => {
        e.preventDefault();
        if (!recoverTarget) return;
        recoverForm.patch(appUrl(`/kesehatan/${recoverTarget.id}/sembuh`), {
            preserveScroll: true,
            onSuccess: () => setRecoverTarget(null),
        });
    };

    const currentList = activeTab === 'pending' ? pendingReports : activeTab === 'active' ? activeCases : historyCases;

    return (
        <>
            <Head title="Unit Kesehatan Santri (UKS)" />

            <ZenithShell
                activeNav="kesehatan-uks"
                user={user}
                periodeLabel={
                    periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum Ada Periode'
                }
            >
                <div className="mx-auto max-w-7xl space-y-2.5 sm:space-y-4">
                    <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div className="min-w-0">
                            <h1 className="text-base font-bold tracking-tight text-slate-900 sm:text-xl dark:text-white">
                                Unit Kesehatan Santri (UKS)
                            </h1>
                            <p className="mt-0.5 hidden text-xs text-slate-500 sm:block dark:text-gray-400">
                                Pencatatan santri sakit/dirawat yang otomatis memberi tahu asatidz di kelas serta verifikasi laporan sakit mendadak dari KBM.
                            </p>
                        </div>

                        {canManage && (
                            <button
                                type="button"
                                onClick={() => {
                                    createForm.clearErrors();
                                    createForm.setData({
                                        semester_id: selectedSemester?.id ? String(selectedSemester.id) : '',
                                        santri_id: santriOptions[0]?.id ? String(santriOptions[0].id) : '',
                                        tanggal_mulai: today,
                                        tanggal_selesai: '',
                                        status_perawatan: 'dirawat_uks',
                                        keluhan_awal: '',
                                        tindakan_medis: '',
                                        catatan_verifikasi: '',
                                    });
                                    setCreateModalOpen(true);
                                }}
                                className="inline-flex h-8 w-fit items-center rounded-lg bg-[#0B1713] px-3 text-[11px] font-semibold text-white hover:bg-[#162C24] sm:h-9 sm:px-3.5 sm:text-xs dark:bg-emerald-500 dark:text-slate-950"
                            >
                                + Catat Santri Sakit / Dirawat
                            </button>
                        )}
                    </div>

                    {/* KPI Compact Strip */}
                    <section className="grid grid-cols-3 gap-1.5 sm:gap-3">
                        <button
                            type="button"
                            onClick={() => setActiveTab('pending')}
                            className="rounded-xl border border-amber-200 bg-amber-50/50 p-2 text-left transition-colors hover:bg-amber-50 sm:p-4 dark:border-amber-900/50 dark:bg-amber-950/20"
                        >
                            <p className="text-[10px] font-semibold uppercase tracking-wider text-amber-800 sm:text-[11px] dark:text-amber-300">
                                <span className="sm:hidden">Antrean UKS</span>
                                <span className="hidden sm:inline">Menunggu Pemeriksaan UKS</span>
                            </p>
                            <p className="mt-0.5 font-mono text-lg font-bold text-amber-900 sm:mt-1 sm:text-2xl dark:text-amber-200">
                                {summary.pending_count}
                            </p>
                            <p className="hidden text-[11px] text-amber-700 sm:block dark:text-amber-400">
                                Laporan sakit mendadak dari kelas
                            </p>
                        </button>
                        <button
                            type="button"
                            onClick={() => setActiveTab('active')}
                            className="rounded-xl border border-emerald-200 bg-emerald-50/50 p-2 text-left transition-colors hover:bg-emerald-50 sm:p-4 dark:border-emerald-900/50 dark:bg-emerald-950/20"
                        >
                            <p className="text-[10px] font-semibold uppercase tracking-wider text-emerald-800 sm:text-[11px] dark:text-emerald-300">
                                <span className="sm:hidden">Dirawat</span>
                                <span className="hidden sm:inline">Sedang Sakit / Dirawat Aktif</span>
                            </p>
                            <p className="mt-0.5 font-mono text-lg font-bold text-emerald-900 sm:mt-1 sm:text-2xl dark:text-emerald-200">
                                {summary.active_count}
                            </p>
                            <p className="hidden text-[11px] text-emerald-700 sm:block dark:text-emerald-400">
                                Otomatis tampil di jurnal kelas asatidz
                            </p>
                        </button>
                        <button
                            type="button"
                            onClick={() => setActiveTab('history')}
                            className="rounded-xl border border-slate-200 bg-white p-2 text-left transition-colors hover:bg-slate-50 sm:p-4 dark:border-[#1F2937] dark:bg-[#111827]"
                        >
                            <p className="text-[10px] font-semibold uppercase tracking-wider text-slate-500 sm:text-[11px] dark:text-gray-400">
                                <span className="sm:hidden">Riwayat</span>
                                <span className="hidden sm:inline">Riwayat Sembuh / Ditolak</span>
                            </p>
                            <p className="mt-0.5 font-mono text-lg font-bold text-slate-900 sm:mt-1 sm:text-2xl dark:text-white">
                                {summary.history_count}
                            </p>
                            <p className="hidden text-[11px] text-slate-500 sm:block dark:text-gray-400">
                                Tercatat pada semester terpilih
                            </p>
                        </button>
                    </section>

                    {/* Filter */}
                    <section className="rounded-xl border border-slate-200 bg-white p-2.5 sm:p-3 dark:border-[#1F2937] dark:bg-[#111827]">
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                applyFilter({ q: searchText });
                            }}
                            className="flex flex-1 items-center gap-1.5 sm:gap-2"
                        >
                            <input
                                type="search"
                                placeholder="Cari nama atau NIS santri..."
                                value={searchText}
                                onChange={(e) => setSearchText(e.target.value)}
                                className="h-8 flex-1 rounded-lg border border-slate-300 bg-slate-50 px-2.5 text-xs sm:h-9 sm:px-3 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                            <button
                                type="submit"
                                className="h-8 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 sm:h-9 sm:px-3 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200"
                            >
                                Cari
                            </button>
                        </form>
                    </section>

                    {/* Tabs */}
                    <div className="flex flex-nowrap gap-1 overflow-x-auto border-b border-slate-200 dark:border-[#1F2937]">
                        {[
                            { id: 'pending', label: `Antrean (${summary.pending_count})`, fullLabel: `Antrean Laporan Kelas (${summary.pending_count})` },
                            { id: 'active', label: `Dirawat (${summary.active_count})`, fullLabel: `Sedang Sakit / Dirawat (${summary.active_count})` },
                            { id: 'history', label: `Riwayat (${summary.history_count})`, fullLabel: `Riwayat (${summary.history_count})` },
                        ].map((tab) => (
                            <button
                                key={tab.id}
                                type="button"
                                onClick={() => setActiveTab(tab.id)}
                                className={`relative shrink-0 whitespace-nowrap px-3 py-2 text-[11px] font-semibold sm:px-3.5 sm:py-2.5 sm:text-xs ${
                                    activeTab === tab.id
                                        ? 'text-emerald-700 after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:bg-emerald-600 dark:text-emerald-400'
                                        : 'text-slate-500 hover:text-slate-800 dark:text-gray-400'
                                }`}
                            >
                                <span className="sm:hidden">{tab.label}</span>
                                <span className="hidden sm:inline">{tab.fullLabel}</span>
                            </button>
                        ))}
                    </div>

                    {/* List */}
                    <section className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                        {currentList.length === 0 ? (
                            <div className="p-8 text-center text-xs text-slate-500 dark:text-gray-400">
                                Tidak ada data kesehatan pada kategori ini.
                            </div>
                        ) : (
                            <div className="divide-y divide-slate-100 dark:divide-gray-800">
                                {currentList.map((rec) => (
                                    <div key={rec.id} className="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                                        <div className="space-y-1 text-xs">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="font-bold text-slate-900 dark:text-white">{rec.nama_lengkap}</span>
                                                <span className="font-mono text-[11px] text-slate-400">{rec.nis}</span>
                                                <span className="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-700 dark:bg-gray-800 dark:text-gray-300">
                                                    {rec.kelas_nama}
                                                </span>
                                                <span className={`rounded-full border px-2 py-0.5 text-[10px] font-semibold ${STATUS_VERIF_BADGE[rec.status_verifikasi] ?? ''}`}>
                                                    {rec.status_verifikasi_label}
                                                </span>
                                            </div>
                                            <p className="text-[11px] text-slate-600 dark:text-gray-300">
                                                Mulai: <strong>{rec.tanggal_mulai}</strong>
                                                {rec.tanggal_selesai ? ` s.d. ${rec.tanggal_selesai}` : ' (masih berlangsung)'}
                                                {' · '}Status: <strong>{rec.status_perawatan_label}</strong>
                                                {rec.jurnal_info && (
                                                    <> · Dilaporkan dari {rec.jurnal_info.mapel} ({rec.jurnal_info.jam_ke}) oleh {rec.pelapor_nama}</>
                                                )}
                                            </p>
                                            {rec.keluhan_awal && (
                                                <p className="text-[11px] text-slate-500 dark:text-gray-400">
                                                    Keluhan: {rec.keluhan_awal}
                                                </p>
                                            )}
                                            {rec.tindakan_medis && (
                                                <p className="text-[11px] text-emerald-700 dark:text-emerald-400">
                                                    Tindakan UKS: {rec.tindakan_medis}
                                                </p>
                                            )}
                                            {rec.catatan_verifikasi && (
                                                <p className="text-[11px] text-slate-500 dark:text-gray-400">
                                                    Catatan Verifikasi: {rec.catatan_verifikasi}
                                                </p>
                                            )}
                                        </div>

                                        {canManage && (
                                            <div className="flex shrink-0 flex-wrap items-center gap-2">
                                                {rec.status_verifikasi === 'pending' && (
                                                    <>
                                                        <button
                                                            type="button"
                                                            onClick={() => openVerifyModal(rec, 'approved')}
                                                            className="h-8 rounded-lg bg-emerald-600 px-3 text-xs font-semibold text-white hover:bg-emerald-700"
                                                        >
                                                            Setujui Sakit
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => openVerifyModal(rec, 'rejected')}
                                                            className="h-8 rounded-lg border border-rose-300 bg-rose-50 px-3 text-xs font-semibold text-rose-800 hover:bg-rose-100 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300"
                                                        >
                                                            Tolak
                                                        </button>
                                                    </>
                                                )}
                                                {rec.status_verifikasi === 'approved' && rec.status_perawatan !== 'sembuh' && (
                                                    <button
                                                        type="button"
                                                        onClick={() => openRecoverModal(rec)}
                                                        className="h-8 rounded-lg border border-emerald-300 bg-emerald-50 px-3 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300"
                                                    >
                                                        Tandai Sembuh
                                                    </button>
                                                )}
                                            </div>
                                        )}
                                    </div>
                                ))}
                            </div>
                        )}
                    </section>
                </div>
            </ZenithShell>

            {/* Modal Catat Langsung Santri Sakit */}
            <ModalDialog
                open={createModalOpen}
                onClose={() => setCreateModalOpen(false)}
                titleId="kes-create-title"
                title="Catat Santri Sakit / Dirawat"
                maxWidthClass="max-w-lg"
            >
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        createForm.post(appUrl('/kesehatan'), {
                            preserveScroll: true,
                            onSuccess: () => setCreateModalOpen(false),
                        });
                    }}
                    className="space-y-3.5"
                >
                    <div>
                        <label htmlFor="kc-santri" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Santri <span className="text-rose-600">*</span>
                        </label>
                        <SantriSearchSelect
                            id="kc-santri"
                            value={createForm.data.santri_id}
                            options={santriOptions}
                            onChange={(val) => createForm.setData('santri_id', val)}
                            hasError={Boolean(createForm.errors.santri_id)}
                        />
                    </div>
                    <div className="grid grid-cols-2 gap-3">
                        <div>
                            <label htmlFor="kc-mulai" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Tanggal Mulai
                            </label>
                            <input
                                id="kc-mulai"
                                type="date"
                                required
                                value={createForm.data.tanggal_mulai}
                                onChange={(e) => createForm.setData('tanggal_mulai', e.target.value)}
                                className="mt-1 h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                        </div>
                        <div>
                            <label htmlFor="kc-selesai" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Perkiraan Selesai (Opsional)
                            </label>
                            <input
                                id="kc-selesai"
                                type="date"
                                value={createForm.data.tanggal_selesai}
                                onChange={(e) => createForm.setData('tanggal_selesai', e.target.value)}
                                className="mt-1 h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                        </div>
                    </div>
                    <div>
                        <label htmlFor="kc-status" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Status Perawatan
                        </label>
                        <select
                            id="kc-status"
                            value={createForm.data.status_perawatan}
                            onChange={(e) => createForm.setData('status_perawatan', e.target.value)}
                            className="mt-1 h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        >
                            <option value="dirawat_uks">Dirawat di UKS</option>
                            <option value="istirahat_asrama">Istirahat di Asrama</option>
                            <option value="pulang_sakit">Pulang (Sakit)</option>
                        </select>
                    </div>
                    <div>
                        <label htmlFor="kc-keluhan" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Keluhan / Keterangan Singkat
                        </label>
                        <input
                            id="kc-keluhan"
                            type="text"
                            placeholder="Contoh: Demam, pusing, butuh istirahat di UKS"
                            value={createForm.data.keluhan_awal}
                            onChange={(e) => createForm.setData('keluhan_awal', e.target.value)}
                            className="mt-1 h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        />
                    </div>
                    <div>
                        <label htmlFor="kc-tindakan" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Tindakan Medis (Opsional)
                        </label>
                        <textarea
                            id="kc-tindakan"
                            rows={2}
                            value={createForm.data.tindakan_medis}
                            onChange={(e) => createForm.setData('tindakan_medis', e.target.value)}
                            className="mt-1 w-full rounded-lg border border-slate-300 bg-white p-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        />
                    </div>
                    <div className="flex justify-end gap-2 border-t border-slate-200 pt-3 dark:border-gray-800">
                        <button type="button" onClick={() => setCreateModalOpen(false)} className="h-9 rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300">
                            Batal
                        </button>
                        <button type="submit" disabled={createForm.processing} className="h-9 rounded-lg bg-[#0B1713] px-4 text-xs font-semibold text-white dark:bg-emerald-500 dark:text-slate-950">
                            Simpan Status Sakit
                        </button>
                    </div>
                </form>
            </ModalDialog>

            {/* Modal Verifikasi Laporan Sakit Kelas */}
            <ModalDialog
                open={Boolean(verifyTarget)}
                onClose={() => setVerifyTarget(null)}
                titleId="kes-verify-title"
                title={verifyDecision === 'approved' ? `Setujui Sakit — ${verifyTarget?.nama_lengkap ?? ''}` : `Tolak Laporan Sakit — ${verifyTarget?.nama_lengkap ?? ''}`}
                maxWidthClass="max-w-md"
            >
                <form onSubmit={submitVerify} className="space-y-3.5">
                    {verifyDecision === 'approved' ? (
                        <>
                            <div>
                                <label htmlFor="kv-status" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                    Status Perawatan
                                </label>
                                <select
                                    id="kv-status"
                                    value={verifyForm.data.status_perawatan}
                                    onChange={(e) => verifyForm.setData('status_perawatan', e.target.value)}
                                    className="mt-1 h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    <option value="dirawat_uks">Dirawat di UKS</option>
                                    <option value="istirahat_asrama">Istirahat di Asrama</option>
                                    <option value="pulang_sakit">Pulang (Sakit)</option>
                                </select>
                            </div>
                            <div>
                                <label htmlFor="kv-selesai" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                    Tanggal Selesai (Kosongkan jika masih dirawat)
                                </label>
                                <input
                                    id="kv-selesai"
                                    type="date"
                                    value={verifyForm.data.tanggal_selesai}
                                    onChange={(e) => verifyForm.setData('tanggal_selesai', e.target.value)}
                                    className="mt-1 h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                />
                            </div>
                            <div>
                                <label htmlFor="kv-tindakan" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                    Hasil Pemeriksaan &amp; Tindakan
                                </label>
                                <textarea
                                    id="kv-tindakan"
                                    rows={2}
                                    value={verifyForm.data.tindakan_medis}
                                    onChange={(e) => verifyForm.setData('tindakan_medis', e.target.value)}
                                    className="mt-1 w-full rounded-lg border border-slate-300 bg-white p-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                />
                            </div>
                        </>
                    ) : (
                        <div>
                            <label htmlFor="kv-tl" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Ubah Status Absensi di Kelas Menjadi
                            </label>
                            <select
                                id="kv-tl"
                                value={verifyForm.data.tindak_lanjut_ditolak}
                                onChange={(e) => verifyForm.setData('tindak_lanjut_ditolak', e.target.value)}
                                className="mt-1 h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            >
                                <option value="hadir">Hadir (Kembali ke Kelas)</option>
                                <option value="izin">Izin</option>
                                <option value="alpa">Alpa (Tanpa Keterangan Sah)</option>
                            </select>
                        </div>
                    )}
                    <div>
                        <label htmlFor="kv-catatan" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Catatan Verifikasi
                        </label>
                        <input
                            id="kv-catatan"
                            type="text"
                            value={verifyForm.data.catatan_verifikasi}
                            onChange={(e) => verifyForm.setData('catatan_verifikasi', e.target.value)}
                            className="mt-1 h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        />
                    </div>
                    <div className="flex justify-end gap-2 border-t border-slate-200 pt-3 dark:border-gray-800">
                        <button type="button" onClick={() => setVerifyTarget(null)} className="h-9 rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300">
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={verifyForm.processing}
                            className={`h-9 rounded-lg px-4 text-xs font-semibold text-white ${verifyDecision === 'approved' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-rose-600 hover:bg-rose-700'}`}
                        >
                            {verifyDecision === 'approved' ? 'Konfirmasi Setujui Sakit' : 'Konfirmasi Tolak'}
                        </button>
                    </div>
                </form>
            </ModalDialog>

            {/* Modal Tandai Sembuh */}
            <ModalDialog
                open={Boolean(recoverTarget)}
                onClose={() => setRecoverTarget(null)}
                titleId="kes-recover-title"
                title={`Tandai Sembuh — ${recoverTarget?.nama_lengkap ?? ''}`}
                maxWidthClass="max-w-md"
            >
                <form onSubmit={submitRecover} className="space-y-3.5">
                    <div>
                        <label htmlFor="kr-tgl" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Tanggal Sembuh / Selesai Perawatan
                        </label>
                        <input
                            id="kr-tgl"
                            type="date"
                            required
                            value={recoverForm.data.tanggal_selesai}
                            onChange={(e) => recoverForm.setData('tanggal_selesai', e.target.value)}
                            className="mt-1 h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        />
                    </div>
                    <div>
                        <label htmlFor="kr-tind" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Catatan Akhir UKS (Opsional)
                        </label>
                        <textarea
                            id="kr-tind"
                            rows={2}
                            value={recoverForm.data.tindakan_medis}
                            onChange={(e) => recoverForm.setData('tindakan_medis', e.target.value)}
                            className="mt-1 w-full rounded-lg border border-slate-300 bg-white p-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        />
                    </div>
                    <div className="flex justify-end gap-2 border-t border-slate-200 pt-3 dark:border-gray-800">
                        <button type="button" onClick={() => setRecoverTarget(null)} className="h-9 rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300">
                            Batal
                        </button>
                        <button type="submit" disabled={recoverForm.processing} className="h-9 rounded-lg bg-emerald-600 px-4 text-xs font-semibold text-white hover:bg-emerald-700">
                            Simpan Status Sembuh
                        </button>
                    </div>
                </form>
            </ModalDialog>
        </>
    );
}
