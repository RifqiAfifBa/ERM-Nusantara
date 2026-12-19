const statusMeta = {
    WAITING: {
        label: 'Menunggu',
        className: 'badge-waiting',
        dot: 'bg-amber-500',
    },
    IN_PROGRESS: {
        label: 'Sedang dipanggil',
        className: 'badge-progress',
        dot: 'bg-clinical',
    },
    COMPLETED: {
        label: 'Selesai',
        className: 'badge-completed',
        dot: 'bg-emerald-600',
    },
    SKIPPED: {
        label: 'Terlewat',
        className: 'badge-cancelled',
        dot: 'bg-orange-400',
    },
    CANCELLED: {
        label: 'Dibatalkan',
        className: 'badge-cancelled',
        dot: 'bg-slate-400',
    },
    ACTIVE: {
        label: 'Aktif',
        className: 'badge-completed',
        dot: 'bg-emerald-600',
    },
    VALID: {
        label: 'Terverifikasi',
        className: 'badge-completed',
        dot: 'bg-emerald-600',
    },
};

export default function StatusBadge({ status, label, className = '' }) {
    const meta = statusMeta[status] ?? {
        label: label ?? status ?? 'Tidak diketahui',
        className: 'badge-cancelled',
        dot: 'bg-slate-400',
    };

    return (
        <span className={`badge ${meta.className} ${className}`}>
            <span className={`h-1.5 w-1.5 rounded-full ${meta.dot}`} aria-hidden="true" />
            {label ?? meta.label}
        </span>
    );
}
