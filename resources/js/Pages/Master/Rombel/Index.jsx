// resources/js/Pages/Master/Rombel/Index.jsx
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useRef, useState } from 'react';
import {
    FieldError,
    FormErrorAlert,
    fieldBorderClass,
    scrollToFirstFormError,
} from '../../../Components/FormErrorFeedback';
import ModalDialog from '../../../Components/ModalDialog';
import SearchableSelect from '../../../Components/SearchableSelect';
import ZenithShell from '../../../Components/ZenithShell';
import { appUrl } from '../../../lib/url';

const KELAS_FIELD_IDS = {
    tahun_ajaran_id: 'km-ta',
    jenjang: 'km-jenjang',
    tingkat_kelas: 'km-tingkat',
    nama_kelas: 'km-nama',
    jenis_kelamin: 'km-gender',
    kkm_default: 'km-kkm',
    wali_kelas_id: 'km-wali',
};

function genderBadgeClass(jenisKelamin) {
    return jenisKelamin === 'P'
        ? 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300'
        : 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900/60 dark:bg-sky-950/40 dark:text-sky-300';
}

export default function RombelIndex({
    tahunAjarans = [],
    selectedTahunAjaranId = null,
    kelasList = [],
    asatidzOptions = [],
    periodeAktif = null,
}) {
    const { auth } = usePage().props;
    const user = auth?.user;

    const [kelasModalOpen, setKelasModalOpen] = useState(false);
    const [cloneRombelModalOpen, setCloneRombelModalOpen] = useState(false);
    const [editingKelas, setEditingKelas] = useState(null);
    const [genderFilter, setGenderFilter] = useState('all');
    const kelasFormRef = useRef(null);

    const visibleKelasList = genderFilter === 'all'
        ? kelasList
        : kelasList.filter((k) => (k.jenis_kelamin ?? 'L') === genderFilter);

    const defaultTaId = selectedTahunAjaranId
        ? String(selectedTahunAjaranId)
        : tahunAjarans[0]?.id
          ? String(tahunAjarans[0].id)
          : '';

    const kelasForm = useForm({
        tahun_ajaran_id: defaultTaId,
        jenjang: 'wustha',
        tingkat_kelas: 7,
        nama_kelas: '',
        jenis_kelamin: 'L',
        wali_kelas_id: '',
        kkm_default: 60,
    });

    const otherTahunAjarans = tahunAjarans.filter((ta) => String(ta.id) !== defaultTaId);
    const cloneRombelForm = useForm({
        source_tahun_ajaran_id: otherTahunAjarans[0]?.id ? String(otherTahunAjarans[0].id) : '',
        target_tahun_ajaran_id: defaultTaId,
        include_mapels: true,
    });

    const openCloneRombelModal = () => {
        cloneRombelForm.clearErrors();
        cloneRombelForm.setData({
            source_tahun_ajaran_id: otherTahunAjarans[0]?.id ? String(otherTahunAjarans[0].id) : '',
            target_tahun_ajaran_id: defaultTaId,
            include_mapels: true,
        });
        setCloneRombelModalOpen(true);
    };

    const submitCloneRombel = (e) => {
        e.preventDefault();
        cloneRombelForm.post(appUrl('/kurikulum/rombel/clone'), {
            onSuccess: () => setCloneRombelModalOpen(false),
        });
    };

    const handleChangeTahunAjaran = (taId) => {
        router.get(
            appUrl('/rombel'),
            taId ? { tahun_ajaran_id: taId } : {},
            { preserveState: true, replace: true },
        );
    };

    const openCreateKelas = () => {
        setEditingKelas(null);
        kelasForm.clearErrors();
        kelasForm.setData({
            tahun_ajaran_id: defaultTaId,
            jenjang: 'wustha',
            tingkat_kelas: 7,
            nama_kelas: '',
            jenis_kelamin: genderFilter === 'P' ? 'P' : 'L',
            wali_kelas_id: '',
            kkm_default: 60,
        });
        setKelasModalOpen(true);
    };

    const openEditKelas = (kelas) => {
        setEditingKelas(kelas);
        kelasForm.clearErrors();
        kelasForm.setData({
            tahun_ajaran_id: String(kelas.tahun_ajaran_id),
            jenjang: kelas.jenjang,
            tingkat_kelas: kelas.tingkat_kelas,
            nama_kelas: kelas.nama_kelas,
            jenis_kelamin: kelas.jenis_kelamin ?? 'L',
            wali_kelas_id: kelas.wali_kelas_id ? String(kelas.wali_kelas_id) : '',
            kkm_default: kelas.kkm_default,
        });
        setKelasModalOpen(true);
    };

    const submitKelas = (e) => {
        e.preventDefault();
        const options = {
            onSuccess: () => setKelasModalOpen(false),
            onError: (errors) => scrollToFirstFormError(errors, kelasFormRef, KELAS_FIELD_IDS),
        };
        if (editingKelas) {
            kelasForm.put(appUrl(`/kurikulum/kelas/${editingKelas.id}`), options);
        } else {
            kelasForm.post(appUrl('/kurikulum/kelas'), options);
        }
    };

    return (
        <>
            <Head title="Rombel & Wali Kelas" />

            <ZenithShell
                activeNav="rombel"
                user={user}
                periodeLabel={
                    periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum Ada Periode'
                }
            >
                <div className="mx-auto max-w-7xl space-y-4">
                    {/* Compact Page Header */}
                    <div className="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
                        <div className="min-w-0">
                            <div className="flex items-center gap-2">
                                <h1 className="truncate text-lg font-bold tracking-tight text-slate-900 sm:text-xl dark:text-white">
                                    Rombel &amp; Wali Kelas
                                </h1>
                                <span className="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold tabular-nums text-slate-600 dark:bg-gray-800 dark:text-gray-300">
                                    {kelasList.length}
                                </span>
                            </div>
                            <p className="mt-0.5 hidden text-xs text-slate-500 sm:block dark:text-gray-400">
                                Kelola kelas baru (Wustha/Ulya), penetapan wali kelas, dan KKM bawaan. Plot mata pelajaran dilakukan terpisah di menu Kurikulum.
                            </p>
                        </div>

                        <div className="flex flex-wrap shrink-0 items-center justify-between gap-2 sm:justify-end">
                            <Link
                                href={appUrl('/manajemen-kelas')}
                                className="inline-flex h-9 items-center rounded-lg border border-emerald-600 bg-emerald-50 px-3 text-xs font-semibold whitespace-nowrap text-emerald-700 hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300"
                            >
                                Manajemen Kelas
                            </Link>
                            {otherTahunAjarans.length > 0 && (
                                <button
                                    type="button"
                                    onClick={openCloneRombelModal}
                                    className="inline-flex h-9 items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold whitespace-nowrap text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200 dark:hover:bg-gray-800"
                                >
                                    Salin Rombel TA Lalu
                                </button>
                            )}
                            <Link
                                href={appUrl('/kurikulum')}
                                className="inline-flex h-9 items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold whitespace-nowrap text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200 dark:hover:bg-gray-800"
                            >
                                Plot Mapel &rarr;
                            </Link>
                            <button
                                type="button"
                                onClick={openCreateKelas}
                                className="inline-flex h-9 items-center rounded-lg bg-[#0B1713] px-3.5 text-xs font-semibold whitespace-nowrap text-white transition-colors hover:bg-[#162C24] dark:bg-emerald-500 dark:text-slate-950 dark:hover:bg-emerald-400"
                            >
                                + Tambah Rombel
                            </button>
                        </div>
                    </div>

                    {/* Unified Card */}
                    <section className="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                        {/* Filter Bar */}
                        <div className="flex flex-col gap-2 border-b border-slate-200 bg-slate-50/60 p-3 sm:flex-row sm:items-center sm:justify-between dark:border-[#1F2937] dark:bg-[#0B0F17]/60">
                            <div className="flex flex-wrap items-center gap-2">
                                <label htmlFor="rombel-filter-ta" className="text-xs font-medium text-slate-600 dark:text-gray-300">
                                    Tahun Ajaran:
                                </label>
                                <select
                                    id="rombel-filter-ta"
                                    value={selectedTahunAjaranId ? String(selectedTahunAjaranId) : ''}
                                    onChange={(e) => handleChangeTahunAjaran(e.target.value)}
                                    className="h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 focus:border-emerald-600 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-emerald-600 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200"
                                >
                                    {tahunAjarans.map((ta) => (
                                        <option key={ta.id} value={String(ta.id)}>
                                            {ta.nama} {ta.is_active ? '(Aktif)' : ''}
                                        </option>
                                    ))}
                                </select>

                                <div className="inline-flex rounded-lg border border-slate-200 bg-white p-0.5 dark:border-gray-700 dark:bg-[#111827]">
                                    {[
                                        { value: 'all', label: 'Semua' },
                                        { value: 'L', label: 'Ikhwan' },
                                        { value: 'P', label: 'Akhwat' },
                                    ].map((opt) => (
                                        <button
                                            key={opt.value}
                                            type="button"
                                            onClick={() => setGenderFilter(opt.value)}
                                            className={`rounded-md px-2.5 py-1 text-[11px] font-semibold transition-colors ${
                                                genderFilter === opt.value
                                                    ? 'bg-[#0B1713] text-white dark:bg-emerald-500 dark:text-slate-950'
                                                    : 'text-slate-600 hover:bg-slate-100 dark:text-gray-300 dark:hover:bg-gray-800'
                                            }`}
                                        >
                                            {opt.label}
                                        </button>
                                    ))}
                                </div>
                            </div>
                            <p className="text-[11px] text-slate-500 dark:text-gray-400">
                                Kelas Ikhwan &amp; Akhwat dipisah. Mapel dipilih khusus per rombel di Kurikulum.
                            </p>
                        </div>

                        {visibleKelasList.length === 0 ? (
                            <div className="px-4 py-10 text-center text-xs text-slate-400 dark:text-gray-500">
                                Belum ada rombel yang sesuai filter. Klik &ldquo;+ Tambah Rombel&rdquo; untuk membuat kelas baru.
                            </div>
                        ) : (
                            <>
                                {/* Mobile Compact List (< md) */}
                                <ul className="divide-y divide-slate-100 md:hidden dark:divide-gray-800">
                                    {visibleKelasList.map((kelas) => (
                                        <li key={kelas.id} className="px-3.5 py-3">
                                            <div className="flex items-start justify-between gap-2">
                                                <div className="min-w-0">
                                                    <div className="flex flex-wrap items-center gap-1.5">
                                                        <span className="text-xs font-bold text-slate-900 dark:text-white">
                                                            {kelas.nama_kelas}
                                                        </span>
                                                        <span className={`rounded border px-1.5 py-0.5 text-[10px] font-semibold ${genderBadgeClass(kelas.jenis_kelamin)}`}>
                                                            {kelas.jenis_kelamin === 'P' ? 'Akhwat' : 'Ikhwan'}
                                                        </span>
                                                        <span className="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium uppercase text-slate-600 dark:bg-gray-800 dark:text-gray-300">
                                                            {kelas.jenjang} · {kelas.tingkat_kelas}
                                                        </span>
                                                    </div>
                                                    <p className="mt-0.5 text-[11px] text-slate-500 dark:text-gray-400">
                                                        Wali: <span className="font-medium text-slate-700 dark:text-gray-200">{kelas.wali_kelas_nama}</span>
                                                    </p>
                                                    <p className="mt-0.5 font-mono text-[11px] text-slate-400 dark:text-gray-500">
                                                        {kelas.santri_count} santri · KKM {kelas.kkm_default} · {kelas.mapel_count} mapel
                                                    </p>
                                                </div>
                                                <div className="flex shrink-0 flex-col items-end gap-1">
                                                    <button
                                                        type="button"
                                                        onClick={() => openEditKelas(kelas)}
                                                        className="rounded border border-slate-200 px-2.5 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:text-gray-300"
                                                    >
                                                        Edit / Wali
                                                    </button>
                                                    <Link
                                                        href={appUrl(`/manajemen-kelas?tahun_ajaran_id=${kelas.tahun_ajaran_id}&kelas_id=${kelas.id}`)}
                                                        className="rounded border border-sky-200 bg-sky-50/70 px-2.5 py-1 text-[11px] font-medium text-sky-700 hover:bg-sky-100 dark:border-sky-900/60 dark:bg-sky-950/30 dark:text-sky-300"
                                                    >
                                                        Kelola Santri
                                                    </Link>
                                                    <Link
                                                        href={appUrl(`/kurikulum?kelas_id=${kelas.id}`)}
                                                        className="rounded border border-emerald-200 bg-emerald-50/70 px-2.5 py-1 text-[11px] font-medium text-emerald-700 hover:bg-emerald-100 dark:border-emerald-900/60 dark:bg-emerald-950/30 dark:text-emerald-300"
                                                    >
                                                        Plot Mapel
                                                    </Link>
                                                </div>
                                            </div>
                                        </li>
                                    ))}
                                </ul>

                                {/* Desktop Compact Table (>= md) */}
                                <div className="hidden overflow-x-auto md:block">
                                    <table className="w-full border-collapse text-left text-xs">
                                        <thead className="bg-slate-50 dark:bg-[#0B0F17]">
                                            <tr className="border-b border-slate-200 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:border-gray-800 dark:text-gray-400">
                                                <th scope="col" className="px-3.5 py-2.5 whitespace-nowrap">Nama Rombel</th>
                                                <th scope="col" className="px-3.5 py-2.5 whitespace-nowrap">Program</th>
                                                <th scope="col" className="px-3.5 py-2.5 whitespace-nowrap">Jenjang &amp; Tingkat</th>
                                                <th scope="col" className="px-3.5 py-2.5">Wali Kelas</th>
                                                <th scope="col" className="px-3.5 py-2.5 text-center whitespace-nowrap">KKM</th>
                                                <th scope="col" className="px-3.5 py-2.5 text-center whitespace-nowrap">Santri</th>
                                                <th scope="col" className="px-3.5 py-2.5 text-center whitespace-nowrap">Mapel</th>
                                                <th scope="col" className="px-3.5 py-2.5 text-right whitespace-nowrap">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100 text-slate-700 dark:divide-gray-800 dark:text-gray-300">
                                            {visibleKelasList.map((kelas) => (
                                                <tr key={kelas.id} className="hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                                    <td className="px-3.5 py-2.5 font-semibold whitespace-nowrap text-slate-900 dark:text-white">
                                                        {kelas.nama_kelas}
                                                    </td>
                                                    <td className="px-3.5 py-2.5 whitespace-nowrap">
                                                        <span className={`inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold ${genderBadgeClass(kelas.jenis_kelamin)}`}>
                                                            {kelas.jenis_kelamin === 'P' ? 'Akhwat' : 'Ikhwan'}
                                                        </span>
                                                    </td>
                                                    <td className="px-3.5 py-2.5 whitespace-nowrap">
                                                        <span className="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-medium uppercase text-slate-700 dark:bg-gray-800 dark:text-gray-300">
                                                            {kelas.jenjang} · Kelas {kelas.tingkat_kelas}
                                                        </span>
                                                    </td>
                                                    <td className="px-3.5 py-2.5">
                                                        <span className={kelas.wali_kelas_id ? 'font-medium text-slate-800 dark:text-gray-200' : 'text-slate-400 dark:text-gray-500'}>
                                                            {kelas.wali_kelas_nama}
                                                        </span>
                                                    </td>
                                                    <td className="px-3.5 py-2.5 text-center font-mono tabular-nums whitespace-nowrap">
                                                        {kelas.kkm_default}
                                                    </td>
                                                    <td className="px-3.5 py-2.5 text-center font-mono tabular-nums whitespace-nowrap">
                                                        {kelas.santri_count}
                                                    </td>
                                                    <td className="px-3.5 py-2.5 text-center font-mono tabular-nums whitespace-nowrap">
                                                        {kelas.mapel_count}
                                                    </td>
                                                    <td className="px-3.5 py-2.5 text-right whitespace-nowrap">
                                                        <div className="inline-flex items-center gap-1.5">
                                                            <button
                                                                type="button"
                                                                onClick={() => openEditKelas(kelas)}
                                                                className="rounded border border-slate-200 px-2.5 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
                                                            >
                                                                Edit / Wali Kelas
                                                            </button>
                                                            <Link
                                                                href={appUrl(`/manajemen-kelas?tahun_ajaran_id=${kelas.tahun_ajaran_id}&kelas_id=${kelas.id}`)}
                                                                className="rounded border border-sky-200 bg-sky-50/70 px-2.5 py-1 text-[11px] font-medium text-sky-700 hover:bg-sky-100 dark:border-sky-900/60 dark:bg-sky-950/30 dark:text-sky-300"
                                                            >
                                                                Kelola Santri
                                                            </Link>
                                                            <Link
                                                                href={appUrl(`/kurikulum?kelas_id=${kelas.id}`)}
                                                                className="rounded border border-emerald-200 bg-emerald-50/70 px-2.5 py-1 text-[11px] font-medium text-emerald-700 hover:bg-emerald-100 dark:border-emerald-900/60 dark:bg-emerald-950/30 dark:text-emerald-300"
                                                            >
                                                                Plot Mapel &rarr;
                                                            </Link>
                                                        </div>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </>
                        )}
                    </section>
                </div>
            </ZenithShell>

            {/* Modal Tambah / Edit Rombel & Wali Kelas */}
            <ModalDialog
                open={kelasModalOpen}
                onClose={() => setKelasModalOpen(false)}
                titleId="rombel-modal-title"
                title={editingKelas ? `Edit Rombel & Wali — ${editingKelas.nama_kelas}` : 'Tambah Rombel Baru'}
                subtitle="Atur identitas kelas, KKM default, dan penetapan wali kelas."
                maxWidthClass="max-w-lg"
            >
                <form ref={kelasFormRef} onSubmit={submitKelas} className="space-y-4">
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        {!editingKelas && (
                            <div className="sm:col-span-2">
                                <label htmlFor="km-ta" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                    Tahun Ajaran
                                </label>
                                <select
                                    id="km-ta"
                                    aria-invalid={Boolean(kelasForm.errors.tahun_ajaran_id)}
                                    value={kelasForm.data.tahun_ajaran_id}
                                    onChange={(e) => kelasForm.setData('tahun_ajaran_id', e.target.value)}
                                    className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(kelasForm.errors.tahun_ajaran_id))}`}
                                >
                                    {tahunAjarans.map((ta) => (
                                        <option key={ta.id} value={String(ta.id)}>
                                            {ta.nama}
                                        </option>
                                    ))}
                                </select>
                                <FieldError message={kelasForm.errors.tahun_ajaran_id} />
                            </div>
                        )}
                        <div>
                            <label htmlFor="km-jenjang" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Jenjang
                            </label>
                            <select
                                id="km-jenjang"
                                aria-invalid={Boolean(kelasForm.errors.jenjang)}
                                value={kelasForm.data.jenjang}
                                onChange={(e) => {
                                    const j = e.target.value;
                                    kelasForm.setData((prev) => ({
                                        ...prev,
                                        jenjang: j,
                                        tingkat_kelas: j === 'wustha' ? 7 : 10,
                                    }));
                                }}
                                className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(kelasForm.errors.jenjang))}`}
                            >
                                <option value="wustha">Wustha (Kelas 7–9)</option>
                                <option value="ulya">Ulya (Kelas 10–12)</option>
                            </select>
                            <FieldError message={kelasForm.errors.jenjang} />
                        </div>
                        <div>
                            <label htmlFor="km-tingkat" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Tingkat (7–12)
                            </label>
                            <input
                                id="km-tingkat"
                                type="number"
                                min={7}
                                max={12}
                                required
                                aria-invalid={Boolean(kelasForm.errors.tingkat_kelas)}
                                value={kelasForm.data.tingkat_kelas}
                                onChange={(e) => kelasForm.setData('tingkat_kelas', e.target.value)}
                                className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(kelasForm.errors.tingkat_kelas))}`}
                            />
                            <FieldError message={kelasForm.errors.tingkat_kelas} />
                        </div>
                        <div>
                            <label htmlFor="km-nama" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Nama Rombel <span className="text-rose-600">*</span>
                            </label>
                            <input
                                id="km-nama"
                                type="text"
                                required
                                placeholder="Contoh: 7 Wustha Akhwat"
                                aria-invalid={Boolean(kelasForm.errors.nama_kelas)}
                                value={kelasForm.data.nama_kelas}
                                onChange={(e) => kelasForm.setData('nama_kelas', e.target.value)}
                                className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(kelasForm.errors.nama_kelas))}`}
                            />
                            <FieldError message={kelasForm.errors.nama_kelas} />
                        </div>
                        <div>
                            <label htmlFor="km-gender" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Kelompok Kelas <span className="text-rose-600">*</span>
                            </label>
                            <select
                                id="km-gender"
                                aria-invalid={Boolean(kelasForm.errors.jenis_kelamin)}
                                value={kelasForm.data.jenis_kelamin}
                                onChange={(e) => kelasForm.setData('jenis_kelamin', e.target.value)}
                                className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(kelasForm.errors.jenis_kelamin))}`}
                            >
                                <option value="L">Ikhwan (Putra)</option>
                                <option value="P">Akhwat (Putri)</option>
                            </select>
                            <FieldError message={kelasForm.errors.jenis_kelamin} />
                        </div>
                        <div>
                            <label htmlFor="km-kkm" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                KKM Default
                            </label>
                            <input
                                id="km-kkm"
                                type="number"
                                min={0}
                                max={100}
                                step="0.5"
                                required
                                aria-invalid={Boolean(kelasForm.errors.kkm_default)}
                                value={kelasForm.data.kkm_default}
                                onChange={(e) => kelasForm.setData('kkm_default', e.target.value)}
                                className={`mt-1 h-10 w-full rounded-lg border bg-white px-3 text-sm dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(kelasForm.errors.kkm_default))}`}
                            />
                            <FieldError message={kelasForm.errors.kkm_default} />
                        </div>
                        <div>
                            <label htmlFor="km-wali" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                Wali Kelas
                            </label>
                            <SearchableSelect
                                id="km-wali"
                                value={kelasForm.data.wali_kelas_id}
                                emptyOptionLabel="-- Belum ditetapkan --"
                                placeholder="Ketik nama wali kelas..."
                                heightClass="h-10"
                                ariaInvalid={Boolean(kelasForm.errors.wali_kelas_id)}
                                hasError={Boolean(kelasForm.errors.wali_kelas_id)}
                                options={asatidzOptions.map((u) => ({
                                    value: String(u.id),
                                    label: u.nama_lengkap,
                                    sublabel: u.niy ?? '',
                                }))}
                                onChange={(val) => kelasForm.setData('wali_kelas_id', val)}
                            />
                            <FieldError message={kelasForm.errors.wali_kelas_id} />
                        </div>
                    </div>

                    <div className="space-y-3 border-t border-slate-200 pt-4 dark:border-[#1F2937]">
                        <FormErrorAlert errors={kelasForm.errors} fieldIds={KELAS_FIELD_IDS} formRef={kelasFormRef} />
                        <div className="flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setKelasModalOpen(false)}
                                className="min-h-10 rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                disabled={kelasForm.processing}
                                className="min-h-10 rounded-lg bg-[#0B1713] px-5 text-xs font-semibold text-white hover:bg-[#162C24] disabled:opacity-60 dark:bg-emerald-500 dark:text-slate-950"
                            >
                                {kelasForm.processing ? 'Menyimpan...' : 'Simpan Rombel'}
                            </button>
                        </div>
                    </div>
                </form>
            </ModalDialog>

            {/* Modal Salin Rombel dari TA Sebelumnya */}
            <ModalDialog
                open={cloneRombelModalOpen}
                onClose={() => setCloneRombelModalOpen(false)}
                titleId="clone-rombel-title"
                title="Salin Struktur Rombel & Mapel Antar Tahun Ajaran"
                maxWidthClass="max-w-md"
            >
                <form onSubmit={submitCloneRombel} className="space-y-4">
                    <p className="text-xs text-slate-500 dark:text-gray-400">
                        Salin seluruh kelas (Wustha/Ulya, Wali Kelas, KKM) dari Tahun Ajaran sumber ke Tahun Ajaran tujuan. Santri dipindahkan secara terpisah melalui menu Kenaikan Kelas Massal.
                    </p>

                    <div>
                        <label htmlFor="cr-src" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Tahun Ajaran Sumber
                        </label>
                        <select
                            id="cr-src"
                            value={cloneRombelForm.data.source_tahun_ajaran_id}
                            onChange={(e) => cloneRombelForm.setData('source_tahun_ajaran_id', e.target.value)}
                            className="mt-1 h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        >
                            {otherTahunAjarans.map((ta) => (
                                <option key={ta.id} value={String(ta.id)}>
                                    {ta.nama}
                                </option>
                            ))}
                        </select>
                        <FieldError message={cloneRombelForm.errors.source_tahun_ajaran_id} />
                    </div>

                    <div>
                        <label htmlFor="cr-dst" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                            Tahun Ajaran Tujuan
                        </label>
                        <select
                            id="cr-dst"
                            value={cloneRombelForm.data.target_tahun_ajaran_id}
                            onChange={(e) => cloneRombelForm.setData('target_tahun_ajaran_id', e.target.value)}
                            className="mt-1 h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                        >
                            {tahunAjarans.map((ta) => (
                                <option key={ta.id} value={String(ta.id)}>
                                    {ta.nama} {ta.is_active ? '(Aktif)' : ''}
                                </option>
                            ))}
                        </select>
                        <FieldError message={cloneRombelForm.errors.target_tahun_ajaran_id} />
                    </div>

                    <label className="flex cursor-pointer items-center gap-2 text-xs text-slate-700 dark:text-gray-300">
                        <input
                            type="checkbox"
                            checked={cloneRombelForm.data.include_mapels}
                            onChange={(e) => cloneRombelForm.setData('include_mapels', e.target.checked)}
                            className="h-4 w-4 rounded border-slate-300 accent-emerald-600"
                        />
                        Sekaligus salin plotting mata pelajaran, pengampu, &amp; KKM
                    </label>

                    <FormErrorAlert errors={cloneRombelForm.errors} />

                    <div className="flex justify-end gap-2 border-t border-slate-200 pt-3 dark:border-[#1F2937]">
                        <button
                            type="button"
                            onClick={() => setCloneRombelModalOpen(false)}
                            className="min-h-9 rounded-lg border border-slate-300 px-4 text-xs font-semibold text-slate-700 dark:border-gray-700 dark:text-gray-300"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={cloneRombelForm.processing || !cloneRombelForm.data.source_tahun_ajaran_id}
                            className="min-h-9 rounded-lg bg-[#059669] px-4 text-xs font-semibold text-white hover:bg-[#047857] disabled:opacity-50"
                        >
                            {cloneRombelForm.processing ? 'Menyalin...' : 'Salin Rombel'}
                        </button>
                    </div>
                </form>
            </ModalDialog>
        </>
    );
}
