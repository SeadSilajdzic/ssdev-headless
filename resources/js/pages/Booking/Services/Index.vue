<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { List, Plus } from '@lucide/vue';
import { computed } from 'vue';
import FilterBar from '@headless/components/records/FilterBar.vue';
import BaseBadge from '@headless/components/ui/BaseBadge.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import BasePagination from '@headless/components/ui/BasePagination.vue';
import BaseTable, { type TableColumn } from '@headless/components/ui/BaseTable.vue';
import EmptyState from '@headless/components/ui/EmptyState.vue';
import { useFormat } from '@headless/composables/useFormat';
import { useListFilters, type ListFilters } from '@headless/composables/useListFilters';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import type { BookingService } from '@headless/types/booking';
import type { Paginated } from '@headless/types/records';

const props = defineProps<{ services: Paginated<BookingService>; filters: ListFilters; indexUrl: string; createUrl: string }>();

const t = useTrans();
const { formatMoney } = useFormat();
const { search, sort, hasFilters, visit, clear, pageUrl } = useListFilters(
    () => props.filters,
    () => props.indexUrl,
);

const columns = computed<TableColumn[]>(() => [
    { key: 'name', label: t('booking.fields.name'), sortable: true },
    { key: 'duration_minutes', label: t('booking.fields.duration') },
    { key: 'price', label: t('booking.fields.price', { currency: props.services.data[0]?.currency ?? '' }) },
]);

// BaseTable hands rows back untyped.
const asService = (row: Record<string, unknown>): BookingService => row as unknown as BookingService;
</script>

<template>
    <AppLayout :title="t('booking.services.title')">
        <template #actions>
            <BaseButton :href="createUrl" data-test="new-record">
                <Plus class="h-4 w-4" aria-hidden="true" />
                {{ t('booking.services.new') }}
            </BaseButton>
        </template>

        <BaseCard :title="t('booking.services.title')" :description="t('booking.services.description')">
            <FilterBar v-model:search="search" :placeholder="t('booking.services.search')" :has-filters="hasFilters" @clear="clear" />
            <BaseTable :columns="columns" :rows="services.data as unknown as Record<string, unknown>[]" :sort="sort" @update:sort="(next) => visit({ sort: next.key, direction: next.direction })">
                <template #cell-name="{ row }">
                    <Link :href="`${indexUrl}/${row.id}`" class="font-semibold text-ink-900 hover:text-mint-700" data-test="open-record">{{ row.name }}</Link>
                    <BaseBadge v-if="!asService(row).is_active" color="ink" class="ml-2">{{ t('booking.services.inactive') }}</BaseBadge>
                </template>
                <template #cell-price="{ row }">{{ asService(row).price && formatMoney(asService(row).price!, asService(row).currency) }}</template>
                <template #empty>
                    <EmptyState :icon="List" :title="t('common.list.empty_title')" :description="t('common.list.empty_description')" />
                </template>
            </BaseTable>
            <BasePagination
                v-if="services.meta.last_page > 1"
                class="mt-4"
                :current-page="services.meta.current_page"
                :last-page="services.meta.last_page"
                :from="services.meta.from"
                :to="services.meta.to"
                :total="services.meta.total"
                :url="pageUrl"
            />
        </BaseCard>
    </AppLayout>
</template>
