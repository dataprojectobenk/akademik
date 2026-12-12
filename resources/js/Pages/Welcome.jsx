// resources/js/Pages/Welcome.jsx
import { Head } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import ZenithShell from '../Components/ZenithShell';

const KELAS_OPTIONS = [
    { id: '12-ulya', code: '12U', name: '12 Ulya', wali: 'Alvy Rizqy Pramata, A.Md.', santriCount: 17, kkm: 60 },
    { id: '11-ulya', code: '11U', name: '11 Ulya', wali: 'Ustadz Ahmad Fauzi', santriCount: 22, kkm: 60 },
    { id: '9-wustha', code: '9W', name: '9 Wustha', wali: 'Ustadz Muhammad Yusuf', santriCount: 25, kkm: 65 },
];

const MAPEL_PROGRESS = [
    { id: 1, nama: 'Tarikh', kategori: 'Pokok', pengampu: 'Ust. Abdurrahman', kkm: 60, terisi: 17, total: 17, remedial: 0, status: 'Selesai' },
    { id: 2, nama: 'Nahwu', kategori: 'Pokok', pengampu: 'Ust. Alvy Rizqy', kkm: 60, terisi: 17, total: 17, remedial: 0, status: 'Selesai' },
    { id: 3, nama: 'Ilmu Balaghoh', kategori: 'Pokok', pengampu: 'Ust. Fathurrahman', kkm: 60, terisi: 17, total: 17, remedial: 14, status: 'Proses' },
    { id: 4, nama: 'Fikih Kontemporer', kategori: 'Pokok', pengampu: 'Ust. Hasan Basri', kkm: 60, terisi: 17, total: 17, remedial: 4, status: 'Proses' },
    { id: 5, nama: 'Tafsir', kategori: 'Pokok', pengampu: 'Ust. Muhammad Ridwan', kkm: 60, terisi: 14, total: 17, remedial: 10, status: 'Proses' },
    { id: 6, nama: 'Matematika', kategori: 'Tambahan', pengampu: 'Ust. Bima Pratama', kkm: 60, terisi: 12, total: 17, remedial: 1, status: 'Proses' },
    { id: 7, nama: 'Bahasa Inggris', kategori: 'Tambahan', pengampu: 'Belum ditetapkan', kkm: 60, terisi: 0, total: 17, remedial: 0, status: 'Belum Mulai' },
];

const NON_AKADEMIK_PROGRESS = [
    { label: 'Penilaian 11 Aspek Sikap', done: 17, total: 17, colorClass: 'bg-emerald-500' },
    { label: 'Penilaian 11 Aspek Perilaku', done: 17, total: 17, colorClass: 'bg-sky-500' },
    { label: 'Ekskul (Pencak Silat)', done: 15, total: 17, colorClass: 'bg-violet-500' },
    { label: 'Rekap Absensi (Sakit / Izin / Alpha)', done: 17, total: 17, colorClass: 'bg-emerald-500' },
    { label: 'Catatan Asatidz', done: 14, total: 17, colorClass: 'bg-amber-500' },
];

const INITIAL_LEGER_ROWS = [
    { id: 1, nis: '2512001', nama: 'Ahmad Salman Dzahaby', pts: 62, uh1: 70, uh2: 68, uh3: 72, uh4: 75, pas: 64, remedial: '' },
    { id: 2, nis: '2512003', nama: 'Faishal Ibrahim', pts: 48, uh1: 58, uh2: 55, uh3: 60, uh4: 54, pas: 45, remedial: 78 },
    { id: 3, nis: '2512004', nama: 'Faris Al-Faraby', pts: 35, uh1: 50, uh2: 45, uh3: 52, uh4: 48, pas: 40, remedial: 55 },
    { id: 4, nis: '2512005', nama: 'Fauzan Eli Abdurrahman S.', pts: 84, uh1: 88, uh2: 90, uh3: 86, uh4: 92, pas: 85, remedial: '' },
];

const STATUS_BADGE_MAP = {
    Selesai: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300',
    Proses: 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
    'Belum Mulai': 'border-slate-200 bg-slate-100 text-slate-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300',
};

function parseScore(value) {
    if (value === '' || value === null || value === undefined) {
        return 0;
    }
    const num = Number(value);
    if (Number.isNaN(num)) {
        return 0;
    }
    return Math.min(100, Math.max(0, num));
}

function computeRowScores(row, kkm) {
    const naMurni =
        parseScore(row.pts) * 0.3 +
        (parseScore(row.uh1) + parseScore(row.uh2) + parseScore(row.uh3) + parseScore(row.uh4)) * 0.1 +
        parseScore(row.pas) * 0.3;

    const roundedMurni = Math.round(naMurni * 100) / 100;
    const hasRemedial = row.remedial !== '' && row.remedial !== null && row.remedial !== undefined;

    if (!hasRemedial) {
        return {
            naMurni: roundedMurni,
            naFinal: roundedMurni,
            isRemedial: false,
            tuntas: roundedMurni >= kkm,
        };
    }

    const remVal = parseScore(row.remedial);
    const naFinal = remVal >= kkm ? kkm : Math.max(roundedMurni, remVal);

    return {
        naMurni: roundedMurni,
        naFinal: Math.round(naFinal * 100) / 100,
        isRemedial: true,
        tuntas: naFinal >= kkm,
    };
}

export default function Welcome({ laravelVersion, phpVersion }) {
    const [activeNav, setActiveNav] = useState('overview');
    const [selectedKelasId, setSelectedKelasId] = useState('12-ulya');
    const [searchQuery, setSearchQuery] = useState('');
    const [kkmOverride, setKkmOverride] = useState(60);
    const [legerRows, setLegerRows] = useState(INITIAL_LEGER_ROWS);

    const selectedKelas = useMemo(
        () => KELAS_OPTIONS.find((item) => item.id === selectedKelasId) ?? KELAS_OPTIONS[0],
        [selectedKelasId],
    );

    const filteredMapel = useMemo(() => {
        const q = searchQuery.trim().toLowerCase();
        if (!q) {
            return MAPEL_PROGRESS;
        }
        return MAPEL_PROGRESS.filter(
            (item) =>
                item.nama.toLowerCase().includes(q) ||
                item.pengampu.toLowerCase().includes(q) ||
                item.kategori.toLowerCase().includes(q),
        );
    }, [searchQuery]);

    const filteredLeger = useMemo(() => {
        const q = searchQuery.trim().toLowerCase();
        if (!q) {
            return legerRows;
        }
        return legerRows.filter(
            (row) => row.nama.toLowerCase().includes(q) || row.nis.toLowerCase().includes(q),
        );
    }, [legerRows, searchQuery]);

    const handleScoreChange = (rowId, field, rawValue) => {
        setLegerRows((prev) =>
            prev.map((row) => {
                if (row.id !== rowId) {
                    return row;
                }
                if (rawValue === '') {
                    return { ...row, [field]: '' };
                }
                const numeric = Number(rawValue);
                if (Number.isNaN(numeric)) {
                    return row;
                }
                return { ...row, [field]: Math.min(100, Math.max(0, numeric)) };
            }),
        );
    };

    return (
        <>
            <Head title="Tema Zenith UI — Akademik Pesantren Mafatih" />

            <ZenithShell
                activeNav={activeNav}
                onSelectNav={setActiveNav}
                disableRouteNavigation={true}
                selectedKelas={selectedKelas}
                onChangeKelas={(id) => {
                    setSelectedKelasId(id);
                    const target = KELAS_OPTIONS.find((item) => item.id === id);
                    if (target) {
                        setKkmOverride(target.kkm);
                    }
                }}
                kelasOptions={KELAS_OPTIONS}
                searchQuery={searchQuery}
                onSearchChange={setSearchQuery}
            >
                <div className="mx-auto max-w-7xl space-y-6">
                    {/* Page Header & Breadcrumb */}
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <nav aria-label="Breadcrumb" className="flex items-center gap-1.5 text-xs text-slate-500 dark:text-gray-400">
                                <span>Akademik</span>
                                <span>/</span>
                                <span className="font-medium text-slate-900 dark:text-white">
                                    Preview Tema Zenith UI (Opsi A)
                                </span>
                            </nav>
                            <h1 className="mt-1 text-xl font-bold tracking-tight text-slate-900 dark:text-white">
                                Monitoring Entry Raport — Kelas {selectedKelas.name}
                            </h1>
                            <p className="mt-0.5 text-xs text-slate-500 dark:text-gray-400">
                                Wali Kelas: <span className="font-medium text-slate-700 dark:text-gray-200">{selectedKelas.wali}</span> ·
                                Rumus NA: <span className="font-mono">PTS 30% + UH 1–4 (40%) + PAS 30%</span>
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <span className="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 shadow-xs dark:border-[#1F2937] dark:bg-[#111827] dark:text-gray-200">
                                KKM Mapel:
                                <input
                                    type="number"
                                    min={0}
                                    max={100}
                                    value={kkmOverride}
                                    onChange={(event) => setKkmOverride(parseScore(event.target.value))}
                                    aria-label="Nilai KKM simulasi"
                                    className="w-12 rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-center font-mono text-xs font-bold text-slate-900 focus:border-emerald-500 focus:outline-none dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                />
                            </span>
                            <button
                                type="button"
                                onClick={() => setLegerRows(INITIAL_LEGER_ROWS)}
                                className="rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-slate-800 dark:bg-emerald-500 dark:text-slate-950 dark:hover:bg-emerald-400"
                            >
                                Reset Simulasi Nilai
                            </button>
                        </div>
                    </div>

                    {/* 4 KPI Stat Cards with Sparklines */}
                    <section aria-label="Ringkasan Metrik Kelas" className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        {/* Card 1: Total Santri */}
                        <div className="relative flex flex-col justify-between overflow-hidden rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-[#1F2937] dark:bg-[#111827]">
                            <div>
                                <div className="flex items-center justify-between">
                                    <span className="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                        Santri Aktif
                                    </span>
                                    <span className="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400">
                                        <svg className="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                        </svg>
                                    </span>
                                </div>
                                <div className="mt-3">
                                    <h2 className="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                                        {selectedKelas.santriCount}
                                    </h2>
                                    <p className="mt-1 flex items-center text-xs font-medium text-emerald-600 dark:text-emerald-400">
                                        <span>100% Terdaftar</span>
                                        <span className="ml-1 text-slate-400 dark:text-gray-500">NIS &amp; Biodata</span>
                                    </p>
                                </div>
                            </div>
                            <div className="mt-4 -mx-5 -mb-5 h-12">
                                <svg className="h-full w-full" preserveAspectRatio="none" viewBox="0 0 100 30" fill="none">
                                    <path d="M0 24 Q 25 22, 50 18 T 100 8" stroke="#10B981" strokeWidth="2.5" strokeLinecap="round" />
                                </svg>
                            </div>
                        </div>

                        {/* Card 2: Progress Nilai Mapel */}
                        <div className="relative flex flex-col justify-between overflow-hidden rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-[#1F2937] dark:bg-[#111827]">
                            <div>
                                <div className="flex items-center justify-between">
                                    <span className="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                        Input Nilai Mapel
                                    </span>
                                    <span className="flex h-8 w-8 items-center justify-center rounded-lg bg-sky-50 text-sky-600 dark:bg-sky-950/40 dark:text-sky-400">
                                        <svg className="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                    </span>
                                </div>
                                <div className="mt-3">
                                    <h2 className="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">76.9%</h2>
                                    <p className="mt-1 flex items-center text-xs font-medium text-sky-600 dark:text-sky-400">
                                        <span>10 / 13 Mapel</span>
                                        <span className="ml-1 text-slate-400 dark:text-gray-500">telah diinput</span>
                                    </p>
                                </div>
                            </div>
                            <div className="mt-4 -mx-5 -mb-5 h-12">
                                <svg className="h-full w-full" preserveAspectRatio="none" viewBox="0 0 100 30" fill="none">
                                    <path d="M0 22 Q 25 20, 50 16 T 100 10" stroke="#0EA5E9" strokeWidth="2.5" strokeLinecap="round" />
                                </svg>
                            </div>
                        </div>

                        {/* Card 3: Remedial PAS */}
                        <div className="relative flex flex-col justify-between overflow-hidden rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-[#1F2937] dark:bg-[#111827]">
                            <div>
                                <div className="flex items-center justify-between">
                                    <span className="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                        Antrian Remedial
                                    </span>
                                    <span className="flex h-8 w-8 items-center justify-center rounded-lg bg-purple-50 text-purple-600 dark:bg-purple-950/40 dark:text-purple-400">
                                        <svg className="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </span>
                                </div>
                                <div className="mt-3">
                                    <h2 className="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">29</h2>
                                    <p className="mt-1 flex items-center text-xs font-medium text-purple-600 dark:text-purple-400">
                                        <span>Di bawah KKM</span>
                                        <span className="ml-1 text-slate-400 dark:text-gray-500">cap di {kkmOverride}</span>
                                    </p>
                                </div>
                            </div>
                            <div className="mt-4 -mx-5 -mb-5 h-12">
                                <svg className="h-full w-full" preserveAspectRatio="none" viewBox="0 0 100 30" fill="none">
                                    <path d="M0 15 Q 30 18, 60 23 T 100 20" stroke="#8B5CF6" strokeWidth="2.5" strokeLinecap="round" />
                                </svg>
                            </div>
                        </div>

                        {/* Card 4: Kesiapan Cetak */}
                        <div className="relative flex flex-col justify-between overflow-hidden rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-[#1F2937] dark:bg-[#111827]">
                            <div>
                                <div className="flex items-center justify-between">
                                    <span className="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                                        Siap Cetak Raport
                                    </span>
                                    <span className="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600 dark:bg-amber-950/40 dark:text-amber-400">
                                        <svg className="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </span>
                                </div>
                                <div className="mt-3">
                                    <h2 className="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                                        12 / {selectedKelas.santriCount}
                                    </h2>
                                    <p className="mt-1 flex items-center text-xs font-medium text-amber-600 dark:text-amber-400">
                                        <span>70.5% Lengkap</span>
                                        <span className="ml-1 text-slate-400 dark:text-gray-500">Titimangsa 21 Des</span>
                                    </p>
                                </div>
                            </div>
                            <div className="mt-4 -mx-5 -mb-5 h-12">
                                <svg className="h-full w-full" preserveAspectRatio="none" viewBox="0 0 100 30" fill="none">
                                    <path d="M0 24 Q 30 22, 60 16 T 100 12" stroke="#F59E0B" strokeWidth="2.5" strokeLinecap="round" />
                                </svg>
                            </div>
                        </div>
                    </section>

                    {/* 2-Column Monitoring Section */}
                    <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                        {/* Left 7 Cols: Progress Input Nilai per Mapel */}
                        <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-7 dark:border-[#1F2937] dark:bg-[#111827]">
                            <div className="flex items-center justify-between gap-2">
                                <div>
                                    <h2 className="text-sm font-bold text-slate-900 dark:text-white">
                                        Progress Input Nilai per Mata Pelajaran
                                    </h2>
                                    <p className="text-xs text-slate-500 dark:text-gray-400">
                                        Pantauan Admin &amp; Wali Kelas terhadap kelengkapan PTS, UH 1–4, PAS, dan Remedial.
                                    </p>
                                </div>
                                <span className="rounded-md bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-600 dark:bg-gray-800 dark:text-gray-300">
                                    {filteredMapel.length} Mapel
                                </span>
                            </div>

                            <div
                                tabIndex={0}
                                role="region"
                                aria-labelledby="mapel-progress-caption"
                                className="mt-4 max-h-80 overflow-auto rounded-lg border border-slate-100 dark:border-gray-800"
                            >
                                <table className="w-full border-collapse text-left text-xs">
                                    <caption id="mapel-progress-caption" className="sr-only">
                                        Daftar progress input nilai per mata pelajaran
                                    </caption>
                                    <thead className="sticky top-0 z-10 bg-slate-50 dark:bg-[#0B0F17]">
                                        <tr className="border-b border-slate-200 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:border-gray-800 dark:text-gray-400">
                                            <th className="px-3 py-2.5">Mata Pelajaran</th>
                                            <th className="px-3 py-2.5">Pengampu</th>
                                            <th className="px-3 py-2.5 text-right">KKM</th>
                                            <th className="px-3 py-2.5 text-right">Terisi</th>
                                            <th className="px-3 py-2.5 text-right">Remedial</th>
                                            <th className="px-3 py-2.5 text-right">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 text-slate-700 dark:divide-gray-800 dark:text-gray-300">
                                        {filteredMapel.map((item) => (
                                            <tr key={item.id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                                <td className="px-3 py-2.5">
                                                    <div className="font-semibold text-slate-900 dark:text-white">{item.nama}</div>
                                                    <div className="text-[10px] text-slate-400 dark:text-gray-500">{item.kategori}</div>
                                                </td>
                                                <td className="px-3 py-2.5 whitespace-nowrap">{item.pengampu}</td>
                                                <td className="px-3 py-2.5 text-right font-mono">{item.kkm}</td>
                                                <td className="px-3 py-2.5 text-right font-mono">
                                                    {item.terisi}/{item.total}
                                                </td>
                                                <td className="px-3 py-2.5 text-right font-mono">
                                                    {item.remedial > 0 ? (
                                                        <span className="text-rose-600 dark:text-rose-400">{item.remedial}</span>
                                                    ) : (
                                                        <span className="text-slate-400">0</span>
                                                    )}
                                                </td>
                                                <td className="px-3 py-2.5 text-right whitespace-nowrap">
                                                    <span
                                                        className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold ${
                                                            STATUS_BADGE_MAP[item.status]
                                                        }`}
                                                    >
                                                        {item.status}
                                                    </span>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </section>

                        {/* Right 5 Cols: Non-Akademik Progress */}
                        <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-5 dark:border-[#1F2937] dark:bg-[#111827]">
                            <h2 className="text-sm font-bold text-slate-900 dark:text-white">
                                Kelengkapan Non-Akademik
                            </h2>
                            <p className="text-xs text-slate-500 dark:text-gray-400">
                                Komponen sikap, perilaku, ekskul, absensi, dan catatan wali kelas.
                            </p>

                            <div className="mt-5 space-y-4">
                                {NON_AKADEMIK_PROGRESS.map((metric) => {
                                    const pct = Math.round((metric.done / metric.total) * 100);
                                    return (
                                        <div key={metric.label}>
                                            <div className="flex items-center justify-between text-xs">
                                                <span className="font-semibold text-slate-800 dark:text-gray-200">
                                                    {metric.label}
                                                </span>
                                                <span className="font-mono text-slate-500 dark:text-gray-400">
                                                    {metric.done} / {metric.total} ({pct}%)
                                                </span>
                                            </div>
                                            <div className="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-gray-800">
                                                <div
                                                    className={`h-full rounded-full transition-all duration-300 ${metric.colorClass}`}
                                                    style={{ width: `${pct}%` }}
                                                />
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        </section>
                    </div>

                    {/* Interactive Mini-Leger Preview (Testing Theme Readability + Formula) */}
                    <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-[#1F2937] dark:bg-[#111827]">
                        <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h2 className="text-sm font-bold text-slate-900 dark:text-white">
                                    Simulasi Entry Leger Nilai &amp; Aturan Remedial Cap KKM
                                </h2>
                                <p className="text-xs text-slate-500 dark:text-gray-400">
                                    Ubah angka PTS, UH 1–4, PAS, atau Remedial di bawah ini untuk melihat kepadatan tabel dan kalkulasi otomatis tema Zenith.
                                </p>
                            </div>
                            <span className="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                                Aturan: Remedial ≥ {kkmOverride} → NA dikunci di {kkmOverride}
                            </span>
                        </div>

                        <div
                            tabIndex={0}
                            role="region"
                            aria-labelledby="mini-leger-caption"
                            className="mt-4 overflow-auto rounded-lg border border-slate-200 dark:border-gray-800"
                        >
                            <table className="w-full min-w-[820px] border-collapse text-left text-xs">
                                <caption id="mini-leger-caption" className="sr-only">
                                    Simulasi tabel leger nilai santri
                                </caption>
                                <thead className="bg-slate-50 dark:bg-[#0B0F17]">
                                    <tr className="border-b border-slate-200 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:border-gray-800 dark:text-gray-400">
                                        <th className="sticky left-0 z-10 bg-slate-50 px-3 py-2.5 dark:bg-[#0B0F17]">Santri</th>
                                        <th className="px-2 py-2.5 text-center">PTS (30%)</th>
                                        <th className="px-2 py-2.5 text-center">UH 1 (10%)</th>
                                        <th className="px-2 py-2.5 text-center">UH 2 (10%)</th>
                                        <th className="px-2 py-2.5 text-center">UH 3 (10%)</th>
                                        <th className="px-2 py-2.5 text-center">UH 4 (10%)</th>
                                        <th className="px-2 py-2.5 text-center">PAS (30%)</th>
                                        <th className="px-2 py-2.5 text-right">NA Murni</th>
                                        <th className="px-2 py-2.5 text-center">Remedial</th>
                                        <th className="px-2 py-2.5 text-right">NA Raport</th>
                                        <th className="px-3 py-2.5 text-right">Status</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100 text-slate-700 dark:divide-gray-800 dark:text-gray-300">
                                    {filteredLeger.map((row) => {
                                        const calc = computeRowScores(row, kkmOverride);
                                        const needsRemedial = calc.naMurni < kkmOverride;
                                        return (
                                            <tr key={row.id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                                <th
                                                    scope="row"
                                                    className="sticky left-0 z-10 bg-white px-3 py-2.5 font-medium text-slate-900 dark:bg-[#111827] dark:text-white"
                                                >
                                                    <div className="whitespace-nowrap font-semibold">{row.nama}</div>
                                                    <div className="font-mono text-[10px] font-normal text-slate-400 dark:text-gray-500">
                                                        NIS {row.nis}
                                                    </div>
                                                </th>
                                                {['pts', 'uh1', 'uh2', 'uh3', 'uh4', 'pas'].map((field) => (
                                                    <td key={field} className="px-1.5 py-2 text-center">
                                                        <input
                                                            type="number"
                                                            min={0}
                                                            max={100}
                                                            step="0.01"
                                                            value={row[field]}
                                                            onChange={(event) => handleScoreChange(row.id, field, event.target.value)}
                                                            aria-label={`${field.toUpperCase()} ${row.nama}`}
                                                            className="h-8 w-14 rounded-md border border-slate-200 bg-slate-50 px-1.5 text-center font-mono text-xs text-slate-900 focus:border-emerald-500 focus:bg-white focus:outline-none dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-100"
                                                        />
                                                    </td>
                                                ))}
                                                <td className="px-2 py-2.5 text-right font-mono font-medium">
                                                    <span className={needsRemedial ? 'text-rose-600 dark:text-rose-400' : ''}>
                                                        {calc.naMurni.toFixed(2)}
                                                    </span>
                                                </td>
                                                <td className="px-1.5 py-2 text-center">
                                                    <input
                                                        type="number"
                                                        min={0}
                                                        max={100}
                                                        step="0.01"
                                                        placeholder="-"
                                                        value={row.remedial}
                                                        onChange={(event) => handleScoreChange(row.id, 'remedial', event.target.value)}
                                                        aria-label={`Nilai remedial ${row.nama}`}
                                                        className={`h-8 w-16 rounded-md border px-1.5 text-center font-mono text-xs focus:outline-none ${
                                                            needsRemedial
                                                                ? 'border-amber-300 bg-amber-50/70 text-slate-900 focus:border-amber-500 dark:border-amber-700 dark:bg-amber-950/30 dark:text-amber-200'
                                                                : 'border-slate-200 bg-slate-50 text-slate-500 focus:border-emerald-500 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-400'
                                                        }`}
                                                    />
                                                </td>
                                                <td className="px-2 py-2.5 text-right font-mono text-sm font-bold text-slate-900 dark:text-white">
                                                    {calc.naFinal.toFixed(2)}
                                                    {calc.isRemedial && (
                                                        <span className="ml-1 text-[10px] font-normal text-amber-600 dark:text-amber-400">
                                                            (R)
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="px-3 py-2.5 text-right whitespace-nowrap">
                                                    <span
                                                        className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold ${
                                                            calc.tuntas
                                                                ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300'
                                                                : 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300'
                                                        }`}
                                                    >
                                                        {calc.tuntas ? 'TUNTAS' : 'TIDAK TUNTAS'}
                                                    </span>
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <footer className="flex flex-col items-center justify-between gap-2 border-t border-slate-200 pt-4 text-xs text-slate-400 sm:flex-row dark:border-[#1F2937] dark:text-gray-500">
                        <p>Akademik Pesantren Mafatih — Preview Tema Zenith UI (Opsi A)</p>
                        <p>
                            PHP {phpVersion} · Laravel {laravelVersion}
                        </p>
                    </footer>
                </div>
            </ZenithShell>
        </>
    );
}
