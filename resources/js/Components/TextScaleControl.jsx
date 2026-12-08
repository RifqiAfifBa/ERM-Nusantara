import { useEffect, useState } from 'react';

const STORAGE_KEY = 'rme.patientTextScale';
const options = [
    { value: 100, label: 'A', title: 'Ukuran teks normal' },
    { value: 150, label: 'A+', title: 'Ukuran teks besar' },
    { value: 200, label: 'A++', title: 'Ukuran teks sangat besar' },
];

export default function TextScaleControl({ compact = false, className = '' }) {
    const [scale, setScale] = useState(() => {
        if (typeof window === 'undefined') {
            return 100;
        }

        const saved = Number(window.localStorage.getItem(STORAGE_KEY));

        return options.some((option) => option.value === saved) ? saved : 100;
    });

    useEffect(() => {
        document.documentElement.style.fontSize = `${scale}%`;
        window.localStorage.setItem(STORAGE_KEY, String(scale));

        return () => {
            document.documentElement.style.fontSize = '';
        };
    }, [scale]);

    return (
        <div
            className={`inline-flex items-center gap-1 rounded-2xl border border-slate-200 bg-white p-1 ${className}`}
            role="group"
            aria-label="Ukuran teks portal pasien"
        >
            {!compact ? (
                <span className="px-2 text-xs font-bold text-slate-500" aria-hidden="true">
                    Teks
                </span>
            ) : null}
            {options.map((option) => (
                <button
                    key={option.value}
                    type="button"
                    onClick={() => setScale(option.value)}
                    aria-pressed={scale === option.value}
                    title={option.title}
                    className={`grid h-10 min-w-[2.6rem] place-items-center rounded-xl px-2 font-extrabold transition ${
                        scale === option.value
                            ? 'bg-clinical text-white shadow-sm'
                            : 'text-slate-600 hover:bg-slate-100 hover:text-ink'
                    }`}
                >
                    <span className={option.value > 100 ? 'text-base' : 'text-sm'}>{option.label}</span>
                </button>
            ))}
        </div>
    );
}
