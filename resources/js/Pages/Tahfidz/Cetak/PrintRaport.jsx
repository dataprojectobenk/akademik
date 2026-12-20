// resources/js/Pages/Tahfidz/Cetak/PrintRaport.jsx
import { Head, Link } from '@inertiajs/react';
import { appUrl, assetUrl } from '../../../lib/url';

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

function A4Sheet({ children, breakBefore = false }) {
    return (
        <section
            className={`box-border mx-auto mb-6 w-full max-w-[210mm] min-h-[297mm] bg-white px-[14mm] py-[11mm] font-sans text-[10.5px] leading-[1.3] text-black shadow-sm print:mb-0 print:w-[210mm] print:max-w-none print:min-h-[297mm] print:shadow-none ${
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
            <div className="mx-auto mb-4 flex max-w-[210mm] items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm print:hidden">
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
                const showSetoran = doc.tampilan?.tampilkan_rekap_setoran !== false;
                const showSertifikat = doc.tampilan?.tampilkan_riwayat_sertifikat !== false && (doc.sertifikats?.length ?? 0) > 0;
                const showKehadiran = doc.tampilan?.tampilkan_kehadiran_halaqah !== false;
                const showMudir = doc.tampilan?.tampilkan_ttd_mudir !== false;
                const showKoordinator = Boolean(doc.tampilan?.tampilkan_ttd_koordinator);

                const tahsinRows = [
                    { no: 1, label: 'Nilai Bacaan Halaman Acak', nilai: doc.tahsin?.nilai_bacaan_halaman_acak },
                    { no: 2, label: 'Nilai Halaman Talaqqi', nilai: doc.tahsin?.nilai_halaman_talaqqi },
                    { no: 3, label: 'Nilai Lainnya (Materi / Hafalan)', nilai: doc.tahsin?.nilai_lainnya },
                ];

                const juzRows = doc.juz_ujians ?? [];
                const signatureCols = 2 + (showMudir ? 1 : 0) + (showKoordinator ? 1 : 0);
                const signatureGridClass = {
                    2: 'grid-cols-2',
                    3: 'grid-cols-3',
                    4: 'grid-cols-4',
                }[signatureCols] ?? 'grid-cols-3';

                return (
                    <A4Sheet key={doc.id ?? idx} breakBefore={idx > 0}>
                        {/* Kop Dokumen */}
                        <div className="border-b-2 border-black pb-2 text-center">
                            <div className="text-[11px] font-semibold uppercase tracking-wide">
                                {doc.lembaga?.nama_mahad || 'Pesantren Mafatih Purwakarta'}
                            </div>
                            <h1 className="mt-0.5 text-[13px] font-bold uppercase tracking-wide">
                                {doc.judul_dokumen || (isTahsin ? 'LAPORAN HASIL BELAJAR TAHSIN AL-QURAN' : 'LAPORAN HASIL BELAJAR TAHFIDZ AL-QURAN')}
                            </h1>
                        </div>

                        {/* Identitas Santri */}
                        <header className="mt-3 grid grid-cols-12 gap-x-6 text-[10.5px] leading-[1.4]">
                            <div className="col-span-7 space-y-0.5">
                                <div className="grid grid-cols-[108px_10px_1fr]">
                                    <span>Nama Santri</span>
                                    <span>:</span>
                                    <span className="font-bold">{doc.santri?.nama_lengkap}</span>
                                </div>
                                <div className="grid grid-cols-[108px_10px_1fr]">
                                    <span>NIS / NISN</span>
                                    <span>:</span>
                                    <span>{doc.santri?.nis} / {doc.santri?.nisn || '-'}</span>
                                </div>
                                <div className="grid grid-cols-[108px_10px_1fr]">
                                    <span>Kelas Formal</span>
                                    <span>:</span>
                                    <span>{doc.santri?.kelas || '-'}</span>
                                </div>
                                <div className="grid grid-cols-[108px_10px_1fr]">
                                    <span>Halaqah</span>
                                    <span>:</span>
                                    <span>{doc.santri?.halaqah_nama || '-'}</span>
                                </div>
                            </div>

                            <div className="col-span-5 space-y-0.5">
                                <div className="grid grid-cols-[96px_10px_1fr]">
                                    <span>Tahun Ajaran</span>
                                    <span>:</span>
                                    <span>{doc.periode?.tahun_ajaran || '-'}</span>
                                </div>
                                <div className="grid grid-cols-[96px_10px_1fr]">
                                    <span>Semester</span>
                                    <span>:</span>
                                    <span>{doc.periode?.semester || '-'}</span>
                                </div>
                                <div className="grid grid-cols-[96px_10px_1fr]">
                                    <span>Mustawa</span>
                                    <span>:</span>
                                    <span className="font-bold">{doc.santri?.mustawa_nama || '-'}</span>
                                </div>
                                <div className="grid grid-cols-[96px_10px_1fr]">
                                    <span>Pembimbing</span>
                                    <span>:</span>
                                    <span>{doc.santri?.muhaffizh_nama || '-'}</span>
                                </div>
                            </div>
                        </header>

                        {/* A. PENILAIAN UTAMA (TAHSIN vs TAHFIZH) */}
                        {isTahsin ? (
                            <div className="mt-4">
                                <h2 className="mb-1 text-[10.5px] font-bold uppercase tracking-tight">
                                    A. PENILAIAN TAHSIN AL-QUR&apos;AN (MUSTAWA I)
                                </h2>
                                <table className="w-full border-collapse border-[1.5px] border-black text-[10px] leading-[1.3]">
                                    <thead>
                                        <tr>
                                            <th className="w-9 border border-black px-1.5 py-[5px] text-center font-bold">No.</th>
                                            <th className="border border-black px-2 py-[5px] text-left font-bold">Aspek Penilaian</th>
                                            <th className="w-16 border border-black px-2 py-[5px] text-center font-bold">KKM</th>
                                            <th className="w-20 border border-black px-2 py-[5px] text-center font-bold">Nilai</th>
                                            <th className="w-28 border border-black px-2 py-[5px] text-center font-bold">Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {tahsinRows.map((row) => {
                                            const hasNilai = row.nilai !== null && row.nilai !== undefined && row.nilai !== '';
                                            const comparableNilai = hasNilai
                                                ? (pembulatan === 'round_integer' ? Math.round(Number(row.nilai)) : Number(row.nilai))
                                                : null;
                                            const comparableKkm = pembulatan === 'round_integer' ? Math.round(Number(doc.kkm)) : Number(doc.kkm);

                                            return (
                                                <tr key={row.no}>
                                                    <td className="border border-black px-1.5 py-[5px] text-center">{row.no}</td>
                                                    <td className="border border-black px-2 py-[5px]">{row.label}</td>
                                                    <td className="border border-black px-2 py-[5px] text-center">{formatScore(doc.kkm, pembulatan)}</td>
                                                    <td className="border border-black px-2 py-[5px] text-center font-semibold">
                                                        {formatScore(row.nilai, pembulatan)}
                                                    </td>
                                                    <td className="border border-black px-2 py-[5px] text-center">
                                                        {comparableNilai !== null
                                                            ? comparableNilai >= comparableKkm
                                                                ? 'TUNTAS'
                                                                : 'PERLU LATIHAN'
                                                            : '-'}
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                        <tr className="bg-slate-50 font-bold">
                                            <td colSpan={3} className="border border-black px-2 py-[5px] text-right uppercase">
                                                Nilai Akhir / Predikat
                                            </td>
                                            <td className="border border-black px-2 py-[5px] text-center">
                                                {formatScore(doc.ringkasan_nilai?.nilai_akhir, pembulatan)}
                                            </td>
                                            <td className="border border-black px-2 py-[5px] text-center uppercase">
                                                {doc.ringkasan_nilai?.predikat_akhir || '-'}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>

                                <div className="mt-2 border border-black px-2.5 py-1.5 text-[10px]">
                                    <span className="font-bold">Rekomendasi Kenaikan Mustawa: </span>
                                    {doc.ringkasan_nilai?.rekomendasi_kenaikan_mustawa === true
                                        ? 'Naik ke Mustawa II (Tahfizh)'
                                        : doc.ringkasan_nilai?.rekomendasi_kenaikan_mustawa === false
                                          ? 'Pemantapan di Mustawa I (Tahsin)'
                                          : '-'}
                                </div>
                            </div>
                        ) : (
                            <>
                                {/* A. CAPAIAN HAFALAN & REKAP SETORAN */}
                                <div className="mt-3.5">
                                    <h2 className="mb-1 text-[10.5px] font-bold uppercase tracking-tight">
                                        A. CAPAIAN HAFALAN &amp; REKAP SETORAN
                                    </h2>
                                    <table className="w-full border-collapse border-[1.5px] border-black text-[10px] leading-[1.3]">
                                        <tbody>
                                            <tr>
                                                <td className="w-40 border border-black px-2 py-[4px] font-semibold">Total Hafalan Akhir</td>
                                                <td className="border border-black px-2 py-[4px] font-bold">
                                                    {doc.rekap_hafalan?.total_juz_akhir ?? 0} Juz
                                                </td>
                                                <td className="w-40 border border-black px-2 py-[4px] font-semibold">Posisi Hafalan Terkini</td>
                                                <td className="border border-black px-2 py-[4px]">
                                                    {doc.rekap_hafalan?.juz_saat_ini ? `Juz ${doc.rekap_hafalan.juz_saat_ini}` : '-'}
                                                    {doc.rekap_hafalan?.halaman_saat_ini ? ` · Hal. ${doc.rekap_hafalan.halaman_saat_ini}` : ''}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td className="border border-black px-2 py-[4px] font-semibold">Rincian Juz Hafalan</td>
                                                <td colSpan={3} className="border border-black px-2 py-[4px]">
                                                    {doc.rekap_hafalan?.rincian_hafalan || '-'}
                                                </td>
                                            </tr>
                                            {showSetoran && (
                                                <tr>
                                                    <td className="border border-black px-2 py-[4px] font-semibold">Rekap Setoran Harian</td>
                                                    <td colSpan={3} className="border border-black px-2 py-[4px]">
                                                        Ziyadah: <strong>{doc.rekap_setoran?.total_ziyadah ?? 0}</strong> hal · Dauriyyah:{' '}
                                                        <strong>{doc.rekap_setoran?.total_dauriyyah ?? 0}</strong> hal · Itqoniyyah:{' '}
                                                        <strong>{doc.rekap_setoran?.total_itqoniyyah ?? 0}</strong> hal ({doc.rekap_setoran?.frekuensi_setoran ?? 0}x setoran)
                                                    </td>
                                                </tr>
                                            )}
                                        </tbody>
                                    </table>
                                </div>

                                {/* B. UJIAN KENAIKAN JUZ */}
                                <div className="mt-3.5">
                                    <h2 className="mb-1 text-[10.5px] font-bold uppercase tracking-tight">
                                        B. PENILAIAN UJIAN KENAIKAN JUZ (KKM: {formatScore(doc.kkm, pembulatan)})
                                    </h2>
                                    <table className="w-full border-collapse border-[1.5px] border-black text-[10px] leading-[1.25]">
                                        <thead>
                                            <tr>
                                                <th className="w-8 border border-black px-1 py-[4px] text-center font-bold">No.</th>
                                                <th className="w-16 border border-black px-1.5 py-[4px] text-center font-bold">Juz</th>
                                                <th className="w-16 border border-black px-1.5 py-[4px] text-center font-bold">Tasmi&apos;</th>
                                                <th className="w-20 border border-black px-1.5 py-[4px] text-center font-bold">Munaqosyah</th>
                                                <th className="w-18 border border-black px-1.5 py-[4px] text-center font-bold">Nilai Akhir</th>
                                                <th className="border border-black px-2 py-[4px] text-left font-bold">Penguji</th>
                                                <th className="w-20 border border-black px-1.5 py-[4px] text-center font-bold">Tanggal</th>
                                                <th className="w-20 border border-black px-1.5 py-[4px] text-center font-bold">Ket.</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {juzRows.length === 0 ? (
                                                <tr>
                                                    <td colSpan={8} className="border border-black px-2 py-[5px] text-center text-slate-500">
                                                        Belum ada ujian kenaikan juz pada semester ini.
                                                    </td>
                                                </tr>
                                            ) : (
                                                juzRows.map((j, jIdx) => (
                                                    <tr key={`${j.juz_ke}-${jIdx}`}>
                                                        <td className="border border-black px-1 py-[4px] text-center">{jIdx + 1}</td>
                                                        <td className="border border-black px-1.5 py-[4px] text-center font-bold">Juz {j.juz_ke}</td>
                                                        <td className="border border-black px-1.5 py-[4px] text-center">{formatScore(j.nilai_tasmi, pembulatan)}</td>
                                                        <td className="border border-black px-1.5 py-[4px] text-center">{formatScore(j.nilai_munaqosyah, pembulatan)}</td>
                                                        <td className="border border-black px-1.5 py-[4px] text-center font-semibold">
                                                            {formatScore(j.nilai_akhir_juz, pembulatan)}
                                                        </td>
                                                        <td className="border border-black px-2 py-[4px]">{j.penguji_nama || '-'}</td>
                                                        <td className="border border-black px-1.5 py-[4px] text-center">{j.tanggal_ujian || '-'}</td>
                                                        <td className="border border-black px-1.5 py-[4px] text-center uppercase">
                                                            {j.is_remedial ? 'Remedial' : j.nilai_akhir_juz !== null ? (Number(j.nilai_akhir_juz) >= Number(doc.kkm) ? 'Lulus' : 'Belum') : '-'}
                                                        </td>
                                                    </tr>
                                                ))
                                            )}
                                            <tr className="bg-slate-50 font-bold">
                                                <td colSpan={2} className="border border-black px-2 py-[4px] text-right">
                                                    Rata-Rata / Nilai Akhir
                                                </td>
                                                <td className="border border-black px-1.5 py-[4px] text-center">
                                                    {formatScore(doc.ringkasan_nilai?.rata_rata_tasmi, 'decimal_2')}
                                                </td>
                                                <td className="border border-black px-1.5 py-[4px] text-center">
                                                    {formatScore(doc.ringkasan_nilai?.rata_rata_munaqosyah, 'decimal_2')}
                                                </td>
                                                <td className="border border-black px-1.5 py-[4px] text-center">
                                                    {formatScore(doc.ringkasan_nilai?.nilai_akhir, pembulatan)}
                                                </td>
                                                <td colSpan={3} className="border border-black px-2 py-[4px] text-center uppercase">
                                                    Predikat: {doc.ringkasan_nilai?.predikat_akhir || '-'} ({doc.ringkasan_nilai?.status_tuntas || '-'})
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>

                                    {doc.ringkasan_nilai?.rekomendasi_kenaikan_mustawa !== null
                                        && doc.ringkasan_nilai?.rekomendasi_kenaikan_mustawa !== undefined && (
                                        <div className="mt-2 border border-black px-2.5 py-1.5 text-[10px]">
                                            <span className="font-bold">Rekomendasi Kenaikan Mustawa: </span>
                                            {doc.ringkasan_nilai.rekomendasi_kenaikan_mustawa
                                                ? 'Naik ke Mustawa Berikutnya'
                                                : 'Pemantapan di Mustawa Saat Ini'}
                                        </div>
                                    )}
                                </div>
                            </>
                        )}

                        {/* KEHADIRAN HALAQAH BULANAN */}
                        {showKehadiran && (
                            <div className="mt-3.5 break-inside-avoid">
                                <h2 className="mb-1 text-[10.5px] font-bold uppercase tracking-tight">
                                    {isTahsin ? 'B' : 'C'}. KEHADIRAN HALAQAH
                                </h2>
                                <table className="w-full border-collapse border-[1.5px] border-black text-[10px] leading-[1.25]">
                                    <thead>
                                        <tr>
                                            {(doc.kehadiran_bulanan ?? []).map((bh) => (
                                                <th key={`${bh.tahun}-${bh.bulan}`} className="border border-black px-1.5 py-[4px] text-center font-bold">
                                                    {bh.label}
                                                </th>
                                            ))}
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            {(doc.kehadiran_bulanan ?? []).map((bh) => (
                                                <td key={`${bh.tahun}-${bh.bulan}`} className="border border-black px-1.5 py-[5px] text-center font-bold">
                                                    {bh.predikat || '-'}
                                                </td>
                                            ))}
                                        </tr>
                                    </tbody>
                                </table>
                                <p className="mt-1 text-[9px] text-slate-700">
                                    Keterangan Predikat: <strong>A</strong> = Baik Tanpa Catatan, <strong>B</strong> = Cukup, <strong>C</strong> = Kurang &amp; Perlu Perbaikan, <strong>D</strong> = Belum Ujian Kenaikan Juz / Sangat Perlu Perbaikan.
                                </p>
                            </div>
                        )}

                        {/* RIWAYAT SERTIFIKAT PTM / PAM */}
                        {showSertifikat && (
                            <div className="mt-3.5 break-inside-avoid">
                                <h2 className="mb-1 text-[10.5px] font-bold uppercase tracking-tight">
                                    {isTahsin ? (showKehadiran ? 'C' : 'B') : (showKehadiran ? 'D' : 'C')}. RIWAYAT SERTIFIKASI PTM / PAM
                                </h2>
                                <table className="w-full border-collapse border-[1.5px] border-black text-[10px] leading-[1.25]">
                                    <thead>
                                        <tr>
                                            <th className="w-16 border border-black px-1.5 py-[4px] text-center font-bold">Ujian</th>
                                            <th className="border border-black px-2 py-[4px] text-left font-bold">Paket Juz</th>
                                            <th className="w-20 border border-black px-1.5 py-[4px] text-center font-bold">Nilai Akhir</th>
                                            <th className="border border-black px-2 py-[4px] text-left font-bold">No. Sertifikat</th>
                                            <th className="w-24 border border-black px-1.5 py-[4px] text-center font-bold">Tanggal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {doc.sertifikats.map((sf) => (
                                            <tr key={sf.id}>
                                                <td className="border border-black px-1.5 py-[4px] text-center font-bold">{sf.jenis_ujian}</td>
                                                <td className="border border-black px-2 py-[4px]">Juz {sf.paket_juz}</td>
                                                <td className="border border-black px-1.5 py-[4px] text-center font-semibold">
                                                    {formatScore(sf.nilai_akhir, pembulatan)}
                                                </td>
                                                <td className="border border-black px-2 py-[4px]">{sf.no_sertifikat || '-'}</td>
                                                <td className="border border-black px-1.5 py-[4px] text-center">{sf.tanggal_sertifikat || '-'}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}

                        {/* CATATAN MUHAFFIZH */}
                        <div className="mt-3.5 break-inside-avoid">
                            <h2 className="mb-1 text-[10.5px] font-bold uppercase tracking-tight">
                                CATATAN MUHAFFIZH / MUSYRIFAH
                            </h2>
                            <div className="min-h-[68px] w-full whitespace-pre-line border-[1.5px] border-black px-3 py-2 text-[10px] leading-snug">
                                {doc.catatan_muhaffizh || ''}
                            </div>
                        </div>

                        {/* TANDA TANGAN */}
                        <footer className="mt-5 break-inside-avoid text-[10.5px]">
                            <div className="mb-1 text-right">
                                {doc.periode?.kota_titimangsa || 'Purwakarta'}, {doc.periode?.titimangsa || ''}
                            </div>

                            <div className={`grid gap-4 text-center ${signatureGridClass}`}>
                                <div className="flex flex-col justify-between">
                                    <div className="pt-3">
                                        <p>Orang Tua / Wali</p>
                                    </div>
                                    <div className="mt-14">
                                        <p className="mx-auto w-32 border-b border-black pb-0.5">&nbsp;</p>
                                    </div>
                                </div>

                                {showMudir && (
                                    <div className="relative flex flex-col justify-between">
                                        <div>
                                            <p>Mengetahui,</p>
                                            <p>Mudir Ma&apos;had</p>
                                        </div>
                                        <div className="pointer-events-none absolute inset-x-0 top-6 flex items-center justify-center opacity-15">
                                            <img
                                                src={assetUrl('/images/logo-mafatih.png')}
                                                alt=""
                                                className="h-14 w-auto object-contain"
                                            />
                                        </div>
                                        <div className="relative mt-14">
                                            <p className="font-bold underline underline-offset-2">
                                                {doc.lembaga?.mudir_nama || '-'}
                                            </p>
                                        </div>
                                    </div>
                                )}

                                {showKoordinator && (
                                    <div className="flex flex-col justify-between">
                                        <div className="pt-3">
                                            <p>Koordinator Tahfidz</p>
                                        </div>
                                        <div className="mt-14">
                                            <p className="font-bold underline underline-offset-2">
                                                {doc.lembaga?.koordinator_nama || '..............................'}
                                            </p>
                                        </div>
                                    </div>
                                )}

                                <div className="flex flex-col justify-between">
                                    <div className="pt-3">
                                        <p>Muhaffizh / Musyrifah</p>
                                    </div>
                                    <div className="mt-14">
                                        <p className="font-bold underline underline-offset-2">
                                            {doc.santri?.muhaffizh_nama || '..............................'}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </footer>
                    </A4Sheet>
                );
            })}
        </div>
    );
}
