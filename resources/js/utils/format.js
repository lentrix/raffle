// Formats a "YYYY-MM-DD" date for display, e.g. "Dec 9, 2026".
export function formatDate(date) {
    if (!date) {
        return '';
    }

    // Parse as a local date so the day doesn't shift with the time zone.
    const [year, month, day] = date.split('-').map(Number);

    return new Date(year, month - 1, day).toLocaleDateString(undefined, {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}

const peso = new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
});

// Formats a prize value in Philippine pesos, e.g. "₱55,000.00".
export function formatPeso(value) {
    if (value === null || value === undefined || value === '') {
        return '';
    }

    return peso.format(Number(value));
}

// "1 entry" / "3 entries"
export function pluralize(count, singular, plural = `${singular}s`) {
    return `${count.toLocaleString()} ${count === 1 ? singular : plural}`;
}

// Formats a timestamp from the server in the viewer's time, e.g. "Dec 9, 3:05 PM".
export function formatDateTime(timestamp) {
    if (!timestamp) {
        return '';
    }

    return new Date(timestamp).toLocaleString(undefined, {
        month: 'short',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });
}
