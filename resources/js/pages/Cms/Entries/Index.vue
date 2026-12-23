<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { FileText, Plus } from '@lucide/vue';
import { computed } from 'vue';
import EntryStatusBadge from '@headless/components/cms/EntryStatusBadge.vue';
import FilterBar from '@headless/components/records/FilterBar.vue';
import FilterSelect from '@headless/components/records/FilterSelect.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import BasePagination from '@headless/components/ui/BasePagination.vue';
import BaseTable, { type TableColumn } from '@headless/components/ui/BaseTable.vue';
import EmptyState from '@headless/components/ui/EmptyState.vue';
import { useFormat } from '@headless/composables/useFormat';
import { useListFilters, type ListFilters } from '@headless/composables/useListFilters';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import type { CmsAbilities, CmsSection, EntryStatus, EntrySummary } from '@headless/types/cms';
import type { Paginated } from '@headless/types/records';

const props = defineProps<{ section: CmsSection; entries: Paginated<EntrySummary>; filters: ListFilters; statuses: EntryStatus[]; can: CmsAbilities; indexUrl: string; createUrl: string }>();

const t = useTrans();
const { formatDate } = useFormat();
const { search, sort, hasFilters, visit, clear, pageUrl } = useListFilters(
    () => props.filters,
    () => props.indexUrl,
);

const columns = computed<TableColumn[]>(() => [
    { key: 'title', label: t('cms.fields.title'), sortable: true },
    { key: 'status', label: t('cms.fields.status') },
    { key: 'published_at', label: t('cms.fields.published_at'), sortable: true },
    { key: 'author', label: t('cms.fields.author') },
    { key: 'updated_at', label: t('cms.fields.updated_at'), sortable: true },
]);
const statusOptions = computed(() => props.statuses.map((status) => ({ value: status, label: t(`cms.statuses.${status}`) })));

// BaseTable hands rows back untyped.
const asEntry = (row: Record<string, unknown>): EntrySummary => row as unknown as EntrySummary;
</script>

<template>
    <AppLayout :title="t(`cms.${section}.title`)">
        <template #actions>
            <BaseButton v-if="can.edit" :href="createUrl" data-test="new-record"><Plus class="h-4 w-4" aria-hidden="true" />{{ t(`cms.${section}.new`) }}</BaseButton>
        </template>

        <BaseCard :title="t(`cms.${section}.title`)" :description="t(`cms.${section}.subtitle`)">
            <FilterBar v-model:search="search" :placeholder="t('cms.entries.search')" :has-filters="hasFilters" @clear="clear">
                <FilterSelect :label="t('cms.fields.status')" :options="statusOptions" :value="filters.status" @change="(status) => visit({ status })" />
            </FilterBar>
            <BaseTable :columns="columns" :rows="entries.data as unknown as Record<string, unknown>[]" :sort="sort" @update:sort="(next) => visit({ sort: next.key, direction: next.direction })">
                <template #cell-title="{ row }">
                    <Link :href="`${indexUrl}/${row.id}`" class="font-semibold text-ink-900 hover:text-mint-700" data-test="open-record">{{ row.title }}</Link>
                </template>
                <template #cell-status="{ row }"><EntryStatusBadge :status="asEntry(row).status" /></template>
                <template #cell-published_at="{ row }">{{ formatDate(asEntry(row).published_at) }}</template>
                <template #cell-author="{ row }">{{ asEntry(row).author?.name }}</template>
                <template #cell-updated_at="{ row }">{{ formatDate(asEntry(row).updated_at) }}</template>
                <template #empty>
                    <EmptyState :icon="FileText" :title="t('common.list.empty_title')" :description="t('common.list.empty_description')" />
                </template>
            </BaseTable>
            <BasePagination
                v-if="entries.meta.last_page > 1"
                class="mt-4"
                :current-page="entries.meta.current_page"
                :last-page="entries.meta.last_page"
                :from="entries.meta.from"
                :to="entries.meta.to"
                :total="entries.meta.total"
                :url="pageUrl"
            />
        </BaseCard>
    </AppLayout>
</template>
