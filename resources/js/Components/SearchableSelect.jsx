// resources/js/Components/SearchableSelect.jsx
import { useEffect, useId, useMemo, useRef, useState } from 'react';
import { fieldBorderClass } from './FormErrorFeedback';

/**
 * Dropdown pencarian dengan navigasi keyboard penuh (ArrowUp, ArrowDown, Enter, Home, End, Escape, Tab).
 */
export default function SearchableSelect({
    id,
    value = '',
    options = [],
    onChange,
    placeholder = 'Ketik untuk mencari...',
    emptyOptionLabel = null,
    disabled = false,
    hasError = false,
    ariaInvalid = false,
    heightClass = 'h-9',
    wrapperClass = 'mt-1',
    maxVisible = 60,
}) {
    const generatedId = useId();
    const listboxId = `${id ?? generatedId}-listbox`;
    const containerRef = useRef(null);
    const optionRefs = useRef([]);

    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [highlightedIndex, setHighlightedIndex] = useState(0);

    const normalizedOptions = useMemo(
        () =>
            options.map((opt) => ({
                value: String(opt.value),
                label: String(opt.label ?? ''),
                sublabel: opt.sublabel ? String(opt.sublabel) : '',
                keywords: String(opt.keywords ?? `${opt.label ?? ''} ${opt.sublabel ?? ''}`).toLowerCase(),
            })),
        [options],
    );

    const selected = useMemo(
        () => normalizedOptions.find((o) => o.value === String(value ?? '')) ?? null,
        [normalizedOptions, value],
    );

    const displaySelectedText = useMemo(() => {
        if (!selected) {
            return '';
        }
        return selected.sublabel ? `${selected.label} (${selected.sublabel})` : selected.label;
    }, [selected]);

    const visibleItems = useMemo(() => {
        const term = query.trim().toLowerCase();
        const matches = term
            ? normalizedOptions.filter((o) => o.keywords.includes(term))
            : normalizedOptions;

        const sliced = matches.slice(0, maxVisible);
        if (emptyOptionLabel && (!term || emptyOptionLabel.toLowerCase().includes(term))) {
            return [{ value: '', label: emptyOptionLabel, sublabel: '', isEmptyOption: true }, ...sliced];
        }
        return sliced;
    }, [normalizedOptions, query, maxVisible, emptyOptionLabel]);

    const totalMatches = useMemo(() => {
        const term = query.trim().toLowerCase();
        if (!term) return normalizedOptions.length;
        return normalizedOptions.filter((o) => o.keywords.includes(term)).length;
    }, [normalizedOptions, query]);

    useEffect(() => {
        const handleOutside = (event) => {
            if (containerRef.current && !containerRef.current.contains(event.target)) {
                setOpen(false);
                setQuery('');
            }
        };
        document.addEventListener('mousedown', handleOutside);
        return () => document.removeEventListener('mousedown', handleOutside);
    }, []);

    useEffect(() => {
        if (!open) return;
        const selectedIdx = visibleItems.findIndex((item) => item.value === String(value ?? ''));
        setHighlightedIndex(selectedIdx >= 0 ? selectedIdx : 0);
    }, [open, query]);

    useEffect(() => {
        if (!open) return;
        const el = optionRefs.current[highlightedIndex];
        if (el && typeof el.scrollIntoView === 'function') {
            el.scrollIntoView({ block: 'nearest' });
        }
    }, [highlightedIndex, open]);

    const openDropdown = () => {
        if (disabled) return;
        setQuery('');
        setOpen(true);
    };

    const selectItem = (item) => {
        onChange?.(item ? item.value : '');
        setQuery('');
        setOpen(false);
    };

    const handleKeyDown = (e) => {
        if (disabled) return;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (!open) {
                openDropdown();
                return;
            }
            if (visibleItems.length > 0) {
                setHighlightedIndex((prev) => (prev + 1 < visibleItems.length ? prev + 1 : 0));
            }
            return;
        }

        if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (!open) {
                openDropdown();
                return;
            }
            if (visibleItems.length > 0) {
                setHighlightedIndex((prev) => (prev - 1 >= 0 ? prev - 1 : visibleItems.length - 1));
            }
            return;
        }

        if (e.key === 'Home' && open && visibleItems.length > 0) {
            e.preventDefault();
            setHighlightedIndex(0);
            return;
        }

        if (e.key === 'End' && open && visibleItems.length > 0) {
            e.preventDefault();
            setHighlightedIndex(visibleItems.length - 1);
            return;
        }

        if (e.key === 'Enter' && open) {
            e.preventDefault();
            e.stopPropagation();
            if (visibleItems[highlightedIndex]) {
                selectItem(visibleItems[highlightedIndex]);
            }
            return;
        }

        if (e.key === 'Escape' && open) {
            e.preventDefault();
            e.stopPropagation();
            setOpen(false);
            setQuery('');
            return;
        }

        if (e.key === 'Tab' && open) {
            setOpen(false);
            setQuery('');
        }
    };

    const activeOptionId =
        open && visibleItems[highlightedIndex]
            ? `${listboxId}-opt-${highlightedIndex}`
            : undefined;

    return (
        <div ref={containerRef} className={`relative ${wrapperClass}`}>
            <div className="relative">
                <input
                    id={id}
                    type="text"
                    disabled={disabled}
                    role="combobox"
                    aria-expanded={open}
                    aria-controls={listboxId}
                    aria-activedescendant={activeOptionId}
                    aria-autocomplete="list"
                    aria-invalid={ariaInvalid}
                    value={open ? query : displaySelectedText}
                    placeholder={selected && !open ? displaySelectedText : emptyOptionLabel && !selected && !open ? emptyOptionLabel : placeholder}
                    onFocus={openDropdown}
                    onClick={() => {
                        if (!open) openDropdown();
                    }}
                    onChange={(e) => {
                        setQuery(e.target.value);
                        if (!open) setOpen(true);
                    }}
                    onKeyDown={handleKeyDown}
                    className={`${heightClass} w-full rounded-lg border bg-white pr-8 pl-2.5 text-xs text-slate-800 placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none dark:bg-[#0B0F17] dark:text-white ${fieldBorderClass(hasError)}`}
                />
                <button
                    type="button"
                    tabIndex={-1}
                    disabled={disabled}
                    aria-label="Tampilkan daftar pilihan"
                    onClick={() => {
                        if (disabled) return;
                        if (open) {
                            setOpen(false);
                            setQuery('');
                        } else {
                            openDropdown();
                        }
                    }}
                    className="absolute inset-y-0 right-0 flex w-8 items-center justify-center text-slate-400 hover:text-slate-600 dark:hover:text-gray-200"
                >
                    <svg className="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
            </div>

            {open && !disabled && (
                <div className="absolute top-full right-0 left-0 z-50 mt-1 max-h-52 w-full overflow-y-auto rounded-lg border border-slate-200 bg-white shadow-xl dark:border-gray-700 dark:bg-[#0B0F17]">
                    {visibleItems.length === 0 ? (
                        <div className="px-3 py-2.5 text-[11px] text-slate-500 dark:text-gray-400">
                            Tidak ada data yang cocok dengan &ldquo;{query}&rdquo;.
                        </div>
                    ) : (
                        <ul id={listboxId} role="listbox" className="divide-y divide-slate-100 dark:divide-gray-800">
                            {visibleItems.map((item, idx) => {
                                const isSelected = item.value === String(value ?? '');
                                const isHighlighted = idx === highlightedIndex;
                                return (
                                    <li key={item.isEmptyOption ? '__empty__' : item.value}>
                                        <button
                                            id={`${listboxId}-opt-${idx}`}
                                            ref={(el) => {
                                                optionRefs.current[idx] = el;
                                            }}
                                            type="button"
                                            role="option"
                                            aria-selected={isSelected}
                                            onMouseEnter={() => setHighlightedIndex(idx)}
                                            onMouseDown={(e) => {
                                                e.preventDefault();
                                                selectItem(item);
                                            }}
                                            className={`flex w-full items-center justify-between gap-2 px-3 py-2 text-left text-xs transition-colors ${
                                                isHighlighted
                                                    ? 'bg-emerald-100/80 text-emerald-950 dark:bg-emerald-950/60 dark:text-emerald-200'
                                                    : isSelected
                                                      ? 'bg-emerald-50/70 font-semibold text-emerald-800 dark:bg-emerald-950/30 dark:text-emerald-300'
                                                      : 'text-slate-700 hover:bg-slate-50 dark:text-gray-200 dark:hover:bg-gray-800/60'
                                            } ${item.isEmptyOption ? 'italic text-slate-500 dark:text-gray-400' : ''}`}
                                        >
                                            <span className={`truncate ${isSelected ? 'font-semibold' : 'font-medium'}`}>
                                                {item.label}
                                            </span>
                                            {item.sublabel && (
                                                <span className="shrink-0 font-mono text-[10px] text-slate-400 dark:text-gray-400">
                                                    {item.sublabel}
                                                </span>
                                            )}
                                        </button>
                                    </li>
                                );
                            })}
                            {totalMatches > maxVisible && (
                                <li className="px-3 py-1.5 text-center text-[10px] text-slate-400">
                                    Menampilkan {maxVisible} dari {totalMatches} data. Gunakan kata kunci untuk mempersempit.
                                </li>
                            )}
                        </ul>
                    )}
                </div>
            )}
        </div>
    );
}
