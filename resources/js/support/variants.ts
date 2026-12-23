import type { ShopVariant } from '@headless/types/shop';

export interface VariantFields {
    id: number | null;
    name: string;
    sku: string;
    price: string;
    stock: string;
    // What the page was opened with; null for a variant that is not saved yet.
    savedStock: string | null;
}

const stockText = (stock: number | null): string => (stock === null ? '' : String(stock));

export const emptyVariant = (): VariantFields => ({ id: null, name: '', sku: '', price: '', stock: '', savedStock: null });

export const variantFields = (variant: ShopVariant): VariantFields => ({
    id: variant.id,
    name: variant.name ?? '',
    sku: variant.sku ?? '',
    price: variant.price,
    stock: stockText(variant.stock),
    savedStock: stockText(variant.stock),
});

/**
 * The stock goes along only when someone changed it, so saving does not undo what was sold in the meantime.
 */
export function variantPayload({ savedStock, stock, ...fields }: VariantFields): Record<string, string | number | null> {
    return stock === savedStock ? fields : { ...fields, stock };
}
