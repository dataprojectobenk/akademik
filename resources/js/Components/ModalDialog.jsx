// resources/js/Components/ModalDialog.jsx
import { useEffect, useRef } from 'react';

export default function ModalDialog({
    open,
    onClose,
    title,
    subtitle = null,
    titleId,
    maxWidthClass = 'max-w-2xl',
    children,
}) {
    const dialogRef = useRef(null);

    useEffect(() => {
        const dialog = dialogRef.current;
        if (!dialog) {
            return;
        }

        if (open) {
            if (!dialog.open) {
                dialog.showModal();
            }
        } else if (dialog.open) {
            dialog.close();
        }
    }, [open]);

    const handleCancel = (event) => {
        event.preventDefault();
        onClose();
    };

    const handleBackdropPointer = (event) => {
        const dialog = dialogRef.current;
        if (!dialog || event.target !== dialog) {
            return;
        }
        const rect = dialog.getBoundingClientRect();
        const isOutside =
            event.clientX < rect.left ||
            event.clientX > rect.right ||
            event.clientY < rect.top ||
            event.clientY > rect.bottom;

        if (isOutside) {
            onClose();
        }
    };

    return (
        <dialog
            ref={dialogRef}
            aria-labelledby={titleId}
            onCancel={handleCancel}
            onMouseDown={handleBackdropPointer}
            className={`m-auto w-[calc(100%-2rem)] ${maxWidthClass} rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-950/60 backdrop:backdrop-blur-xs dark:border-[#1F2937] dark:bg-[#111827] dark:text-slate-100`}
        >
            {open && (
                <div className="flex max-h-[88dvh] flex-col">
                    <div className="flex items-start justify-between gap-4 border-b border-slate-200 px-6 py-4 dark:border-[#1F2937]">
                        <div>
                            <h1 id={titleId} className="text-base font-bold tracking-tight text-slate-900 dark:text-white">
                                {title}
                            </h1>
                            {subtitle && (
                                <p className="mt-0.5 text-xs text-slate-500 dark:text-gray-400">
                                    {subtitle}
                                </p>
                            )}
                        </div>
                        <button
                            type="button"
                            onClick={onClose}
                            aria-label="Tutup dialog"
                            className="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:hover:bg-gray-800 dark:hover:text-gray-200"
                        >
                            <svg className="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.8} d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                    <div className="overflow-y-auto px-6 py-5">{children}</div>
                </div>
            )}
        </dialog>
    );
}
