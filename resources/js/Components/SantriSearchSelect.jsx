// resources/js/Components/SantriSearchSelect.jsx
import { useMemo } from 'react';
import SearchableSelect from './SearchableSelect';

/**
 * Wrapper pencarian santri dengan navigasi keyboard yang menggunakan SearchableSelect.
 */
export default function SantriSearchSelect({
    id,
    value = '',
    options = [],
    onChange,
    placeholder = 'Ketik nama atau NIS santri...',
    disabled = false,
    hasError = false,
    heightClass = 'h-9',
    wrapperClass = 'mt-1',
}) {
    const mappedOptions = useMemo(
        () =>
            options.map((s) => {
                const santriId = s.id ?? s.santri_id;
                const extra = [s.nis, s.kelas_nama].filter((v) => v && v !== '-').join(' · ');
                return {
                    value: String(santriId),
                    label: s.nama_lengkap ?? '',
                    sublabel: extra,
                    keywords: `${s.nama_lengkap ?? ''} ${s.nis ?? ''} ${s.kelas_nama ?? ''}`,
                };
            }),
        [options],
    );

    return (
        <SearchableSelect
            id={id}
            value={value}
            options={mappedOptions}
            onChange={onChange}
            placeholder={placeholder}
            disabled={disabled}
            hasError={hasError}
            heightClass={heightClass}
            wrapperClass={wrapperClass}
        />
    );
}
