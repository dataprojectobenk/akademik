// resources/js/Components/Dashboard/SharedWidgets.jsx
import { Link } from '@inertiajs/react';
import { appUrl } from '../../lib/url';

export function KpiCard({ label, value, sublabel = null, accent = 'default', badge = null, progress = null }) {
    const accentText = {
        default: 'text-slate-900 dark:text-white',
        emerald: 'text-emerald-700 dark:text-emerald-400',
        amber: 'text-amber-700 dark:text-amber-400',
        rose: 'text-rose-700 dark:text-rose-400',
        sky: 'text-sky-700 dark:text-sky-400',
    }[accent] ?? 'text-slate-900 dark:text-white';

    return (
        <div className="rounded-xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-[#1F2937] dark:bg-[#111827]">
            <div className="flex items-center justify-between gap-2">
                <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                    {label}
                </p>
                {badge !== null && (
                    <span className="font-mono text-xs font-bold tabular-nums text-emerald-700 dark:text-emerald-400">
                        {badge}
                    </span>
                )}
            </div>
            <p className={`mt-2 font-mono text-2xl font-bold tabular-nums ${accentText}`}>
                {value}
            </p>
            {progress !== null && (
                <div className="mt-2.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-gray-800">
                    <div
                        className="h-full rounded-full bg-emerald-600 transition-all duration-300 dark:bg-emerald-500"
                        style={{ width: `${Math.max(0, Math.min(100, progress))}%` }}
                    />
                </div>
            )}
            {sublabel && (
                <p className="mt-1.5 text-xs text-slate-500 dark:text-gray-400">
                    {sublabel}
                </p>
            )}
        </div>
    );
}

export function SectionHeader({ title, subtitle = null, badge = null, actionHref = null, actionLabel = null }) {
    return (
        <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div className="flex flex-wrap items-center gap-2">
                    <h2 className="text-sm font-bold text-slate-900 dark:text-white">
                        {title}
                    </h2>
                    {badge && (
                        <span className="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-300">
                            {badge}
                        </span>
                    )}
                </div>
                {subtitle && (
                    <p className="mt-0.5 text-xs text-slate-500 dark:text-gray-400">
                        {subtitle}
                    </p>
                )}
            </div>
            {actionHref && actionLabel && (
                <Link
                    href={appUrl(actionHref)}
                    className="inline-flex self-start items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50 sm:self-auto dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-200 dark:hover:bg-gray-800"
                >
                    <span>{actionLabel}</span>
                    <span aria-hidden="true">&rarr;</span>
                </Link>
            )}
        </div>
    );
}

const SEVERITY_STYLES = {
    rose: 'border-rose-200 bg-rose-50 text-rose-800 hover:bg-rose-100/80 dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-200 dark:hover:bg-rose-950/50',
    amber: 'border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100/80 dark:border-amber-900/60 dark:bg-amber-950/30 dark:text-amber-200 dark:hover:bg-amber-950/50',
    sky: 'border-sky-200 bg-sky-50 text-sky-800 hover:bg-sky-100/80 dark:border-sky-900/60 dark:bg-sky-950/30 dark:text-sky-200 dark:hover:bg-sky-950/50',
    emerald: 'border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100/80 dark:border-emerald-900/60 dark:bg-emerald-950/30 dark:text-emerald-200 dark:hover:bg-emerald-950/50',
};

export function RoleFocusBar({
    isMultiRole = false,
    activeSections = [],
    focusRole = 'all',
    onSelectFocus = () => {},
    urgentTasks = [],
}) {
    const visibleTasks = focusRole === 'all'
        ? urgentTasks
        : urgentTasks.filter((t) => t.role === focusRole);

    if (!isMultiRole && visibleTasks.length === 0) {
        return null;
    }

    return (
        <div className="space-y-3">
            {isMultiRole && activeSections.length > 1 && (
                <div className="flex flex-col gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 sm:flex-row sm:items-center sm:justify-between dark:border-[#1F2937] dark:bg-[#111827]">
                    <div className="flex items-center gap-2">
                        <span className="inline-flex h-2 w-2 rounded-full bg-emerald-500" aria-hidden="true" />
                        <span className="text-xs font-semibold text-slate-700 dark:text-gray-200">
                            Mode Tampilan Rangkap Peran:
                        </span>
                    </div>
                    <div role="tablist" aria-label="Filter tampilan dashboard berdasarkan peran" className="flex flex-wrap items-center gap-1.5">
                        <button
                            type="button"
                            role="tab"
                            aria-selected={focusRole === 'all'}
                            onClick={() => onSelectFocus('all')}
                            className={`rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors ${
                                focusRole === 'all'
                                    ? 'bg-[#0B1713] text-white dark:bg-emerald-500 dark:text-slate-950'
                                    : 'border border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-300 dark:hover:bg-gray-800'
                            }`}
                        >
                            Semua Amanah ({activeSections.length})
                        </button>
                        {activeSections.map((sec) => (
                            <button
                                key={sec.kode}
                                type="button"
                                role="tab"
                                aria-selected={focusRole === sec.kode}
                                onClick={() => onSelectFocus(sec.kode)}
                                className={`rounded-lg px-3 py-1.5 text-xs font-medium transition-colors ${
                                    focusRole === sec.kode
                                        ? 'bg-[#0B1713] font-semibold text-white dark:bg-emerald-500 dark:text-slate-950'
                                        : 'border border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100 dark:border-gray-700 dark:bg-[#0B0F17] dark:text-gray-300 dark:hover:bg-gray-800'
                                }`}
                            >
                                Fokus: {sec.nama}
                            </button>
                        ))}
                    </div>
                </div>
            )}

            {visibleTasks.length > 0 && (
                <section aria-label="Tugas Mendesak Hari Ini" className="rounded-xl border border-slate-200 bg-white p-4 dark:border-[#1F2937] dark:bg-[#111827]">
                    <p className="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-gray-400">
                        Perlu Tindak Lanjut Segera
                    </p>
                    <div className="mt-2.5 flex flex-wrap gap-2">
                        {visibleTasks.map((task) => {
                            const cls = SEVERITY_STYLES[task.severity] ?? SEVERITY_STYLES.amber;
                            return (
                                <Link
                                    key={task.id}
                                    href={appUrl(task.href)}
                                    className={`inline-flex items-center gap-2 rounded-lg border px-3 py-1.5 text-xs font-medium transition-colors ${cls}`}
                                >
                                    {isMultiRole && (
                                        <span className="rounded bg-white/70 px-1.5 py-0.5 text-[10px] font-bold uppercase dark:bg-black/30">
                                            {task.role_label}
                                        </span>
                                    )}
                                    <span>{task.title}</span>
                                    <span aria-hidden="true">&rarr;</span>
                                </Link>
                            );
                        })}
                    </div>
                </section>
            )}
        </div>
    );
}
