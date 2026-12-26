// resources/js/Pages/Pesantren/AbsensiHarian/Index.jsx
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import { FormErrorAlert } from '../../../Components/FormErrorFeedback';
import ModalDialog from '../../../Components/ModalDialog';
import SearchableSelect from '../../../Components/SearchableSelect';
import ZenithShell from '../../../Components/ZenithShell';
import { appUrl } from '../../../lib/url';

const STATUS_BUTTONS = [
    { value: 'hadir', label: 'Hadir', activeClass: 'border-emerald-600 bg-emerald-600 text-white' },
    { value: 'sakit', label: 'S', title: 'Sakit', activeClass: 'border-amber-600 bg-amber-600 text-white' },
    { value: 'izin', label: 'I', title: 'Izin', activeClass: 'border-sky-600 bg-sky-600 text-white' },
    { value: 'alpa', label: 'A', title: 'Alpa', activeClass: 'border-rose-600 bg-rose-600 text-white' },
    { value: 'terlambat', label: 'T', title: 'Terlambat', activeClass: 'border-violet-600 bg-violet-600 text-white' },
];

export default function AbsensiHarianIndex({
    semesters = [],
    selectedSemester = null,
    periodeAktif = null,
    kelasOptions = [],
    activeKelas = null,
    kegiatans = [],
    activeKegiatanId = null,
    tanggal = '',
    existingSesi = null,
    rosterInput = [],
    autoAlerts = [],
    mode = 'bulanan',
    bulan = 1,
    tahun = 2026,
    bulanOptions = [],
    rekapKegiatanId = 'all',
    recapRows = [],
    sesiHistory = [],
    stats = { total_sesi: 0, total_santri: 0, rata_persen_hadir: 0 },
    canManage = false,
    canManageMaster = false,
}) {
    const { auth, errors: pageErrors = {} } = usePage().props;
    const user = auth?.user;

    const [activeTab, setActiveTab] = useState(canManage ? 'input' : 'rekap');
    const [rosterRows, setRosterRows] = useState([]);
    const [catatanSesi, setCatatanSesi] = useState(existingSesi?.catatan ?? '');
    const [saving, setSaving] = useState(false);

    const [kegiatanModalOpen, setKegiatanModalOpen] = useState(false);
    const [editingKegiatan, setEditingKegiatan] = useState(null);

    const activeKegiatans = useMemo(() => kegiatans.filter((k) => k.is_active), [kegiatans]);

    useEffect(() => {
        setRosterRows(
            rosterInput.map((r) => ({
                santri_id: r.santri_id,
                no: r.no,
                nis: r.nis,
                nama_lengkap: r.nama_lengkap,
                status: r.status ?? 'hadir',
                keterangan: r.keterangan ?? '',
                sumber_otomatis: r.sumber_otomatis ?? 'manual',
                health_flag: r.health_flag ?? null,
                izin_flag: r.izin_flag ?? null,
            })),
        );
        setCatatanSesi(existingSesi?.catatan ?? '');
    }, [rosterInput, existingSesi?.id, activeKelas?.id, activeKegiatanId, tanggal]);

    const kegiatanForm = useForm({
        kode: '',
        nama: '',
        kategori: 'shalat',
        jam_target: '',
        is_active: true,
    });

    const navigateContext = (overrides = {}) => {
        const params = {
            semester_id: overrides.semester_id ?? selectedSemester?.id ?? '',
            kelas_id: overrides.kelas_id !== undefined ? overrides.kelas_id : (activeKelas?.id ?? ''),
            kegiatan_id: overrides.kegiatan_id !== undefined ? overrides.kegiatan_id : (activeKegiatanId ?? ''),
            tanggal: overrides.tanggal ?? tanggal,
            mode: overrides.mode ?? mode,
            bulan: overrides.bulan ?? bulan,
            tahun: overrides.tahun ?? tahun,
            rekap_kegiatan_id: overrides.rekap_kegiatan_id ?? rekapKegiatanId,
        };
        const clean = {};
        Object.entries(params).forEach(([k, v]) => {
            if (v !== '' && v !== null && v !== undefined) {
                clean[k] = v;
            }
        });
        router.get(appUrl('/absensi-harian'), clean, {
            preserveState: true,
            replace: true,
        });
    };

    const updateSantriStatus = (santriId, nextStatus) => {
        setRosterRows((prev) =>
            prev.map((r) =>
                r.santri_id === santriId
                    ? {
                          ...r,
                          status: nextStatus,
                          sumber_otomatis:
                              nextStatus === 'sakit' && r.health_flag
                                  ? 'kesehatan'
                                  : nextStatus === 'izin' && r.izin_flag
                                    ? 'perizinan'
                                    : 'manual',
                      }
                    : r,
            ),
        );
    };

    const updateSantriKet = (santriId, keterangan) => {
        setRosterRows((prev) =>
            prev.map((r) => (r.santri_id === santriId ? { ...r, keterangan } : r)),
        );
    };

    const summaryInput = useMemo(() => {
        let hadir = 0;
        let tidakHadir = 0;
        let terlambat = 0;
        rosterRows.forEach((r) => {
            if (r.status === 'hadir') hadir++;
            else if (r.status === 'terlambat') terlambat++;
            else tidakHadir++;
        });
        return { hadir, tidakHadir, terlambat };
    }, [rosterRows]);

    const handleSubmitAbsensi = (e) => {
        e.preventDefault();
        if (!canManage || !selectedSemester?.id || !activeKelas?.id || !activeKegiatanId) return;

        const exceptions = rosterRows
            .filter((r) => r.status !== 'hadir')
            .map((r) => ({
                santri_id: r.santri_id,
                status: r.status,
                keterangan: r.keterangan || null,
                sumber_otomatis: r.sumber_otomatis || 'manual',
            }));

        setSaving(true);
        router.post(
            appUrl('/absensi-harian'),
            {
                semester_id: selectedSemester.id,
                kelas_id: activeKelas.id,
                kegiatan_id: activeKegiatanId,
                tanggal,
                catatan: catatanSesi || null,
                exceptions,
            },
            {
                preserveScroll: true,
                onFinish: () => setSaving(false),
            },
        );
    };

    const openCreateKegiatan = () => {
        setEditingKegiatan(null);
        kegiatanForm.clearErrors();
        kegiatanForm.setData({
            kode: '',
            nama: '',
            kategori: 'shalat',
            jam_target: '',
            is_active: true,
        });
        setKegiatanModalOpen(true);
    };

    const openEditKegiatan = (k) => {
        setEditingKegiatan(k);
        kegiatanForm.clearErrors();
        kegiatanForm.setData({
            kode: k.kode,
            nama: k.nama,
            kategori: k.kategori,
            jam_target: k.jam_target ?? '',
            is_active: Boolean(k.is_active),
        });
        setKegiatanModalOpen(true);
    };

    const submitKegiatan = (e) => {
        e.preventDefault();
        const opts = {
            preserveScroll: true,
            onSuccess: () => setKegiatanModalOpen(false),
        };
        if (editingKegiatan) {
            kegiatanForm.put(appUrl(`/absensi-harian/kegiatan/${editingKegiatan.id}`), opts);
        } else {
            kegiatanForm.post(appUrl('/absensi-harian/kegiatan'), opts);
        }
    };

    const exportHref = appUrl(
        `/absensi-harian/export?semester_id=${selectedSemester?.id ?? ''}&kelas_id=${activeKelas?.id ?? ''}&mode=${mode}&bulan=${bulan}&tahun=${tahun}&rekap_kegiatan_id=${rekapKegiatanId}`,
    );

    return (
        <>
            <Head title="Absensi Santri Harian" />

            <ZenithShell
                activeNav="absensi-harian"
                user={user}
                periodeLabel={
                    periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum Ada Periode'
                }
            >
                <div className="mx-auto max-w-7xl space-y-2.5 sm:space-y-4">
                    {/* Header */}
                    <div className="flex items-center justify-between gap-2">
                        <div className="min-w-0">
                            <h1 className="truncate text-base font-bold tracking-tight text-slate-900 sm:text-xl dark:text-white">
                                Absensi Santri Harian
                            </h1>
                            <p className="mt-0.5 hidden text-xs text-slate-500 sm:block dark:text-gray-400">
                                Pencatatan cepat <em>Negative Attendance</em> kegiatan harian pondok dengan deteksi otomatis status sakit UKS &amp; perizinan aktif.
                            </p>
                        </div>

                        {selectedSemester && activeKelas && (
                            <a
                                href={exportHref}
                                className="inline-flex h-8 shrink-0 items-center rounded-lg border border-slate-300 bg-white px-2.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 sm:h-9 sm:px-3 sm:text-xs dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200"
                            >
                                Ekspor Excel
                            </a>
                        )}
                    </div>

                    <FormErrorAlert errors={pageErrors} />

                    {/* Filter Context Bar */}
                    <section className="rounded-xl border border-slate-200 bg-white p-2.5 sm:p-3 dark:border-[#1F2937] dark:bg-[#111827]">
                        <div className="grid grid-cols-1 gap-2 sm:grid-cols-3">
                            <div>
                                <label htmlFor="ah-kelas" className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                    Kelas / Rombel
                                </label>
                                <SearchableSelect
                                    id="ah-kelas"
                                    value={activeKelas?.id ? String(activeKelas.id) : ''}
                                    placeholder="Pilih / cari kelas..."
                                    heightClass="h-8 sm:h-9"
                                    wrapperClass="mt-0.5 sm:mt-1"
                                    options={kelasOptions.map((k) => ({
                                        value: String(k.id),
                                        label: k.nama_kelas,
                                        sublabel: `${k.jenis_kelamin === 'P' ? 'Akhwat' : 'Ikhwan'} · ${k.santri_count}`,
                                    }))}
                                    onChange={(val) => navigateContext({ kelas_id: val })}
                                />
                            </div>

                            <div>
                                <label htmlFor="ah-kegiatan" className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                    Sesi Kegiatan
                                </label>
                                <select
                                    id="ah-kegiatan"
                                    value={activeKegiatanId ? String(activeKegiatanId) : ''}
                                    onChange={(e) => navigateContext({ kegiatan_id: e.target.value })}
                                    className="mt-0.5 h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs sm:mt-1 sm:h-9 sm:px-2.5 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    {activeKegiatans.map((k) => (
                                        <option key={k.id} value={String(k.id)}>
                                            {k.nama} {k.jam_target ? `(${k.jam_target})` : ''}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label htmlFor="ah-tgl" className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                    Tanggal
                                </label>
                                <input
                                    id="ah-tgl"
                                    type="date"
                                    value={tanggal}
                                    onChange={(e) => navigateContext({ tanggal: e.target.value })}
                                    className="mt-0.5 h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs sm:mt-1 sm:h-9 sm:px-2.5 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                />
                            </div>
                        </div>
                    </section>

                    {/* Tabs */}
                    <div className="flex flex-nowrap items-center gap-1.5 overflow-x-auto border-b border-slate-200 pb-2 dark:border-gray-800">
                        {[
                            ...(canManage ? [{ id: 'input', shortLabel: 'Input', label: 'Input Absensi Kegiatan' }] : []),
                            { id: 'rekap', shortLabel: `Rekap (${recapRows.length})`, label: `Rekap Kehadiran (${recapRows.length})` },
                            { id: 'master', shortLabel: `Sesi (${kegiatans.length})`, label: `Sesi Kegiatan (${kegiatans.length})` },
                        ].map((tab) => (
                            <button
                                key={tab.id}
                                type="button"
                                onClick={() => setActiveTab(tab.id)}
                                className={`shrink-0 whitespace-nowrap rounded-lg px-2.5 py-1.5 text-[11px] font-semibold transition-colors sm:px-3 sm:text-xs ${
                                    activeTab === tab.id
                                        ? 'bg-[#0B1713] text-white dark:bg-emerald-500 dark:text-slate-950'
                                        : 'bg-white text-slate-600 hover:bg-slate-100 dark:bg-[#111827] dark:text-gray-300 dark:hover:bg-gray-800'
                                }`}
                            >
                                <span className="sm:hidden">{tab.shortLabel}</span>
                                <span className="hidden sm:inline">{tab.label}</span>
                            </button>
                        ))}
                    </div>

                    {/* Tab 1: Input Absensi */}
                    {activeTab === 'input' && canManage && (
                        <form onSubmit={handleSubmitAbsensi} className="space-y-3">
                            {autoAlerts.length > 0 && (
                                <div className="rounded-xl border border-amber-200 bg-amber-50/90 p-3 text-xs text-amber-900 dark:border-amber-900/60 dark:bg-amber-950/35 dark:text-amber-200">
                                    <p className="font-bold">Deteksi Otomatis Kesehatan (UKS) &amp; Perizinan Aktif ({tanggal}):</p>
                                    <ul className="mt-1 flex flex-wrap gap-1.5">
                                        {autoAlerts.map((a) => (
                                            <li key={`${a.type}-${a.santri_id}`} className="rounded border border-amber-300 bg-white px-2 py-0.5 text-[11px] dark:border-amber-800 dark:bg-[#111827]">
                                                <strong>{a.nama_lengkap}</strong>: {a.badge}
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            )}

                            <section className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                                <div className="flex flex-col gap-2 border-b border-slate-200 bg-slate-50/70 p-3 sm:flex-row sm:items-center sm:justify-between dark:border-gray-800 dark:bg-[#0B0F17]/60">
                                    <div className="flex flex-wrap items-center gap-2 text-xs">
                                        <span className="font-semibold text-slate-800 dark:text-white">
                                            {activeKelas ? activeKelas.nama_kelas : 'Belum ada kelas'}
                                        </span>
                                        <span className="rounded bg-emerald-50 px-2 py-0.5 font-mono text-[11px] font-semibold text-emerald-700">
                                            Hadir: {summaryInput.hadir}
                                        </span>
                                        <span className="rounded bg-rose-50 px-2 py-0.5 font-mono text-[11px] font-semibold text-rose-700">
                                            Tidak Hadir: {summaryInput.tidakHadir}
                                        </span>
                                        <span className="rounded bg-violet-50 px-2 py-0.5 font-mono text-[11px] font-semibold text-violet-700">
                                            Terlambat: {summaryInput.terlambat}
                                        </span>
                                        {existingSesi && (
                                            <span className="rounded bg-sky-50 px-2 py-0.5 text-[10px] font-semibold text-sky-700">
                                                Sudah Pernah Disimpan (Mode Edit)
                                            </span>
                                        )}
                                    </div>

                                    <button
                                        type="submit"
                                        disabled={saving || rosterRows.length === 0}
                                        className="inline-flex h-9 items-center justify-center rounded-lg bg-[#059669] px-4 text-xs font-semibold text-white hover:bg-[#047857] disabled:opacity-50"
                                    >
                                        {saving ? 'Menyimpan...' : 'Simpan Absensi'}
                                    </button>
                                </div>

                                {rosterRows.length === 0 ? (
                                    <div className="p-8 text-center text-xs text-slate-500">
                                        Belum ada santri aktif pada kelas terpilih.
                                    </div>
                                ) : (
                                    <div className="divide-y divide-slate-100 dark:divide-gray-800">
                                        {rosterRows.map((row) => (
                                            <div key={row.santri_id} className="flex flex-col gap-2 px-3.5 py-2.5 text-xs sm:flex-row sm:items-center sm:justify-between">
                                                <div className="min-w-0 flex-1">
                                                    <div className="flex flex-wrap items-center gap-1.5">
                                                        <span className="font-mono text-[11px] text-slate-400">{row.no}.</span>
                                                        <span className="font-semibold text-slate-900 dark:text-white">{row.nama_lengkap}</span>
                                                        <span className="font-mono text-[10px] text-slate-400">NIS {row.nis}</span>
                                                        {row.izin_flag && (
                                                            <span className="rounded border border-sky-200 bg-sky-50 px-1.5 py-0.5 text-[10px] font-semibold text-sky-700">
                                                                {row.izin_flag.label}
                                                            </span>
                                                        )}
                                                        {row.health_flag && (
                                                            <span className="rounded border border-amber-200 bg-amber-50 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800">
                                                                {row.health_flag.label}
                                                            </span>
                                                        )}
                                                    </div>
                                                </div>

                                                <div className="flex flex-wrap items-center gap-2">
                                                    <div className="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5 dark:border-gray-700 dark:bg-[#0B0F17]">
                                                        {STATUS_BUTTONS.map((btn) => {
                                                            const active = row.status === btn.value;
                                                            return (
                                                                <button
                                                                    key={btn.value}
                                                                    type="button"
                                                                    title={btn.title ?? btn.label}
                                                                    onClick={() => updateSantriStatus(row.santri_id, btn.value)}
                                                                    className={`rounded-md px-2.5 py-1 text-[11px] font-semibold transition-colors ${
                                                                        active
                                                                            ? btn.activeClass
                                                                            : 'text-slate-600 hover:bg-white dark:text-gray-300 dark:hover:bg-gray-800'
                                                                    }`}
                                                                >
                                                                    {btn.label}
                                                                </button>
                                                            );
                                                        })}
                                                    </div>

                                                    {row.status !== 'hadir' && (
                                                        <input
                                                            type="text"
                                                            value={row.keterangan}
                                                            onChange={(e) => updateSantriKet(row.santri_id, e.target.value)}
                                                            placeholder="Keterangan..."
                                                            className="h-8 w-44 rounded-lg border border-slate-300 bg-white px-2 text-[11px] dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                        />
                                                    )}
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                )}

                                <div className="border-t border-slate-200 bg-slate-50/70 p-3 dark:border-gray-800 dark:bg-[#0B0F17]/60">
                                    <label htmlFor="ah-catatan" className="block text-[11px] font-semibold text-slate-600 dark:text-gray-300">
                                        Catatan Pengawas / Musyrif (Opsional)
                                    </label>
                                    <input
                                        id="ah-catatan"
                                        type="text"
                                        value={catatanSesi}
                                        onChange={(e) => setCatatanSesi(e.target.value)}
                                        placeholder="Misal: Kondisi jamaah tertib, 2 santri piket dapur..."
                                        className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                    />
                                </div>
                            </section>
                        </form>
                    )}

                    {/* Tab 2: Rekap Kehadiran */}
                    {activeTab === 'rekap' && (
                        <div className="space-y-3">
                            <section className="rounded-xl border border-slate-200 bg-white p-3 dark:border-[#1F2937] dark:bg-[#111827]">
                                <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                                    <div>
                                        <label className="block text-[10px] font-semibold uppercase text-slate-500">Periode Rekap</label>
                                        <select
                                            value={mode}
                                            onChange={(e) => navigateContext({ mode: e.target.value })}
                                            className="mt-1 h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                        >
                                            <option value="bulanan">Per Bulan</option>
                                            <option value="semester">Satu Semester</option>
                                        </select>
                                    </div>
                                    {mode === 'bulanan' && (
                                        <div>
                                            <label className="block text-[10px] font-semibold uppercase text-slate-500">Bulan</label>
                                            <select
                                                value={`${tahun}-${bulan}`}
                                                onChange={(e) => {
                                                    const [y, m] = e.target.value.split('-').map(Number);
                                                    navigateContext({ bulan: m, tahun: y });
                                                }}
                                                className="mt-1 h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                            >
                                                {bulanOptions.map((opt) => (
                                                    <option key={`${opt.tahun}-${opt.bulan}`} value={`${opt.tahun}-${opt.bulan}`}>
                                                        {opt.label}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                    )}
                                    <div>
                                        <label className="block text-[10px] font-semibold uppercase text-slate-500">Filter Sesi Kegiatan</label>
                                        <select
                                            value={rekapKegiatanId}
                                            onChange={(e) => navigateContext({ rekap_kegiatan_id: e.target.value })}
                                            className="mt-1 h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                        >
                                            <option value="all">Semua Sesi Kegiatan</option>
                                            {kegiatans.map((k) => (
                                                <option key={k.id} value={String(k.id)}>
                                                    {k.nama}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                </div>
                                <div className="mt-2.5 flex flex-wrap gap-2 text-[11px]">
                                    <span className="rounded border border-slate-200 px-2 py-0.5">
                                        Total Sesi Tercatat: <strong className="font-mono">{stats.total_sesi}</strong>
                                    </span>
                                    <span className="rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-emerald-800">
                                        Rata-Rata Hadir: <strong className="font-mono">{stats.rata_persen_hadir}%</strong>
                                    </span>
                                </div>
                            </section>

                            <section className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                                {recapRows.length === 0 ? (
                                    <div className="p-8 text-center text-xs text-slate-500">
                                        Belum ada data rekap absensi harian pada filter ini.
                                    </div>
                                ) : (
                                    <div className="overflow-x-auto">
                                        <table className="w-full text-left text-xs">
                                            <thead className="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#0B0F17] dark:text-gray-400">
                                                <tr className="border-b border-slate-200 dark:border-gray-800">
                                                    <th className="w-10 px-3 py-2 text-center">No</th>
                                                    <th className="px-3 py-2">Santri</th>
                                                    <th className="px-2.5 py-2 text-center">Hadir</th>
                                                    <th className="px-2.5 py-2 text-center text-amber-700">S</th>
                                                    <th className="px-2.5 py-2 text-center text-sky-700">I</th>
                                                    <th className="px-2.5 py-2 text-center text-rose-700">A</th>
                                                    <th className="px-2.5 py-2 text-center text-violet-700">T</th>
                                                    <th className="px-3 py-2 text-center">% Hadir</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                                {recapRows.map((r) => (
                                                    <tr key={r.santri_id}>
                                                        <td className="px-3 py-2 text-center font-mono text-slate-400">{r.no}</td>
                                                        <td className="px-3 py-2">
                                                            <div className="font-semibold text-slate-900 dark:text-white">{r.nama_lengkap}</div>
                                                            <div className="font-mono text-[10px] text-slate-400">NIS {r.nis}</div>
                                                        </td>
                                                        <td className="px-2.5 py-2 text-center font-mono font-semibold text-emerald-700">{r.hadir}</td>
                                                        <td className="px-2.5 py-2 text-center font-mono font-semibold text-amber-700">{r.sakit}</td>
                                                        <td className="px-2.5 py-2 text-center font-mono font-semibold text-sky-700">{r.izin}</td>
                                                        <td className="px-2.5 py-2 text-center font-mono font-semibold text-rose-700">{r.alpa}</td>
                                                        <td className="px-2.5 py-2 text-center font-mono font-semibold text-violet-700">{r.terlambat}</td>
                                                        <td className="px-3 py-2 text-center font-mono font-bold">
                                                            {r.persen_hadir !== null ? `${r.persen_hadir}%` : '-'}
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                )}
                            </section>

                            {sesiHistory.length > 0 && (
                                <section className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                                    <div className="border-b border-slate-200 px-3.5 py-2.5 text-xs font-bold text-slate-800 dark:border-gray-800 dark:text-white">
                                        Riwayat Pencatatan Sesi ({sesiHistory.length})
                                    </div>
                                    <div className="overflow-x-auto">
                                        <table className="w-full text-left text-xs">
                                            <thead className="bg-slate-50 text-[10px] font-semibold uppercase text-slate-500 dark:bg-[#0B0F17]">
                                                <tr className="border-b border-slate-200 dark:border-gray-800">
                                                    <th className="px-3 py-2">Tanggal</th>
                                                    <th className="px-3 py-2">Sesi Kegiatan</th>
                                                    <th className="px-3 py-2 text-center">Hadir / Aktif</th>
                                                    <th className="px-3 py-2">Pencatat</th>
                                                    {canManage && <th className="px-3 py-2 text-right">Aksi</th>}
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                                {sesiHistory.map((s) => (
                                                    <tr key={s.id}>
                                                        <td className="px-3 py-2 font-mono">{s.tanggal}</td>
                                                        <td className="px-3 py-2 font-medium">{s.kegiatan_nama}</td>
                                                        <td className="px-3 py-2 text-center font-mono">
                                                            {s.jumlah_hadir} / {s.total_santri_aktif}
                                                        </td>
                                                        <td className="px-3 py-2 text-slate-500">{s.pencatat_nama}</td>
                                                        {canManage && (
                                                            <td className="px-3 py-2 text-right">
                                                                <button
                                                                    type="button"
                                                                    onClick={() => {
                                                                        setActiveTab('input');
                                                                        navigateContext({
                                                                            tanggal: s.tanggal,
                                                                            kegiatan_id: String(s.kegiatan_id),
                                                                        });
                                                                    }}
                                                                    className="rounded border border-slate-300 px-2 py-0.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-50"
                                                                >
                                                                    Buka
                                                                </button>
                                                            </td>
                                                        )}
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                </section>
                            )}
                        </div>
                    )}

                    {/* Tab 3: Master Sesi Kegiatan */}
                    {activeTab === 'master' && (
                        <section className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="flex items-center justify-between border-b border-slate-200 px-3.5 py-2.5 dark:border-gray-800">
                                <p className="text-xs font-semibold text-slate-800 dark:text-gray-200">
                                    Daftar Sesi Shalat &amp; Kegiatan Harian Pondok
                                </p>
                                {canManageMaster && (
                                    <button
                                        type="button"
                                        onClick={openCreateKegiatan}
                                        className="rounded-lg bg-[#0B1713] px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-[#162C24] dark:bg-emerald-500 dark:text-slate-950"
                                    >
                                        + Tambah Sesi
                                    </button>
                                )}
                            </div>
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-xs">
                                    <thead className="bg-slate-50 text-[10px] font-semibold uppercase text-slate-500 dark:bg-[#0B0F17]">
                                        <tr className="border-b border-slate-200 dark:border-gray-800">
                                            <th className="px-3.5 py-2">Kode</th>
                                            <th className="px-3.5 py-2">Nama Sesi</th>
                                            <th className="px-3 py-2 text-center">Kategori</th>
                                            <th className="px-3 py-2 text-center">Jam Target</th>
                                            <th className="px-3 py-2 text-center">Status</th>
                                            {canManageMaster && <th className="px-3.5 py-2 text-right">Aksi</th>}
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                        {kegiatans.map((k) => (
                                            <tr key={k.id}>
                                                <td className="px-3.5 py-2 font-mono font-semibold">{k.kode}</td>
                                                <td className="px-3.5 py-2 font-medium text-slate-900 dark:text-white">{k.nama}</td>
                                                <td className="px-3 py-2 text-center">{k.kategori_label}</td>
                                                <td className="px-3 py-2 text-center font-mono">{k.jam_target ?? '-'}</td>
                                                <td className="px-3 py-2 text-center">
                                                    <span className={`rounded px-1.5 py-0.5 text-[10px] font-semibold ${k.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'}`}>
                                                        {k.is_active ? 'Aktif' : 'Nonaktif'}
                                                    </span>
                                                </td>
                                                {canManageMaster && (
                                                    <td className="px-3.5 py-2 text-right">
                                                        <button
                                                            type="button"
                                                            onClick={() => openEditKegiatan(k)}
                                                            className="rounded border border-slate-300 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50"
                                                        >
                                                            Ubah
                                                        </button>
                                                    </td>
                                                )}
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    )}
                </div>
            </ZenithShell>

            <ModalDialog
                open={kegiatanModalOpen}
                onClose={() => !kegiatanForm.processing && setKegiatanModalOpen(false)}
                title={editingKegiatan ? `Edit Sesi ${editingKegiatan.nama}` : 'Tambah Sesi Kegiatan Harian'}
                maxWidthClass="max-w-md"
            >
                <form onSubmit={submitKegiatan} className="space-y-3 text-xs">
                    {!editingKegiatan && (
                        <div>
                            <label className="block font-semibold text-slate-700 dark:text-gray-200">Kode Sesi</label>
                            <input
                                type="text"
                                required
                                placeholder="Mis: TAHAJJUD"
                                value={kegiatanForm.data.kode}
                                onChange={(e) => kegiatanForm.setData('kode', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                        </div>
                    )}
                    <div>
                        <label className="block font-semibold text-slate-700 dark:text-gray-200">Nama Sesi Kegiatan</label>
                        <input
                            type="text"
                            required
                            value={kegiatanForm.data.nama}
                            onChange={(e) => kegiatanForm.setData('nama', e.target.value)}
                            className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        />
                    </div>
                    <div className="grid grid-cols-2 gap-2">
                        <div>
                            <label className="block font-semibold text-slate-700 dark:text-gray-200">Kategori</label>
                            <select
                                value={kegiatanForm.data.kategori}
                                onChange={(e) => kegiatanForm.setData('kategori', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            >
                                <option value="shalat">Shalat Wajib</option>
                                <option value="asrama">Asrama</option>
                                <option value="umum">Kegiatan Umum</option>
                            </select>
                        </div>
                        <div>
                            <label className="block font-semibold text-slate-700 dark:text-gray-200">Jam Target</label>
                            <input
                                type="time"
                                value={kegiatanForm.data.jam_target}
                                onChange={(e) => kegiatanForm.setData('jam_target', e.target.value)}
                                className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                            />
                        </div>
                    </div>
                    {editingKegiatan && (
                        <label className="flex items-center gap-2 font-medium">
                            <input
                                type="checkbox"
                                checked={kegiatanForm.data.is_active}
                                onChange={(e) => kegiatanForm.setData('is_active', e.target.checked)}
                                className="h-4 w-4 rounded border-slate-300 accent-emerald-600"
                            />
                            Sesi Aktif
                        </label>
                    )}
                    <div className="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            onClick={() => setKegiatanModalOpen(false)}
                            className="h-9 rounded-lg border border-slate-300 px-4 font-semibold text-slate-700"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={kegiatanForm.processing}
                            className="h-9 rounded-lg bg-[#059669] px-4 font-semibold text-white hover:bg-[#047857] disabled:opacity-50"
                        >
                            Simpan Sesi
                        </button>
                    </div>
                </form>
            </ModalDialog>
        </>
    );
}
