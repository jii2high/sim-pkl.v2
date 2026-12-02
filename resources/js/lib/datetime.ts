const relative = new Intl.RelativeTimeFormat('id', { numeric: 'auto' });
const absolute = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' });

/** Full "2 Desember 2026" date for issued documents and read-only details. */
export function formatDate(value: string | null): string {
    if (!value) {
        return '';
    }

    return absolute.format(new Date(value));
}

/**
 * Short "3 menit lalu" label for notification rows; falls back to a date after
 * a month so old items stay readable.
 */
export function relativeTime(value: string | null): string {
    if (!value) {
        return '';
    }

    const date = new Date(value);
    const seconds = Math.round((date.getTime() - Date.now()) / 1000);
    const minutes = Math.round(seconds / 60);
    const hours = Math.round(minutes / 60);
    const days = Math.round(hours / 24);

    if (Math.abs(seconds) < 60) {
        return 'baru saja';
    }

    if (Math.abs(minutes) < 60) {
        return relative.format(minutes, 'minute');
    }

    if (Math.abs(hours) < 24) {
        return relative.format(hours, 'hour');
    }

    if (Math.abs(days) < 30) {
        return relative.format(days, 'day');
    }

    return absolute.format(date);
}
