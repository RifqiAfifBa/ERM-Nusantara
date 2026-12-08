const tones = {
    clinical: 'bg-clinical-soft text-clinical',
    teal: 'bg-hygiene-soft text-hygiene-dark',
    amber: 'bg-amber-50 text-amber-700',
    green: 'bg-emerald-50 text-emerald-700',
};

export default function StatCard({ icon: Icon, label, value, hint, tone = 'clinical' }) {
    return (
        <div className="app-card flex min-h-[9.5rem] flex-col justify-between p-4 sm:p-5">
            <div className="flex items-start justify-between gap-3">
                <p className="text-sm font-bold leading-snug text-slate-600">{label}</p>
                {Icon ? (
                    <span className={`grid h-11 w-11 shrink-0 place-items-center rounded-2xl ${tones[tone] ?? tones.clinical}`}>
                        <Icon size={21} />
                    </span>
                ) : null}
            </div>
            <div className="mt-3">
                <p className="tabular-nums text-3xl font-extrabold tracking-tight text-ink sm:text-[2rem]">{value}</p>
                {hint ? <p className="mt-1 text-xs font-medium leading-relaxed text-slate-500">{hint}</p> : null}
            </div>
        </div>
    );
}
