const DATE_ONLY = /^\d{4}-\d{2}-\d{2}$/;
const NAMELESS_MONTH = /M\d{2}/;

/**
 * The browser's own variant of the application's language, so en-GB visitors of an English page see "1 Mar 2027".
 */
export function formattingLocale(appLocale: string, browserLocales: readonly string[]): string {
    const locale = appLocale.replace('_', '-');

    return browserLocales.find((candidate) => candidate === locale || candidate.startsWith(`${locale}-`)) ?? locale;
}

export function formatMoney(amount: string, currency: string, locale: string): string {
    return new Intl.NumberFormat(locale, { style: 'currency', currency }).format(Number(amount));
}

export function formatDate(value: string | null, locale: string): string {
    if (!value) {
        return '';
    }

    // A date without a time is read as UTC midnight, which is still the day before west of Greenwich.
    const timeZone = DATE_ONLY.test(value) ? 'UTC' : undefined;
    const date = new Date(value);
    const named = date.toLocaleDateString(locale, { year: 'numeric', month: 'short', day: 'numeric', timeZone });

    // Chrome and Edge know no month names in some languages, Bosnian among them, and write "2027 M03 1".
    return NAMELESS_MONTH.test(named) ? date.toLocaleDateString(locale, { year: 'numeric', month: '2-digit', day: '2-digit', timeZone }) : named;
}

/**
 * A weekday and a short date, for a date without a time.
 */
export function formatDay(date: string, locale: string): string {
    const day = new Date(date);
    const named = day.toLocaleDateString(locale, { weekday: 'short', month: 'short', day: 'numeric', timeZone: 'UTC' });

    return NAMELESS_MONTH.test(named) ? day.toLocaleDateString(locale, { weekday: 'short', month: '2-digit', day: '2-digit', timeZone: 'UTC' }) : named;
}

export function formatTime(value: string, timeZone: string, locale: string): string {
    return new Date(value).toLocaleTimeString(locale, { hour: '2-digit', minute: '2-digit', timeZone });
}
