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
