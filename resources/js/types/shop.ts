import type { Reference } from '@headless/types/records';

export type OrderStatus = 'new' | 'processing' | 'shipped' | 'completed' | 'cancelled';

export interface ShopVariant {
    id: number;
    name: string | null;
    sku: string | null;
    price: string;
    stock: number | null;
}

export interface ShopImage {
    id: number;
    url: string;
}

export interface ShopProduct extends Reference {
    slug: string;
    description: string | null;
    category: Reference | null;
    is_active: boolean;
    currency: string;
    variants: ShopVariant[];
    images: ShopImage[];
}

export interface ShopCategory extends Reference {
    slug: string;
    products_count: number;
}

export interface ShippingMethod extends Reference {
    price: string;
    free_from: string | null;
    currency: string;
    is_active: boolean;
}

export interface OrderLine {
    product_name: string;
    variant_name: string | null;
    sku?: string | null;
    unit_price: string;
    quantity: number;
    total: string;
}

interface OrderAmounts {
    number: number;
    status: OrderStatus;
    shipping_method: string;
    payment_method: string;
    currency: string;
    subtotal: string;
    shipping: string;
    tax: string | null;
    total: string;
    lines: OrderLine[];
    created_at: string | null;
}

export interface Order extends OrderAmounts {
    id: number;
    paid_at: string | null;
    customer_name: string;
    email: string;
    phone: string | null;
    address: string;
    postal_code: string;
    city: string;
    country: string;
    note: string | null;
}

export interface CustomerOrder extends OrderAmounts {
    reference: string;
    is_paid: boolean;
    payment_instructions: string | null;
}

export interface PublicVariant {
    id: number;
    name: string | null;
    price: string;
    in_stock: boolean;
}

export interface PublicProduct {
    name: string;
    slug: string;
    description: string | null;
    category: string | null;
    currency: string;
    variants: PublicVariant[];
    images: string[];
}

export interface PublicShippingMethod extends Reference {
    price: string;
    free_from: string | null;
}

export interface CartLine {
    variant_id: number;
    product: string;
    slug: string;
    variant: string | null;
    image: string | null;
    unit_price: string;
    quantity: number;
    total: string;
}

export interface Cart {
    lines: CartLine[];
    subtotal: string;
    currency: string;
    is_adjusted: boolean;
}
