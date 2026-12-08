export default function SectionCard({
    title,
    description,
    icon: Icon,
    action,
    children,
    className = '',
    bodyClassName = '',
}) {
    return (
        <section className={`app-card overflow-hidden ${className}`}>
            {title || description || action ? (
                <div className="flex flex-wrap items-start justify-between gap-3 border-b border-line/80 px-4 py-4 sm:px-6">
                    <div className="flex min-w-0 items-start gap-3">
                        {Icon ? (
                            <span className="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-clinical-soft text-clinical">
                                <Icon size={21} />
                            </span>
                        ) : null}
                        <div className="min-w-0">
                            <h2 className="text-lg font-extrabold tracking-tight text-ink">{title}</h2>
                            {description ? (
                                <p className="mt-1 text-sm leading-relaxed text-slate-600">{description}</p>
                            ) : null}
                        </div>
                    </div>
                    {action ? <div className="shrink-0">{action}</div> : null}
                </div>
            ) : null}
            <div className={`px-4 py-5 sm:px-6 ${bodyClassName}`}>{children}</div>
        </section>
    );
}
