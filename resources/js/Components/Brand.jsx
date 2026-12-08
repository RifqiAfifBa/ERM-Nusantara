export default function Brand({ compact = false, light = false, className = '' }) {
    return (
        <div className={`flex items-center gap-3 ${className}`}>
            <span
                className={`relative grid shrink-0 place-items-center overflow-hidden rounded-2xl ${
                    compact ? 'h-10 w-10' : 'h-12 w-12'
                } ${
                    light
                        ? 'bg-white/15 text-white ring-1 ring-white/25'
                        : 'bg-clinical text-white shadow-lg shadow-clinical/25'
                }`}
                aria-hidden="true"
            >
                <svg viewBox="0 0 40 40" className="h-7 w-7" fill="none">
                    <path
                        d="M7 21h6l2.6-6 4.2 12 3.2-8h10"
                        stroke="currentColor"
                        strokeWidth="2.2"
                        strokeLinecap="round"
                        strokeLinejoin="round"
                    />
                </svg>
                <span className="absolute right-1.5 top-1.5 h-1.5 w-1.5 rounded-full bg-hygiene" />
            </span>

            <span className="min-w-0">
                <span
                    className={`block font-extrabold tracking-tight ${
                        compact ? 'text-base' : 'text-lg'
                    } ${light ? 'text-white' : 'text-ink'}`}
                >
                    RME<span className="text-hygiene">-</span>Nusantara
                </span>
                {!compact ? (
                    <span
                        className={`mt-0.5 block text-[0.68rem] font-semibold uppercase tracking-[0.16em] ${
                            light ? 'text-white/65' : 'text-slate-500'
                        }`}
                    >
                        Rekam Medis Elektronik
                    </span>
                ) : null}
            </span>
        </div>
    );
}
