// resources/js/Pages/Tahfidz/Cetak/PrintRaport.jsx
import { Head, Link } from '@inertiajs/react';
import { appUrl, assetUrl } from '../../../lib/url';

const MIN_CAPAIAN_ROWS = 6;

function formatScore(value, pembulatan = 'round_integer') {
    if (value === null || value === undefined || value === '') {
        return '-';
    }
    const num = Number(value);
    if (Number.isNaN(num)) {
        return '-';
    }
    if (pembulatan === 'round_integer') {
        return String(Math.round(num));
    }
    return num.toLocaleString('id-ID', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

function formatTahunAjaran(raw) {
    if (!raw || raw === '-') {
        return '-';
    }
    return String(raw).replace(/\s*-\s*/g, '/').trim();
}

function formatJuzCount(value) {
    if (value === null || value === undefined || value === '') {
        return '0';
    }
    const num = Number(value);
    if (Number.isNaN(num)) {
        return '0';
    }
    return Number.isInteger(num) ? String(num) : String(num).replace('.', ',');
}

function formatPercentage(value) {
    if (value === null || value === undefined || value === '') {
        return '-';
    }
    const num = Number(value);
    if (Number.isNaN(num)) {
        return '-';
    }
    return `${Number.isInteger(num) ? num : num.toFixed(1)}%`;
}

function formatAbsenceCount(value) {
    const num = Number(value ?? 0);
    if (Number.isNaN(num) || num <= 0) {
        return '-';
    }
    return String(num);
}

function resolveDocumentTitle(doc, isTahsin) {
    const raw = (doc.judul_dokumen || '').trim();
    if (isTahsin) {
        if (!raw || raw.toUpperCase() === 'LAPORAN HASIL BELAJAR TAHSIN AL-QURAN') {
            return 'Laporan Capaian Tahsin';
        }
        return raw;
    }
    if (!raw || raw.toUpperCase() === 'LAPORAN HASIL BELAJAR TAHFIDZ AL-QURAN') {
        return 'Laporan Capaian Tahfizh';
    }
    return raw;
}

function resolveKehadiranRingkasan(doc) {
    if (doc.kehadiran_ringkasan) {
        return doc.kehadiran_ringkasan;
    }

    const items = doc.kehadiran_bulanan ?? [];
    let totalSesi = 0;
    let totalHadir = 0;
    let totalSakit = 0;
    let totalIzin = 0;
    let totalAlpa = 0;

    items.forEach((item) => {
        const sesi = Number(item.total_sesi ?? 0);
        const sakit = Number(item.jumlah_sakit ?? 0);
        const izin = Number(item.jumlah_izin ?? 0);
        const alpa = Number(item.jumlah_alpa ?? 0);
        if (sesi <= 0 && sakit + izin + alpa === 0) {
            return;
        }
        const hadir = item.jumlah_hadir !== null && item.jumlah_hadir !== undefined
            ? Number(item.jumlah_hadir)
            : Math.max(0, sesi - (sakit + izin + alpa));
        totalSesi += sesi;
        totalHadir += hadir;
        totalSakit += sakit;
        totalIzin += izin;
        totalAlpa += alpa;
    });

    return {
        total_sesi: totalSesi,
        jumlah_hadir: totalHadir,
        jumlah_sakit: totalSakit,
        jumlah_izin: totalIzin,
        jumlah_alpa: totalAlpa,
        persentase_hadir: totalSesi > 0 ? Math.round((totalHadir / totalSesi) * 1000) / 10 : null,
    };
}

function A4Sheet({ children, breakBefore = false }) {
    return (
        <section
            style={{ fontFamily: '"Times New Roman", Times, Georgia, serif' }}
            className={`box-border mx-auto mb-6 w-full max-w-[210mm] min-h-[297mm] bg-white px-[22mm] py-[18mm] text-[14px] leading-[1.45] text-black shadow-sm print:mb-0 print:w-[210mm] print:max-w-none print:min-h-[297mm] print:shadow-none ${
                breakBefore ? 'raport-page-break' : ''
            }`}
        >
            {children}
        </section>
    );
}

export default function PrintTahfidzRaport({
    title = 'Cetak E-Rapor Tahfidz',
    backUrl = '/tahfidz/cetak',
    documents = [],
}) {
    return (
        <div
            className="min-h-screen bg-slate-100 py-6 text-black print:min-h-0 print:bg-white print:py-0"
            style={{ WebkitPrintColorAdjust: 'exact', printColorAdjust: 'exact' }}
        >
            <Head title={title} />

            <style>{`
                @page {
                    size: A4 portrait;
                    margin: 0;
                }
                @media print {
                    html, body {
                        margin: 0 !important;
                        padding: 0 !important;
                        background: #ffffff !important;
                    }
                    .raport-page-break {
                        break-before: page;
                        page-break-before: always;
                    }
                }
            `}</style>

            {/* Action Bar */}
            <div className="mx-auto mb-4 flex max-w-[210mm] items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 font-sans shadow-sm print:hidden">
                <div className="flex items-center gap-2">
                    <Link
                        href={backUrl.startsWith('http') ? backUrl : appUrl(backUrl)}
                        className="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        &larr; Kembali ke Rekap
                    </Link>
                    <span className="text-xs text-slate-500">
                        Total: <strong className="font-mono">{documents.length}</strong> santri
                    </span>
                </div>
                <button
                    type="button"
                    onClick={() => window.print()}
                    className="rounded-lg bg-[#0B1713] px-4 py-2 text-xs font-semibold text-white hover:bg-[#162C24]"
                >
                    Cetak / Simpan PDF (A4)
                </button>
            </div>

            {documents.map((doc, idx) => {
                const isTahsin = doc.mode === 'tahsin';
                const pembulatan = doc.tampilan?.pembulatan_nilai ?? 'round_integer';
                const judulDokumen = resolveDocumentTitle(doc, isTahsin);
                const tahunAjaran = formatTahunAjaran(doc.periode?.tahun_ajaran);
                const semesterNama = doc.periode?.semester || '-';
                const kelasDisplay = doc.santri?.tingkat_kelas || doc.santri?.kelas || '-';
                const mustawaDisplay =
                    doc.santri?.mustawa_romawi && doc.santri.mustawa_romawi !== '-'
                        ? doc.santri.mustawa_romawi
                        : doc.santri?.mustawa_nama || '-';

                const kehadiran = resolveKehadiranRingkasan(doc);
                const juzRows = doc.juz_ujians ?? [];
                const emptyJuzRowsCount = Math.max(0, MIN_CAPAIAN_ROWS - juzRows.length);

                const tahsinRows = [
                    { label: 'Nilai Bacaan Halaman Acak', nilai: doc.tahsin?.nilai_bacaan_halaman_acak },
                    { label: 'Nilai Halaman Talaqqi', nilai: doc.tahsin?.nilai_halaman_talaqqi },
                    { label: 'Nilai Lainnya (Materi / Hafalan)', nilai: doc.tahsin?.nilai_lainnya },
                ];

                const koordinatorNama =
                    doc.lembaga?.koordinator_nama && doc.lembaga.koordinator_nama !== '-'
                        ? doc.lembaga.koordinator_nama
                        : '........................................';
                const mudirNama =
                    doc.lembaga?.mudir_nama && doc.lembaga.mudir_nama !== '-'
                        ? doc.lembaga.mudir_nama
                        : '........................................';

                return (
                    <A4Sheet key={doc.id ?? idx} breakBefore={idx > 0}>
                        {/* Header Dokumen */}
                        <header className="text-center text-[#666666]">
                            <h1 className="text-[22px] font-bold leading-[1.2]">
                                {judulDokumen}
                            </h1>
                            <p className="mt-0.5 text-[15px] leading-[1.3]">
                                {doc.lembaga?.nama_mahad || 'Pesantren Mafatih Purwakarta'}
                            </p>
                            <p className="text-[15px] leading-[1.3]">
                                Semester {semesterNama} T.A {tahunAjaran}
                            </p>
                        </header>

                        {/* Identitas Santri */}
                        <section className="mt-8 flex items-baseline justify-between gap-6 text-[14px] leading-[1.5]">
                            <div className="flex min-w-0 flex-1 items-baseline gap-7">
                                <span className="shrink-0">Nama Santri:</span>
                                <span className="min-w-0 break-words">
                                    {doc.santri?.nama_lengkap || '-'}
                                </span>
                            </div>
                            <div className="flex shrink-0 items-baseline gap-10">
                                <div className="flex items-baseline gap-6">
                                    <span>Kelas:</span>
                                    <span>{kelasDisplay}</span>
                                </div>
                                <div className="flex items-baseline gap-6">
                                    <span>Mustawa:</span>
                                    <span>{mustawaDisplay}</span>
                                </div>
                            </div>
                        </section>

                        {!isTahsin ? (
                            <>
                                {/* 1. DATA HAFALAN */}
                                <section className="mt-6">
                                    <h2 className="flex items-baseline gap-4 text-[14px] font-bold uppercase tracking-normal">
                                        <span>1.</span>
                                        <span>DATA HAFALAN</span>
                                    </h2>
                                    <div className="mt-3 grid grid-cols-12 items-baseline gap-4 pl-8 text-[14px]">
                                        <div className="col-span-5 flex items-baseline gap-8">
                                            <span className="shrink-0">Total Hafalan:</span>
                                            <span>{formatJuzCount(doc.rekap_hafalan?.total_juz_akhir)} Juz</span>
                                        </div>
                                        <div className="col-span-7 flex items-baseline gap-12">
                                            <span className="shrink-0">Rincian:</span>
                                            <span className="break-words">
                                                {doc.rekap_hafalan?.rincian_hafalan || '-'}
                                            </span>
                                        </div>
                                    </div>
                                </section>

                                {/* 2. NILAI KEHADIRAN */}
                                <section className="mt-6">
                                    <h2 className="flex items-baseline gap-4 text-[14px] font-bold uppercase tracking-normal">
                                        <span>2.</span>
                                        <span>NILAI KEHADIRAN</span>
                                    </h2>
                                    <div className="mt-3 flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1 pl-8 pr-6 text-[14px]">
                                        <div className="flex items-baseline gap-5">
                                            <span>Nilai Kehadiran:</span>
                                            <span>{formatPercentage(kehadiran.persentase_hadir)}</span>
                                        </div>
                                        <div className="flex items-baseline gap-4">
                                            <span>Sakit:</span>
                                            <span>{formatAbsenceCount(kehadiran.jumlah_sakit)}</span>
                                        </div>
                                        <div className="flex items-baseline gap-4">
                                            <span>Izin:</span>
                                            <span>{formatAbsenceCount(kehadiran.jumlah_izin)}</span>
                                        </div>
                                        <div className="flex items-baseline gap-4">
                                            <span>Tanpa Keterangan:</span>
                                            <span>{formatAbsenceCount(kehadiran.jumlah_alpa)}</span>
                                        </div>
                                    </div>
                                </section>

                                {/* 3. CAPAIAN SEMESTER */}
                                <section className="mt-6">
                                    <h2 className="flex items-baseline gap-4 text-[14px] font-bold uppercase tracking-normal">
                                        <span>3.</span>
                                        <span>CAPAIAN SEMESTER</span>
                                    </h2>
                                    <table className="mx-auto mt-4 w-[86%] border-collapse border border-black text-[14px]">
                                        <colgroup>
                                            <col className="w-[33%]" />
                                            <col className="w-[33%]" />
                                            <col className="w-[34%]" />
                                        </colgroup>
                                        <thead>
                                            <tr>
                                                <th className="h-[38px] border border-black px-3 py-1.5 text-center font-bold">
                                                    Juz
                                                </th>
                                                <th className="h-[38px] border border-black px-3 py-1.5 text-center font-bold">
                                                    Nilai Tasmi&apos;
                                                </th>
                                                <th className="h-[38px] border border-black px-3 py-1.5 text-center font-bold">
                                                    Nilai Munaqosyah
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {juzRows.map((j, jIdx) => (
                                                <tr key={`${j.juz_ke}-${jIdx}`}>
                                                    <td className="h-[38px] border border-black px-3 py-1.5 text-center">
                                                        {j.juz_ke}
                                                    </td>
                                                    <td className="h-[38px] border border-black px-3 py-1.5 text-center">
                                                        {formatScore(j.nilai_tasmi, pembulatan)}
                                                    </td>
                                                    <td className="h-[38px] border border-black px-3 py-1.5 text-center">
                                                        {formatScore(j.nilai_munaqosyah, pembulatan)}
                                                    </td>
                                                </tr>
                                            ))}
                                            {Array.from({ length: emptyJuzRowsCount }).map((_, emptyIdx) => (
                                                <tr key={`empty-${emptyIdx}`}>
                                                    <td className="h-[38px] border border-black px-3 py-1.5">&nbsp;</td>
                                                    <td className="h-[38px] border border-black px-3 py-1.5">&nbsp;</td>
                                                    <td className="h-[38px] border border-black px-3 py-1.5">&nbsp;</td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </section>
                            </>
                        ) : (
                            <>
                                {/* 1. NILAI KEHADIRAN (TAHSIN) */}
                                <section className="mt-6">
                                    <h2 className="flex items-baseline gap-4 text-[14px] font-bold uppercase tracking-normal">
                                        <span>1.</span>
                                        <span>NILAI KEHADIRAN</span>
                                    </h2>
                                    <div className="mt-3 flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1 pl-8 pr-6 text-[14px]">
                                        <div className="flex items-baseline gap-5">
                                            <span>Nilai Kehadiran:</span>
                                            <span>{formatPercentage(kehadiran.persentase_hadir)}</span>
                                        </div>
                                        <div className="flex items-baseline gap-4">
                                            <span>Sakit:</span>
                                            <span>{formatAbsenceCount(kehadiran.jumlah_sakit)}</span>
                                        </div>
                                        <div className="flex items-baseline gap-4">
                                            <span>Izin:</span>
                                            <span>{formatAbsenceCount(kehadiran.jumlah_izin)}</span>
                                        </div>
                                        <div className="flex items-baseline gap-4">
                                            <span>Tanpa Keterangan:</span>
                                            <span>{formatAbsenceCount(kehadiran.jumlah_alpa)}</span>
                                        </div>
                                    </div>
                                </section>

                                {/* 2. CAPAIAN SEMESTER (TAHSIN) */}
                                <section className="mt-6">
                                    <h2 className="flex items-baseline gap-4 text-[14px] font-bold uppercase tracking-normal">
                                        <span>2.</span>
                                        <span>CAPAIAN SEMESTER</span>
                                    </h2>
                                    <table className="mx-auto mt-4 w-[86%] border-collapse border border-black text-[14px]">
                                        <colgroup>
                                            <col className="w-[10%]" />
                                            <col className="w-[62%]" />
                                            <col className="w-[28%]" />
                                        </colgroup>
                                        <thead>
                                            <tr>
                                                <th className="h-[38px] border border-black px-3 py-1.5 text-center font-bold">
                                                    No
                                                </th>
                                                <th className="h-[38px] border border-black px-3 py-1.5 text-center font-bold">
                                                    Aspek Penilaian Tahsin
                                                </th>
                                                <th className="h-[38px] border border-black px-3 py-1.5 text-center font-bold">
                                                    Nilai
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {tahsinRows.map((row, rowIdx) => (
                                                <tr key={row.label}>
                                                    <td className="h-[38px] border border-black px-3 py-1.5 text-center">
                                                        {rowIdx + 1}
                                                    </td>
                                                    <td className="h-[38px] border border-black px-3 py-1.5">
                                                        {row.label}
                                                    </td>
                                                    <td className="h-[38px] border border-black px-3 py-1.5 text-center">
                                                        {formatScore(row.nilai, pembulatan)}
                                                    </td>
                                                </tr>
                                            ))}
                                            <tr className="font-bold">
                                                <td colSpan={2} className="h-[38px] border border-black px-3 py-1.5 text-center">
                                                    Nilai Akhir {doc.ringkasan_nilai?.predikat_akhir ? `(${doc.ringkasan_nilai.predikat_akhir})` : ''}
                                                </td>
                                                <td className="h-[38px] border border-black px-3 py-1.5 text-center">
                                                    {formatScore(doc.ringkasan_nilai?.nilai_akhir, pembulatan)}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </section>
                            </>
                        )}

                        {/* Ornamen Tengah & Tanda Tangan */}
                        <footer className="mt-4 break-inside-avoid">
                            <div className="flex justify-center">
                                <img
                                    src={assetUrl('/images/ornamen-tahfidz-quran.png')}
                                    alt="Khairukum man ta'allamal Qur'ana wa 'allamahu"
                                    className="pointer-events-none h-[156px] w-auto select-none object-contain mix-blend-multiply"
                                />
                            </div>

                            <div className="-mt-10 grid grid-cols-2 gap-x-10 text-center text-[14px] leading-[1.45]">
                                <div className="flex flex-col items-center pt-[28px]">
                                    <p>Penanggung Jawab Divisi Al Quran,</p>
                                    <div className="h-[74px]" />
                                    <p>{koordinatorNama}</p>
                                </div>

                                <div className="flex flex-col items-center">
                                    <p>
                                        {doc.periode?.kota_titimangsa || 'Purwakarta'}, {doc.periode?.titimangsa || ''}
                                    </p>
                                    <p className="mt-2">Mudir Pesantren,</p>
                                    <div className="h-[74px]" />
                                    <p>{mudirNama}</p>
                                </div>
                            </div>
                        </footer>
                    </A4Sheet>
                );
            })}
        </div>
    );
}
