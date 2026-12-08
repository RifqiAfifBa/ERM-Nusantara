const variants = {
    primary:
        'bg-clinical text-white shadow-lg shadow-clinical/20 hover:bg-clinical-dark border border-clinical/20',
    light:
        'bg-white text-clinical border border-slate-200 shadow-sm hover:border-hygiene/40 hover:bg-hygiene-soft/40',
    teal:
        'bg-hygiene text-white shadow-lg shadow-hygiene/20 hover:bg-hygiene-dark border border-hygiene/20',
    ghost: 'bg-transparent text-ink border border-transparent hover:bg-slate-100',
    danger: 'bg-red-700 text-white shadow-lg shadow-red-900/15 hover:bg-red-800 border border-red-800',
};

export default function DrawOutlineButton({
    children,
    variant = 'primary',
    href,
    type = 'button',
    loading = false,
    disabled = false,
    className = '',
    ...props
}) {
    const Tag = href ? 'a' : 'button';
    const isDisabled = disabled || loading;
    const stroke = variant === 'primary' || variant === 'teal' || variant === 'danger'
        ? 'rgba(255,255,255,0.82)'
        : 'rgba(0,139,139,0.65)';

    return (
        <Tag
            {...(href ? { href } : { type, disabled: isDisabled })}
            aria-busy={loading || undefined}
            aria-disabled={isDisabled || undefined}
            className={`group relative inline-flex min-h-[52px] items-center justify-center gap-2.5 overflow-hidden rounded-2xl px-6 py-3 text-base font-bold transition duration-300 disabled:cursor-not-allowed disabled:opacity-60 ${variants[variant]} ${className}`}
            {...props}
        >
            <svg
                className="pointer-events-none absolute inset-0 h-full w-full"
                viewBox="0 0 100 100"
                preserveAspectRatio="none"
                aria-hidden="true"
            >
                <rect
                    x="1.2"
                    y="1.2"
                    width="97.6"
                    height="97.6"
                    rx="15"
                    fill="none"
                    stroke={stroke}
                    strokeWidth="2"
                    pathLength="1"
                    strokeDasharray="1"
                    strokeDashoffset="1"
                    className="transition-[stroke-dashoffset] duration-700 ease-out group-hover:[stroke-dashoffset:0] group-focus-visible:[stroke-dashoffset:0]"
                />
            </svg>
            <span className="relative z-10 inline-flex items-center justify-center gap-2">
                {loading ? (
                    <span
                        className="h-5 w-5 animate-spin rounded-full border-2 border-current border-r-transparent"
                        aria-hidden="true"
                    />
                ) : null}
                {children}
            </span>
        </Tag>
    );
}
