const compact = new Intl.NumberFormat(undefined, { notation: 'compact', maximumFractionDigits: 1 });
const whole = new Intl.NumberFormat();

export const formatViews = (n) => (n == null ? '—' : `${compact.format(n)} views`);
export const formatNumber = (n) => (n == null ? '—' : whole.format(n));

export function formatStamp(iso) {
    if (!iso) return '';
    const d = new Date(iso);
    return d.toLocaleString(undefined, { weekday: 'short', day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
}

/** Listing stamp split into a date line and a time line. */
export function formatStampParts(iso) {
    if (!iso) return ['', ''];
    const d = new Date(iso);
    return [
        d.toLocaleDateString(undefined, { weekday: 'short', day: 'numeric', month: 'short' }),
        d.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' }),
    ];
}

export function formatDate(iso) {
    if (!iso) return '';
    return new Date(iso).toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' });
}

export function issueDate(date = new Date()) {
    return date.toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
}

export const plural = (n, one, many = `${one}s`) => `${n} ${n === 1 ? one : many}`;
