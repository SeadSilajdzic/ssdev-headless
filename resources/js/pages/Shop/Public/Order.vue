<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import OrderStatusBadge from '@headless/components/shop/OrderStatusBadge.vue';
import OrderSummary from '@headless/components/shop/OrderSummary.vue';
import BaseBadge from '@headless/components/ui/BaseBadge.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import { useTrans } from '@headless/i18n';
import PublicLayout from '@headless/layouts/PublicLayout.vue';
import type { CustomerOrder } from '@headless/types/shop';

defineProps<{ order: CustomerOrder; indexUrl: string; payUrl: string | null }>();

const t = useTrans();
const payment = useForm({});
</script>

<template>
    <PublicLayout :title="t('shop.public.order', { number: order.number })" :subtitle="t('shop.public.keep_link')">
        <div class="space-y-6">
            <BaseCard v-if="order.payment_instructions || payUrl" :title="t('shop.public.how_to_pay')">
                <p v-if="order.payment_instructions" class="text-sm break-words whitespace-pre-line" data-test="instructions">{{ order.payment_instructions }}</p>
                <BaseButton v-if="payUrl" :loading="payment.processing" data-test="pay" @click="payment.post(payUrl)">{{ t('shop.public.pay') }}</BaseButton>
            </BaseCard>
            <BaseCard>
                <div class="mb-4 flex flex-wrap items-center gap-2">
                    <OrderStatusBadge :status="order.status" data-test="status" />
                    <BaseBadge v-if="order.is_paid">{{ t('shop.fields.paid') }}</BaseBadge>
                    <span class="text-sm text-ink-500">{{ order.payment_method }}</span>
                </div>
                <OrderSummary
                    :lines="order.lines"
                    :currency="order.currency"
                    :subtotal="order.subtotal"
                    :shipping="order.shipping"
                    :shipping-method="order.shipping_method"
                    :total="order.total"
                    :tax="order.tax"
                />
                <BaseButton :href="indexUrl" variant="ghost" class="mt-6">{{ t('shop.public.continue') }}</BaseButton>
            </BaseCard>
        </div>
    </PublicLayout>
</template>
