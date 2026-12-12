// resources/js/Components/RaporExcelToolbar.jsx
import { router } from '@inertiajs/react';
import { useRef, useState } from 'react';
import { appUrl } from '../lib/url';

export default function RaporExcelToolbar({
    title = 'Template & Impor Excel',
    templateUrl,
    importUrl,
    semesterId = null,
    canEdit = true,
}) {
    const [file, setFile] = useState(null);
    const [uploading, setUploading] = useState(false);
    const inputRef = useRef(null);

    const handleUpload = (e) => {
        e.preventDefault();
        if (!file || !canEdit) {
            return;
        }
        setUploading(true);
        const payload = { file };
        if (semesterId) {
            payload.semester_id = semesterId;
        }
        router.post(appUrl(importUrl), payload, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setFile(null);
                if (inputRef.current) {
                    inputRef.current.value = '';
                }
            },
            onFinish: () => setUploading(false),
        });
    };

    return (
        <section className="flex flex-col gap-2.5 rounded-xl border border-slate-200 bg-white px-4 py-3 sm:flex-row sm:items-center sm:justify-between dark:border-[#1F2937] dark:bg-[#111827]">
            <div className="flex flex-wrap items-center gap-2">
                <span className="text-xs font-semibold text-slate-700 dark:text-gray-200">{title}:</span>
                <a
                    href={appUrl(templateUrl)}
                    className="inline-flex h-8 items-center gap-1.5 rounded-lg border border-emerald-600 bg-emerald-50/70 px-3 text-[11px] font-semibold text-emerald-800 transition-colors hover:bg-emerald-100 dark:border-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300"
                >
                    Unduh Template Contoh (.xlsx)
                </a>
            </div>

            {canEdit && (
                <form onSubmit={handleUpload} className="flex flex-wrap items-center gap-2">
                    <input
                        ref={inputRef}
                        type="file"
                        accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                        onChange={(e) => setFile(e.target.files?.[0] ?? null)}
                        className="max-w-60 text-[11px] text-slate-600 file:mr-2 file:rounded-md file:border-0 file:bg-slate-200 file:px-2.5 file:py-1 file:text-[11px] file:font-semibold file:text-slate-800 dark:text-gray-300 dark:file:bg-gray-800 dark:file:text-gray-200"
                    />
                    <button
                        type="submit"
                        disabled={!file || uploading}
                        className="inline-flex h-8 items-center rounded-lg bg-[#0B1713] px-3 text-[11px] font-semibold text-white hover:bg-[#162C24] disabled:opacity-50 dark:bg-emerald-500 dark:text-slate-950"
                    >
                        {uploading ? 'Mengimpor...' : 'Impor Excel'}
                    </button>
                </form>
            )}
        </section>
    );
}
