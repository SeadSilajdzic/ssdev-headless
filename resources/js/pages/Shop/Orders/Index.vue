<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ShoppingBag } from '@lucide/vue';
import { computed } from 'vue';
import FilterBar from '@headless/components/records/FilterBar.vue';
import FilterSelect from '@headless/components/records/FilterSelect.vue';
import OrderStatusBadge from '@headless/components/shop/OrderStatusBadge.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import BasePagination from '@headless/components/ui/BasePagination.vue';
import BaseTable, { type TableColumn } from '@headless/components/ui/BaseTable.vue';
import EmptyState from '@headless/components/ui/EmptyState.vue';
import { useFormat } from '@headless/composables/useFormat';
import { useListFilters, type ListFilters } from '@headless/composables/useListFilters';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import type { Paginated } from '@headless/types/records';
import type { Order, OrderStatus } from '@headless/types/shop';

const props = defineProps<{ orders: Paginated<Order>; filters: ListFilters; statuses: OrderStatus[]; indexUrl: string }>();

const t = useTrans();
const { formatDate, formatMoney } = useFormat();
const { search, sort, hasFilters, visit, clear, pageUrl } = useListFilters(
    () => props.filters,
    () => props.indexUrl,
);

const columns = computed<TableColumn[]>(() => [
    { key: 'number', label: t('shop.fields.number'), sortable: true },
    { key: 'customer_name', label: t('shop.fields.customer'), sortable: true },
    { key: 'status', label: t('shop.fields.status') },
    { key: 'payment', label: t('shop.fields.payment') },
    { key: 'total', label: t('shop.fields.total'), sortable: true },
    { key: 'created_at', label: t('shop.fields.date') },
]);
const statusOptions = computed(() => props.statuses.map((status) => ({ value: status, label: t(`shop.statuses.${status}`) })));
const paymentOptions = computed(() => [
    { value: 'paid', label: t('shop.fields.paid') },
    { value: 'unpaid', label: t('shop.fields.unpaid') },
]);

// BaseTable hands rows back untyped.
const asOrder = (row: Record<string, unknown>): Order => row as unknown as Order;
</script>

<template>
    <AppLayout :title="t('shop.orders.title')">
        <BaseCard :title="t('shop.orders.title')" :description="t('shop.orders.subtitle')">
            <FilterBar v-model:search="search" :placeholder="t('shop.orders.search')" :has-filters="hasFilters" @clear="clear">
                <FilterSelect :label="t('shop.fields.status')" :options="statusOptions" :value="filters.status" @change="(status) => visit({ status })" />
                <FilterSelect :label="t('shop.fields.payment')" :options="paymentOptions" :value="filters.payment" @change="(payment) => visit({ payment })" />
            </FilterBar>
            <BaseTable :columns="columns" :rows="orders.data as unknown as Record<string, unknown>[]" :sort="sort" @update:sort="(next) => visit({ sort: next.key, direction: next.direction })">
                <template #cell-number="{ row }">
                    <Link :href="`${indexUrl}/${row.id}`" class="font-semibold text-ink-900 hover:text-mint-700" data-test="open-record">#{{ row.number }}</Link>
                </template>
                <template #cell-status="{ row }"><OrderStatusBadge :status="asOrder(row).status" /></template>
                <template #cell-payment="{ row }">{{ asOrder(row).paid_at ? t('shop.fields.paid') : t('shop.fields.unpaid') }}</template>
                <template #cell-total="{ row }"
                    ><span class="whitespace-nowrap">{{ formatMoney(asOrder(row).total, asOrder(row).currency) }}</span></template
                >
                <template #cell-created_at="{ row }"
                    ><span class="whitespace-nowrap">{{ formatDate(asOrder(row).created_at) }}</span></template
                >
                <template #empty><EmptyState :icon="ShoppingBag" :title="t('shop.orders.empty_title')" :description="t('shop.orders.empty_description')" /></template>
            </BaseTable>
            <BasePagination
                v-if="orders.meta.last_page > 1"
                class="mt-4"
                :current-page="orders.meta.current_page"
                :last-page="orders.meta.last_page"
                :from="orders.meta.from"
                :to="orders.meta.to"
                :total="orders.meta.total"
                :url="pageUrl"
            />
        </BaseCard>
    </AppLayout>
</template>
