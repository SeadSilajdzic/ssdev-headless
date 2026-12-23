export function formatMoney(amount: string, currency: string, locale?: string): string {
    return new Intl.NumberFormat(locale, { style: 'currency', currency }).format(Number(amount));
}

const DATE_ONLY = /^\d{4}-\d{2}-\d{2}$/;

export function formatDate(value: string | null, locale?: string): string {
    if (value === null) {
        return '';
    }

    // A date without a time is read as UTC midnight, which is still the day before west of Greenwich.
    const timeZone = DATE_ONLY.test(value) ? 'UTC' : undefined;

    return new Date(value).toLocaleDateString(locale, { year: 'numeric', month: 'short', day: 'numeric', timeZone });
}
