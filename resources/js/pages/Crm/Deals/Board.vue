<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { ArrowRightLeft, List, Plus } from '@lucide/vue';
import { ref } from 'vue';
import ListFilterBar from '@headless/components/crm/ListFilterBar.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import BaseDropdown from '@headless/components/ui/BaseDropdown.vue';
import BaseDropdownItem from '@headless/components/ui/BaseDropdownItem.vue';
import { useFormat } from '@headless/composables/useFormat';
import { useListFilters, type ListFilters } from '@headless/composables/useListFilters';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import type { CrmDeal, CrmReference, CrmStage, RecordAbilities } from '@headless/types/crm';

const props = defineProps<{
    columns: { stage: CrmStage; count: number; total: string; deals: CrmDeal[] }[];
    filters: ListFilters;
    currency: string;
    members: CrmReference[];
    can: RecordAbilities;
    boardUrl: string;
    indexUrl: string;
    createUrl: string;
}>();

const t = useTrans();
const { formatDate, formatMoney } = useFormat();
const dragged = ref<CrmDeal | null>(null);
const dropStageId = ref<number | null>(null);
const movingId = ref<number | null>(null);
const { search, hasFilters, visit, clear, urlWithFilters } = useListFilters(
    () => props.filters,
    () => props.boardUrl,
);

const markers = { open: 'bg-blue-500', won: 'bg-mint-600', lost: 'bg-rose-500' };

function move(deal: CrmDeal, stage: CrmStage): void {
    if (deal.stage.id === stage.id) {
        return;
    }

    router.put(`${props.indexUrl}/${deal.id}/stage`, { stage_id: stage.id }, {
        preserveScroll: true,
        preserveState: true,
        onStart: () => (movingId.value = deal.id),
        onFinish: () => (movingId.value = null),
    });
}

function startDrag(event: DragEvent, deal: CrmDeal): void {
    dragged.value = deal;
    // Firefox starts a drag only when it carries data.
    event.dataTransfer?.setData('text/plain', deal.title);
}

function endDrag(): void {
    dragged.value = null;
    dropStageId.value = null;
}

function drop(stage: CrmStage): void {
    if (dragged.value) {
        move(dragged.value, stage);
    }

    endDrag();
}

function stageListUrl(stage: CrmStage): string {
    const url = urlWithFilters(props.indexUrl);

    return `${url}${url.includes('?') ? '&' : '?'}stage=${stage.id}`;
}
</script>

<template>
    <AppLayout :title="t('crm.deals.title')">
        <template #actions>
            <div class="flex gap-2">
                <BaseButton :href="urlWithFilters(indexUrl)" variant="ghost" data-test="show-list">
                    <List class="h-4 w-4" aria-hidden="true" />
                    {{ t('crm.deals.list') }}
                </BaseButton>
                <BaseButton v-if="can.edit" :href="createUrl" data-test="new-record">
                    <Plus class="h-4 w-4" aria-hidden="true" />
                    {{ t('crm.deals.new') }}
                </BaseButton>
            </div>
        </template>

        <BaseCard>
            <ListFilterBar
                v-model:search="search"
                :members="members"
                :owner="filters.owner"
                :placeholder="t('crm.deals.search')"
                :has-filters="hasFilters"
                @owner="(owner) => visit({ owner })"
                @clear="clear"
            />

            <div class="flex gap-4 overflow-x-auto pb-2">
                <section
                    v-for="column in columns"
                    :key="column.stage.id"
                    class="w-72 shrink-0 rounded-xl bg-ink-50 p-3 transition"
                    :class="{ 'ring-2 ring-mint-400': dropStageId === column.stage.id }"
                    :aria-label="column.stage.name"
                    data-test="board-column"
                    @dragover.prevent="dropStageId = dragged ? column.stage.id : null"
                    @drop.prevent="drop(column.stage)"
                >
                    <header class="mb-3 px-1">
                        <h3 class="flex items-center gap-2 text-sm font-semibold">
                            <span class="h-2 w-2 rounded-full" :class="markers[column.stage.type]" aria-hidden="true" />
                            <span class="min-w-0 truncate">{{ column.stage.name }}</span>
                            <span class="ml-auto text-xs font-medium text-ink-500" data-test="column-count">{{ column.count }}</span>
                        </h3>
                        <p class="mt-1 text-xs text-ink-500">{{ formatMoney(column.total, currency) }}</p>
                    </header>

                    <ul class="max-h-[65vh] space-y-2 overflow-y-auto">
                        <li
                            v-for="deal in column.deals"
                            :key="deal.id"
                            class="rounded-lg border border-ink-100 bg-white p-3 text-sm shadow-card transition"
                            :class="{ 'cursor-grab': can.edit, 'opacity-50': movingId === deal.id || dragged?.id === deal.id }"
                            :draggable="can.edit"
                            data-test="deal-card"
                            @dragstart="startDrag($event, deal)"
                            @dragend="endDrag"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <Link :href="`${indexUrl}/${deal.id}`" draggable="false" class="min-w-0 font-semibold break-words text-ink-900 hover:text-mint-700">{{ deal.title }}</Link>
                                <BaseDropdown v-if="can.edit" align="end" :label="t('crm.deals.move', { deal: deal.title })">
                                    <template #trigger>
                                        <span class="grid h-7 w-7 place-items-center rounded-md text-ink-400 hover:bg-ink-100 hover:text-ink-700">
                                            <ArrowRightLeft class="h-3.5 w-3.5" aria-hidden="true" />
                                        </span>
                                    </template>
                                    <BaseDropdownItem v-for="target in columns.filter((other) => other.stage.id !== deal.stage.id)" :key="target.stage.id" @select="move(deal, target.stage)">
                                        {{ target.stage.name }}
                                    </BaseDropdownItem>
                                </BaseDropdown>
                            </div>
                            <p class="mt-1 font-medium text-ink-700">{{ formatMoney(deal.amount, deal.currency) }}</p>
                            <p v-if="deal.company || deal.contact" class="mt-1 truncate text-xs text-ink-500">{{ deal.company?.name ?? deal.contact?.name }}</p>
                            <p v-if="deal.closed_at" class="mt-1 text-xs text-ink-500">{{ t('crm.deals.closed', { date: formatDate(deal.closed_at) }) }}</p>
                            <p v-else-if="deal.expected_close_on" class="mt-1 text-xs text-ink-500">{{ t('crm.deals.closes', { date: formatDate(deal.expected_close_on) }) }}</p>
                        </li>
                    </ul>
                    <p v-if="column.deals.length === 0" class="px-1 py-4 text-center text-xs text-ink-500">{{ t('crm.deals.column_empty') }}</p>
                    <Link v-if="column.count > column.deals.length" :href="stageListUrl(column.stage)" class="mt-3 block px-1 text-xs font-semibold text-mint-700" data-test="column-more">
                        {{ t('crm.deals.more', { count: column.count }) }}
                    </Link>
                </section>
            </div>
        </BaseCard>
    </AppLayout>
</template>
