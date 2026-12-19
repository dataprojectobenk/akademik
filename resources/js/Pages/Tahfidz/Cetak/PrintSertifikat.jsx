// resources/js/Pages/Tahfidz/Cetak/PrintSertifikat.jsx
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

export default function PrintTahfidzSertifikat({
    title = 'Cetak Sertifikat Tahfidz',
    backUrl = '/tahfidz/cetak',
    sertifikats = [],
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
                    .sertifikat-page-break {
                        break-before: page;
                        page-break-before: always;
                    }
                }
            `}</style>

            <div className="mx-auto mb-4 flex max-w-[210mm] items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm print:hidden">
                <Link
                    href={backUrl.startsWith('http') ? backUrl : appUrl(backUrl)}
                    className="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                >
                    &larr; Kembali
                </Link>
                <button
                    type="button"
                    onClick={() => window.print()}
                    className="rounded-lg bg-[#0B1713] px-4 py-2 text-xs font-semibold text-white hover:bg-[#162C24]"
                >
                    Cetak / Simpan PDF Sertifikat (A4)
                </button>
            </div>

            {sertifikats.map((sf, idx) => {
                const pembulatan = sf.tampilan?.pembulatan_nilai ?? 'round_integer';
                const showMudir = sf.tampilan?.tampilkan_ttd_mudir !== false;
                const showKoordinator = Boolean(sf.tampilan?.tampilkan_ttd_koordinator);

                return (
                    <section
                        key={sf.id ?? idx}
                        className={`box-border mx-auto mb-6 w-full max-w-[210mm] min-h-[297mm] bg-white p-[14mm] font-sans text-black shadow-sm print:mb-0 print:w-[210mm] print:max-w-none print:min-h-[297mm] print:shadow-none ${
                            idx > 0 ? 'sertifikat-page-break' : ''
                        }`}
                    >
                        <div className="relative flex min-h-[269mm] flex-col justify-between border-[3px] border-double border-black p-8">
                            {/* Watermark Logo */}
                            <div className="pointer-events-none absolute inset-0 flex items-center justify-center opacity-[0.07]">
                                <img
                                    src={assetUrl('/images/logo-mafatih.png')}
                                    alt=""
                                    className="h-64 w-auto object-contain"
                                />
                            </div>

                            <div className="relative">
                                {/* Header */}
                                <div className="border-b-2 border-black pb-4 text-center">
                                    <img
                                        src={assetUrl('/images/logo-mafatih.png')}
                                        alt="Logo Ma'had"
                                        className="mx-auto mb-2 h-14 w-auto object-contain"
                                    />
                                    <div className="text-xs font-bold uppercase tracking-widest">
                                        {sf.lembaga?.nama_mahad || 'Pesantren Mafatih Purwakarta'}
                                    </div>
                                    <h1 className="mt-1 text-xl font-extrabold uppercase tracking-wider">
                                        SERTIFIKAT KELULUSAN HAFALAN AL-QUR&apos;AN
                                    </h1>
                                    <div className="mt-1 text-xs font-semibold uppercase tracking-wide text-slate-700">
                                        {sf.jenis_label}
                                    </div>
                                    <div className="mt-2 font-mono text-[11px]">
                                        Nomor: <strong>{sf.no_sertifikat}</strong>
                                        {sf.no_bulan_keluar && sf.no_bulan_keluar !== '-' ? ` · Bulan Keluar: ${sf.no_bulan_keluar}` : ''}
                                    </div>
                                </div>

                                {/* Identitas Penerima */}
                                <div className="mt-6 text-center text-xs leading-relaxed">
                                    <p>Dengan memohon ridha Allah Subhanahu wa Ta&apos;ala, pimpinan dan dewan asatidz Tahfidz menerangkan bahwa:</p>
                                    <div className="mt-3 text-lg font-extrabold uppercase tracking-wide underline underline-offset-4">
                                        {sf.santri?.nama_lengkap}
                                    </div>
                                    <div className="mt-1 font-mono text-xs text-slate-700">
                                        NIS {sf.santri?.nis} · Kelas {sf.santri?.kelas} · {sf.santri?.mustawa_nama}
                                    </div>
                                    <p className="mt-4">
                                        Telah menyelesaikan ujian hafalan Al-Qur&apos;an paket{' '}
                                        <strong>{sf.jenis_ujian} (Juz {sf.paket_juz})</strong> pada Tahun Ajaran{' '}
                                        <strong>{sf.periode?.tahun_ajaran}</strong> Semester <strong>{sf.periode?.semester}</strong>{' '}
                                        dengan rincian nilai sebagai berikut:
                                    </p>
                                </div>

                                {/* Tabel Rincian Juz */}
                                <div className="mt-5">
                                    <table className="w-full border-collapse border-[1.5px] border-black text-[10.5px]">
                                        <thead>
                                            <tr>
                                                <th className="w-10 border border-black px-2 py-1.5 text-center font-bold">No</th>
                                                <th className="w-20 border border-black px-2 py-1.5 text-center font-bold">Juz ke-</th>
                                                <th className="w-20 border border-black px-2 py-1.5 text-center font-bold">Tasmi&apos;</th>
                                                <th className="w-24 border border-black px-2 py-1.5 text-center font-bold">Munaqosyah</th>
                                                <th className="w-20 border border-black px-2 py-1.5 text-center font-bold">Nilai Juz</th>
                                                <th className="border border-black px-2 py-1.5 text-left font-bold">Penguji</th>
                                                <th className="w-24 border border-black px-2 py-1.5 text-center font-bold">Tanggal</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {(sf.juzs ?? []).map((j, jIdx) => (
                                                <tr key={`${j.juz_ke}-${jIdx}`}>
                                                    <td className="border border-black px-2 py-1.5 text-center">{jIdx + 1}</td>
                                                    <td className="border border-black px-2 py-1.5 text-center font-bold">Juz {j.juz_ke}</td>
                                                    <td className="border border-black px-2 py-1.5 text-center">{formatScore(j.nilai_tasmi, pembulatan)}</td>
                                                    <td className="border border-black px-2 py-1.5 text-center">{formatScore(j.nilai_munaqosyah, pembulatan)}</td>
                                                    <td className="border border-black px-2 py-1.5 text-center font-semibold">
                                                        {formatScore(j.nilai_akhir_juz, pembulatan)}
                                                    </td>
                                                    <td className="border border-black px-2 py-1.5">{j.penguji_nama}</td>
                                                    <td className="border border-black px-2 py-1.5 text-center">{j.tanggal_ujian}</td>
                                                </tr>
                                            ))}
                                            <tr className="bg-slate-50 font-bold">
                                                <td colSpan={2} className="border border-black px-2 py-1.5 text-right uppercase">
                                                    Rata-Rata &amp; Nilai Akhir
                                                </td>
                                                <td className="border border-black px-2 py-1.5 text-center">
                                                    {formatScore(sf.rata_rata_tasmi, 'decimal_2')}
                                                </td>
                                                <td className="border border-black px-2 py-1.5 text-center">
                                                    {formatScore(sf.rata_rata_munaqosyah, 'decimal_2')}
                                                </td>
                                                <td className="border border-black px-2 py-1.5 text-center text-sm">
                                                    {formatScore(sf.nilai_akhir, pembulatan)}
                                                </td>
                                                <td colSpan={2} className="border border-black px-2 py-1.5 text-center uppercase">
                                                    Predikat: {sf.predikat_akhir || '-'}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                {sf.catatan && (
                                    <div className="mt-4 border border-black px-3 py-2 text-[10.5px]">
                                        <strong>Catatan:</strong> {sf.catatan}
                                    </div>
                                )}
                            </div>

                            {/* Blok Tanda Tangan */}
                            <footer className="relative mt-8 text-[11px]">
                                <div className="mb-2 text-right">
                                    {sf.periode?.kota_titimangsa || 'Purwakarta'}, {sf.tanggal_sertifikat}
                                </div>
                                <div className={`grid gap-6 text-center ${showMudir && showKoordinator ? 'grid-cols-2' : 'grid-cols-1'}`}>
                                    {showKoordinator && (
                                        <div>
                                            <p>Koordinator Tahfidz</p>
                                            <div className="mt-16 font-bold underline underline-offset-2">
                                                {sf.lembaga?.koordinator_nama || '..............................'}
                                            </div>
                                        </div>
                                    )}
                                    {showMudir && (
                                        <div>
                                            <p>Mengetahui, Mudir Ma&apos;had</p>
                                            <div className="mt-16 font-bold underline underline-offset-2">
                                                {sf.lembaga?.mudir_nama || '-'}
                                            </div>
                                        </div>
                                    )}
                                </div>
                            </footer>
                        </div>
                    </section>
                );
            })}
        </div>
    );
}
