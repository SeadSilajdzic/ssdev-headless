<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Plus, UserRound } from '@lucide/vue';
import { computed } from 'vue';
import FilterBar from '@headless/components/records/FilterBar.vue';
import BaseBadge from '@headless/components/ui/BaseBadge.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import BasePagination from '@headless/components/ui/BasePagination.vue';
import BaseTable, { type TableColumn } from '@headless/components/ui/BaseTable.vue';
import EmptyState from '@headless/components/ui/EmptyState.vue';
import { useListFilters, type ListFilters } from '@headless/composables/useListFilters';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import type { BookingProvider } from '@headless/types/booking';
import type { Paginated } from '@headless/types/records';

const props = defineProps<{ providers: Paginated<BookingProvider>; filters: ListFilters; indexUrl: string; createUrl: string }>();

const t = useTrans();
const { search, sort, hasFilters, visit, clear, pageUrl } = useListFilters(
    () => props.filters,
    () => props.indexUrl,
);

const columns = computed<TableColumn[]>(() => [
    { key: 'name', label: t('booking.fields.name'), sortable: true },
    { key: 'services', label: t('booking.services.title') },
    { key: 'user', label: t('booking.fields.account') },
]);

// BaseTable hands rows back untyped.
const asProvider = (row: Record<string, unknown>): BookingProvider => row as unknown as BookingProvider;
</script>

<template>
    <AppLayout :title="t('booking.providers.title')">
        <template #actions>
            <BaseButton :href="createUrl" data-test="new-record">
                <Plus class="h-4 w-4" aria-hidden="true" />
                {{ t('booking.providers.new') }}
            </BaseButton>
        </template>

        <BaseCard :title="t('booking.providers.title')" :description="t('booking.providers.description')">
            <FilterBar v-model:search="search" :placeholder="t('booking.providers.search')" :has-filters="hasFilters" @clear="clear" />
            <BaseTable :columns="columns" :rows="providers.data as unknown as Record<string, unknown>[]" :sort="sort" @update:sort="(next) => visit({ sort: next.key, direction: next.direction })">
                <template #cell-name="{ row }">
                    <Link :href="`${indexUrl}/${row.id}`" class="font-semibold text-ink-900 hover:text-mint-700" data-test="open-record">{{ row.name }}</Link>
                    <BaseBadge v-if="!asProvider(row).is_active" color="ink" class="ml-2">{{ t('booking.providers.inactive') }}</BaseBadge>
                </template>
                <template #cell-services="{ row }">
                    {{
                        asProvider(row)
                            .services.map((service) => service.name)
                            .join(', ')
                    }}
                </template>
                <template #cell-user="{ row }">{{ asProvider(row).user?.name }}</template>
                <template #empty>
                    <EmptyState :icon="UserRound" :title="t('common.list.empty_title')" :description="t('common.list.empty_description')" />
                </template>
            </BaseTable>
            <BasePagination
                v-if="providers.meta.last_page > 1"
                class="mt-4"
                :current-page="providers.meta.current_page"
                :last-page="providers.meta.last_page"
                :from="providers.meta.from"
                :to="providers.meta.to"
                :total="providers.meta.total"
                :url="pageUrl"
            />
        </BaseCard>
    </AppLayout>
</template>
