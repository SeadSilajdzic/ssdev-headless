<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import RecordDetails, { type RecordDetail } from '@headless/components/crm/RecordDetails.vue';
import OrderStatusBadge from '@headless/components/shop/OrderStatusBadge.vue';
import OrderSummary from '@headless/components/shop/OrderSummary.vue';
import BaseAlert from '@headless/components/ui/BaseAlert.vue';
import BaseBadge from '@headless/components/ui/BaseBadge.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import ConfirmDialog from '@headless/components/ui/ConfirmDialog.vue';
import { useFormat } from '@headless/composables/useFormat';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import type { Order, OrderStatus } from '@headless/types/shop';

const props = defineProps<{ order: Order; statuses: OrderStatus[]; indexUrl: string; statusUrl: string; paymentUrl: string }>();

const t = useTrans();
const page = usePage();
const { formatDate } = useFormat();
const isBusy = ref(false);
const isConfirming = ref(false);

const heading = computed(() => t('shop.orders.heading', { number: props.order.number }));
const isCancelled = computed(() => props.order.status === 'cancelled');
const nextStatuses = computed(() => props.statuses.filter((status) => status !== props.order.status && status !== 'cancelled'));
const details = computed<RecordDetail[]>(() => {
    const { order } = props;

    return [
        { label: t('shop.fields.customer'), value: order.customer_name },
        { label: t('shop.fields.email'), value: order.email, external: `mailto:${order.email}` },
        { label: t('shop.fields.phone'), value: order.phone, external: `tel:${order.phone}` },
        { label: t('shop.fields.address'), value: `${order.address}, ${order.postal_code} ${order.city}, ${order.country}` },
        { label: t('shop.fields.shipping'), value: order.shipping_method },
        { label: t('shop.fields.payment'), value: order.payment_method },
        { label: t('shop.fields.paid_on'), value: order.paid_at && formatDate(order.paid_at) },
        { label: t('shop.fields.date'), value: formatDate(order.created_at) },
        { label: t('shop.fields.note'), value: order.note },
    ];
});
const busyOptions = {
    preserveScroll: true,
    onStart: () => (isBusy.value = true),
    onFinish: () => {
        isBusy.value = false;
        isConfirming.value = false;
    },
};

const changeStatus = (status: OrderStatus): void => router.put(props.statusUrl, { status }, busyOptions);
const changePayment = (): void => (props.order.paid_at ? router.delete(props.paymentUrl, busyOptions) : router.post(props.paymentUrl, {}, busyOptions));
</script>

<template>
    <AppLayout :title="heading" :breadcrumbs="[{ label: t('shop.orders.title'), href: indexUrl }, { label: heading }]">
        <div class="space-y-6">
            <BaseAlert v-if="page.props.errors.status" variant="error">{{ page.props.errors.status }}</BaseAlert>
            <div class="grid gap-6 lg:grid-cols-2">
                <BaseCard :title="t('shop.orders.items')">
                    <div class="mb-4 flex gap-2">
                        <OrderStatusBadge :status="order.status" data-test="status" />
                        <BaseBadge :color="order.paid_at ? 'mint' : 'ink'" data-test="payment">{{ order.paid_at ? t('shop.fields.paid') : t('shop.fields.unpaid') }}</BaseBadge>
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
                </BaseCard>
                <BaseCard :title="t('shop.orders.customer')"><RecordDetails :details="details" /></BaseCard>
            </div>
            <BaseCard :title="t('shop.orders.change_status')" :description="t('shop.orders.status_hint')">
                <div class="flex flex-wrap gap-2">
                    <template v-if="!isCancelled">
                        <BaseButton v-for="status in nextStatuses" :key="status" variant="ghost" :disabled="isBusy" :data-test="`status-${status}`" @click="changeStatus(status)">{{ t(`shop.statuses.${status}`) }}</BaseButton>
                    </template>
                    <BaseButton variant="ghost" :disabled="isBusy" data-test="toggle-paid" @click="changePayment">{{ order.paid_at ? t('shop.orders.mark_unpaid') : t('shop.orders.mark_paid') }}</BaseButton>
                    <BaseButton v-if="!isCancelled" variant="ghost" :disabled="isBusy" data-test="cancel-order" @click="isConfirming = true">{{ t('shop.orders.cancel') }}</BaseButton>
                </div>
            </BaseCard>
        </div>
        <ConfirmDialog
            v-model:open="isConfirming"
            :title="t('shop.orders.cancel_title')"
            :description="t('shop.orders.cancel_description')"
            :confirm-label="t('shop.orders.cancel')"
            :cancel-label="t('shop.orders.keep')"
            :loading="isBusy"
            destructive
            @confirm="changeStatus('cancelled')"
        />
    </AppLayout>
</template>
