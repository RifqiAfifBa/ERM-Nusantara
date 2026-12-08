import { useEffect, useId, useMemo, useRef, useState } from 'react';
import { ChevronDownIcon, CloseIcon, SearchIcon } from './Icons';

export default function SearchSelect({
    id,
    options = [],
    value,
    onChange,
    placeholder = 'Ketik untuk mencari...',
    emptyMessage = 'Tidak ada pilihan yang cocok.',
    disabled = false,
    error = false,
    className = '',
}) {
    const generatedId = useId();
    const inputId = id ?? `search-select-${generatedId}`;
    const listboxId = `${inputId}-listbox`;
    const wrapperRef = useRef(null);
    const inputRef = useRef(null);
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [activeIndex, setActiveIndex] = useState(0);

    const selected = options.find((option) => String(option.value) === String(value));
    const normalizedQuery = query.trim().toLowerCase();

    const filtered = useMemo(() => {
        if (normalizedQuery === '') {
            return options;
        }

        return options.filter((option) => {
            const haystack = `${option.label ?? ''} ${option.meta ?? ''} ${option.value ?? ''}`.toLowerCase();

            return haystack.includes(normalizedQuery);
        });
    }, [normalizedQuery, options]);

    useEffect(() => {
        if (!open) {
            return undefined;
        }

        const handlePointerDown = (event) => {
            if (!wrapperRef.current?.contains(event.target)) {
                setOpen(false);
                setQuery('');
            }
        };

        document.addEventListener('pointerdown', handlePointerDown);

        return () => document.removeEventListener('pointerdown', handlePointerDown);
    }, [open]);

    useEffect(() => {
        setActiveIndex(0);
    }, [normalizedQuery, open]);

    const choose = (option) => {
        onChange(option.value);
        setOpen(false);
        setQuery('');
        inputRef.current?.focus();
    };

    const handleKeyDown = (event) => {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            setOpen(true);
            setActiveIndex((index) => Math.min(index + 1, Math.max(filtered.length - 1, 0)));
            return;
        }

        if (event.key === 'ArrowUp') {
            event.preventDefault();
            setActiveIndex((index) => Math.max(index - 1, 0));
            return;
        }

        if (event.key === 'Enter' && open && filtered[activeIndex]) {
            event.preventDefault();
            choose(filtered[activeIndex]);
            return;
        }

        if (event.key === 'Escape') {
            setOpen(false);
            setQuery('');
            return;
        }

        if (event.key === 'Tab') {
            setOpen(false);
            setQuery('');
        }
    };

    return (
        <div ref={wrapperRef} className={`relative ${className}`}>
            <div className="relative">
                <span className="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true">
                    <SearchIcon size={18} />
                </span>
                <input
                    ref={inputRef}
                    id={inputId}
                    type="text"
                    role="combobox"
                    aria-expanded={open}
                    aria-controls={listboxId}
                    aria-autocomplete="list"
                    aria-activedescendant={
                        open && filtered[activeIndex] ? `${inputId}-option-${activeIndex}` : undefined
                    }
                    disabled={disabled}
                    value={open ? query : selected?.label ?? ''}
                    placeholder={selected && !open ? selected.label : placeholder}
                    onChange={(event) => {
                        setQuery(event.target.value);
                        setOpen(true);
                    }}
                    onFocus={() => {
                        setOpen(true);
                        setQuery('');
                        setActiveIndex(0);
                    }}
                    onKeyDown={handleKeyDown}
                    className={`field-input pl-11 pr-20 ${error ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : ''}`}
                    autoComplete="off"
                />
                <div className="absolute right-2 top-1/2 flex -translate-y-1/2 items-center gap-1">
                    {selected && !disabled ? (
                        <button
                            type="button"
                            onClick={() => {
                                onChange('');
                                setQuery('');
                                inputRef.current?.focus();
                            }}
                            className="grid h-9 w-9 place-items-center rounded-xl text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                            aria-label="Hapus pilihan"
                        >
                            <CloseIcon size={16} />
                        </button>
                    ) : null}
                    <button
                        type="button"
                        tabIndex={-1}
                        onClick={() => {
                            setOpen((isOpen) => !isOpen);
                            setQuery('');
                            inputRef.current?.focus();
                        }}
                        className="grid h-9 w-9 place-items-center rounded-xl text-slate-400"
                        aria-label="Buka pilihan"
                    >
                        <ChevronDownIcon size={18} className={`transition ${open ? 'rotate-180' : ''}`} />
                    </button>
                </div>
            </div>

            {open ? (
                <ul
                    id={listboxId}
                    role="listbox"
                    className="absolute z-40 mt-2 max-h-72 w-full overflow-y-auto rounded-2xl border border-slate-200 bg-white p-1.5 shadow-xl shadow-slate-900/10"
                >
                    {filtered.length === 0 ? (
                        <li className="px-4 py-6 text-center text-sm text-slate-500">{emptyMessage}</li>
                    ) : (
                        filtered.map((option, index) => {
                            const isActive = index === activeIndex;
                            const isSelected = String(option.value) === String(value);

                            return (
                                <li
                                    key={option.value}
                                    id={`${inputId}-option-${index}`}
                                    role="option"
                                    aria-selected={isSelected}
                                    onMouseDown={(event) => event.preventDefault()}
                                    onClick={() => choose(option)}
                                    onMouseEnter={() => setActiveIndex(index)}
                                    className={`cursor-pointer rounded-xl px-3 py-2.5 transition ${
                                        isActive ? 'bg-clinical-soft' : 'hover:bg-slate-50'
                                    }`}
                                >
                                    <div className="flex items-start justify-between gap-3">
                                        <div className="min-w-0">
                                            <p className="text-sm font-bold leading-snug text-ink">{option.label}</p>
                                            {option.meta ? (
                                                <p className="mt-0.5 text-xs leading-relaxed text-slate-500">{option.meta}</p>
                                            ) : null}
                                        </div>
                                        {isSelected ? (
                                            <span className="mt-1 shrink-0 rounded-full bg-clinical px-2 py-0.5 text-[0.65rem] font-bold text-white">
                                                Dipilih
                                            </span>
                                        ) : null}
                                    </div>
                                </li>
                            );
                        })
                    )}
                </ul>
            ) : null}
        </div>
    );
}
