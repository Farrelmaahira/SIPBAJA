export const formatDate = (dateString?: string) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
};

/**
 * Slice an ISO 8601 timestamp or date string to `YYYY-MM-DD` for `<input type="date">`.
 */
export function toDateInputValue(isoOrDate?: string | null): string {
    if (!isoOrDate) {
        return '';
    }
    const trimmed = isoOrDate.trim();
    if (!trimmed) {
        return '';
    }
    if (/^\d{4}-\d{2}-\d{2}/.test(trimmed)) {
        return trimmed.slice(0, 10);
    }
    const parsed = new Date(trimmed);
    if (Number.isNaN(parsed.getTime())) {
        return '';
    }
    return parsed.toISOString().slice(0, 10);
}

/**
 * Format an ISO 8601 date or timestamp string for Indonesian (`id-ID`) locale display.
 */
export function formatIsoDate(iso?: string | null, withTime: boolean = false): string {
    if (!iso) {
        return '-';
    }
    const trimmed = iso.trim();
    if (!trimmed || trimmed === '-') {
        return '-';
    }
    const date = new Date(trimmed);
    if (Number.isNaN(date.getTime())) {
        return '-';
    }
    const options: Intl.DateTimeFormatOptions = {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        ...(withTime ? { hour: '2-digit', minute: '2-digit' } : {}),
    };
    return new Intl.DateTimeFormat('id-ID', options).format(date);
}
