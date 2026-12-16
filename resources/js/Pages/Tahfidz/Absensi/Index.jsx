// resources/js/Pages/Tahfidz/Absensi/Index.jsx
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import ZenithShell from '../../../Components/ZenithShell';
import { appUrl } from '../../../lib/url';

const STATUS_OPTIONS = [
    { key: 'hadir', label: 'Hadir', activeClass: 'bg-emerald-600 text-white border-emerald-600' },
    { key: 'sakit', label: 'Sakit', activeClass: 'bg-amber-500 text-white border-amber-500' },
    { key: 'izin', label: 'Izin', activeClass: 'bg-sky-600 text-white border-sky-600' },
    { key: 'alpa', label: 'Alpa', activeClass: 'bg-rose-600 text-white border-rose-600' },
    { key: 'terlambat', label: 'Terlambat', activeClass: 'bg-orange-500 text-white border-orange-500' },
];

export default function TahfidzAbsensiIndex({
    periodeAktif = null,
    selectedSemester = null,
    halaqahOptions = [],
    activeHalaqahId = null,
    sesiOptions = [],
    selectedBulan = 7,
    selectedTahun = 2025,
    tanggal = '',
    waktuSesi = 'subuh',
    dailyRoster = [],
    activeSesiRecord = null,
    recentSessions = [],
    aturanAbsensi = {},
}) {
    const { auth } = usePage().props;
    const user = auth?.user;

    const [rosterState, setRosterState] = useState(() =>
        dailyRoster.map((r) => ({
            ...r,
            status: r.status || 'hadir',
            keterangan: r.keterangan || '',
        })),
    );
    const [catatanSesi, setCatatanSesi] = useState(activeSesiRecord?.catatan_sesi || '');
    const [savingSesi, setSavingSesi] = useState(false);
    const [syncingRaport, setSyncingRaport] = useState(false);

    useEffect(() => {
        setRosterState(
            dailyRoster.map((r) => ({
                ...r,
                status: r.status || 'hadir',
                keterangan: r.keterangan || '',
            })),
        );
        setCatatanSesi(activeSesiRecord?.catatan_sesi || '');
    }, [dailyRoster, activeSesiRecord]);

    const activeHalaqah = useMemo(
        () => halaqahOptions.find((h) => Number(h.id) === Number(activeHalaqahId)) ?? halaqahOptions[0] ?? null,
        [halaqahOptions, activeHalaqahId],
    );

    const activeSesiLabel = useMemo(
        () => sesiOptions.find((s) => s.kode === waktuSesi)?.label ?? waktuSesi,
        [sesiOptions, waktuSesi],
    );

    const applyFilter = (overrides = {}) => {
        router.get(
            appUrl('/tahfidz/absensi'),
            {
                semester_id: selectedSemester?.id,
                halaqah_id: overrides.halaqah_id !== undefined ? overrides.halaqah_id : (activeHalaqahId || ''),
                tanggal: overrides.tanggal ?? tanggal,
                waktu_sesi: overrides.waktu_sesi ?? waktuSesi,
                bulan: selectedBulan,
                tahun: selectedTahun,
            },
            {
                preserveState: true,
                preserveScroll: true,
            },
        );
    };

    const summaryLive = useMemo(() => {
        const total = rosterState.length;
        const sakit = rosterState.filter((r) => r.status === 'sakit').length;
        const izin = rosterState.filter((r) => r.status === 'izin').length;
        const alpa = rosterState.filter((r) => r.status === 'alpa').length;
        const terlambat = rosterState.filter((r) => r.status === 'terlambat').length;
        const tidakHadir = sakit + izin + alpa + (aturanAbsensi.terlambat_dihitung_hadir ? 0 : terlambat);
        const hadir = Math.max(0, total - tidakHadir);
        return { total, hadir, sakit, izin, alpa, terlambat };
    }, [rosterState, aturanAbsensi.terlambat_dihitung_hadir]);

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

    const submitSesi = (forceAllPresent = false) => {
        if (!selectedSemester || !activeHalaqahId) return;

        const nextRoster = forceAllPresent
            ? rosterState.map((r) => ({ ...r, status: 'hadir', keterangan: '' }))
            : rosterState;

        if (forceAllPresent) {
            setRosterState(nextRoster);
        }

        const exceptions = nextRoster
            .filter((r) => r.status !== 'hadir')
            .map((r) => ({
                santri_id: r.santri_id,
                status: r.status,
                keterangan: r.keterangan || null,
            }));

        router.post(
            appUrl('/tahfidz/absensi/sesi'),
            {
                semester_id: selectedSemester.id,
                halaqah_id: activeHalaqahId,
                tanggal,
                waktu_sesi: waktuSesi,
                catatan_sesi: catatanSesi,
                exceptions,
            },
            {
                preserveScroll: true,
                onStart: () => setSavingSesi(true),
                onFinish: () => setSavingSesi(false),
            },
        );
    };

    const handleSyncRaport = () => {
        if (!selectedSemester || !activeHalaqahId) return;
        const parsedDate = tanggal ? new Date(`${tanggal}T00:00:00`) : new Date();
        const bulanSync = parsedDate.getMonth() + 1;
        const tahunSync = parsedDate.getFullYear();

        router.post(
            appUrl('/tahfidz/absensi/sync-raport'),
            {
                semester_id: selectedSemester.id,
                halaqah_id: activeHalaqahId,
                bulan: bulanSync,
                tahun: tahunSync,
            },
            {
                preserveScroll: true,
                onStart: () => setSyncingRaport(true),
                onFinish: () => setSyncingRaport(false),
            },
        );
    };

    return (
        <>
            <Head title="Absensi Halaqah Tahfidz" />

            <ZenithShell
                activeNav="tahfidz-absensi"
                user={user}
                periodeLabel={periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum diatur'}
            >
                <div className="mx-auto max-w-7xl space-y-4">
                    {/* Header */}
                    <div className="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
                        <div className="min-w-0">
                            <h1 className="text-lg font-bold tracking-tight text-slate-900 sm:text-xl dark:text-white">
                                Absensi Halaqah (Negative Attendance)
                            </h1>
                            <p className="mt-0.5 hidden text-xs text-slate-500 sm:block dark:text-gray-400">
                                Seluruh santri berstatus hadir secara default. Tandai hanya santri yang berhalangan atau terlambat.
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            {activeHalaqah && (
                                <>
                                    <button
                                        type="button"
                                        disabled={syncingRaport || selectedSemester?.is_locked}
                                        onClick={handleSyncRaport}
                                        className="inline-flex h-8 items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200"
                                    >
                                        {syncingRaport ? 'Menyinkronkan...' : 'Sinkronkan ke Rekap Bulanan'}
                                    </button>
                                    <Link
                                        href={appUrl(`/tahfidz/setoran?tab=kehadiran&halaqah_id=${activeHalaqah.id}&semester_id=${selectedSemester?.id ?? ''}`)}
                                        className="inline-flex h-8 items-center rounded-lg border border-emerald-200 bg-emerald-50 px-3 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300"
                                    >
                                        Lihat Rekap Kehadiran →
                                    </Link>
                                </>
                            )}
                        </div>
                    </div>

                    {/* Bar Pemilihan Halaqah (Dropdown hanya jika > 1 kelas), Tanggal & Sesi Otomatis */}
                    <div className="rounded-lg border border-slate-200 bg-white p-3 dark:border-[#1F2937] dark:bg-[#111827]">
                        <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                            <div>
                                <label className="block text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                                    Halaqah Diampu ({halaqahOptions.length})
                                </label>
                                {halaqahOptions.length > 1 ? (
                                    <select
                                        value={activeHalaqahId || ''}
                                        onChange={(e) => applyFilter({ halaqah_id: e.target.value })}
                                        className="mt-1 h-9 w-full rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                    >
                                        {halaqahOptions.map((h) => (
                                            <option key={h.id} value={h.id}>
                                                [{h.mustawa_romawi}] {h.nama_halaqah} ({h.anggota_count} santri)
                                            </option>
                                        ))}
                                    </select>
                                ) : (
                                    <div className="mt-1 flex h-9 items-center rounded-lg border border-slate-200 bg-slate-50 px-3 text-xs font-semibold text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white">
                                        {activeHalaqah
                                            ? `[${activeHalaqah.mustawa_romawi}] ${activeHalaqah.nama_halaqah} (${activeHalaqah.anggota_count} santri)`
                                            : 'Belum ada halaqah yang dibina'}
                                    </div>
                                )}
                            </div>

                            <div>
                                <label className="block text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                                    Tanggal Sesi
                                </label>
                                <input
                                    type="date"
                                    value={tanggal}
                                    onChange={(e) => applyFilter({ tanggal: e.target.value })}
                                    className="mt-1 h-9 w-full rounded-lg border border-slate-200 bg-white px-2.5 font-mono text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                />
                            </div>

                            <div>
                                <label className="block text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                                    Sesi Halaqah
                                </label>
                                <select
                                    value={waktuSesi}
                                    onChange={(e) => applyFilter({ waktu_sesi: e.target.value })}
                                    className="mt-1 h-9 w-full rounded-lg border border-slate-200 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                >
                                    {sesiOptions.map((s) => (
                                        <option key={s.kode} value={s.kode}>
                                            {s.label}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        </div>
                    </div>

                    {/* Workspace Absensi Harian */}
                    <div className="grid grid-cols-1 gap-4 lg:grid-cols-12">
                        <div className="space-y-3 lg:col-span-8">
                            {rosterState.length === 0 ? (
                                <div className="rounded-lg border border-slate-200 bg-white p-6 text-center text-xs text-slate-500 dark:border-[#1F2937] dark:bg-[#111827]">
                                    Belum ada anggota aktif pada halaqah ini atau Anda belum ditugaskan sebagai pembimbing halaqah.
                                </div>
                            ) : (
                                <>
                                    {/* Action & Status Bar */}
                                    <div className="flex flex-col gap-2.5 rounded-lg border border-slate-200 bg-white p-3 sm:flex-row sm:items-center sm:justify-between dark:border-[#1F2937] dark:bg-[#111827]">
                                        <div className="flex flex-wrap items-center gap-1.5 text-[11px]">
                                            <span className={`rounded px-2 py-0.5 font-semibold ${activeSesiRecord ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300'}`}>
                                                {activeSesiRecord ? `${activeSesiLabel} · Tersimpan` : `${activeSesiLabel} · Belum Dicatat`}
                                            </span>
                                            <span className="font-mono text-slate-600 dark:text-gray-300">
                                                H: <strong>{summaryLive.hadir}</strong> · S: <strong>{summaryLive.sakit}</strong> · I: <strong>{summaryLive.izin}</strong> · A: <strong>{summaryLive.alpa}</strong> · T: <strong>{summaryLive.terlambat}</strong>
                                            </span>
                                        </div>

                                        <div className="flex flex-wrap items-center gap-2">
                                            <button
                                                type="button"
                                                disabled={savingSesi || selectedSemester?.is_locked}
                                                onClick={() => submitSesi(true)}
                                                className="h-8 rounded border border-emerald-600 bg-emerald-50 px-3 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 disabled:opacity-50 dark:bg-emerald-950/40 dark:text-emerald-300"
                                            >
                                                Semua Hadir &amp; Simpan
                                            </button>
                                            <button
                                                type="button"
                                                disabled={savingSesi || selectedSemester?.is_locked}
                                                onClick={() => submitSesi(false)}
                                                className="h-8 rounded bg-[#059669] px-3.5 text-xs font-semibold text-white hover:bg-[#047857] disabled:opacity-50"
                                            >
                                                {savingSesi ? 'Menyimpan...' : 'Simpan Sesi Absensi'}
                                            </button>
                                        </div>
                                    </div>

                                    {/* Catatan Sesi */}
                                    <div className="rounded-lg border border-slate-200 bg-white p-3 dark:border-[#1F2937] dark:bg-[#111827]">
                                        <label className="block text-[11px] font-medium text-slate-600 dark:text-gray-300">
                                            Catatan Sesi (Opsional)
                                        </label>
                                        <input
                                            type="text"
                                            placeholder="Contoh: Halaqah berjalan lancar, 1 santri izin keperluan keluarga."
                                            value={catatanSesi}
                                            onChange={(e) => setCatatanSesi(e.target.value)}
                                            className="mt-1 h-8 w-full rounded border border-slate-200 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                        />
                                    </div>

                                    {/* Mobile Compact Cards (< md) */}
                                    <div className="space-y-2 md:hidden">
                                        {rosterState.map((row) => (
                                            <div key={row.santri_id} className="space-y-2 rounded-lg border border-slate-200 bg-white p-2.5 dark:border-[#1F2937] dark:bg-[#111827]">
                                                <div className="flex items-center justify-between gap-2">
                                                    <div className="min-w-0 truncate text-xs font-semibold text-slate-900 dark:text-white">
                                                        {row.no}. {row.nama_lengkap}
                                                    </div>
                                                    <span className="shrink-0 font-mono text-[10px] text-slate-400">
                                                        {row.nis}
                                                    </span>
                                                </div>
                                                <div className="grid grid-cols-5 gap-1">
                                                    {STATUS_OPTIONS.map((opt) => (
                                                        <button
                                                            key={opt.key}
                                                            type="button"
                                                            onClick={() => setSantriStatus(row.santri_id, opt.key)}
                                                            className={`rounded border py-1 text-center text-[10px] font-semibold transition-colors ${
                                                                row.status === opt.key
                                                                    ? opt.activeClass
                                                                    : 'border-slate-200 bg-white text-slate-600 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-300'
                                                            }`}
                                                        >
                                                            {opt.label}
                                                        </button>
                                                    ))}
                                                </div>
                                                {row.status !== 'hadir' && (
                                                    <input
                                                        type="text"
                                                        placeholder={`Keterangan ${row.status}...`}
                                                        value={row.keterangan}
                                                        onChange={(e) => setSantriKeterangan(row.santri_id, e.target.value)}
                                                        className="h-8 w-full rounded border border-slate-200 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                    />
                                                )}
                                            </div>
                                        ))}
                                    </div>

                                    {/* Desktop / HD Table (>= md) */}
                                    <div className="hidden overflow-hidden rounded-lg border border-slate-200 bg-white md:block dark:border-[#1F2937] dark:bg-[#111827]">
                                        <div className="overflow-x-auto">
                                            <table className="w-full text-left text-xs">
                                                <thead className="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#0B0F17] dark:text-gray-400">
                                                    <tr className="border-b border-slate-200 dark:border-gray-800">
                                                        <th className="w-10 px-3 py-2.5 text-center">No</th>
                                                        <th className="px-3.5 py-2.5">Santri / NIS</th>
                                                        <th className="px-3.5 py-2.5">Status Kehadiran (Default Hadir)</th>
                                                        <th className="px-3.5 py-2.5">Keterangan Pengecualian</th>
                                                    </tr>
                                                </thead>
                                                <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                                    {rosterState.map((row) => (
                                                        <tr key={row.santri_id} className={row.status !== 'hadir' ? 'bg-amber-50/40 dark:bg-amber-950/10' : ''}>
                                                            <td className="px-3 py-2 text-center font-mono text-slate-400">{row.no}</td>
                                                            <td className="px-3.5 py-2">
                                                                <div className="font-semibold text-slate-900 dark:text-white">{row.nama_lengkap}</div>
                                                                <div className="font-mono text-[10px] text-slate-400">
                                                                    NIS {row.nis} · {row.kelas_label}
                                                                </div>
                                                            </td>
                                                            <td className="px-3.5 py-2">
                                                                <div className="flex flex-wrap gap-1">
                                                                    {STATUS_OPTIONS.map((opt) => (
                                                                        <button
                                                                            key={opt.key}
                                                                            type="button"
                                                                            onClick={() => setSantriStatus(row.santri_id, opt.key)}
                                                                            className={`rounded border px-2 py-1 text-[11px] font-semibold transition-colors ${
                                                                                row.status === opt.key
                                                                                    ? opt.activeClass
                                                                                    : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-300'
                                                                            }`}
                                                                        >
                                                                            {opt.label}
                                                                        </button>
                                                                    ))}
                                                                </div>
                                                            </td>
                                                            <td className="px-3.5 py-2">
                                                                {row.status === 'hadir' ? (
                                                                    <span className="text-[11px] text-slate-400">-</span>
                                                                ) : (
                                                                    <input
                                                                        type="text"
                                                                        placeholder={`Alasan ${row.status}...`}
                                                                        value={row.keterangan}
                                                                        onChange={(e) => setSantriKeterangan(row.santri_id, e.target.value)}
                                                                        className="h-8 w-full min-w-44 rounded border border-slate-200 bg-white px-2 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                                    />
                                                                )}
                                                            </td>
                                                        </tr>
                                                    ))}
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </>
                            )}
                        </div>

                        {/* Riwayat 15 Sesi Terakhir */}
                        <aside className="rounded-lg border border-slate-200 bg-white p-3.5 lg:col-span-4 dark:border-[#1F2937] dark:bg-[#111827]">
                            <h2 className="border-b border-slate-100 pb-2 text-xs font-semibold uppercase tracking-wider text-slate-600 dark:border-gray-800 dark:text-gray-300">
                                Riwayat Sesi Terakhir
                            </h2>
                            {recentSessions.length === 0 ? (
                                <p className="py-4 text-center text-xs text-slate-400">
                                    Belum ada riwayat sesi pada semester ini.
                                </p>
                            ) : (
                                <div className="mt-2 divide-y divide-slate-100 dark:divide-gray-800">
                                    {recentSessions.map((s) => {
                                        const sesiLabel = sesiOptions.find((o) => o.kode === s.waktu_sesi)?.label || s.waktu_sesi;
                                        const isSelected = s.tanggal === tanggal && s.waktu_sesi === waktuSesi;
                                        return (
                                            <button
                                                key={s.id}
                                                type="button"
                                                onClick={() => applyFilter({ tanggal: s.tanggal, waktu_sesi: s.waktu_sesi })}
                                                className={`flex w-full items-center justify-between py-2 text-left text-xs transition-colors hover:bg-slate-50 dark:hover:bg-gray-800/40 ${
                                                    isSelected ? 'rounded bg-emerald-50/70 px-2 dark:bg-emerald-950/30' : ''
                                                }`}
                                            >
                                                <div>
                                                    <div className="font-semibold text-slate-800 dark:text-gray-200">
                                                        {s.tanggal} · {sesiLabel}
                                                    </div>
                                                    <div className="font-mono text-[10px] text-slate-400">
                                                        Tidak hadir: {s.jumlah_tidak_hadir} · Terlambat: {s.jumlah_terlambat}
                                                    </div>
                                                </div>
                                                <span className="font-mono text-xs font-bold text-emerald-600">
                                                    {s.jumlah_hadir}/{s.total_santri_aktif}
                                                </span>
                                            </button>
                                        );
                                    })}
                                </div>
                            )}
                        </aside>
                    </div>
                </div>
            </ZenithShell>
        </>
    );
}
