// resources/js/Pages/Kbm/Jurnal/Index.jsx
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import ZenithShell from '../../../Components/ZenithShell';
import { appUrl } from '../../../lib/url';

const STATUS_OPTIONS = [
    { key: 'hadir', label: 'Hadir', shortLabel: 'Hadir', activeClass: 'bg-emerald-600 text-white border-emerald-600' },
    { key: 'sakit', label: 'Sakit', shortLabel: 'Sakit', activeClass: 'bg-amber-500 text-white border-amber-500' },
    { key: 'izin', label: 'Izin', shortLabel: 'Izin', activeClass: 'bg-sky-600 text-white border-sky-600' },
    { key: 'alpa', label: 'Alpa', shortLabel: 'Alpa', activeClass: 'bg-rose-600 text-white border-rose-600' },
    { key: 'terlambat', label: 'Terlambat', shortLabel: 'Telat', activeClass: 'bg-orange-500 text-white border-orange-500' },
];

const HEALTH_VERIF_BADGE = {
    approved: {
        label: 'UKS OK',
        cls: 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300',
    },
    pending: {
        label: 'Pending UKS',
        cls: 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
    },
    rejected: {
        label: 'Ditolak UKS',
        cls: 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300',
    },
};

export default function KbmJurnalIndex({
    semesters = [],
    selectedSemester = null,
    periodeAktif = null,
    kelasOptions = [],
    activeKelasId = null,
    mapelOptions = [],
    activeMapel = null,
    tanggal = '',
    canEdit = false,
    aturanJp = { jp_per_hari: 6, ambang_jp_tidak_masuk: 4, terlambat_dihitung_hadir: true },
    occupiedSlots = [],
    healthBannerAlerts = [],
    izinBannerAlerts = [],
    roster = [],
    recentJurnals = [],
    editingJurnal = null,
    nextPertemuanKe = 1,
}) {
    const { auth, errors: pageErrors = {} } = usePage().props;
    const user = auth?.user;

    const [activeTab, setActiveTab] = useState('jurnal'); // 'jurnal' | 'absensi' | 'riwayat' (riwayat tab for < lg)
    const [jurnalWarning, setJurnalWarning] = useState('');
    const [healthExpanded, setHealthExpanded] = useState(false);
    const [izinExpanded, setIzinExpanded] = useState(false);

    const [formTanggal, setFormTanggal] = useState(editingJurnal?.tanggal ?? tanggal);
    const [pertemuanKe, setPertemuanKe] = useState(editingJurnal?.pertemuan_ke ?? nextPertemuanKe);
    const [jamMulai, setJamMulai] = useState(editingJurnal?.jam_ke_mulai ?? 1);
    const [jamSelesai, setJamSelesai] = useState(editingJurnal?.jam_ke_selesai ?? 2);
    const [statusPertemuan, setStatusPertemuan] = useState(editingJurnal?.status_pertemuan ?? 'terlaksana');
    const [materiDiajarkan, setMateriDiajarkan] = useState(editingJurnal?.materi_diajarkan ?? '');
    const [rencanaBerikutnya, setRencanaBerikutnya] = useState(editingJurnal?.rencana_pertemuan_berikutnya ?? '');
    const [catatanKbm, setCatatanKbm] = useState(editingJurnal?.catatan_kbm ?? '');
    const [rosterState, setRosterState] = useState(() => roster);
    const [searchSantri, setSearchSantri] = useState('');
    const [saving, setSaving] = useState(false);

    useEffect(() => {
        setFormTanggal(editingJurnal?.tanggal ?? tanggal);
        setPertemuanKe(editingJurnal?.pertemuan_ke ?? nextPertemuanKe);
        setJamMulai(editingJurnal?.jam_ke_mulai ?? 1);
        setJamSelesai(editingJurnal?.jam_ke_selesai ?? 2);
        setStatusPertemuan(editingJurnal?.status_pertemuan ?? 'terlaksana');
        setMateriDiajarkan(editingJurnal?.materi_diajarkan ?? '');
        setRencanaBerikutnya(editingJurnal?.rencana_pertemuan_berikutnya ?? '');
        setCatatanKbm(editingJurnal?.catatan_kbm ?? '');
        setRosterState(roster);
        setActiveTab('jurnal');
        setJurnalWarning('');
    }, [editingJurnal, tanggal, nextPertemuanKe, roster, activeMapel?.id, activeKelasId]);

    useEffect(() => {
        const keys = Object.keys(pageErrors);
        if (keys.some((k) => ['jam_ke_mulai', 'jam_ke_selesai', 'materi_diajarkan', 'tanggal', 'pertemuan_ke', 'status_pertemuan'].includes(k))) {
            setActiveTab('jurnal');
        }
    }, [pageErrors]);

    const isJurnalFilled = useMemo(() => {
        return (
            materiDiajarkan.trim().length > 0 &&
            Number(jamMulai) >= 1 &&
            Number(jamSelesai) >= Number(jamMulai) &&
            Boolean(formTanggal)
        );
    }, [materiDiajarkan, jamMulai, jamSelesai, formTanggal]);

    const navigateFilter = (overrides = {}) => {
        router.get(
            appUrl('/kbm/jurnal'),
            {
                semester_id: overrides.semester_id ?? selectedSemester?.id ?? '',
                kelas_id: overrides.kelas_id !== undefined ? overrides.kelas_id : (activeKelasId ?? ''),
                kelas_mata_pelajaran_id:
                    overrides.kelas_mata_pelajaran_id !== undefined ? overrides.kelas_mata_pelajaran_id : (activeMapel?.id ?? ''),
                tanggal: overrides.tanggal ?? formTanggal,
            },
            { preserveState: false, replace: true },
        );
    };

    const handleGoToAbsensi = () => {
        if (!isJurnalFilled) {
            setJurnalWarning('Isi Catatan Materi yang Telah Diajarkan dan pastikan rentang Jam Ke- valid terlebih dahulu sebelum mengisi absensi.');
            setActiveTab('jurnal');
            return;
        }
        setJurnalWarning('');
        setActiveTab('absensi');
    };

    const filteredRoster = useMemo(() => {
        const needle = searchSantri.trim().toLowerCase();
        if (!needle) return rosterState;
        return rosterState.filter(
            (r) => r.nama_lengkap.toLowerCase().includes(needle) || String(r.nis).toLowerCase().includes(needle),
        );
    }, [rosterState, searchSantri]);

    const summaryLive = useMemo(() => {
        const total = rosterState.length;
        const sakit = rosterState.filter((r) => r.status === 'sakit').length;
        const izin = rosterState.filter((r) => r.status === 'izin').length;
        const alpa = rosterState.filter((r) => r.status === 'alpa').length;
        const terlambat = rosterState.filter((r) => r.status === 'terlambat').length;
        const tidakHadir = sakit + izin + alpa + (aturanJp.terlambat_dihitung_hadir ? 0 : terlambat);
        const hadir = Math.max(0, total - tidakHadir);
        return { total, hadir, sakit, izin, alpa, terlambat };
    }, [rosterState, aturanJp.terlambat_dihitung_hadir]);

    const jumlahJpPreview = Math.max(1, Number(jamSelesai || 1) - Number(jamMulai || 1) + 1);

    const setSantriStatus = (santriId, status) => {
        setRosterState((prev) =>
            prev.map((row) =>
                row.santri_id === santriId
                    ? { ...row, status, keterangan: status === 'hadir' ? '' : row.keterangan }
                    : row,
            ),
        );
    };

    const setSantriKeterangan = (santriId, keterangan) => {
        setRosterState((prev) =>
            prev.map((row) => (row.santri_id === santriId ? { ...row, keterangan } : row)),
        );
    };

    const setAllPresent = () => {
        setRosterState((prev) => prev.map((row) => ({ ...row, status: 'hadir', keterangan: '' })));
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        if (!activeMapel || !canEdit) return;
        if (!isJurnalFilled) {
            handleGoToAbsensi();
            return;
        }

        const exceptions = rosterState
            .filter((r) => r.status !== 'hadir')
            .map((r) => ({
                santri_id: r.santri_id,
                status: r.status,
                keterangan: r.keterangan || null,
            }));

        const payload = {
            kelas_mata_pelajaran_id: activeMapel.id,
            tanggal: formTanggal,
            pertemuan_ke: Number(pertemuanKe || 1),
            jam_ke_mulai: Number(jamMulai),
            jam_ke_selesai: Number(jamSelesai),
            status_pertemuan: statusPertemuan,
            materi_diajarkan: materiDiajarkan,
            rencana_pertemuan_berikutnya: rencanaBerikutnya || null,
            catatan_kbm: catatanKbm || null,
            exceptions,
        };

        setSaving(true);
        if (editingJurnal) {
            router.put(appUrl(`/kbm/jurnal/${editingJurnal.id}`), payload, {
                preserveScroll: true,
                onFinish: () => setSaving(false),
            });
        } else {
            router.post(appUrl('/kbm/jurnal'), payload, {
                preserveScroll: true,
                onSuccess: () => {
                    setMateriDiajarkan('');
                    setRencanaBerikutnya('');
                    setCatatanKbm('');
                    setActiveTab('jurnal');
                },
                onFinish: () => setSaving(false),
            });
        }
    };

    const handleDeleteJurnal = (jurnal) => {
        if (!window.confirm(`Hapus jurnal pertemuan ke-${jurnal.pertemuan_ke} (${jurnal.tanggal})?`)) {
            return;
        }
        router.delete(appUrl(`/kbm/jurnal/${jurnal.id}`), { preserveScroll: true });
    };

    const errorMessages = Object.values(pageErrors).filter(Boolean);

    const renderHistoryList = () => (
        <>
            {recentJurnals.length === 0 ? (
                <p className="rounded-lg border border-dashed border-slate-200 py-8 text-center text-xs text-slate-400 dark:border-gray-800">
                    Belum ada jurnal pembelajaran untuk mata pelajaran ini.
                </p>
            ) : (
                <div className="space-y-2 lg:max-h-[calc(100vh-15.5rem)] lg:overflow-y-auto lg:pr-1">
                    {recentJurnals.map((j) => (
                        <div
                            key={j.id}
                            className={`rounded-lg border p-2.5 text-xs ${
                                editingJurnal?.id === j.id
                                    ? 'border-emerald-500 bg-emerald-50/40 dark:border-emerald-500 dark:bg-emerald-950/20'
                                    : 'border-slate-200 bg-slate-50/60 dark:border-gray-800 dark:bg-[#0B0F17]'
                            }`}
                        >
                            <div className="flex items-start justify-between gap-2">
                                <div>
                                    <p className="font-bold text-slate-900 dark:text-white">
                                        #{j.pertemuan_ke} · {j.tanggal}
                                    </p>
                                    <p className="font-mono text-[10px] text-slate-500 dark:text-gray-400">
                                        JP {j.jam_ke_mulai}–{j.jam_ke_selesai} ({j.jumlah_jp} JP) · Hadir {j.jumlah_hadir}/{j.total_santri_aktif}
                                    </p>
                                </div>
                                {canEdit && (
                                    <div className="flex items-center gap-1">
                                        <button
                                            type="button"
                                            onClick={() =>
                                                router.get(
                                                    appUrl('/kbm/jurnal'),
                                                    {
                                                        semester_id: selectedSemester?.id,
                                                        kelas_id: activeKelasId,
                                                        kelas_mata_pelajaran_id: activeMapel.id,
                                                        tanggal: j.tanggal,
                                                        edit_jurnal_id: j.id,
                                                    },
                                                    { preserveState: false },
                                                )
                                            }
                                            className="rounded border border-slate-200 bg-white px-2 py-0.5 text-[10px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-300"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => handleDeleteJurnal(j)}
                                            className="rounded border border-rose-200 bg-white px-2 py-0.5 text-[10px] font-semibold text-rose-700 hover:bg-rose-50 dark:border-rose-900/50 dark:bg-[#111827] dark:text-rose-400"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                )}
                            </div>

                            <div className="mt-1.5 space-y-0.5 text-[11px] text-slate-700 dark:text-gray-300">
                                <p>
                                    <span className="font-semibold text-slate-900 dark:text-white">Materi:</span> {j.materi_diajarkan}
                                </p>
                                {j.rencana_pertemuan_berikutnya && (
                                    <p>
                                        <span className="font-semibold text-slate-900 dark:text-white">Rencana:</span> {j.rencana_pertemuan_berikutnya}
                                    </p>
                                )}
                            </div>

                            {j.ketidakhadiran_list.length > 0 && (
                                <div className="mt-1.5 flex flex-wrap gap-1 border-t border-slate-200/70 pt-1.5 dark:border-gray-800">
                                    {j.ketidakhadiran_list.map((kh) => (
                                        <span
                                            key={kh.santri_id}
                                            className="rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] text-slate-700 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-300"
                                        >
                                            {kh.nama_lengkap} ({kh.status}
                                            {kh.status_verifikasi_kesehatan === 'pending' ? ' · pending UKS' : ''})
                                        </span>
                                    ))}
                                </div>
                            )}
                        </div>
                    ))}
                </div>
            )}
        </>
    );

    return (
        <>
            <Head title="Jurnal & Absensi KBM" />

            <ZenithShell
                activeNav="kbm-jurnal"
                user={user}
                periodeLabel={
                    periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum Ada Periode'
                }
            >
                <div className="mx-auto max-w-7xl space-y-2.5">
                    {/* Compact Single-Row Header */}
                    <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div className="min-w-0">
                            <h1 className="text-base font-bold tracking-tight text-slate-900 sm:text-lg dark:text-white">
                                Jurnal Pembelajaran &amp; Absensi KBM
                            </h1>
                            <p className="text-[11px] text-slate-500 dark:text-gray-400">
                                Langkah 1: Catat materi &amp; rencana &rarr; Langkah 2: Absensi <em>Negative Attendance</em> ({aturanJp.jp_per_hari} JP/hari, absen &ge; {aturanJp.ambang_jp_tidak_masuk} JP).
                            </p>
                        </div>
                        <Link
                            href={appUrl(`/kbm/rekap?kelas_id=${activeKelasId ?? ''}`)}
                            className="inline-flex h-8 shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 text-[11px] font-semibold whitespace-nowrap text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200"
                        >
                            Rekap Bulanan &amp; Semester &rarr;
                        </Link>
                    </div>

                    {/* Compact Filter Strip (Periode terkunci otomatis ke semester aktif) */}
                    <section className="rounded-xl border border-slate-200 bg-white p-2.5 dark:border-[#1F2937] dark:bg-[#111827]">
                        <div className="grid grid-cols-1 gap-2 sm:grid-cols-3">
                            <div>
                                <label htmlFor="kj-kelas" className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                    Rombel / Kelas
                                </label>
                                <select
                                    id="kj-kelas"
                                    value={activeKelasId ? String(activeKelasId) : ''}
                                    onChange={(e) => navigateFilter({ kelas_id: e.target.value, kelas_mata_pelajaran_id: '' })}
                                    className="mt-0.5 h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    {kelasOptions.length === 0 ? (
                                        <option value="">Tidak ada rombel</option>
                                    ) : (
                                        kelasOptions.map((k) => (
                                            <option key={k.id} value={String(k.id)}>
                                                {k.nama_kelas} ({k.jenis_kelamin === 'P' ? 'Pi' : 'Pa'})
                                            </option>
                                        ))
                                    )}
                                </select>
                            </div>

                            <div>
                                <label htmlFor="kj-mapel" className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                    Mata Pelajaran
                                </label>
                                <select
                                    id="kj-mapel"
                                    value={activeMapel?.id ? String(activeMapel.id) : ''}
                                    onChange={(e) => navigateFilter({ kelas_mata_pelajaran_id: e.target.value })}
                                    className="mt-0.5 h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    {mapelOptions.length === 0 ? (
                                        <option value="">Belum ada mapel</option>
                                    ) : (
                                        mapelOptions.map((m) => (
                                            <option key={m.id} value={String(m.id)}>
                                                {m.nama} {!m.can_edit ? '[Baca]' : ''}
                                            </option>
                                        ))
                                    )}
                                </select>
                            </div>

                            <div>
                                <label htmlFor="kj-tgl" className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                    Tanggal
                                </label>
                                <input
                                    id="kj-tgl"
                                    type="date"
                                    value={formTanggal}
                                    onChange={(e) => {
                                        setFormTanggal(e.target.value);
                                        navigateFilter({ tanggal: e.target.value });
                                    }}
                                    className="mt-0.5 h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                />
                            </div>
                        </div>

                        {(occupiedSlots.length > 0 || healthBannerAlerts.length > 0 || izinBannerAlerts.length > 0) && (
                            <div className="mt-2 flex flex-wrap items-center justify-between gap-1.5 border-t border-slate-100 pt-2 text-[11px] dark:border-gray-800">
                                {occupiedSlots.length > 0 ? (
                                    <div className="flex flex-wrap items-center gap-1 text-slate-600 dark:text-gray-400">
                                        <span className="font-semibold">JP terisi:</span>
                                        {occupiedSlots.map((slot) => (
                                            <span
                                                key={slot.id}
                                                className="rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5 font-mono text-[10px] dark:border-gray-700 dark:bg-gray-800"
                                            >
                                                JP {slot.jam_ke_mulai}–{slot.jam_ke_selesai} ({slot.mapel})
                                            </span>
                                        ))}
                                    </div>
                                ) : (
                                    <span />
                                )}

                                <div className="flex flex-wrap items-center gap-1.5">
                                    {healthBannerAlerts.length > 0 && (
                                        <button
                                            type="button"
                                            onClick={() => setHealthExpanded((v) => !v)}
                                            className="inline-flex items-center gap-1.5 rounded-full border border-amber-300 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-900 hover:bg-amber-100 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200"
                                        >
                                            <span>Info UKS: {healthBannerAlerts.length} santri sakit/dirawat</span>
                                            <span>{healthExpanded ? '▲' : '▼'}</span>
                                        </button>
                                    )}
                                    {izinBannerAlerts.length > 0 && (
                                        <button
                                            type="button"
                                            onClick={() => setIzinExpanded((v) => !v)}
                                            className="inline-flex items-center gap-1.5 rounded-full border border-sky-300 bg-sky-50 px-2.5 py-0.5 text-[11px] font-semibold text-sky-900 hover:bg-sky-100 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-200"
                                        >
                                            <span>Info Izin: {izinBannerAlerts.length} santri belum kembali</span>
                                            <span>{izinExpanded ? '▲' : '▼'}</span>
                                        </button>
                                    )}
                                </div>
                            </div>
                        )}

                        {healthBannerAlerts.length > 0 && healthExpanded && (
                            <div className="mt-2 rounded-lg border border-amber-200 bg-amber-50/70 px-3 py-2 text-[11px] text-amber-950 dark:border-amber-800 dark:bg-amber-950/30 dark:text-amber-200">
                                <ul className="list-disc space-y-0.5 pl-4">
                                    {healthBannerAlerts.map((alert) => (
                                        <li key={alert.perawatan_id}>
                                            <strong>{alert.nama_lengkap}</strong> ({alert.nis}) — {alert.status_label}
                                            {alert.keluhan_awal ? `: ${alert.keluhan_awal}` : ''}. Otomatis ditandai Sakit di absensi.
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        )}

                        {izinBannerAlerts.length > 0 && izinExpanded && (
                            <div className="mt-2 rounded-lg border border-sky-200 bg-sky-50/70 px-3 py-2 text-[11px] text-sky-950 dark:border-sky-800 dark:bg-sky-950/30 dark:text-sky-200">
                                <ul className="list-disc space-y-0.5 pl-4">
                                    {izinBannerAlerts.map((alert) => (
                                        <li key={alert.perizinan_id}>
                                            <strong>{alert.nama_lengkap}</strong> ({alert.nis}) — {alert.jenis_label} ({alert.status_label}
                                            {alert.estimasi_label ? `, est. kembali ${alert.estimasi_label}` : ''})
                                            {alert.keperluan ? `: ${alert.keperluan}` : ''}. Otomatis ditandai Izin di absensi.
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        )}
                    </section>

                    {errorMessages.length > 0 && (
                        <div role="alert" className="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-900 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-200">
                            {errorMessages.map((msg, i) => (
                                <p key={i}>{msg}</p>
                            ))}
                        </div>
                    )}

                    {jurnalWarning && (
                        <div role="alert" className="rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2 text-xs font-medium text-amber-900 dark:border-amber-800 dark:bg-amber-950/30 dark:text-amber-200">
                            {jurnalWarning}
                        </div>
                    )}

                    {!activeMapel ? (
                        <div className="rounded-xl border border-slate-200 bg-white p-8 text-center text-xs text-slate-500 dark:border-[#1F2937] dark:bg-[#111827] dark:text-gray-400">
                            Anda belum memiliki mata pelajaran pengampuan pada rombel/periode ini.
                        </div>
                    ) : (
                        <div className="grid grid-cols-1 gap-4 lg:grid-cols-12">
                            {/* Main 2-Step Workspace (Tab 1: Jurnal -> Tab 2: Absensi, plus Tab Riwayat on mobile) */}
                            <form
                                onSubmit={handleSubmit}
                                className="overflow-hidden rounded-xl border border-slate-200 bg-white lg:col-span-8 dark:border-[#1F2937] dark:bg-[#111827]"
                            >
                                {/* Stepper Tabs Bar */}
                                <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50/70 px-3 py-2 dark:border-gray-800 dark:bg-[#0B0F17]/70">
                                    <div className="flex flex-wrap items-center gap-1">
                                        <button
                                            type="button"
                                            onClick={() => {
                                                setJurnalWarning('');
                                                setActiveTab('jurnal');
                                            }}
                                            className={`inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold transition-colors ${
                                                activeTab === 'jurnal'
                                                    ? 'bg-[#0B1713] text-white dark:bg-emerald-500 dark:text-slate-950'
                                                    : 'text-slate-600 hover:bg-slate-200/70 dark:text-gray-300 dark:hover:bg-gray-800'
                                            }`}
                                        >
                                            <span>1. Isi Jurnal</span>
                                            {isJurnalFilled && (
                                                <span className="rounded-full bg-emerald-500/20 px-1.5 text-[10px] text-emerald-300 dark:bg-slate-950/20 dark:text-slate-950">
                                                    ✓
                                                </span>
                                            )}
                                        </button>

                                        <button
                                            type="button"
                                            onClick={handleGoToAbsensi}
                                            className={`inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold transition-colors ${
                                                activeTab === 'absensi'
                                                    ? 'bg-[#0B1713] text-white dark:bg-emerald-500 dark:text-slate-950'
                                                    : isJurnalFilled
                                                      ? 'text-slate-700 hover:bg-slate-200/70 dark:text-gray-200 dark:hover:bg-gray-800'
                                                      : 'cursor-not-allowed text-slate-400 dark:text-gray-600'
                                            }`}
                                        >
                                            <span>2. Absensi Santri</span>
                                            {!isJurnalFilled && <span className="text-[10px]">(Isi Jurnal dulu)</span>}
                                            {isJurnalFilled && (
                                                <span className="font-mono text-[10px] opacity-80">
                                                    ({summaryLive.hadir}/{summaryLive.total})
                                                </span>
                                            )}
                                        </button>

                                        <button
                                            type="button"
                                            onClick={() => setActiveTab('riwayat')}
                                            className={`inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-semibold transition-colors lg:hidden ${
                                                activeTab === 'riwayat'
                                                    ? 'bg-[#0B1713] text-white dark:bg-emerald-500 dark:text-slate-950'
                                                    : 'text-slate-600 hover:bg-slate-200/70 dark:text-gray-300 dark:hover:bg-gray-800'
                                            }`}
                                        >
                                            Riwayat ({recentJurnals.length})
                                        </button>
                                    </div>

                                    {editingJurnal && (
                                        <button
                                            type="button"
                                            onClick={() => navigateFilter({})}
                                            className="rounded border border-slate-300 bg-white px-2 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-300"
                                        >
                                            Batal Edit #{editingJurnal.pertemuan_ke}
                                        </button>
                                    )}
                                </div>

                                {!canEdit && activeTab !== 'riwayat' && (
                                    <div className="border-b border-amber-200 bg-amber-50 px-3.5 py-2 text-xs text-amber-800 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-300">
                                        Mode baca saja — hanya pengampu mapel atau Super Admin yang dapat menyimpan jurnal &amp; absensi.
                                    </div>
                                )}

                                {/* TAB 1: ISI JURNAL */}
                                <div className={activeTab === 'jurnal' ? 'space-y-3 p-3.5' : 'hidden'}>
                                    <div className="flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <span className="font-semibold text-slate-800 dark:text-white">
                                            {editingJurnal ? `Edit Pertemuan #${editingJurnal.pertemuan_ke}` : activeMapel.nama}
                                        </span>
                                        <span className="text-[11px] text-slate-500 dark:text-gray-400">
                                            Pengampu: {activeMapel.pengampu}
                                        </span>
                                    </div>

                                    <div className="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                                        <div>
                                            <label htmlFor="kj-pert" className="block text-[11px] font-medium text-slate-700 dark:text-gray-300">
                                                Pertemuan Ke-
                                            </label>
                                            <input
                                                id="kj-pert"
                                                type="number"
                                                min={1}
                                                disabled={!canEdit}
                                                value={pertemuanKe}
                                                onChange={(e) => setPertemuanKe(e.target.value)}
                                                className="mt-0.5 h-8 w-full rounded-lg border border-slate-200 bg-white px-2 font-mono text-xs disabled:bg-slate-100 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                            />
                                        </div>
                                        <div>
                                            <label htmlFor="kj-jm" className="block text-[11px] font-medium text-slate-700 dark:text-gray-300">
                                                Jam Mulai
                                            </label>
                                            <input
                                                id="kj-jm"
                                                type="number"
                                                min={1}
                                                max={12}
                                                disabled={!canEdit}
                                                value={jamMulai}
                                                onChange={(e) => {
                                                    const val = Number(e.target.value);
                                                    setJamMulai(val);
                                                    if (Number(jamSelesai) < val) setJamSelesai(val);
                                                }}
                                                className="mt-0.5 h-8 w-full rounded-lg border border-slate-200 bg-white px-2 font-mono text-xs disabled:bg-slate-100 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                            />
                                        </div>
                                        <div>
                                            <label htmlFor="kj-js" className="block text-[11px] font-medium text-slate-700 dark:text-gray-300">
                                                Jam Selesai ({jumlahJpPreview} JP)
                                            </label>
                                            <input
                                                id="kj-js"
                                                type="number"
                                                min={jamMulai}
                                                max={12}
                                                disabled={!canEdit}
                                                value={jamSelesai}
                                                onChange={(e) => setJamSelesai(e.target.value)}
                                                className="mt-0.5 h-8 w-full rounded-lg border border-slate-200 bg-white px-2 font-mono text-xs disabled:bg-slate-100 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                            />
                                        </div>
                                        <div>
                                            <label htmlFor="kj-st" className="block text-[11px] font-medium text-slate-700 dark:text-gray-300">
                                                Status
                                            </label>
                                            <select
                                                id="kj-st"
                                                disabled={!canEdit}
                                                value={statusPertemuan}
                                                onChange={(e) => setStatusPertemuan(e.target.value)}
                                                className="mt-0.5 h-8 w-full rounded-lg border border-slate-200 bg-white px-2 text-xs disabled:bg-slate-100 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                            >
                                                <option value="terlaksana">Terlaksana</option>
                                                <option value="diganti">Jam Pengganti</option>
                                                <option value="kosong">Kelas Kosong</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                        <div>
                                            <label htmlFor="kj-materi" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                                Catatan Materi yang Telah Diajarkan <span className="text-rose-600">*</span>
                                            </label>
                                            <textarea
                                                id="kj-materi"
                                                rows={3}
                                                required
                                                disabled={!canEdit}
                                                placeholder="Tuliskan bab/pokok bahasan materi yang diajarkan..."
                                                value={materiDiajarkan}
                                                onChange={(e) => {
                                                    setMateriDiajarkan(e.target.value);
                                                    if (jurnalWarning) setJurnalWarning('');
                                                }}
                                                className="mt-1 w-full rounded-lg border border-slate-200 bg-white p-2 text-xs disabled:bg-slate-100 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                            />
                                        </div>
                                        <div>
                                            <label htmlFor="kj-rencana" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                                Rencana Pertemuan Selanjutnya
                                            </label>
                                            <textarea
                                                id="kj-rencana"
                                                rows={3}
                                                disabled={!canEdit}
                                                placeholder="Tuliskan rencana materi atau latihan pertemuan berikutnya..."
                                                value={rencanaBerikutnya}
                                                onChange={(e) => setRencanaBerikutnya(e.target.value)}
                                                className="mt-1 w-full rounded-lg border border-slate-200 bg-white p-2 text-xs disabled:bg-slate-100 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                            />
                                        </div>
                                    </div>

                                    <div>
                                        <label htmlFor="kj-cat" className="block text-[11px] font-medium text-slate-700 dark:text-gray-300">
                                            Catatan Tambahan (Opsional)
                                        </label>
                                        <input
                                            id="kj-cat"
                                            type="text"
                                            disabled={!canEdit}
                                            placeholder="Catatan suasana kelas atau tugas..."
                                            value={catatanKbm}
                                            onChange={(e) => setCatatanKbm(e.target.value)}
                                            className="mt-0.5 h-8 w-full rounded-lg border border-slate-200 bg-white px-2.5 text-xs disabled:bg-slate-100 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                        />
                                    </div>

                                    <div className="flex items-center justify-between gap-2 border-t border-slate-100 pt-2.5 dark:border-gray-800">
                                        <span className="text-[11px] text-slate-500 dark:text-gray-400">
                                            {isJurnalFilled
                                                ? 'Jurnal siap. Lanjut ke tab Absensi untuk menandai kehadiran santri.'
                                                : 'Isi materi yang diajarkan untuk membuka tab Absensi.'}
                                        </span>
                                        <button
                                            type="button"
                                            onClick={handleGoToAbsensi}
                                            className="inline-flex h-9 shrink-0 items-center rounded-lg bg-[#0B1713] px-4 text-xs font-semibold text-white hover:bg-[#162C24] dark:bg-emerald-500 dark:text-slate-950"
                                        >
                                            Lanjut ke Absensi &rarr;
                                        </button>
                                    </div>
                                </div>

                                {/* TAB 2: ABSENSI SANTRI (NEGATIVE ATTENDANCE) */}
                                <div className={activeTab === 'absensi' ? 'space-y-2.5 p-3.5' : 'hidden'}>
                                    {/* Mini summary of Jurnal from Step 1 */}
                                    <div className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-emerald-200 bg-emerald-50/60 px-3 py-1.5 text-[11px] text-emerald-950 dark:border-emerald-900/50 dark:bg-emerald-950/20 dark:text-emerald-200">
                                        <p className="truncate">
                                            <strong>Pertemuan #{pertemuanKe}</strong> ({formTanggal}, JP {jamMulai}–{jamSelesai}) ·{' '}
                                            <span className="opacity-85">{materiDiajarkan}</span>
                                        </p>
                                        <button
                                            type="button"
                                            onClick={() => setActiveTab('jurnal')}
                                            className="shrink-0 font-semibold text-emerald-800 underline dark:text-emerald-300"
                                        >
                                            Ubah Jurnal
                                        </button>
                                    </div>

                                    {healthBannerAlerts.length > 0 && (
                                        <div className="rounded-lg border border-amber-300 bg-amber-50/90 px-3 py-2 text-[11px] text-amber-950 dark:border-amber-800 dark:bg-amber-950/30 dark:text-amber-200">
                                            <strong>Info UKS:</strong>{' '}
                                            {healthBannerAlerts.map((a) => `${a.nama_lengkap} (${a.status_label})`).join(', ')} otomatis ditandai Sakit.
                                        </div>
                                    )}

                                    {izinBannerAlerts.length > 0 && (
                                        <div className="rounded-lg border border-sky-300 bg-sky-50/90 px-3 py-2 text-[11px] text-sky-950 dark:border-sky-800 dark:bg-sky-950/30 dark:text-sky-200">
                                            <strong>Info Izin Pondok:</strong>{' '}
                                            {izinBannerAlerts
                                                .map((a) => `${a.nama_lengkap} (${a.status_label}${a.keperluan ? ` · ${a.keperluan}` : ''})`)
                                                .join(', ')}{' '}
                                            otomatis ditandai Izin.
                                        </div>
                                    )}

                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <div className="flex flex-wrap items-center gap-1 font-mono text-[10px] font-semibold">
                                            <span className="rounded bg-emerald-50 px-1.5 py-0.5 text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
                                                H:{summaryLive.hadir}/{summaryLive.total}
                                            </span>
                                            <span className="rounded bg-amber-50 px-1.5 py-0.5 text-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                                                S:{summaryLive.sakit}
                                            </span>
                                            <span className="rounded bg-sky-50 px-1.5 py-0.5 text-sky-800 dark:bg-sky-950/40 dark:text-sky-300">
                                                I:{summaryLive.izin}
                                            </span>
                                            <span className="rounded bg-rose-50 px-1.5 py-0.5 text-rose-800 dark:bg-rose-950/40 dark:text-rose-300">
                                                A:{summaryLive.alpa}
                                            </span>
                                            <span className="rounded bg-orange-50 px-1.5 py-0.5 text-orange-800 dark:bg-orange-950/40 dark:text-orange-300">
                                                T:{summaryLive.terlambat}
                                            </span>
                                        </div>

                                        <div className="flex items-center gap-1.5">
                                            <input
                                                type="search"
                                                placeholder="Cari santri..."
                                                value={searchSantri}
                                                onChange={(e) => setSearchSantri(e.target.value)}
                                                className="h-8 w-36 rounded-lg border border-slate-200 bg-slate-50 px-2 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                            />
                                            {canEdit && (
                                                <button
                                                    type="button"
                                                    onClick={setAllPresent}
                                                    className="h-8 rounded-lg border border-emerald-300 bg-emerald-50 px-2.5 text-[11px] font-semibold whitespace-nowrap text-emerald-800 hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300"
                                                >
                                                    Semua Hadir
                                                </button>
                                            )}
                                        </div>
                                    </div>

                                    {filteredRoster.length === 0 ? (
                                        <p className="py-6 text-center text-xs text-slate-400">
                                            Belum ada santri aktif pada rombel ini.
                                        </p>
                                    ) : (
                                        <div className="max-h-[54vh] divide-y divide-slate-100 overflow-y-auto rounded-lg border border-slate-200 dark:divide-gray-800 dark:border-gray-800">
                                            {filteredRoster.map((row) => {
                                                const healthBadge =
                                                    row.status === 'sakit' && row.status_verifikasi_kesehatan
                                                        ? HEALTH_VERIF_BADGE[row.status_verifikasi_kesehatan]
                                                        : null;

                                                return (
                                                    <div key={row.santri_id} className="space-y-1.5 px-3 py-2">
                                                        <div className="flex flex-col gap-1.5 sm:flex-row sm:items-center sm:justify-between">
                                                            <div className="flex min-w-0 flex-wrap items-center gap-1.5">
                                                                <span className="font-mono text-[10px] text-slate-400">{row.no}.</span>
                                                                <span className="truncate text-xs font-semibold text-slate-900 dark:text-white">
                                                                    {row.nama_lengkap}
                                                                </span>
                                                                <span className="font-mono text-[10px] text-slate-400">({row.nis})</span>
                                                                {row.approved_health && (
                                                                    <span className="rounded-full border border-emerald-200 bg-emerald-50 px-1.5 py-0.5 text-[9px] font-semibold text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
                                                                        {row.approved_health.status_label}
                                                                    </span>
                                                                )}
                                                                {!row.approved_health && row.pending_health && (
                                                                    <span className="rounded-full border border-amber-200 bg-amber-50 px-1.5 py-0.5 text-[9px] font-semibold text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                                                                        Pending UKS
                                                                    </span>
                                                                )}
                                                                {healthBadge && !row.approved_health && !row.pending_health && (
                                                                    <span className={`rounded-full border px-1.5 py-0.5 text-[9px] font-semibold ${healthBadge.cls}`}>
                                                                        {healthBadge.label}
                                                                    </span>
                                                                )}
                                                                {row.active_izin && (
                                                                    <span
                                                                        className={`rounded-full border px-1.5 py-0.5 text-[9px] font-semibold ${
                                                                            row.active_izin.is_overdue
                                                                                ? 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300'
                                                                                : 'border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300'
                                                                        }`}
                                                                    >
                                                                        {row.active_izin.is_overdue ? 'Izin · Lewat Estimasi' : 'Sedang Izin'}
                                                                    </span>
                                                                )}
                                                            </div>

                                                            <div className="flex flex-wrap items-center gap-1">
                                                                {STATUS_OPTIONS.map((opt) => {
                                                                    const active = row.status === opt.key;
                                                                    return (
                                                                        <button
                                                                            key={opt.key}
                                                                            type="button"
                                                                            disabled={!canEdit}
                                                                            onClick={() => setSantriStatus(row.santri_id, opt.key)}
                                                                            className={`rounded-md border px-2 py-1 text-[11px] font-semibold transition-colors disabled:opacity-60 ${
                                                                                active
                                                                                    ? opt.activeClass
                                                                                    : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-300'
                                                                            }`}
                                                                        >
                                                                            <span className="sm:hidden">{opt.shortLabel}</span>
                                                                            <span className="hidden sm:inline">{opt.label}</span>
                                                                        </button>
                                                                    );
                                                                })}
                                                            </div>
                                                        </div>

                                                        {row.status !== 'hadir' && (
                                                            <input
                                                                type="text"
                                                                disabled={!canEdit}
                                                                placeholder={
                                                                    row.status === 'sakit'
                                                                        ? 'Keluhan sakit (otomatis masuk antrean UKS jika belum tercatat)...'
                                                                        : 'Keterangan izin / alpa / terlambat...'
                                                                }
                                                                value={row.keterangan}
                                                                onChange={(e) => setSantriKeterangan(row.santri_id, e.target.value)}
                                                                className="h-7 w-full rounded border border-slate-200 bg-slate-50 px-2 text-[11px] dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                            />
                                                        )}
                                                    </div>
                                                );
                                            })}
                                        </div>
                                    )}

                                    <div className="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-2.5 dark:border-gray-800">
                                        <button
                                            type="button"
                                            onClick={() => setActiveTab('jurnal')}
                                            className="inline-flex h-9 items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200"
                                        >
                                            &larr; Kembali ke Jurnal
                                        </button>

                                        {canEdit && (
                                            <button
                                                type="submit"
                                                disabled={saving}
                                                className="inline-flex h-9 items-center justify-center rounded-lg bg-[#0B1713] px-4 text-xs font-semibold text-white hover:bg-[#162C24] disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950"
                                            >
                                                {saving
                                                    ? 'Menyimpan...'
                                                    : editingJurnal
                                                      ? 'Perbarui Jurnal & Absensi'
                                                      : 'Simpan Jurnal & Absensi'}
                                            </button>
                                        )}
                                    </div>
                                </div>

                                {/* TAB 3 (Mobile Only < lg): Riwayat Pertemuan */}
                                <div className={activeTab === 'riwayat' ? 'p-3.5 lg:hidden' : 'hidden'}>
                                    {renderHistoryList()}
                                </div>
                            </form>

                            {/* Desktop Side Panel (lg+): Riwayat Pertemuan */}
                            <aside className="hidden space-y-2.5 rounded-xl border border-slate-200 bg-white p-3.5 lg:col-span-4 lg:block dark:border-[#1F2937] dark:bg-[#111827]">
                                <div>
                                    <h2 className="text-sm font-bold text-slate-900 dark:text-white">
                                        Riwayat Pertemuan ({recentJurnals.length})
                                    </h2>
                                    <p className="text-[11px] text-slate-500 dark:text-gray-400">
                                        Referensi materi &amp; rencana pertemuan sebelumnya.
                                    </p>
                                </div>
                                {renderHistoryList()}
                            </aside>
                        </div>
                    )}
                </div>
            </ZenithShell>
        </>
    );
}
