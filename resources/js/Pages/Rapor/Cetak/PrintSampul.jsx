// resources/js/Pages/Rapor/Cetak/PrintSampul.jsx
import { Head, Link } from '@inertiajs/react';
import { appUrl, assetUrl } from '../../../lib/url';

export default function PrintSampul({ title = 'Cetak Sampul Raport', covers = [] }) {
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
                    .sampul-page-break {
                        break-before: page;
                        page-break-before: always;
                    }
                }
            `}</style>

            {/* Toolbar Cetak */}
            <div className="mx-auto mb-4 flex max-w-[210mm] items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm print:hidden">
                <div className="flex items-center gap-2">
                    <Link
                        href={appUrl('/rapor/cetak')}
                        className="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        &larr; Kembali ke Rekap
                    </Link>
                    <span className="text-xs text-slate-500">
                        Total sampul: <strong className="font-mono">{covers.length}</strong> santri
                    </span>
                </div>
                <button
                    type="button"
                    onClick={() => window.print()}
                    className="rounded-lg bg-[#0B1713] px-4 py-2 text-xs font-semibold text-white hover:bg-[#162C24]"
                >
                    Cetak Sampul / Simpan PDF (A4)
                </button>
            </div>

            {covers.map((cover, idx) => (
                <article
                    key={cover.id}
                    className={`box-border mx-auto mb-6 flex min-h-[297mm] w-full max-w-[210mm] flex-col items-center justify-between bg-white px-[14mm] py-[14mm] text-center shadow-sm print:mb-0 print:h-[296mm] print:min-h-[296mm] print:w-[210mm] print:max-w-none print:overflow-hidden print:shadow-none ${
                        idx > 0 ? 'sampul-page-break' : ''
                    }`}
                >
                    {/* Judul Atas */}
                    <header className="space-y-1.5 tracking-wide">
                        <h1 className="text-lg font-bold uppercase text-black">
                            LAPORAN PENILAIAN HASIL BELAJAR SANTRI
                        </h1>
                        <p className="text-base font-bold uppercase text-black">
                            PESANTREN MAFATIH
                        </p>
                        <p className="text-base font-bold uppercase text-black">
                            {cover.tingkat_label}
                        </p>
                    </header>

                    {/* Logo & Tagline Tengah */}
                    <div className="my-auto flex flex-col items-center justify-center py-10">
                        <div className="flex items-center justify-center gap-4">
                            <div className="text-left leading-[0.95]">
                                <div className="text-[46px] font-extrabold tracking-tight text-[#7A1FA2]">
                                    Pesantren
                                </div>
                                <div className="text-[52px] font-extrabold tracking-tight text-[#7A1FA2]">
                                    Mafatih
                                </div>
                            </div>
                            <img
                                src={assetUrl('/images/logo-mafatih.png')}
                                alt="Logo Pesantren Mafatih"
                                className="h-32 w-auto object-contain"
                            />
                        </div>
                        <p className="mt-3 text-[23px] font-medium tracking-wide text-[#B4842C]">
                            Tahfizh, Sains dan Leadership
                        </p>
                    </div>

                    {/* Kotak Identitas Santri di Bawah */}
                    <footer className="w-full max-w-md pb-4">
                        <table className="w-full border-collapse border-2 border-black text-left text-xs">
                            <tbody>
                                <tr>
                                    <td className="w-36 border border-black px-3 py-2 font-bold uppercase text-black">
                                        NAMA SANTRI
                                    </td>
                                    <td className="border border-black px-3 py-2 font-medium text-black">
                                        {cover.nama_lengkap}
                                    </td>
                                </tr>
                                <tr>
                                    <td className="border border-black px-3 py-2 font-bold uppercase text-black">
                                        NO. INDUK
                                    </td>
                                    <td className="border border-black px-3 py-2 font-mono font-medium text-black">
                                        {cover.no_induk}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </footer>
                </article>
            ))}
        </div>
    );
}
