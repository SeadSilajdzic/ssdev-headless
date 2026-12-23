<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { ShoppingCart } from '@lucide/vue';
import { ref } from 'vue';
import ProductPicture from '@headless/components/shop/ProductPicture.vue';
import BaseAlert from '@headless/components/ui/BaseAlert.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import BaseInput from '@headless/components/ui/BaseInput.vue';
import EmptyState from '@headless/components/ui/EmptyState.vue';
import { useFormat } from '@headless/composables/useFormat';
import { useTrans } from '@headless/i18n';
import PublicLayout from '@headless/layouts/PublicLayout.vue';
import type { Cart, CartLine } from '@headless/types/shop';

const props = defineProps<{ cart: Cart; maxQuantity: number; indexUrl: string; cartUrl: string; checkoutUrl: string }>();

const t = useTrans();
const page = usePage();
const { formatMoney } = useFormat();
const isSaving = ref(false);

function change(line: CartLine, quantity: number): void {
    router.put(props.cartUrl, { variant_id: line.variant_id, quantity }, { preserveScroll: true, onStart: () => (isSaving.value = true), onFinish: () => (isSaving.value = false) });
}

function changeFrom(event: Event, line: CartLine): void {
    const field = event.target as HTMLInputElement;
    const quantity = Math.min(Number.parseInt(field.value, 10), props.maxQuantity);

    // An emptied field is a slip, not a wish to remove the product; there is a button for that.
    if (!(quantity >= 1)) {
        field.value = String(line.quantity);

        return;
    }

    change(line, quantity);
}
</script>

<template>
    <PublicLayout :title="t('shop.public.your_cart')">
        <BaseAlert v-if="cart.is_adjusted" variant="warning" class="mb-6" data-test="adjusted">{{ t('shop.public.cart_adjusted') }}</BaseAlert>
        <BaseAlert v-if="page.props.errors.items" variant="error" class="mb-6">{{ page.props.errors.items }}</BaseAlert>
        <EmptyState v-if="cart.lines.length === 0" :icon="ShoppingCart" :title="t('shop.public.cart_empty_title')" :description="t('shop.public.cart_empty_description')">
            <template #action
                ><BaseButton :href="indexUrl">{{ t('shop.public.back') }}</BaseButton></template
            >
        </EmptyState>
        <BaseCard v-else>
            <ul class="divide-y divide-ink-100">
                <li v-for="line in cart.lines" :key="line.variant_id" class="flex gap-4 py-4 first:pt-0" data-test="cart-line">
                    <ProductPicture :src="line.image" class="h-20 w-20 shrink-0" />
                    <div class="min-w-0 flex-1">
                        <Link :href="`${indexUrl}/products/${line.slug}`" class="font-semibold break-words hover:text-mint-700">{{ line.product }}</Link>
                        <p class="text-sm text-ink-500">
                            <template v-if="line.variant">{{ line.variant }} · </template>{{ formatMoney(line.unit_price, cart.currency) }}
                        </p>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <BaseInput
                                :key="`${line.variant_id}-${line.quantity}`"
                                type="number"
                                min="1"
                                :max="maxQuantity"
                                class="w-20"
                                :model-value="String(line.quantity)"
                                :aria-label="t('shop.public.quantity_of', { product: line.product })"
                                @change="changeFrom($event, line)"
                            />
                            <BaseButton variant="link" size="sm" :disabled="isSaving" :aria-label="t('shop.public.remove_product', { product: line.product })" data-test="remove-line" @click="change(line, 0)">{{ t('shop.public.remove') }}</BaseButton>
                        </div>
                    </div>
                    <span class="font-semibold whitespace-nowrap">{{ formatMoney(line.total, cart.currency) }}</span>
                </li>
            </ul>
            <div class="mt-2 flex justify-between border-t border-ink-100 pt-4 text-lg font-bold">
                <span>{{ t('shop.fields.subtotal') }}</span>
                <span data-test="subtotal">{{ formatMoney(cart.subtotal, cart.currency) }}</span>
            </div>
            <p class="mt-1 text-sm text-ink-500">{{ t('shop.public.shipping_later') }}</p>
            <div class="mt-6 flex flex-wrap gap-2">
                <BaseButton :href="checkoutUrl" data-test="checkout">{{ t('shop.public.checkout') }}</BaseButton>
                <BaseButton :href="indexUrl" variant="ghost">{{ t('shop.public.continue') }}</BaseButton>
            </div>
        </BaseCard>
    </PublicLayout>
</template>
