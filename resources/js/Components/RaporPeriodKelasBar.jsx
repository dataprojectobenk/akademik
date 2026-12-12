// resources/js/Components/RaporPeriodKelasBar.jsx
import { router } from '@inertiajs/react';
import { appUrl } from '../lib/url';

export default function RaporPeriodKelasBar({
    basePath,
    semesters = [],
    selectedSemester = null,
    kelasOptions = [],
    activeKelasId = null,
    extraContent = null,
}) {
    const navigate = (params) => {
        router.get(appUrl(basePath), params, {
            preserveState: false,
            replace: true,
        });
    };

    return (
        <section className="rounded-xl border border-slate-200 bg-white p-3.5 dark:border-[#1F2937] dark:bg-[#111827]">
            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label
                        htmlFor="rapor-sem-select"
                        className="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400"
                    >
                        Periode Semester
                    </label>
                    <select
                        id="rapor-sem-select"
                        value={selectedSemester?.id ? String(selectedSemester.id) : ''}
                        onChange={(e) => navigate({ semester_id: e.target.value })}
                        className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                    >
                        {semesters.map((s) => (
                            <option key={s.id} value={String(s.id)}>
                                {s.tahun_ajaran} · {s.nama} {s.is_active ? '(Aktif)' : ''} {s.is_locked ? '[Terkunci]' : ''}
                            </option>
                        ))}
                    </select>
                </div>

                <div>
                    <label
                        htmlFor="rapor-kelas-select"
                        className="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400"
                    >
                        Rombel / Kelas
                    </label>
                    <select
                        id="rapor-kelas-select"
                        value={activeKelasId ? String(activeKelasId) : ''}
                        onChange={(e) =>
                            navigate({
                                semester_id: selectedSemester?.id,
                                kelas_id: e.target.value,
                            })
                        }
                        className="mt-1 h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-800 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-white"
                    >
                        {kelasOptions.length === 0 ? (
                            <option value="">Tidak ada rombel tersedia</option>
                        ) : (
                            kelasOptions.map((k) => (
                                <option key={k.id} value={String(k.id)}>
                                    {k.nama_kelas} ({k.jenis_kelamin === 'P' ? 'Akhwat' : 'Ikhwan'}) · {k.santri_count} santri
                                </option>
                            ))
                        )}
                    </select>
                </div>

                {extraContent}
            </div>
        </section>
    );
}
