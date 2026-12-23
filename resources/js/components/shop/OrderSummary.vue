<script setup lang="ts">
import { useFormat } from '@headless/composables/useFormat';
import { useTrans } from '@headless/i18n';
import type { OrderLine } from '@headless/types/shop';

defineProps<{ lines: OrderLine[]; currency: string; subtotal: string; shipping: string; shippingMethod: string; total: string; tax?: string | null }>();

const t = useTrans();
const { formatMoney } = useFormat();
</script>

<template>
    <ul class="divide-y divide-ink-100">
        <li v-for="(line, index) in lines" :key="index" class="flex items-start justify-between gap-4 py-3 text-sm" data-test="order-line">
            <div class="min-w-0 break-words">
                <span class="font-semibold">{{ line.quantity }} × {{ line.product_name }}</span>
                <span v-if="line.variant_name" class="text-ink-500"> · {{ line.variant_name }}</span>
                <span v-if="line.sku" class="block text-xs text-ink-500">{{ line.sku }}</span>
            </div>
            <span class="whitespace-nowrap">{{ formatMoney(line.total, currency) }}</span>
        </li>
    </ul>
    <dl class="mt-2 space-y-2 border-t border-ink-100 pt-4 text-sm">
        <div class="flex justify-between gap-4">
            <dt class="text-ink-500">{{ t('shop.fields.subtotal') }}</dt>
            <dd>{{ formatMoney(subtotal, currency) }}</dd>
        </div>
        <div class="flex justify-between gap-4">
            <dt class="min-w-0 break-words text-ink-500">{{ shippingMethod || t('shop.fields.shipping') }}</dt>
            <dd class="whitespace-nowrap">{{ Number(shipping) === 0 ? t('shop.free') : formatMoney(shipping, currency) }}</dd>
        </div>
        <div class="flex justify-between gap-4 text-base font-bold">
            <dt>{{ t('shop.fields.total') }}</dt>
            <dd data-test="total">{{ formatMoney(total, currency) }}</dd>
        </div>
        <div v-if="tax" class="flex justify-between gap-4 text-xs text-ink-500">
            <dt>{{ t('shop.fields.tax') }}</dt>
            <dd>{{ formatMoney(tax, currency) }}</dd>
        </div>
    </dl>
</template>
