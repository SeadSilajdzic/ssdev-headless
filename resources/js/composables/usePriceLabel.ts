import { useFormat } from '@headless/composables/useFormat';
import { useTrans } from '@headless/i18n';

interface Priced {
    currency: string;
    variants: { price: string }[];
}

/**
 * The price a list shows: the only one, or "from" the lowest when variants differ.
 */
export function usePriceLabel(): (product: Priced) => string {
    const t = useTrans();
    const { formatMoney } = useFormat();

    return ({ currency, variants }) => {
        const prices = variants.map(({ price }) => Number(price));
        const lowest = formatMoney(String(Math.min(...prices)), currency);

        return new Set(prices).size > 1 ? t('shop.public.from_price', { price: lowest }) : lowest;
    };
}
