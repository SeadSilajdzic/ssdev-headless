import { usePage } from '@inertiajs/vue3';
import { formatDate, formatMoney, formattingLocale } from '@headless/support/format';

export function useFormat(): {
    formatDate: (value: string | null) => string;
    formatMoney: (amount: string, currency: string) => string;
} {
    const page = usePage();
    const locale = (): string => formattingLocale(page.props.headless.locale, navigator.languages);

    return {
        formatDate: (value) => formatDate(value, locale()),
        formatMoney: (amount, currency) => formatMoney(amount, currency, locale()),
    };
}
