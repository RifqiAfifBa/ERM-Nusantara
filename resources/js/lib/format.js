const dateFormatter = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});

const fullDateFormatter = new Intl.DateTimeFormat('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});

const shortDateFormatter = new Intl.DateTimeFormat('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
});

const dateTimeFormatter = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
});

const timeFormatter = new Intl.DateTimeFormat('id-ID', {
    hour: '2-digit',
    minute: '2-digit',
});

const monthFormatter = new Intl.DateTimeFormat('id-ID', {
    month: 'long',
    year: 'numeric',
});

function toDate(value) {
    if (!value) {
        return null;
    }

    if (value instanceof Date) {
        return value;
    }

    const normalized = String(value);

    return new Date(normalized.length === 10 ? `${normalized}T00:00:00` : normalized);
}

export function formatDate(value, style = 'long') {
    const date = toDate(value);

    if (!date || Number.isNaN(date.getTime())) {
        return '-';
    }

    if (style === 'full') {
        return fullDateFormatter.format(date);
    }

    if (style === 'short') {
        return shortDateFormatter.format(date);
    }

    if (style === 'month') {
        return monthFormatter.format(date);
    }

    return dateFormatter.format(date);
}

export function formatDateTime(value) {
    const date = toDate(value);

    return date && !Number.isNaN(date.getTime()) ? dateTimeFormatter.format(date) : '-';
}

export function formatTime(value) {
    const date = toDate(value);

    return date && !Number.isNaN(date.getTime()) ? timeFormatter.format(date) : '-';
}

export function todayLong() {
    return fullDateFormatter.format(new Date());
}

export function greeting(date = new Date()) {
    const hour = date.getHours();

    if (hour < 11) {
        return 'Selamat pagi';
    }

    if (hour < 15) {
        return 'Selamat siang';
    }

    if (hour < 19) {
        return 'Selamat sore';
    }

    return 'Selamat malam';
}

export function statusLabel(status) {
    return (
        {
            WAITING: 'Menunggu',
            IN_PROGRESS: 'Sedang dipanggil',
            COMPLETED: 'Selesai',
            SKIPPED: 'Terlewat',
            CANCELLED: 'Dibatalkan',
        }[status] ?? status
    );
}

export function formatNumber(value) {
    return new Intl.NumberFormat('id-ID').format(Number(value) || 0);
}

export function initials(name = '') {
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase())
        .join('');
}

export function plural(count, singular, pluralForm) {
    return `${formatNumber(count)} ${Number(count) === 1 ? singular : pluralForm}`;
}
