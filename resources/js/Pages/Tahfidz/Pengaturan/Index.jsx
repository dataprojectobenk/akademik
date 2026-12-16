// resources/js/Pages/Tahfidz/Pengaturan/Index.jsx
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { useRef, useState } from 'react';
import {
    FieldError,
    FormErrorAlert,
    fieldBorderClass,
    scrollToFirstFormError,
} from '../../../Components/FormErrorFeedback';
import ZenithShell from '../../../Components/ZenithShell';
import { appUrl } from '../../../lib/url';

const BULAN_LIST = [
    { value: 7, label: 'Juli' },
    { value: 8, label: 'Agustus' },
    { value: 9, label: 'September' },
    { value: 10, label: 'Oktober' },
    { value: 11, label: 'November' },
    { value: 12, label: 'Desember' },
    { value: 1, label: 'Januari' },
    { value: 2, label: 'Februari' },
    { value: 3, label: 'Maret' },
    { value: 4, label: 'April' },
    { value: 5, label: 'Mei' },
    { value: 6, label: 'Juni' },
];

const PENGATURAN_TABS = [
    { key: 'penilaian', label: 'Penilaian & KKM' },
    { key: 'absensi', label: 'Absensi & Kehadiran' },
    { key: 'cetak', label: 'Cetak & Penandatangan' },
    { key: 'mustawa', label: 'Master Mustawa' },
];

const FIELD_IDS = {
    kkm_tahsin_default: 'tp-kkm-tahsin',
    kkm_tahfizh_default: 'tp-kkm-tahfizh',
    tahsin_bobot_acak: 'tp-bobot-acak',
    tahfizh_bobot_tasmi: 'tp-bobot-tasmi',
    sesi_absensi_halaqah: 'tp-sesi-absensi',
    ambang_predikat_kehadiran: 'tp-ambang-predikat',
    judul_raport_tahsin: 'tp-judul-tahsin',
    judul_raport_tahfidz: 'tp-judul-tahfidz',
};

const TAB_FOR_FIELD = {
    kkm_tahsin_default: 'penilaian',
    kkm_tahfizh_default: 'penilaian',
    tahsin_bobot_acak: 'penilaian',
    tahfizh_bobot_tasmi: 'penilaian',
    sesi_absensi_halaqah: 'absensi',
    ambang_predikat_kehadiran: 'absensi',
    judul_raport_tahsin: 'cetak',
    judul_raport_tahfidz: 'cetak',
};

export default function TahfidzPengaturanIndex({
    pengaturan,
    mustawas = [],
    asatidzOptions = [],
    periodeAktif = null,
}) {
    const { auth } = usePage().props;
    const user = auth?.user;
    const formRef = useRef(null);
    const [activeTab, setActiveTab] = useState('penilaian');

    const defaultSesi = Array.isArray(pengaturan?.sesi_absensi_halaqah) && pengaturan.sesi_absensi_halaqah.length > 0
        ? pengaturan.sesi_absensi_halaqah
        : [
            { kode: 'subuh', label: "Ba'da Subuh" },
            { kode: 'ashar', label: "Ba'da Ashar" },
        ];

    const defaultAmbang = pengaturan?.ambang_predikat_kehadiran ?? {
        A: { min_persen: 95, max_alpa: 0 },
        B: { min_persen: 85, max_alpa: 1 },
        C: { min_persen: 75, max_alpa: '' },
    };

    const form = useForm({
        koordinator_tahfidz_id: pengaturan?.koordinator_tahfidz_id ? String(pengaturan.koordinator_tahfidz_id) : '',
        kkm_tahsin_default: String(pengaturan?.kkm_tahsin_default ?? 70),
        kkm_tahfizh_default: String(pengaturan?.kkm_tahfizh_default ?? 70),
        tahsin_mode_hitung: pengaturan?.tahsin_mode_hitung ?? 'rata_rata',
        tahsin_bobot_acak: String(pengaturan?.tahsin_bobot_acak ?? 34),
        tahsin_bobot_talaqqi: String(pengaturan?.tahsin_bobot_talaqqi ?? 33),
        tahsin_bobot_lainnya: String(pengaturan?.tahsin_bobot_lainnya ?? 33),
        tahfizh_bobot_tasmi: String(pengaturan?.tahfizh_bobot_tasmi ?? 50),
        tahfizh_bobot_munaqosyah: String(pengaturan?.tahfizh_bobot_munaqosyah ?? 50),
        pembulatan_nilai: pengaturan?.pembulatan_nilai ?? 'round_integer',
        mode_periode_kehadiran: pengaturan?.mode_periode_kehadiran ?? 'semester',
        bulan_kehadiran_aktif: Array.isArray(pengaturan?.bulan_kehadiran_aktif)
            ? pengaturan.bulan_kehadiran_aktif
            : [],
        sesi_absensi_halaqah: defaultSesi,
        terlambat_dihitung_hadir: Boolean(pengaturan?.terlambat_dihitung_hadir ?? true),
        ambang_predikat_kehadiran: {
            A: {
                min_persen: String(defaultAmbang?.A?.min_persen ?? 95),
                max_alpa: defaultAmbang?.A?.max_alpa === null || defaultAmbang?.A?.max_alpa === undefined
                    ? ''
                    : String(defaultAmbang.A.max_alpa),
            },
            B: {
                min_persen: String(defaultAmbang?.B?.min_persen ?? 85),
                max_alpa: defaultAmbang?.B?.max_alpa === null || defaultAmbang?.B?.max_alpa === undefined
                    ? ''
                    : String(defaultAmbang.B.max_alpa),
            },
            C: {
                min_persen: String(defaultAmbang?.C?.min_persen ?? 75),
                max_alpa: defaultAmbang?.C?.max_alpa === null || defaultAmbang?.C?.max_alpa === undefined
                    ? ''
                    : String(defaultAmbang.C.max_alpa),
            },
        },
        sertakan_kelas_13_dan_khatam: Boolean(pengaturan?.sertakan_kelas_13_dan_khatam ?? true),
        judul_raport_tahsin: pengaturan?.judul_raport_tahsin ?? 'LAPORAN HASIL BELAJAR TAHSIN AL-QURAN',
        judul_raport_tahfidz: pengaturan?.judul_raport_tahfidz ?? 'LAPORAN HASIL BELAJAR TAHFIDZ AL-QURAN',
        tampilkan_rekap_setoran: Boolean(pengaturan?.tampilkan_rekap_setoran ?? true),
        tampilkan_riwayat_sertifikat: Boolean(pengaturan?.tampilkan_riwayat_sertifikat ?? true),
        tampilkan_kehadiran_halaqah: Boolean(pengaturan?.tampilkan_kehadiran_halaqah ?? true),
        tampilkan_ttd_mudir: Boolean(pengaturan?.tampilkan_ttd_mudir ?? true),
        tampilkan_ttd_koordinator: Boolean(pengaturan?.tampilkan_ttd_koordinator ?? false),
    });

    const mustawaForm = useForm({
        items: mustawas.map((m) => ({
            id: m.id,
            kode: m.kode,
            angka_romawi: m.angka_romawi,
            tipe: m.tipe,
            target_juz_min: m.target_juz_min,
            target_juz_max: m.target_juz_max,
            nama: m.nama,
            kkm_default: String(m.kkm_default ?? 70),
            is_active: Boolean(m.is_active),
        })),
    });

    const totalBobotTahsin =
        Number(form.data.tahsin_bobot_acak || 0)
        + Number(form.data.tahsin_bobot_talaqqi || 0)
        + Number(form.data.tahsin_bobot_lainnya || 0);

    const totalBobotTahfizh =
        Number(form.data.tahfizh_bobot_tasmi || 0)
        + Number(form.data.tahfizh_bobot_munaqosyah || 0);

    const toggleBulan = (bulanVal) => {
        const current = form.data.bulan_kehadiran_aktif ?? [];
        const exists = current.includes(bulanVal);
        form.setData(
            'bulan_kehadiran_aktif',
            exists ? current.filter((b) => b !== bulanVal) : [...current, bulanVal],
        );
    };

    const updateSesiRow = (idx, key, val) => {
        const cleaned = key === 'kode' ? val.toLowerCase().replace(/[^a-z0-9_]/g, '') : val;
        form.setData(
            'sesi_absensi_halaqah',
            form.data.sesi_absensi_halaqah.map((row, i) => (i === idx ? { ...row, [key]: cleaned } : row)),
        );
    };

    const addSesiRow = () => {
        if (form.data.sesi_absensi_halaqah.length >= 8) return;
        const nextIdx = form.data.sesi_absensi_halaqah.length + 1;
        form.setData('sesi_absensi_halaqah', [
            ...form.data.sesi_absensi_halaqah,
            { kode: `sesi_${nextIdx}`, label: `Sesi ${nextIdx}` },
        ]);
    };

    const removeSesiRow = (idx) => {
        if (form.data.sesi_absensi_halaqah.length <= 1) return;
        form.setData(
            'sesi_absensi_halaqah',
            form.data.sesi_absensi_halaqah.filter((_, i) => i !== idx),
        );
    };

    const updateAmbang = (grade, key, val) => {
        form.setData('ambang_predikat_kehadiran', {
            ...form.data.ambang_predikat_kehadiran,
            [grade]: {
                ...form.data.ambang_predikat_kehadiran[grade],
                [key]: val,
            },
        });
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        form.transform((data) => ({
            ...data,
            ambang_predikat_kehadiran: {
                A: {
                    min_persen: data.ambang_predikat_kehadiran.A.min_persen === ''
                        ? 95
                        : Number(data.ambang_predikat_kehadiran.A.min_persen),
                    max_alpa: data.ambang_predikat_kehadiran.A.max_alpa === ''
                        ? null
                        : Number(data.ambang_predikat_kehadiran.A.max_alpa),
                },
                B: {
                    min_persen: data.ambang_predikat_kehadiran.B.min_persen === ''
                        ? 85
                        : Number(data.ambang_predikat_kehadiran.B.min_persen),
                    max_alpa: data.ambang_predikat_kehadiran.B.max_alpa === ''
                        ? null
                        : Number(data.ambang_predikat_kehadiran.B.max_alpa),
                },
                C: {
                    min_persen: data.ambang_predikat_kehadiran.C.min_persen === ''
                        ? 75
                        : Number(data.ambang_predikat_kehadiran.C.min_persen),
                    max_alpa: data.ambang_predikat_kehadiran.C.max_alpa === ''
                        ? null
                        : Number(data.ambang_predikat_kehadiran.C.max_alpa),
                },
            },
        }));
        form.put(appUrl('/tahfidz/pengaturan'), {
            preserveScroll: true,
            onError: (errors) => {
                const firstKey = Object.keys(errors)[0];
                const prefixKey = firstKey?.split('.')[0];
                const targetTab = TAB_FOR_FIELD[firstKey] || TAB_FOR_FIELD[prefixKey];
                if (targetTab) {
                    setActiveTab(targetTab);
                }
                setTimeout(() => scrollToFirstFormError(errors, formRef, FIELD_IDS), 50);
            },
        });
    };

    const handleSubmitMustawas = (e) => {
        e.preventDefault();
        mustawaForm.put(appUrl('/tahfidz/pengaturan/mustawa'), {
            preserveScroll: true,
        });
    };

    const updateMustawaItem = (idx, key, value) => {
        mustawaForm.setData(
            'items',
            mustawaForm.data.items.map((item, i) => (i === idx ? { ...item, [key]: value } : item)),
        );
    };

    return (
        <>
            <Head title="Pengaturan Tahfidz & Tahsin" />

            <ZenithShell
                activeNav="tahfidz-pengaturan"
                user={user}
                periodeLabel={periodeAktif ? `${periodeAktif.semester} · ${periodeAktif.tahun_ajaran}` : 'Belum diatur'}
            >
                <div className="mx-auto max-w-7xl space-y-4">
                    <div className="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
                        <div className="min-w-0">
                            <h1 className="text-lg font-bold tracking-tight text-slate-900 sm:text-xl dark:text-white">
                                Pengaturan Modul Tahfidz &amp; Tahsin
                            </h1>
                            <p className="mt-0.5 hidden text-xs text-slate-500 sm:block dark:text-gray-400">
                                Atur bobot nilai Mustawa, sesi absensi harian, ambang predikat kehadiran, dan konfigurasi cetak raport.
                            </p>
                        </div>

                        <Link
                            href={appUrl('/tahfidz/halaqah')}
                            className="inline-flex h-9 shrink-0 items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium whitespace-nowrap text-slate-700 hover:bg-slate-50 dark:border-gray-700 dark:bg-[#111827] dark:text-gray-200 dark:hover:bg-gray-800"
                        >
                            <span>← Kelola Mustawa &amp; Halaqah</span>
                        </Link>
                    </div>

                    {/* Tab Bar */}
                    <div className="flex items-center gap-1 overflow-x-auto border-b border-slate-200 dark:border-gray-800">
                        {PENGATURAN_TABS.map((t) => (
                            <button
                                key={t.key}
                                type="button"
                                onClick={() => setActiveTab(t.key)}
                                className={`shrink-0 border-b-2 px-3.5 py-2 text-xs font-semibold whitespace-nowrap transition-colors ${
                                    activeTab === t.key
                                        ? 'border-[#059669] text-[#059669] dark:text-emerald-400'
                                        : 'border-transparent text-slate-500 hover:text-slate-700 dark:text-gray-400 dark:hover:text-gray-200'
                                }`}
                            >
                                {t.label}
                            </button>
                        ))}
                    </div>

                    {activeTab !== 'mustawa' ? (
                        <form ref={formRef} onSubmit={handleSubmit} className="space-y-4">
                            <FormErrorAlert errors={form.errors} />

                            {activeTab === 'penilaian' && (
                                <div className="space-y-4">
                                    <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                                        {/* Mustawa 1 (Tahsin) */}
                                        <section className="rounded-lg border border-slate-200 bg-white p-4 dark:border-[#1F2937] dark:bg-[#111827]">
                                            <div className="mb-3 flex items-center justify-between border-b border-slate-100 pb-2.5 dark:border-gray-800">
                                                <div>
                                                    <h2 className="text-sm font-semibold text-slate-900 dark:text-white">
                                                        Penilaian Mustawa 1 (Tahsin)
                                                    </h2>
                                                    <p className="text-[11px] text-slate-500 dark:text-gray-400">
                                                        Bacaan Halaman Acak, Halaman Talaqqi, Lainnya, &amp; Catatan
                                                    </p>
                                                </div>
                                                <span className="rounded bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                                                    Mustawa I
                                                </span>
                                            </div>

                                            <div className="space-y-3">
                                                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                                    <div>
                                                        <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                                            Mode Perhitungan Nilai Akhir
                                                        </label>
                                                        <select
                                                            value={form.data.tahsin_mode_hitung}
                                                            onChange={(e) => form.setData('tahsin_mode_hitung', e.target.value)}
                                                            className="mt-1 h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                        >
                                                            <option value="rata_rata">Rata-rata Seimbang</option>
                                                            <option value="bobot_persen">Bobot Persentase (Total 100%)</option>
                                                        </select>
                                                    </div>

                                                    <div>
                                                        <label htmlFor="tp-kkm-tahsin" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                                            KKM Default Tahsin
                                                        </label>
                                                        <input
                                                            id="tp-kkm-tahsin"
                                                            type="number"
                                                            step="0.01"
                                                            min="0"
                                                            max="100"
                                                            value={form.data.kkm_tahsin_default}
                                                            onChange={(e) => form.setData('kkm_tahsin_default', e.target.value)}
                                                            className={`mt-1 h-9 w-full rounded-lg border bg-white px-3 font-mono text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.kkm_tahsin_default))}`}
                                                        />
                                                        <FieldError message={form.errors.kkm_tahsin_default} />
                                                    </div>
                                                </div>

                                                {form.data.tahsin_mode_hitung === 'bobot_persen' && (
                                                    <div className="rounded-lg border border-slate-200 bg-slate-50/70 p-3 dark:border-gray-800 dark:bg-[#0B0F17]">
                                                        <div className="mb-2 flex items-center justify-between text-[11px]">
                                                            <span className="font-medium text-slate-600 dark:text-gray-300">
                                                                Bobot 3 Komponen Nilai Tahsin (%)
                                                            </span>
                                                            <span className={`font-mono font-semibold ${totalBobotTahsin === 100 ? 'text-emerald-600' : 'text-rose-600'}`}>
                                                                Total: {totalBobotTahsin}%
                                                            </span>
                                                        </div>
                                                        <div className="grid grid-cols-3 gap-2">
                                                            <div>
                                                                <label htmlFor="tp-bobot-acak" className="block text-[10px] text-slate-500">
                                                                    Halaman Acak (%)
                                                                </label>
                                                                <input
                                                                    id="tp-bobot-acak"
                                                                    type="number"
                                                                    min="0"
                                                                    max="100"
                                                                    value={form.data.tahsin_bobot_acak}
                                                                    onChange={(e) => form.setData('tahsin_bobot_acak', e.target.value)}
                                                                    className="mt-1 h-8 w-full rounded border border-slate-200 bg-white px-2 font-mono text-xs dark:border-gray-700 dark:bg-[#111827] dark:text-white"
                                                                />
                                                            </div>
                                                            <div>
                                                                <label className="block text-[10px] text-slate-500">
                                                                    Halaman Talaqqi (%)
                                                                </label>
                                                                <input
                                                                    type="number"
                                                                    min="0"
                                                                    max="100"
                                                                    value={form.data.tahsin_bobot_talaqqi}
                                                                    onChange={(e) => form.setData('tahsin_bobot_talaqqi', e.target.value)}
                                                                    className="mt-1 h-8 w-full rounded border border-slate-200 bg-white px-2 font-mono text-xs dark:border-gray-700 dark:bg-[#111827] dark:text-white"
                                                                />
                                                            </div>
                                                            <div>
                                                                <label className="block text-[10px] text-slate-500">
                                                                    Lainnya / Materi (%)
                                                                </label>
                                                                <input
                                                                    type="number"
                                                                    min="0"
                                                                    max="100"
                                                                    value={form.data.tahsin_bobot_lainnya}
                                                                    onChange={(e) => form.setData('tahsin_bobot_lainnya', e.target.value)}
                                                                    className="mt-1 h-8 w-full rounded border border-slate-200 bg-white px-2 font-mono text-xs dark:border-gray-700 dark:bg-[#111827] dark:text-white"
                                                                />
                                                            </div>
                                                        </div>
                                                        <FieldError message={form.errors.tahsin_bobot_acak} />
                                                    </div>
                                                )}
                                            </div>
                                        </section>

                                        {/* Mustawa 2-6 (Tahfizh) */}
                                        <section className="rounded-lg border border-slate-200 bg-white p-4 dark:border-[#1F2937] dark:bg-[#111827]">
                                            <div className="mb-3 flex items-center justify-between border-b border-slate-100 pb-2.5 dark:border-gray-800">
                                                <div>
                                                    <h2 className="text-sm font-semibold text-slate-900 dark:text-white">
                                                        Penilaian Mustawa 2–6 (Tahfizh)
                                                    </h2>
                                                    <p className="text-[11px] text-slate-500 dark:text-gray-400">
                                                        Komposisi bobot Tasmi&apos; dan Munaqosyah untuk ujian kenaikan juz &amp; PTM/PAM
                                                    </p>
                                                </div>
                                                <span className="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-700 dark:bg-gray-800 dark:text-gray-200">
                                                    Mustawa II–VI
                                                </span>
                                            </div>

                                            <div className="space-y-3">
                                                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                                    <div>
                                                        <label htmlFor="tp-kkm-tahfizh" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                                            KKM Default Tahfizh
                                                        </label>
                                                        <input
                                                            id="tp-kkm-tahfizh"
                                                            type="number"
                                                            step="0.01"
                                                            min="0"
                                                            max="100"
                                                            value={form.data.kkm_tahfizh_default}
                                                            onChange={(e) => form.setData('kkm_tahfizh_default', e.target.value)}
                                                            className={`mt-1 h-9 w-full rounded-lg border bg-white px-3 font-mono text-xs dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(Boolean(form.errors.kkm_tahfizh_default))}`}
                                                        />
                                                        <FieldError message={form.errors.kkm_tahfizh_default} />
                                                    </div>

                                                    <div>
                                                        <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                                            Pembulatan Nilai Akhir
                                                        </label>
                                                        <select
                                                            value={form.data.pembulatan_nilai}
                                                            onChange={(e) => form.setData('pembulatan_nilai', e.target.value)}
                                                            className="mt-1 h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                        >
                                                            <option value="round_integer">Bilangan Bulat (Tanpa Desimal)</option>
                                                            <option value="decimal_2">Desimal (2 Angka di Belakang Koma)</option>
                                                        </select>
                                                    </div>
                                                </div>

                                                <div className="rounded-lg border border-slate-200 bg-slate-50/70 p-3 dark:border-gray-800 dark:bg-[#0B0F17]">
                                                    <div className="mb-2 flex items-center justify-between text-[11px]">
                                                        <span className="font-medium text-slate-600 dark:text-gray-300">
                                                            Bobot Ujian Kenaikan Juz &amp; PTM/PAM (%)
                                                        </span>
                                                        <span className={`font-mono font-semibold ${totalBobotTahfizh === 100 ? 'text-emerald-600' : 'text-rose-600'}`}>
                                                            Total: {totalBobotTahfizh}%
                                                        </span>
                                                    </div>
                                                    <div className="grid grid-cols-2 gap-3">
                                                        <div>
                                                            <label htmlFor="tp-bobot-tasmi" className="block text-[10px] text-slate-500">
                                                                Bobot Tasmi&apos; (%)
                                                            </label>
                                                            <input
                                                                id="tp-bobot-tasmi"
                                                                type="number"
                                                                min="0"
                                                                max="100"
                                                                value={form.data.tahfizh_bobot_tasmi}
                                                                onChange={(e) => form.setData('tahfizh_bobot_tasmi', e.target.value)}
                                                                className="mt-1 h-8 w-full rounded border border-slate-200 bg-white px-2 font-mono text-xs dark:border-gray-700 dark:bg-[#111827] dark:text-white"
                                                            />
                                                        </div>
                                                        <div>
                                                            <label className="block text-[10px] text-slate-500">
                                                                Bobot Munaqosyah (%)
                                                            </label>
                                                            <input
                                                                type="number"
                                                                min="0"
                                                                max="100"
                                                                value={form.data.tahfizh_bobot_munaqosyah}
                                                                onChange={(e) => form.setData('tahfizh_bobot_munaqosyah', e.target.value)}
                                                                className="mt-1 h-8 w-full rounded border border-slate-200 bg-white px-2 font-mono text-xs dark:border-gray-700 dark:bg-[#111827] dark:text-white"
                                                            />
                                                        </div>
                                                    </div>
                                                    <FieldError message={form.errors.tahfizh_bobot_tasmi} />
                                                </div>
                                            </div>
                                        </section>
                                    </div>

                                    <section className="rounded-lg border border-slate-200 bg-white p-4 dark:border-[#1F2937] dark:bg-[#111827]">
                                        <label className="flex items-start gap-2.5 text-xs">
                                            <input
                                                type="checkbox"
                                                checked={form.data.sertakan_kelas_13_dan_khatam}
                                                onChange={(e) => form.setData('sertakan_kelas_13_dan_khatam', e.target.checked)}
                                                className="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                            />
                                            <span>
                                                <span className="block font-semibold text-slate-800 dark:text-gray-200">
                                                    Sertakan Santri Pengabdian (Kelas 13) &amp; Khatam 30 Juz
                                                </span>
                                                <span className="text-[11px] text-slate-500 dark:text-gray-400">
                                                    Santri pengabdian (tingkat 13) dan santri khatam tetap diikutsertakan dalam plotting halaqah, setoran harian, dan Raport Tahfidz.
                                                </span>
                                            </span>
                                        </label>
                                    </section>
                                </div>
                            )}

                            {activeTab === 'absensi' && (
                                <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                                    {/* Multi-Sesi Negative Attendance */}
                                    <section
                                        id="tp-sesi-absensi"
                                        className="rounded-lg border border-slate-200 bg-white p-4 dark:border-[#1F2937] dark:bg-[#111827]"
                                    >
                                        <div className="mb-3 flex items-center justify-between border-b border-slate-100 pb-2 dark:border-gray-800">
                                            <div>
                                                <h2 className="text-sm font-semibold text-slate-900 dark:text-white">
                                                    Sesi Absensi Harian (Multi-Sesi)
                                                </h2>
                                                <p className="text-[11px] text-slate-500 dark:text-gray-400">
                                                    Daftar sesi yang dipilih pengampu saat mencatat Negative Attendance.
                                                </p>
                                            </div>
                                            <button
                                                type="button"
                                                onClick={addSesiRow}
                                                disabled={form.data.sesi_absensi_halaqah.length >= 8}
                                                className="inline-flex h-7 items-center rounded border border-slate-200 bg-white px-2.5 text-[11px] font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-40 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-200"
                                            >
                                                + Tambah Sesi
                                            </button>
                                        </div>

                                        <div className="space-y-2">
                                            {form.data.sesi_absensi_halaqah.map((row, idx) => (
                                                <div key={idx} className="grid grid-cols-12 items-center gap-2">
                                                    <div className="col-span-4">
                                                        <input
                                                            type="text"
                                                            placeholder="kode (mis: subuh)"
                                                            value={row.kode}
                                                            onChange={(e) => updateSesiRow(idx, 'kode', e.target.value)}
                                                            className="h-8 w-full rounded border border-slate-200 bg-white px-2 font-mono text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                        />
                                                    </div>
                                                    <div className="col-span-6">
                                                        <input
                                                            type="text"
                                                            placeholder="Nama Sesi (mis: Ba'da Subuh)"
                                                            value={row.label}
                                                            onChange={(e) => updateSesiRow(idx, 'label', e.target.value)}
                                                            className="h-8 w-full rounded border border-slate-200 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                        />
                                                    </div>
                                                    <div className="col-span-2 text-right">
                                                        <button
                                                            type="button"
                                                            onClick={() => removeSesiRow(idx)}
                                                            disabled={form.data.sesi_absensi_halaqah.length <= 1}
                                                            className="text-[11px] font-medium text-rose-600 hover:underline disabled:opacity-30"
                                                        >
                                                            Hapus
                                                        </button>
                                                    </div>
                                                </div>
                                            ))}
                                            <FieldError message={form.errors.sesi_absensi_halaqah} />
                                        </div>

                                        <div className="mt-4 border-t border-slate-100 pt-3 dark:border-gray-800">
                                            <label className="flex items-start gap-2.5 text-xs">
                                                <input
                                                    type="checkbox"
                                                    checked={form.data.terlambat_dihitung_hadir}
                                                    onChange={(e) => form.setData('terlambat_dihitung_hadir', e.target.checked)}
                                                    className="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                                />
                                                <span>
                                                    <span className="block font-semibold text-slate-800 dark:text-gray-200">
                                                        Status &quot;Terlambat&quot; tetap dihitung Hadir
                                                    </span>
                                                    <span className="text-[11px] text-slate-500 dark:text-gray-400">
                                                        Jika dicentang, santri terlambat tetap dihitung hadir pada persentase bulanan namun jumlah keterlambatannya tetap dicatat terpisah.
                                                    </span>
                                                </span>
                                            </label>
                                        </div>
                                    </section>

                                    {/* Periode Kehadiran & Ambang Predikat A/B/C/D */}
                                    <section
                                        id="tp-ambang-predikat"
                                        className="rounded-lg border border-slate-200 bg-white p-4 dark:border-[#1F2937] dark:bg-[#111827]"
                                    >
                                        <h2 className="mb-3 border-b border-slate-100 pb-2 text-sm font-semibold text-slate-900 dark:border-gray-800 dark:text-white">
                                            Periode Raport &amp; Ambang Predikat (A–D)
                                        </h2>

                                        <div className="space-y-3.5">
                                            <div>
                                                <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                                    Mode Periode Kehadiran di Raport
                                                </label>
                                                <select
                                                    value={form.data.mode_periode_kehadiran}
                                                    onChange={(e) => form.setData('mode_periode_kehadiran', e.target.value)}
                                                    className="mt-1 h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                >
                                                    <option value="semester">Per Bulan dalam 1 Semester (6 Bulan Penuh)</option>
                                                    <option value="triwulan">Triwulan (3 Bulan Aktif)</option>
                                                </select>
                                            </div>

                                            <div>
                                                <div className="mb-1.5 flex items-center justify-between">
                                                    <span className="text-xs font-medium text-slate-700 dark:text-gray-300">
                                                        Bulan Aktif Kustom (Opsional)
                                                    </span>
                                                    {form.data.bulan_kehadiran_aktif.length > 0 && (
                                                        <button
                                                            type="button"
                                                            onClick={() => form.setData('bulan_kehadiran_aktif', [])}
                                                            className="text-[11px] font-medium text-emerald-600 hover:underline"
                                                        >
                                                            Reset Otomatis Semester
                                                        </button>
                                                    )}
                                                </div>
                                                <div className="grid grid-cols-3 gap-1.5 sm:grid-cols-4">
                                                    {BULAN_LIST.map((b) => {
                                                        const checked = form.data.bulan_kehadiran_aktif.includes(b.value);
                                                        return (
                                                            <label
                                                                key={b.value}
                                                                className={`flex cursor-pointer items-center gap-1.5 rounded border px-2 py-1 text-[11px] ${
                                                                    checked
                                                                        ? 'border-emerald-500 bg-emerald-50 font-medium text-emerald-800 dark:border-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300'
                                                                        : 'border-slate-200 bg-white text-slate-600 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-300'
                                                                }`}
                                                            >
                                                                <input
                                                                    type="checkbox"
                                                                    checked={checked}
                                                                    onChange={() => toggleBulan(b.value)}
                                                                    className="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                                                />
                                                                <span>{b.label}</span>
                                                            </label>
                                                        );
                                                    })}
                                                </div>
                                            </div>

                                            <div className="rounded-lg border border-slate-200 bg-slate-50/70 p-3 dark:border-gray-800 dark:bg-[#0B0F17]">
                                                <div className="mb-2 text-[11px] font-semibold text-slate-700 dark:text-gray-300">
                                                    Aturan Rekomendasi Otomatis Predikat Kehadiran
                                                </div>
                                                <div className="space-y-2">
                                                    {['A', 'B', 'C'].map((grade) => (
                                                        <div key={grade} className="grid grid-cols-12 items-center gap-2 text-xs">
                                                            <span className="col-span-2 font-mono font-bold text-slate-900 dark:text-white">
                                                                Predikat {grade}
                                                            </span>
                                                            <div className="col-span-5">
                                                                <label className="block text-[10px] text-slate-500">Min. Hadir (%)</label>
                                                                <input
                                                                    type="number"
                                                                    min="0"
                                                                    max="100"
                                                                    value={form.data.ambang_predikat_kehadiran[grade]?.min_persen ?? ''}
                                                                    onChange={(e) => updateAmbang(grade, 'min_persen', e.target.value)}
                                                                    className="mt-0.5 h-8 w-full rounded border border-slate-200 bg-white px-2 font-mono text-xs dark:border-gray-700 dark:bg-[#111827] dark:text-white"
                                                                />
                                                            </div>
                                                            <div className="col-span-5">
                                                                <label className="block text-[10px] text-slate-500">Maks. Alpa (kosong = bebas)</label>
                                                                <input
                                                                    type="number"
                                                                    min="0"
                                                                    max="365"
                                                                    placeholder="Tanpa batas"
                                                                    value={form.data.ambang_predikat_kehadiran[grade]?.max_alpa ?? ''}
                                                                    onChange={(e) => updateAmbang(grade, 'max_alpa', e.target.value)}
                                                                    className="mt-0.5 h-8 w-full rounded border border-slate-200 bg-white px-2 font-mono text-xs dark:border-gray-700 dark:bg-[#111827] dark:text-white"
                                                                />
                                                            </div>
                                                        </div>
                                                    ))}
                                                    <p className="text-[10px] text-slate-500 dark:text-gray-400">
                                                        Di bawah syarat Predikat C otomatis mendapat rekomendasi <strong>D</strong>.
                                                    </p>
                                                    <FieldError message={form.errors.ambang_predikat_kehadiran} />
                                                </div>
                                            </div>
                                        </div>
                                    </section>
                                </div>
                            )}

                            {activeTab === 'cetak' && (
                                <section className="rounded-lg border border-slate-200 bg-white p-4 dark:border-[#1F2937] dark:bg-[#111827]">
                                    <h2 className="mb-3 border-b border-slate-100 pb-2 text-sm font-semibold text-slate-900 dark:border-gray-800 dark:text-white">
                                        Pengaturan Cetak Raport Tahfidz (A4)
                                    </h2>

                                    <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                                        <div className="space-y-3">
                                            <div>
                                                <label htmlFor="tp-judul-tahsin" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                                    Judul Dokumen Mustawa 1 (Tahsin)
                                                </label>
                                                <input
                                                    id="tp-judul-tahsin"
                                                    type="text"
                                                    value={form.data.judul_raport_tahsin}
                                                    onChange={(e) => form.setData('judul_raport_tahsin', e.target.value)}
                                                    className="mt-1 h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                />
                                                <FieldError message={form.errors.judul_raport_tahsin} />
                                            </div>

                                            <div>
                                                <label htmlFor="tp-judul-tahfidz" className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                                    Judul Dokumen Mustawa 2–6 (Tahfizh)
                                                </label>
                                                <input
                                                    id="tp-judul-tahfidz"
                                                    type="text"
                                                    value={form.data.judul_raport_tahfidz}
                                                    onChange={(e) => form.setData('judul_raport_tahfidz', e.target.value)}
                                                    className="mt-1 h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                />
                                                <FieldError message={form.errors.judul_raport_tahfidz} />
                                            </div>

                                            <div>
                                                <label className="block text-xs font-medium text-slate-700 dark:text-gray-300">
                                                    Koordinator Tahfidz (Opsional)
                                                </label>
                                                <select
                                                    value={form.data.koordinator_tahfidz_id}
                                                    onChange={(e) => form.setData('koordinator_tahfidz_id', e.target.value)}
                                                    className="mt-1 h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                >
                                                    <option value="">-- Tidak ditetapkan --</option>
                                                    {asatidzOptions.map((u) => (
                                                        <option key={u.id} value={String(u.id)}>
                                                            {u.nama_lengkap}
                                                        </option>
                                                    ))}
                                                </select>
                                            </div>
                                        </div>

                                        <div className="rounded-lg border border-slate-200 bg-slate-50/70 p-3.5 dark:border-gray-800 dark:bg-[#0B0F17]">
                                            <h3 className="mb-2.5 text-xs font-semibold text-slate-700 dark:text-gray-300">
                                                Elemen yang Ditampilkan pada Cetakan A4
                                            </h3>
                                            <div className="space-y-2.5">
                                                {[
                                                    ['tampilkan_rekap_setoran', 'Tampilkan Rekap Setoran Harian'],
                                                    ['tampilkan_riwayat_sertifikat', 'Tampilkan Riwayat PTM/PAM'],
                                                    ['tampilkan_kehadiran_halaqah', 'Tampilkan Kehadiran Halaqah'],
                                                    ['tampilkan_ttd_mudir', "Tampilkan TTD Mudir Ma'had"],
                                                    ['tampilkan_ttd_koordinator', 'Tampilkan TTD Koordinator Tahfidz'],
                                                ].map(([fieldKey, label]) => (
                                                    <label key={fieldKey} className="flex items-center gap-2 text-xs text-slate-700 dark:text-gray-300">
                                                        <input
                                                            type="checkbox"
                                                            checked={Boolean(form.data[fieldKey])}
                                                            onChange={(e) => form.setData(fieldKey, e.target.checked)}
                                                            className="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                                        />
                                                        <span>{label}</span>
                                                    </label>
                                                ))}
                                            </div>
                                        </div>
                                    </div>
                                </section>
                            )}

                            <div className="flex justify-end">
                                <button
                                    type="submit"
                                    disabled={form.processing}
                                    className="inline-flex h-9 items-center rounded-lg bg-[#059669] px-4 text-xs font-semibold text-white hover:bg-[#047857] disabled:opacity-50"
                                >
                                    {form.processing ? 'Menyimpan...' : 'Simpan Pengaturan Tahfidz'}
                                </button>
                            </div>
                        </form>
                    ) : (
                        /* Tab 4: Master Mustawa & Override KKM per Mustawa */
                        <section className="rounded-lg border border-slate-200 bg-white dark:border-[#1F2937] dark:bg-[#111827]">
                            <form onSubmit={handleSubmitMustawas}>
                                <div className="flex flex-col gap-2 border-b border-slate-200 px-3.5 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-4 dark:border-gray-800">
                                    <div className="min-w-0">
                                        <h2 className="text-sm font-semibold text-slate-900 dark:text-white">
                                            Master Jenjang Mustawa &amp; KKM per Mustawa
                                        </h2>
                                        <p className="text-[11px] text-slate-500 dark:text-gray-400">
                                            Sesuaikan nama tampilan dan KKM masing-masing Mustawa (1–6 + Khatam).
                                        </p>
                                    </div>
                                    <button
                                        type="submit"
                                        disabled={mustawaForm.processing}
                                        className="inline-flex h-8 shrink-0 items-center justify-center rounded-md bg-slate-900 px-3 text-xs font-semibold whitespace-nowrap text-white hover:bg-slate-800 disabled:opacity-50 dark:bg-emerald-600 dark:hover:bg-emerald-500"
                                    >
                                        {mustawaForm.processing ? 'Menyimpan...' : 'Simpan Master Mustawa'}
                                    </button>
                                </div>

                                {/* Mobile Cards (< md) */}
                                <div className="divide-y divide-slate-100 md:hidden dark:divide-gray-800">
                                    {mustawaForm.data.items.map((item, idx) => (
                                        <div key={item.id} className="space-y-2.5 p-3.5">
                                            <div className="flex items-center justify-between gap-2">
                                                <div className="flex items-center gap-1.5">
                                                    <span className="font-mono text-xs font-bold text-slate-900 dark:text-white">
                                                        {item.kode} ({item.angka_romawi})
                                                    </span>
                                                    <span
                                                        className={`inline-flex rounded px-1.5 py-0.5 text-[10px] font-semibold uppercase ${
                                                            item.tipe === 'tahsin'
                                                                ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300'
                                                                : 'bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300'
                                                        }`}
                                                    >
                                                        {item.tipe}
                                                    </span>
                                                </div>
                                                <label className="inline-flex items-center gap-1.5 text-[11px] text-slate-600 dark:text-gray-300">
                                                    <input
                                                        type="checkbox"
                                                        checked={item.is_active}
                                                        onChange={(e) => updateMustawaItem(idx, 'is_active', e.target.checked)}
                                                        className="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                                    />
                                                    <span>Aktif</span>
                                                </label>
                                            </div>
                                            <div className="grid grid-cols-3 gap-2">
                                                <div className="col-span-2">
                                                    <label className="block text-[10px] text-slate-500">Nama Mustawa</label>
                                                    <input
                                                        type="text"
                                                        value={item.nama}
                                                        onChange={(e) => updateMustawaItem(idx, 'nama', e.target.value)}
                                                        className="mt-1 h-8 w-full rounded border border-slate-200 bg-white px-2 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                    />
                                                </div>
                                                <div>
                                                    <label className="block text-[10px] text-slate-500">KKM</label>
                                                    <input
                                                        type="number"
                                                        step="0.01"
                                                        min="0"
                                                        max="100"
                                                        value={item.kkm_default}
                                                        onChange={(e) => updateMustawaItem(idx, 'kkm_default', e.target.value)}
                                                        className="mt-1 h-8 w-full rounded border border-slate-200 bg-white px-2 font-mono text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                    />
                                                </div>
                                            </div>
                                        </div>
                                    ))}
                                </div>

                                {/* Desktop & HD Table (>= md) */}
                                <div className="hidden overflow-x-auto md:block">
                                    <table className="w-full text-left text-xs">
                                        <thead className="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-[#0B0F17] dark:text-gray-400">
                                            <tr className="border-b border-slate-200 dark:border-gray-800">
                                                <th className="px-3.5 py-2">Kode</th>
                                                <th className="px-3.5 py-2">Romawi</th>
                                                <th className="px-3.5 py-2">Tipe</th>
                                                <th className="px-3.5 py-2">Target Juz</th>
                                                <th className="px-3.5 py-2">Nama Mustawa</th>
                                                <th className="px-3.5 py-2">KKM</th>
                                                <th className="px-3.5 py-2 text-center">Aktif</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                            {mustawaForm.data.items.map((item, idx) => (
                                                <tr key={item.id}>
                                                    <td className="px-3.5 py-2 font-mono font-semibold text-slate-900 dark:text-white">
                                                        {item.kode}
                                                    </td>
                                                    <td className="px-3.5 py-2 font-mono text-slate-600 dark:text-gray-300">
                                                        {item.angka_romawi}
                                                    </td>
                                                    <td className="px-3.5 py-2">
                                                        <span
                                                            className={`inline-flex rounded px-1.5 py-0.5 text-[10px] font-semibold uppercase ${
                                                                item.tipe === 'tahsin'
                                                                    ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300'
                                                                    : 'bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300'
                                                            }`}
                                                        >
                                                            {item.tipe}
                                                        </span>
                                                    </td>
                                                    <td className="px-3.5 py-2 font-mono text-slate-600 dark:text-gray-300">
                                                        {item.target_juz_min === 0 && item.target_juz_max === 0
                                                            ? 'Pra-Tahfizh'
                                                            : `${item.target_juz_min}–${item.target_juz_max} Juz`}
                                                    </td>
                                                    <td className="px-3.5 py-2">
                                                        <input
                                                            type="text"
                                                            value={item.nama}
                                                            onChange={(e) => updateMustawaItem(idx, 'nama', e.target.value)}
                                                            className="h-8 w-full min-w-52 rounded border border-slate-200 bg-white px-2 text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                        />
                                                    </td>
                                                    <td className="px-3.5 py-2">
                                                        <input
                                                            type="number"
                                                            step="0.01"
                                                            min="0"
                                                            max="100"
                                                            value={item.kkm_default}
                                                            onChange={(e) => updateMustawaItem(idx, 'kkm_default', e.target.value)}
                                                            className="h-8 w-24 rounded border border-slate-200 bg-white px-2 font-mono text-xs dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                                                        />
                                                    </td>
                                                    <td className="px-3.5 py-2 text-center">
                                                        <input
                                                            type="checkbox"
                                                            checked={item.is_active}
                                                            onChange={(e) => updateMustawaItem(idx, 'is_active', e.target.checked)}
                                                            className="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                                        />
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </form>
                        </section>
                    )}
                </div>
            </ZenithShell>
        </>
    );
}
