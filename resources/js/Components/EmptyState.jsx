import { FileTextIcon } from './Icons';

export default function EmptyState({
    icon: Icon = FileTextIcon,
    title = 'Belum ada data',
    description,
    action,
    className = '',
}) {
    return (
        <div className={`rounded-3xl border border-dashed border-slate-300 bg-white/60 px-6 py-10 text-center ${className}`}>
            <span className="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-clinical-soft text-clinical">
                <Icon size={25} />
            </span>
            <h3 className="mt-4 text-lg font-extrabold text-ink">{title}</h3>
            {description ? (
                <p className="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-600">{description}</p>
            ) : null}
            {action ? <div className="mt-5 flex justify-center">{action}</div> : null}
        </div>
    );
}
