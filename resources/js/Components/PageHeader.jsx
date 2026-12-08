export default function PageHeader({ eyebrow, title, description, actions, className = '' }) {
    return (
        <header className={`flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between ${className}`}>
            <div className="min-w-0">
                {eyebrow ? <p className="eyebrow">{eyebrow}</p> : null}
                <h1 className="mt-2 text-balance text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
                    {title}
                </h1>
                {description ? (
                    <p className="mt-2 max-w-2xl text-pretty text-sm leading-relaxed text-slate-600 sm:text-base">
                        {description}
                    </p>
                ) : null}
            </div>
            {actions ? <div className="flex flex-wrap items-center gap-2.5">{actions}</div> : null}
        </header>
    );
}
