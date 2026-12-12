// resources/js/Pages/Rapor/Cetak/PrintRaport.jsx
import { Head, Link } from '@inertiajs/react';
import { Fragment } from 'react';
import { appUrl } from '../../../lib/url';

export default function PrintRaport({ title = 'Cetak E-Rapor', documents = [] }) {
    return (
        <div className="min-h-screen bg-slate-100 py-6 text-slate-900 print:bg-white print:py-0">
            <Head title={title} />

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
                        Total lembar: <strong className="font-mono">{documents.length}</strong> santri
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

            {documents.map((doc, idx) => (
                <article
                    key={doc.id}
                    style={{ breakAfter: idx < documents.length - 1 ? 'page' : 'auto' }}
                    className="mx-auto mb-6 w-full max-w-[210mm] bg-white p-8 text-[11px] leading-snug shadow-sm print:mb-0 print:max-w-none print:p-4 print:shadow-none"
                >
                    {/* Kop Lembaga */}
                    <header className="border-b-2 border-slate-900 pb-2 text-center">
                        <h1 className="text-base font-bold uppercase tracking-wide">
                            LAPORAN HASIL BELAJAR SANTRI (E-RAPOR)
                        </h1>
                        <p className="text-sm font-semibold uppercase">{doc.lembaga.nama_mahad}</p>
                        {doc.lembaga.alamat && <p className="text-[10px] text-slate-600">{doc.lembaga.alamat}</p>}
                    </header>

                    {/* Identitas Santri */}
                    <section className="mt-3 grid grid-cols-2 gap-x-6 gap-y-1 text-[11px]">
                        <div className="flex justify-between gap-2">
                            <span className="text-slate-600">Nama Santri</span>
                            <span className="font-bold">: {doc.santri.nama_lengkap}</span>
                        </div>
                        <div className="flex justify-between gap-2">
                            <span className="text-slate-600">Kelas / Jenjang</span>
                            <span className="font-semibold">: {doc.santri.kelas} ({doc.santri.jenjang})</span>
                        </div>
                        <div className="flex justify-between gap-2">
                            <span className="text-slate-600">NIS / NISN</span>
                            <span className="font-mono">: {doc.santri.nis} / {doc.santri.nisn}</span>
                        </div>
                        <div className="flex justify-between gap-2">
                            <span className="text-slate-600">Tahun Ajaran / Semester</span>
                            <span>: {doc.periode.tahun_ajaran} ({doc.periode.semester})</span>
                        </div>
                    </section>

                    {/* A & B: Sikap & Perilaku */}
                    <section className="mt-3 grid grid-cols-2 gap-3">
                        {[
                            { label: 'A. SIKAP', items: doc.sikaps },
                            { label: 'B. PERILAKU', items: doc.perilakus },
                        ].map((sec) => (
                            <div key={sec.label}>
                                <h2 className="mb-1 text-[11px] font-bold uppercase">{sec.label}</h2>
                                <table className="w-full border-collapse border border-slate-700 text-[10px]">
                                    <thead>
                                        <tr className="bg-slate-100">
                                            <th className="w-7 border border-slate-700 px-1.5 py-1 text-center">No</th>
                                            <th className="border border-slate-700 px-2 py-1 text-left">Aspek</th>
                                            <th className="w-12 border border-slate-700 px-1.5 py-1 text-center">Nilai</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {sec.items.map((item, i) => (
                                            <tr key={item.nama}>
                                                <td className="border border-slate-700 px-1.5 py-0.5 text-center">{i + 1}</td>
                                                <td className="border border-slate-700 px-2 py-0.5">{item.nama}</td>
                                                <td className="border border-slate-700 px-1.5 py-0.5 text-center font-bold">
                                                    {item.predikat}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        ))}
                    </section>

                    {/* C: Nilai Akademik */}
                    <section className="mt-3">
                        <h2 className="mb-1 text-[11px] font-bold uppercase">C. PENGETAHUAN &amp; CAPAIAN AKADEMIK</h2>
                        <table className="w-full border-collapse border border-slate-700 text-[10px]">
                            <thead>
                                <tr className="bg-slate-100">
                                    <th className="w-7 border border-slate-700 px-1.5 py-1 text-center">No</th>
                                    <th className="border border-slate-700 px-2 py-1 text-left">Mata Pelajaran</th>
                                    <th className="w-12 border border-slate-700 px-1.5 py-1 text-center">KKM</th>
                                    <th className="w-14 border border-slate-700 px-1.5 py-1 text-center">Nilai</th>
                                    <th className="w-14 border border-slate-700 px-1.5 py-1 text-center">Minat</th>
                                    <th className="w-28 border border-slate-700 px-2 py-1 text-center">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                {[
                                    { label: 'Mata Pelajaran Pokok', list: doc.mapel_pokok },
                                    { label: 'Mata Pelajaran Tambahan', list: doc.mapel_tambahan },
                                ].map(
                                    (grp) =>
                                        grp.list.length > 0 && (
                                            <Fragment key={grp.label}>
                                                <tr className="bg-slate-50 font-bold">
                                                    <td colSpan={6} className="border border-slate-700 px-2 py-1">
                                                        {grp.label}
                                                    </td>
                                                </tr>
                                                {grp.list.map((m, i) => (
                                                    <tr key={`${grp.label}-${m.nama}`}>
                                                        <td className="border border-slate-700 px-1.5 py-0.5 text-center">{i + 1}</td>
                                                        <td className="border border-slate-700 px-2 py-0.5">
                                                            {m.nama}
                                                            {m.is_remedial ? ' (Remedial)' : ''}
                                                        </td>
                                                        <td className="border border-slate-700 px-1.5 py-0.5 text-center font-mono">
                                                            {m.kkm.toFixed(0)}
                                                        </td>
                                                        <td className="border border-slate-700 px-1.5 py-0.5 text-center font-mono font-bold">
                                                            {m.nilai_akademik !== null ? m.nilai_akademik.toFixed(2) : '-'}
                                                        </td>
                                                        <td className="border border-slate-700 px-1.5 py-0.5 text-center font-bold">
                                                            {m.predikat_minat}
                                                        </td>
                                                        <td className="border border-slate-700 px-2 py-0.5 text-center font-semibold">
                                                            {m.status_tuntas}
                                                        </td>
                                                    </tr>
                                                ))}
                                            </Fragment>
                                        ),
                                )}
                                <tr className="bg-slate-50 font-bold">
                                    <td colSpan={3} className="border border-slate-700 px-2 py-1 text-right">
                                        Jumlah / Rata-rata Nilai / Peringkat
                                    </td>
                                    <td className="border border-slate-700 px-1.5 py-1 text-center font-mono">
                                        {doc.rekap.jumlah_nilai}
                                    </td>
                                    <td className="border border-slate-700 px-1.5 py-1 text-center font-mono">
                                        {doc.rekap.rata_rata_nilai}
                                    </td>
                                    <td className="border border-slate-700 px-2 py-1 text-center">
                                        Peringkat {doc.rekap.peringkat} dari {doc.rekap.total_siswa}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </section>

                    {/* D, E, F */}
                    <section className="mt-3 grid grid-cols-2 gap-3">
                        <div>
                            <h2 className="mb-1 text-[11px] font-bold uppercase">D. EKSTRAKURIKULER</h2>
                            <table className="w-full border-collapse border border-slate-700 text-[10px]">
                                <thead>
                                    <tr className="bg-slate-100">
                                        <th className="border border-slate-700 px-2 py-1 text-left">Kegiatan</th>
                                        <th className="w-12 border border-slate-700 px-1 py-1 text-center">Minat</th>
                                        <th className="w-14 border border-slate-700 px-1 py-1 text-center">Sungguh</th>
                                        <th className="w-12 border border-slate-700 px-1 py-1 text-center">Inovasi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {doc.ekskuls.length === 0 ? (
                                        <tr>
                                            <td colSpan={4} className="border border-slate-700 px-2 py-1 text-center text-slate-500">
                                                -
                                            </td>
                                        </tr>
                                    ) : (
                                        doc.ekskuls.map((ex) => (
                                            <tr key={ex.nama}>
                                                <td className="border border-slate-700 px-2 py-0.5">{ex.nama}</td>
                                                <td className="border border-slate-700 px-1 py-0.5 text-center font-bold">{ex.minat}</td>
                                                <td className="border border-slate-700 px-1 py-0.5 text-center font-bold">{ex.kesungguhan}</td>
                                                <td className="border border-slate-700 px-1 py-0.5 text-center font-bold">{ex.inovasi}</td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>

                            <h2 className="mt-2.5 mb-1 text-[11px] font-bold uppercase">F. KETIDAKHADIRAN</h2>
                            <table className="w-full border-collapse border border-slate-700 text-[10px]">
                                <tbody>
                                    <tr>
                                        <td className="border border-slate-700 px-2 py-0.5">Sakit</td>
                                        <td className="w-20 border border-slate-700 px-2 py-0.5 text-right font-mono">{doc.absensi.sakit} hari</td>
                                    </tr>
                                    <tr>
                                        <td className="border border-slate-700 px-2 py-0.5">Izin</td>
                                        <td className="border border-slate-700 px-2 py-0.5 text-right font-mono">{doc.absensi.izin} hari</td>
                                    </tr>
                                    <tr>
                                        <td className="border border-slate-700 px-2 py-0.5">Tanpa Keterangan</td>
                                        <td className="border border-slate-700 px-2 py-0.5 text-right font-mono">{doc.absensi.tanpa_keterangan} hari</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div>
                            <h2 className="mb-1 text-[11px] font-bold uppercase">E. PRESTASI SANTRI</h2>
                            <table className="w-full border-collapse border border-slate-700 text-[10px]">
                                <thead>
                                    <tr className="bg-slate-100">
                                        <th className="border border-slate-700 px-2 py-1 text-left">Jenis Kegiatan</th>
                                        <th className="border border-slate-700 px-2 py-1 text-left">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {doc.prestasis.length === 0 ? (
                                        <tr>
                                            <td colSpan={2} className="border border-slate-700 px-2 py-1 text-center text-slate-500">
                                                -
                                            </td>
                                        </tr>
                                    ) : (
                                        doc.prestasis.map((pr, i) => (
                                            <tr key={`${pr.jenis_kegiatan}-${i}`}>
                                                <td className="border border-slate-700 px-2 py-0.5">{pr.jenis_kegiatan}</td>
                                                <td className="border border-slate-700 px-2 py-0.5">{pr.keterangan_nilai}</td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>

                            <h2 className="mt-2.5 mb-1 text-[11px] font-bold uppercase">G. CATATAN ASATIDZ</h2>
                            <div className="min-h-14 border border-slate-700 p-2 text-[10px]">{doc.catatan_asatidz}</div>
                        </div>
                    </section>

                    {/* Tanggapan Orang Tua & Tanda Tangan */}
                    <section className="mt-3">
                        <h2 className="mb-1 text-[10px] font-bold uppercase">TANGGAPAN ORANG TUA / WALI</h2>
                        <div className="min-h-10 border border-slate-700 p-2 text-[10px]">
                            {doc.tanggapan_orang_tua || ''}
                        </div>
                    </section>

                    <footer className="mt-5 grid grid-cols-3 gap-4 text-center text-[10px]">
                        <div>
                            <p>Mengetahui,</p>
                            <p className="font-semibold">Orang Tua / Wali Santri</p>
                            <div className="h-14" />
                            <p className="border-t border-slate-700 pt-0.5 font-semibold">(..........................................)</p>
                        </div>
                        <div>
                            <p>&nbsp;</p>
                            <p className="font-semibold">Mudir Ma&apos;had</p>
                            <div className="h-14" />
                            <p className="border-t border-slate-700 pt-0.5 font-bold underline">{doc.lembaga.mudir_nama}</p>
                        </div>
                        <div>
                            <p>
                                {doc.periode.kota_titimangsa}, {doc.periode.titimangsa}
                            </p>
                            <p className="font-semibold">Wali Kelas</p>
                            <div className="h-14" />
                            <p className="border-t border-slate-700 pt-0.5 font-bold underline">{doc.santri.wali_kelas}</p>
                        </div>
                    </footer>
                </article>
            ))}
        </div>
    );
}
