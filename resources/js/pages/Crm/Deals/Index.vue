<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { SquareKanban, Plus } from '@lucide/vue';
import { computed } from 'vue';
import ListFilterBar from '@headless/components/crm/ListFilterBar.vue';
import StageBadge from '@headless/components/crm/StageBadge.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import BasePagination from '@headless/components/ui/BasePagination.vue';
import BaseSelect from '@headless/components/ui/BaseSelect.vue';
import BaseTable, { type TableColumn } from '@headless/components/ui/BaseTable.vue';
import EmptyState from '@headless/components/ui/EmptyState.vue';
import FormField from '@headless/components/ui/FormField.vue';
import { useFormat } from '@headless/composables/useFormat';
import { useListFilters, type ListFilters } from '@headless/composables/useListFilters';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import type { CrmDeal, CrmReference, CrmStage, Paginated, RecordAbilities, StageType } from '@headless/types/crm';

const props = defineProps<{
    deals: Paginated<CrmDeal>;
    filters: ListFilters;
    members: CrmReference[];
    can: RecordAbilities;
    indexUrl: string;
    createUrl: string;
    boardUrl: string;
    stages: CrmStage[];
    statuses: StageType[];
}>();

const t = useTrans();
const { formatDate, formatMoney } = useFormat();
const { search, sort, hasFilters, visit, clear, pageUrl, urlWithFilters } = useListFilters(
    () => props.filters,
    () => props.indexUrl,
);

const columns = computed<TableColumn[]>(() => [
    { key: 'title', label: t('crm.fields.title'), sortable: true },
    { key: 'amount', label: t('crm.columns.amount'), sortable: true },
    { key: 'stage', label: t('crm.fields.stage') },
    { key: 'company', label: t('crm.fields.company') },
    { key: 'owner', label: t('crm.fields.owner') },
    { key: 'expected_close_on', label: t('crm.fields.expected_close_on'), sortable: true },
]);

// Select options cannot be empty, so "every value" needs a value of its own.
const ALL = 'all';
const STAGE = 'stage:';

// One menu for both: a stage already says whether the deal is open, won or lost.
const progress = computed(() => (props.filters.stage ? `${STAGE}${props.filters.stage}` : String(props.filters.status ?? ALL)));
const progressOptions = computed(() => [
    { value: ALL, label: t('crm.filters.all') },
    ...props.statuses.map((status) => ({ value: status, label: t('crm.filters.every', { status: t(`crm.deals.statuses.${status}`) }) })),
    ...props.stages.map((stage) => ({ value: `${STAGE}${stage.id}`, label: stage.name })),
]);

function filterProgress(value: string | null): void {
    const stage = value?.startsWith(STAGE) ? value.slice(STAGE.length) : null;

    visit({ stage, status: stage || value === ALL ? null : value });
}

// BaseTable hands rows back untyped.
const asRecord = (row: Record<string, unknown>): CrmDeal => row as unknown as CrmDeal;
</script>

<template>
    <AppLayout :title="t('crm.deals.title')">
        <template #actions>
            <div class="flex gap-2">
                <BaseButton :href="urlWithFilters(boardUrl)" variant="ghost" data-test="show-board">
                    <SquareKanban class="h-4 w-4" aria-hidden="true" />
                    {{ t('crm.deals.board') }}
                </BaseButton>
                <BaseButton v-if="can.edit" :href="createUrl" data-test="new-record">
                    <Plus class="h-4 w-4" aria-hidden="true" />
                    {{ t('crm.deals.new') }}
                </BaseButton>
            </div>
        </template>

        <BaseCard :title="t('crm.deals.title')" :description="t('crm.deals.description')">
            <ListFilterBar
                v-model:search="search"
                :members="members"
                :owner="filters.owner"
                :placeholder="t('crm.deals.search')"
                :has-filters="hasFilters"
                @owner="(owner) => visit({ owner })"
                @clear="clear"
            >
                <FormField v-slot="{ id }" :label="t('crm.filters.stage')">
                    <BaseSelect :id="id" :model-value="progress" :options="progressOptions" @update:model-value="filterProgress" />
                </FormField>
            </ListFilterBar>

            <BaseTable :columns="columns" :rows="deals.data as unknown as Record<string, unknown>[]" :sort="sort" @update:sort="(next) => visit({ sort: next.key, direction: next.direction })">
                <template #cell-title="{ row }">
                    <Link :href="`${indexUrl}/${row.id}`" class="font-semibold text-ink-900 hover:text-mint-700" data-test="open-record">{{ row.title }}</Link>
                </template>
                <template #cell-amount="{ row }">{{ formatMoney(asRecord(row).amount, asRecord(row).currency) }}</template>
                <template #cell-stage="{ row }"><StageBadge :stage="asRecord(row).stage" /></template>
                <template #cell-company="{ row }">{{ asRecord(row).company?.name ?? asRecord(row).contact?.name }}</template>
                <template #cell-expected_close_on="{ row }">{{ formatDate(asRecord(row).expected_close_on) }}</template>
                <template #cell-owner="{ row }">{{ asRecord(row).owner?.name }}</template>
                <template #empty>
                    <EmptyState :icon="SquareKanban" :title="t('crm.empty.title')" :description="t('crm.empty.description')" />
                </template>
            </BaseTable>

            <BasePagination
                v-if="deals.meta.last_page > 1"
                class="mt-4"
                :current-page="deals.meta.current_page"
                :last-page="deals.meta.last_page"
                :from="deals.meta.from"
                :to="deals.meta.to"
                :total="deals.meta.total"
                :url="pageUrl"
            />
        </BaseCard>
    </AppLayout>
</template>
