const variants = {
    primary: 'btn-primary',
    light: 'btn-secondary',
    teal: 'btn-secondary',
    ghost: 'btn-ghost',
    danger: 'btn-danger',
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
    const variantClass = variants[variant] ?? variants.primary;

    return (
        <Tag
            {...(href ? { href } : { type, disabled: isDisabled })}
            aria-busy={loading || undefined}
            aria-disabled={isDisabled || undefined}
            className={`${variantClass} ${className}`}
            {...props}
        >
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
