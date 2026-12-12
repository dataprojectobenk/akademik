// resources/js/Pages/Rapor/Cetak/PrintBiodata.jsx
import { Head, Link } from '@inertiajs/react';
import { appUrl } from '../../../lib/url';

export default function PrintBiodata({ lembaga, periode, santri }) {
    const rows = [
        ['1. Nama Lengkap Santri', santri.nama_lengkap],
        ['2. NIS / NISN', `${santri.nis} / ${santri.nisn}`],
        ['3. Tempat, Tanggal Lahir', `${santri.tempat_lahir}, ${santri.tanggal_lahir}`],
        ['4. Jenis Kelamin', santri.jenis_kelamin],
        ['5. Agama', santri.agama],
        ['6. Pendidikan Sebelumnya', santri.pendidikan_sebelumnya],
        ['7. Diterima di Kelas', santri.kelas],
        ['8. Alamat Santri', santri.alamat],
        ['9. Nama Ayah', santri.orang_tua.nama_ayah],
        ['10. Pekerjaan Ayah', santri.orang_tua.profesi_ayah],
        ['11. Alamat Ayah', santri.orang_tua.alamat_ayah],
        ['12. Nama Ibu', santri.orang_tua.nama_ibu],
        ['13. Pekerjaan Ibu', santri.orang_tua.profesi_ibu],
        ['14. Alamat Ibu', santri.orang_tua.alamat_ibu],
        ['15. Nama Wali', santri.orang_tua.nama_wali],
        ['16. Pekerjaan Wali', santri.orang_tua.profesi_wali],
        ['17. Alamat Wali', santri.orang_tua.alamat_wali],
        ['18. Nomor Telepon / HP Orang Tua', santri.orang_tua.no_hp_orang_tua],
    ];

    return (
        <div className="min-h-screen bg-slate-100 py-6 text-slate-900 print:bg-white print:py-0">
            <Head title={`Biodata - ${santri.nama_lengkap}`} />

            <div className="mx-auto mb-4 flex max-w-[210mm] items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm print:hidden">
                <Link
                    href={appUrl('/rapor/cetak')}
                    className="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                >
                    &larr; Kembali
                </Link>
                <button
                    type="button"
                    onClick={() => window.print()}
                    className="rounded-lg bg-[#0B1713] px-4 py-2 text-xs font-semibold text-white hover:bg-[#162C24]"
                >
                    Cetak Biodata / PDF (A4)
                </button>
            </div>

            <article className="mx-auto w-full max-w-[210mm] bg-white p-10 text-xs shadow-sm print:max-w-none print:p-6 print:shadow-none">
                <header className="border-b-2 border-slate-900 pb-3 text-center">
                    <h1 className="text-base font-bold uppercase tracking-wide">
                        KETERANGAN TENTANG DIRI SANTRI (BIODATA RAPORT)
                    </h1>
                    <p className="mt-0.5 text-sm font-semibold uppercase">{lembaga.nama_mahad}</p>
                    {lembaga.alamat && <p className="text-[11px] text-slate-600">{lembaga.alamat}</p>}
                </header>

                <table className="mt-6 w-full border-collapse text-xs">
                    <tbody>
                        {rows.map(([label, value]) => (
                            <tr key={label} className="border-b border-slate-200">
                                <td className="w-60 py-2 pr-3 font-medium text-slate-700">{label}</td>
                                <td className="w-4 py-2 text-center">:</td>
                                <td className="py-2 font-semibold text-slate-900">{value}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>

                <footer className="mt-10 flex justify-end">
                    <div className="w-64 text-center text-xs">
                        <p>
                            {periode.kota_titimangsa}, {periode.titimangsa}
                        </p>
                        <p className="mt-0.5 font-semibold">Mudir Ma&apos;had {lembaga.nama_mahad}</p>
                        <div className="h-16" />
                        <p className="font-bold underline">{lembaga.mudir_nama}</p>
                    </div>
                </footer>
            </article>
        </div>
    );
}
