// resources/js/Components/FormErrorFeedback.jsx
/**
 * Mengubah object errors Inertia menjadi daftar entri unik dan terstruktur.
 */
export function normalizeFormErrors(errors = {}, fieldIds = {}) {
    const entries = Object.entries(errors).filter(([, msg]) => Boolean(msg));
    if (entries.length === 0) {
        return [];
    }

    const orderedKeys = Object.keys(fieldIds);
    entries.sort(([keyA], [keyB]) => {
        const idxA = orderedKeys.indexOf(keyA);
        const idxB = orderedKeys.indexOf(keyB);
        if (idxA !== -1 && idxB !== -1) {
            return idxA - idxB;
        }
        if (idxA !== -1) {
            return -1;
        }
        if (idxB !== -1) {
            return 1;
        }
        return 0;
    });

    return entries.map(([field, message]) => ({
        field,
        message: Array.isArray(message) ? message[0] : String(message),
    }));
}

/**
 * Mencari elemen input target berdasarkan mapping ID, atribut data-error-field, atau name.
 */
export function findFormFieldElement(field, formElement = null, fieldIds = {}) {
    if (typeof document === 'undefined' || !field) {
        return null;
    }

    const explicitId = fieldIds[field];
    if (explicitId) {
        const byId = document.getElementById(explicitId);
        if (byId) {
            return byId;
        }
    }

    const scope = formElement ?? document;
    return (
        scope.querySelector(`[data-error-field="${CSS.escape(field)}"]`) ??
        scope.querySelector(`[name="${CSS.escape(field)}"]`) ??
        null
    );
}

/**
 * Menggulirkan tampilan secara halus ke elemen field dan memfokuskannya.
 */
export function focusFormField(field, formElement = null, fieldIds = {}) {
    const target = findFormFieldElement(field, formElement, fieldIds);
    if (target) {
        target.scrollIntoView({ behavior: 'smooth', block: 'center' });
        if (typeof target.focus === 'function') {
            target.focus({ preventScroll: true });
        }
        return true;
    }

    return false;
}

/**
 * Dipanggil pada callback onError Inertia agar user otomatis diarahkan ke kolom error pertama.
 */
export function scrollToFirstFormError(errors = {}, formRefOrEl = null, fieldIds = {}) {
    const entries = normalizeFormErrors(errors, fieldIds);
    if (entries.length === 0 || typeof window === 'undefined') {
        return;
    }

    const formElement = formRefOrEl?.current ?? formRefOrEl ?? null;
    window.requestAnimationFrame(() => {
        window.requestAnimationFrame(() => {
            focusFormField(entries[0].field, formElement, fieldIds);
        });
    });
}

export function fieldBorderClass(hasError) {
    return hasError
        ? 'border-rose-500 ring-1 ring-rose-500/30 focus:border-rose-600 focus:outline-rose-600 dark:border-rose-500'
        : 'border-slate-300 dark:border-gray-700';
}

export function FieldError({ message }) {
    if (!message) {
        return null;
    }

    return (
        <p role="alert" className="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">
            {message}
        </p>
    );
}

/**
 * Alert pesan umum error di dekat tombol simpan agar tidak menumpuk dengan error helper tiap input.
 */
export function FormErrorAlert({
    errors = {},
    fieldIds = {},
    formRef = null,
    title = 'Gagal menyimpan data.',
}) {
    const items = normalizeFormErrors(errors, fieldIds);
    if (items.length === 0) {
        return null;
    }

    const formElement = formRef?.current ?? null;
    const first = items[0];
    const hasFieldTarget = Boolean(findFormFieldElement(first.field, formElement, fieldIds) || fieldIds[first.field]);
    const unmappedErrors = items.filter(
        ({ field }) => !fieldIds[field] && !findFormFieldElement(field, formElement, fieldIds),
    );

    return (
        <div
            role="alert"
            aria-live="assertive"
            className="flex flex-col gap-2 rounded-lg border border-rose-200 bg-rose-50/90 px-3.5 py-2.5 text-xs text-rose-800 sm:flex-row sm:items-center sm:justify-between dark:border-rose-900/70 dark:bg-rose-950/35 dark:text-rose-200"
        >
            <div className="flex items-start gap-2">
                <svg
                    className="mt-0.5 h-4 w-4 shrink-0 text-rose-600 dark:text-rose-400"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        strokeWidth={2}
                        d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                    />
                </svg>
                <div className="space-y-0.5">
                    <p>
                        <span className="font-semibold">{title}</span> Terdapat{' '}
                        <span className="font-semibold">{items.length}</span> kolom yang perlu diperbaiki. Periksa
                        keterangan error pada input yang ditandai merah.
                    </p>
                    {unmappedErrors.map(({ field, message }) => (
                        <p key={field} className="text-[11px] font-medium text-rose-700 dark:text-rose-300">
                            • {message}
                        </p>
                    ))}
                </div>
            </div>
            {hasFieldTarget && (
                <button
                    type="button"
                    onClick={() => focusFormField(first.field, formRef?.current ?? null, fieldIds)}
                    className="shrink-0 self-start rounded border border-rose-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-rose-700 hover:bg-rose-100 sm:self-auto dark:border-rose-800 dark:bg-[#111827] dark:text-rose-300 dark:hover:bg-rose-950/60"
                >
                    Lihat kesalahan &uarr;
                </button>
            )}
        </div>
    );
}
