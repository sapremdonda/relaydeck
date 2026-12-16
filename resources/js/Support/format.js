const relative = new Intl.RelativeTimeFormat(undefined, { numeric: 'auto' });

const UNITS = [
    ['year', 60 * 60 * 24 * 365],
    ['month', 60 * 60 * 24 * 30],
    ['week', 60 * 60 * 24 * 7],
    ['day', 60 * 60 * 24],
    ['hour', 60 * 60],
    ['minute', 60],
];

export function timeAgo(iso) {
    if (!iso) return '';
    const seconds = (new Date(iso).getTime() - Date.now()) / 1000;

    for (const [unit, size] of UNITS) {
        if (Math.abs(seconds) >= size) {
            return relative.format(Math.round(seconds / size), unit);
        }
    }

    return 'just now';
}

/** Elapsed time as a plain duration, e.g. "3 days" or "5 hours". */
export function durationSince(iso) {
    const hours = hoursSince(iso);
    if (hours >= 48) return `${Math.floor(hours / 24)} days`;
    if (hours >= 24) return '1 day';
    if (hours >= 1) return `${Math.floor(hours)} ${Math.floor(hours) === 1 ? 'hour' : 'hours'}`;

    return 'under an hour';
}

export function hoursSince(iso) {
    if (!iso) return 0;
    return (Date.now() - new Date(iso).getTime()) / 36e5;
}

export function formatDate(iso) {
    if (!iso) return '';
    return new Date(iso).toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' });
}

export function fileSize(bytes) {
    if (!bytes && bytes !== 0) return '';
    const units = ['B', 'KB', 'MB', 'GB'];
    let value = bytes;
    let unit = 0;

    while (value >= 1024 && unit < units.length - 1) {
        value /= 1024;
        unit++;
    }

    return `${value.toFixed(unit === 0 ? 0 : 1)} ${units[unit]}`;
}

export const ITEM_STATUS = {
    pending: { label: 'Pending', classes: 'bg-gray-100 text-gray-700 ring-gray-500/20' },
    uploaded: { label: 'Uploaded', classes: 'bg-sky-50 text-sky-700 ring-sky-600/20' },
    approved: { label: 'Approved', classes: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' },
    rejected: { label: 'Needs re-upload', classes: 'bg-rose-50 text-rose-700 ring-rose-600/20' },
};

export const STAGE_ACCENT = {
    invited: 'bg-slate-400',
    docs_pending: 'bg-amber-400',
    under_review: 'bg-sky-500',
    approved: 'bg-emerald-500',
    live: 'bg-indigo-500',
};
