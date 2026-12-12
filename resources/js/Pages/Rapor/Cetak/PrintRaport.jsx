// resources/js/Pages/Rapor/Cetak/PrintRaport.jsx
import { Head, Link } from '@inertiajs/react';
import { Fragment } from 'react';
import { appUrl, assetUrl } from '../../../lib/url';

const ITALIC_BEHAVIOR_NAMES = new Set([
    'birrul walidain',
    "amar ma'ruf nahi munkar",
    'amar maruf nahi munkar',
]);

function formatRoundedScore(value) {
    if (value === null || value === undefined || value === '') {
        return '-';
    }
    const numeric = Number(value);
    if (Number.isNaN(numeric)) {
        return '-';
    }
    return Math.round(numeric);
}

function formatSummaryNumber(value, decimals = 0) {
    if (value === null || value === undefined || value === '') {
        return '-';
    }
    const numeric = Number(value);
    if (Number.isNaN(numeric)) {
        return '-';
    }
    return decimals > 0
        ? numeric.toLocaleString('id-ID', {
              minimumFractionDigits: decimals,
              maximumFractionDigits: decimals,
          })
        : Math.round(numeric).toLocaleString('id-ID');
}

function shouldItalicizeBehavior(nama) {
    if (!nama) return false;
    return ITALIC_BEHAVIOR_NAMES.has(String(nama).trim().toLowerCase());
}

function SubjectScoreTable({ subtitle, items }) {
    const rows = items && items.length > 0 ? items : [];

    return (
        <div className="mt-2">
            <h3 className="mb-1 text-[10.5px] font-semibold text-black">{subtitle}</h3>
            <table className="w-full border-collapse border-[1.5px] border-black text-[10px] leading-[1.25] text-black">
                <thead className="table-header-group">
                    <tr>
                        <th
                            rowSpan={2}
                            className="w-8 border border-black px-1.5 py-[4px] text-center font-bold"
                        >
                            No.
                        </th>
                        <th
                            rowSpan={2}
                            className="border border-black px-2 py-[4px] text-center font-bold"
                        >
                            Mata Pelajaran
                        </th>
                        <th
                            colSpan={5}
                            className="border border-black px-1.5 py-[3.5px] text-center font-bold"
                        >
                            Nilai Hasil Belajar
                        </th>
                    </tr>
                    <tr>
                        <th className="w-11 border border-black px-1 py-[3.5px] text-center font-bold">
                            KKM
                        </th>
                        <th className="w-16 border border-black px-1 py-[3.5px] text-center font-bold">
                            Rata-Rata
                        </th>
                        <th className="w-16 border border-black px-1 py-[3.5px] text-center font-bold">
                            Akademik
                        </th>
                        <th className="w-11 border border-black px-1 py-[3.5px] text-center font-bold">
                            Minat
                        </th>
                        <th className="w-28 border border-black px-1.5 py-[3.5px] text-center font-bold">
                            Keterangan
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {rows.length === 0 ? (
                        <tr>
                            <td className="border border-black px-1.5 py-[4px] text-center">1</td>
                            <td className="border border-black px-2 py-[4px] text-slate-500">-</td>
                            <td className="border border-black px-1 py-[4px] text-center">-</td>
                            <td className="border border-black px-1 py-[4px] text-center">-</td>
                            <td className="border border-black px-1 py-[4px] text-center">-</td>
                            <td className="border border-black px-1 py-[4px] text-center">-</td>
                            <td className="border border-black px-1.5 py-[4px] text-center">-</td>
                        </tr>
                    ) : (
                        rows.map((item, idx) => (
                            <tr key={`${item.nama}-${idx}`} className="break-inside-avoid">
                                <td className="border border-black px-1.5 py-[4px] text-center">
                                    {idx + 1}
                                </td>
                                <td className="border border-black px-2 py-[4px]">{item.nama}</td>
                                <td className="border border-black px-1 py-[4px] text-center">
                                    {formatRoundedScore(item.kkm)}
                                </td>
                                <td className="border border-black px-1 py-[4px] text-center">
                                    {formatRoundedScore(item.rata_rata_kelas)}
                                </td>
                                <td className="border border-black px-1 py-[4px] text-center">
                                    {formatRoundedScore(item.nilai_akademik)}
                                    {item.is_remedial ? '*' : ''}
                                </td>
                                <td className="border border-black px-1 py-[4px] text-center">
                                    {item.predikat_minat || '-'}
                                </td>
                                <td className="border border-black px-1.5 py-[4px] text-center uppercase">
                                    {item.status_tuntas || '-'}
                                </td>
                            </tr>
                        ))
                    )}
                </tbody>
            </table>
        </div>
    );
}

function CharacterTable({
    headerLabel,
    items,
    italicSpecial = false,
    className = '',
}) {
    const rows = items && items.length > 0 ? items : [];

    return (
        <table
            className={`w-full border-collapse border-[1.5px] border-black text-[10px] leading-[1.25] text-black ${className}`}
        >
            <thead>
                <tr>
                    <th className="w-8 border border-black px-1.5 py-[4px] text-center font-bold">
                        No.
                    </th>
                    <th className="border border-black px-2 py-[4px] text-center font-bold">
                        {headerLabel}
                    </th>
                    <th className="w-28 border border-black px-2 py-[4px] text-center font-bold">
                        Penilaian
                    </th>
                </tr>
            </thead>
            <tbody>
                {rows.length === 0 ? (
                    <tr>
                        <td className="border border-black px-1.5 py-[4px] text-center">1</td>
                        <td className="border border-black px-2 py-[4px] text-slate-500">
                            Belum ada aspek penilaian
                        </td>
                        <td className="border border-black px-2 py-[4px] text-center">-</td>
                    </tr>
                ) : (
                    rows.map((item, idx) => (
                        <tr key={`${item.nama}-${idx}`}>
                            <td className="border border-black px-1.5 py-[4px] text-center">
                                {idx + 1}
                            </td>
                            <td
                                className={`border border-black px-2 py-[4px] ${
                                    italicSpecial && shouldItalicizeBehavior(item.nama)
                                        ? 'italic'
                                        : ''
                                }`}
                            >
                                {item.nama}
                            </td>
                            <td className="border border-black px-2 py-[4px] text-center">
                                {item.predikat || '-'}
                            </td>
                        </tr>
                    ))
                )}
            </tbody>
        </table>
    );
}

function A4Sheet({ children, breakBefore = false }) {
    return (
        <section
            className={`box-border mx-auto mb-6 w-full max-w-[210mm] min-h-[297mm] bg-white px-[14mm] py-[11mm] font-sans text-[10.5px] leading-[1.25] text-black shadow-sm print:mb-0 print:w-[210mm] print:max-w-none print:min-h-0 print:shadow-none ${
                breakBefore ? 'raport-page-break' : ''
            }`}
        >
            {children}
        </section>
    );
}

export default function PrintRaport({ title = 'Cetak E-Rapor', documents = [] }) {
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

            {/* Action Bar (hidden during print) */}
            <div className="mx-auto mb-4 flex max-w-[210mm] items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm print:hidden">
                <div className="flex items-center gap-2">
                    <Link
                        href={appUrl('/rapor/cetak')}
                        className="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        &larr; Kembali ke Rekap
                    </Link>
                    <span className="text-xs text-slate-500">
                        Total: <strong className="font-mono">{documents.length}</strong> santri ({documents.length * 2} halaman A4)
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
                const semesterLabel = doc.periode?.kode_angka
                    ? `${doc.periode.semester} (${doc.periode.kode_angka})`
                    : doc.periode?.semester || '-';

                const ekskulRows = Array.from(
                    { length: Math.max(2, doc.ekskuls?.length ?? 0) },
                    (_, rowIdx) => doc.ekskuls?.[rowIdx] ?? null,
                );

                const prestasiRows = Array.from(
                    { length: Math.max(2, doc.prestasis?.length ?? 0) },
                    (_, rowIdx) => doc.prestasis?.[rowIdx] ?? null,
                );

                const hasRemedial =
                    doc.mapel_pokok?.some((item) => item.is_remedial) ||
                    doc.mapel_tambahan?.some((item) => item.is_remedial);

                return (
                    <Fragment key={doc.id}>
                        {/* HALAMAN 1: IDENTITAS + A. PENILAIAN MATA PELAJARAN + B. EKSTRA KURIKULER + C (SIKAP) */}
                        <A4Sheet breakBefore={idx > 0}>
                            <header className="grid grid-cols-12 gap-x-6 text-[10.5px] leading-[1.35]">
                                <div className="col-span-7 space-y-0.5">
                                    <div className="grid grid-cols-[104px_10px_1fr]">
                                        <span>Nama Ma&apos;had</span>
                                        <span>:</span>
                                        <span>{doc.lembaga?.nama_mahad || 'Mafatih Purwakarta'}</span>
                                    </div>
                                    <div className="grid grid-cols-[104px_10px_1fr]">
                                        <span>Nama Santri</span>
                                        <span>:</span>
                                        <span className="font-bold">{doc.santri?.nama_lengkap}</span>
                                    </div>
                                    <div className="grid grid-cols-[104px_10px_1fr]">
                                        <span>Kelas</span>
                                        <span>:</span>
                                        <span className="font-bold">{doc.santri?.kelas}</span>
                                    </div>
                                </div>

                                <div className="col-span-5 space-y-0.5">
                                    <div className="grid grid-cols-[92px_10px_1fr]">
                                        <span>Tahun Ajaran</span>
                                        <span>:</span>
                                        <span>{doc.periode?.tahun_ajaran}</span>
                                    </div>
                                    <div className="grid grid-cols-[92px_10px_1fr]">
                                        <span>Semester</span>
                                        <span>:</span>
                                        <span>{semesterLabel}</span>
                                    </div>
                                    <div className="grid grid-cols-[92px_10px_1fr]">
                                        <span>No. Induk</span>
                                        <span>:</span>
                                        <span className="font-mono text-[10px]">
                                            {doc.santri?.nisn || doc.santri?.nis || '-'}
                                        </span>
                                    </div>
                                </div>
                            </header>

                            {/* A. PENILAIAN MATA PELAJARAN */}
                            <div className="mt-2.5">
                                <h2 className="text-[10.5px] font-bold uppercase tracking-tight">
                                    A. PENILAIAN MATA PELAJARAN
                                </h2>

                                <SubjectScoreTable
                                    subtitle="1. Mata Pelajaran Pondok"
                                    items={doc.mapel_pokok}
                                />

                                <SubjectScoreTable
                                    subtitle="2. Mata Pelajaran Tambahan"
                                    items={doc.mapel_tambahan}
                                />

                                {/* Ringkasan Nilai & Peringkat */}
                                <table className="mt-2 w-full border-collapse border-[1.5px] border-black text-[10px] leading-[1.25] break-inside-avoid">
                                    <tbody>
                                        <tr>
                                            <td className="w-1/3 border border-black px-2 py-[4px]">
                                                <span className="font-semibold">Jumlah Nilai : </span>
                                                <span className="font-bold">
                                                    {formatSummaryNumber(doc.rekap?.jumlah_nilai)}
                                                </span>
                                            </td>
                                            <td className="w-1/3 border border-black px-2 py-[4px]">
                                                <span className="font-semibold">Rata-Rata : </span>
                                                <span className="font-bold">
                                                    {formatSummaryNumber(doc.rekap?.rata_rata_nilai, 1)}
                                                </span>
                                            </td>
                                            <td className="w-1/3 border border-black px-2 py-[4px]">
                                                <span className="font-semibold">Peringkat : </span>
                                                <span className="font-bold">
                                                    {doc.rekap?.peringkat
                                                        ? `${doc.rekap.peringkat} dari ${doc.rekap.total_siswa} santri`
                                                        : '-'}
                                                </span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>

                                {hasRemedial && (
                                    <p className="mt-1 text-[9px] italic text-slate-700">
                                        * Nilai akademik dicapai melalui program remedial (maksimal sesuai KKM).
                                    </p>
                                )}
                            </div>

                            {/* B. KEGIATAN EKSTRA KURIKULER */}
                            <div className="mt-2.5 break-inside-avoid">
                                <h2 className="mb-1 text-[10.5px] font-bold uppercase tracking-tight">
                                    B. KEGIATAN EKSTRA KURIKULER
                                </h2>
                                <table className="w-full border-collapse border-[1.5px] border-black text-[10px] leading-[1.25]">
                                    <thead>
                                        <tr>
                                            <th
                                                rowSpan={2}
                                                className="w-8 border border-black px-1.5 py-[4px] text-center font-bold"
                                            >
                                                No.
                                            </th>
                                            <th
                                                rowSpan={2}
                                                className="border border-black px-2 py-[4px] text-center font-bold"
                                            >
                                                Kegiatan
                                            </th>
                                            <th
                                                colSpan={3}
                                                className="border border-black px-1.5 py-[3.5px] text-center font-bold"
                                            >
                                                Keterangan
                                            </th>
                                        </tr>
                                        <tr>
                                            <th className="w-20 border border-black px-1 py-[3.5px] text-center font-bold">
                                                Minat
                                            </th>
                                            <th className="w-24 border border-black px-1 py-[3.5px] text-center font-bold">
                                                Kesungguhan
                                            </th>
                                            <th className="w-32 border border-black px-1 py-[3.5px] text-center font-bold">
                                                Kreativitas/ Inovasi
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {ekskulRows.map((item, rowIdx) => (
                                            <tr key={`ekskul-${rowIdx}`}>
                                                <td className="border border-black px-1.5 py-[4px] text-center">
                                                    {rowIdx + 1}
                                                </td>
                                                <td className="border border-black px-2 py-[4px]">
                                                    {item?.nama || ''}
                                                </td>
                                                <td className="border border-black px-1 py-[4px] text-center">
                                                    {item?.minat || '-'}
                                                </td>
                                                <td className="border border-black px-1 py-[4px] text-center">
                                                    {item?.kesungguhan || '-'}
                                                </td>
                                                <td className="border border-black px-1 py-[4px] text-center">
                                                    {item?.inovasi || '-'}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>

                            {/* C. SIKAP DAN PERILAKU SANTRI (bagian Sikap di Halaman 1) */}
                            <div className="mt-2.5 break-inside-avoid">
                                <h2 className="mb-1 text-[10.5px] font-bold uppercase tracking-tight">
                                    C. SIKAP DAN PERILAKU SANTRI
                                </h2>
                                <CharacterTable headerLabel="Sikap" items={doc.sikaps} />
                            </div>
                        </A4Sheet>

                        {/* HALAMAN 2: PERILAKU (lanjutan C) + D. KETIDAKHADIRAN + E. PRESTASI + F. CATATAN + G. TANGGAPAN + TTD */}
                        <A4Sheet breakBefore>
                            {/* Lanjutan C: Tabel Perilaku */}
                            <div className="break-inside-avoid">
                                <CharacterTable
                                    headerLabel="Perilaku"
                                    items={doc.perilakus}
                                    italicSpecial
                                />
                            </div>

                            {/* D. KETIDAKHADIRAN */}
                            <div className="mt-4 break-inside-avoid">
                                <h2 className="mb-1 text-[10.5px] font-bold uppercase tracking-tight">
                                    D. KETIDAKHADIRAN
                                </h2>
                                <table className="w-full max-w-xs border-collapse border-[1.5px] border-black text-[10px] leading-[1.25]">
                                    <tbody>
                                        <tr>
                                            <td className="w-8 border border-black px-1.5 py-[4px] text-center">
                                                1
                                            </td>
                                            <td className="border border-black px-2 py-[4px]">Sakit</td>
                                            <td className="w-24 border border-black px-2 py-[4px] text-center">
                                                {doc.absensi?.sakit ?? 0} hari
                                            </td>
                                        </tr>
                                        <tr>
                                            <td className="border border-black px-1.5 py-[4px] text-center">
                                                2
                                            </td>
                                            <td className="border border-black px-2 py-[4px]">Izin</td>
                                            <td className="border border-black px-2 py-[4px] text-center">
                                                {doc.absensi?.izin ?? 0} hari
                                            </td>
                                        </tr>
                                        <tr>
                                            <td className="border border-black px-1.5 py-[4px] text-center">
                                                3
                                            </td>
                                            <td className="border border-black px-2 py-[4px]">
                                                Tanpa Keterangan
                                            </td>
                                            <td className="border border-black px-2 py-[4px] text-center">
                                                {doc.absensi?.tanpa_keterangan ?? 0} hari
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            {/* E. PRESTASI */}
                            <div className="mt-4 break-inside-avoid">
                                <h2 className="mb-1 text-[10.5px] font-bold uppercase tracking-tight">
                                    E. PRESTASI
                                </h2>
                                <table className="w-full border-collapse border-[1.5px] border-black text-[10px] leading-[1.25]">
                                    <thead>
                                        <tr>
                                            <th className="w-8 border border-black px-1.5 py-[4px] text-center font-bold">
                                                No.
                                            </th>
                                            <th className="border border-black px-2 py-[4px] text-center font-bold">
                                                Jenis Kegiatan
                                            </th>
                                            <th className="w-52 border border-black px-2 py-[4px] text-center font-bold">
                                                Keterangan/ Nilai
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {prestasiRows.map((item, rowIdx) => (
                                            <tr key={`prestasi-${rowIdx}`}>
                                                <td className="border border-black px-1.5 py-[4px] text-center">
                                                    {rowIdx + 1}
                                                </td>
                                                <td className="border border-black px-2 py-[4px]">
                                                    {item?.jenis_kegiatan || ''}
                                                </td>
                                                <td className="border border-black px-2 py-[4px] text-center">
                                                    {item?.keterangan_nilai || '-'}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>

                            {/* F. CATATAN ASATIDZ */}
                            <div className="mt-4 break-inside-avoid">
                                <h2 className="mb-1 text-[10.5px] font-bold uppercase tracking-tight">
                                    F. CATATAN ASATIDZ
                                </h2>
                                <div className="min-h-[104px] w-full whitespace-pre-line border-[1.5px] border-black px-3 py-2 text-[10px] leading-snug">
                                    {doc.catatan_asatidz || ''}
                                </div>
                            </div>

                            {/* G. TANGGAPAN ORANG TUA/ WALI */}
                            <div className="mt-4 break-inside-avoid">
                                <h2 className="mb-1 text-[10.5px] font-bold uppercase tracking-tight">
                                    G. TANGGAPAN ORANG TUA/ WALI
                                </h2>
                                <div className="min-h-[104px] w-full whitespace-pre-line border-[1.5px] border-black px-3 py-2 text-[10px] leading-snug">
                                    {doc.tanggapan_orang_tua || ''}
                                </div>
                            </div>

                            {/* Tanda Tangan */}
                            <footer className="mt-6 break-inside-avoid text-[11px]">
                                <div className="grid grid-cols-3 text-center">
                                    <div />
                                    <div />
                                    <div className="mb-1">
                                        {doc.periode?.kota_titimangsa || 'Purwakarta'},{' '}
                                        {doc.periode?.titimangsa || ''}
                                    </div>
                                </div>

                                <div className="grid grid-cols-3 gap-4 text-center">
                                    <div className="flex flex-col justify-between">
                                        <div className="pt-4">
                                            <p>Orang Tua/ Wali</p>
                                        </div>
                                        <div className="mt-16">
                                            <p className="mx-auto w-36 border-b border-black pb-0.5">&nbsp;</p>
                                        </div>
                                    </div>

                                    <div className="relative flex flex-col justify-between">
                                        <div>
                                            <p>Mengetahui,</p>
                                            <p>Mudir Ma&apos;had</p>
                                        </div>
                                        <div className="pointer-events-none absolute inset-x-0 top-7 flex items-center justify-center opacity-15">
                                            <img
                                                src={assetUrl('/images/logo-mafatih.png')}
                                                alt=""
                                                className="h-16 w-auto object-contain"
                                            />
                                        </div>
                                        <div className="relative mt-16">
                                            <p className="font-bold underline underline-offset-2">
                                                {doc.lembaga?.mudir_nama}
                                            </p>
                                        </div>
                                    </div>

                                    <div className="flex flex-col justify-between">
                                        <div className="pt-4">
                                            <p>Wali Kelas</p>
                                        </div>
                                        <div className="mt-16">
                                            <p className="font-bold underline underline-offset-2">
                                                {doc.santri?.wali_kelas || '..............................'}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </footer>
                        </A4Sheet>
                    </Fragment>
                );
            })}
        </div>
    );
}
