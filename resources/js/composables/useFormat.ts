import { usePage } from '@inertiajs/vue3';
import { formatDate, formatDay, formatMoney, formatTime, formattingLocale } from '@headless/support/format';

export function useFormat(): {
    formatDate: (value: string | null) => string;
    formatMoney: (amount: string, currency: string) => string;
    formatDay: (date: string) => string;
    formatTime: (value: string, timeZone: string) => string;
} {
    const page = usePage();
    const locale = (): string => formattingLocale(page.props.headless.locale, navigator.languages);

    return {
        formatDate: (value) => formatDate(value, locale()),
        formatMoney: (amount, currency) => formatMoney(amount, currency, locale()),
        formatDay: (date) => formatDay(date, locale()),
        formatTime: (value, timeZone) => formatTime(value, timeZone, locale()),
    };
}
