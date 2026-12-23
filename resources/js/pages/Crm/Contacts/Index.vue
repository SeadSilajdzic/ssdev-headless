<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Contact, Plus } from '@lucide/vue';
import { computed } from 'vue';
import ListFilterBar from '@headless/components/crm/ListFilterBar.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import BasePagination from '@headless/components/ui/BasePagination.vue';
import BaseTable, { type TableColumn } from '@headless/components/ui/BaseTable.vue';
import EmptyState from '@headless/components/ui/EmptyState.vue';
import { useFormat } from '@headless/composables/useFormat';
import { useListFilters, type ListFilters } from '@headless/composables/useListFilters';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import type { CrmContact, CrmReference, Paginated, RecordAbilities } from '@headless/types/crm';

const props = defineProps<{
    contacts: Paginated<CrmContact>;
    filters: ListFilters;
    members: CrmReference[];
    can: RecordAbilities;
    indexUrl: string;
    createUrl: string;
}>();

const t = useTrans();
const { formatDate } = useFormat();
const { search, sort, hasFilters, visit, clear, pageUrl } = useListFilters(
    () => props.filters,
    () => props.indexUrl,
);

const columns = computed<TableColumn[]>(() => [
    { key: 'name', label: t('crm.fields.name'), sortable: true },
    { key: 'company', label: t('crm.fields.company') },
    { key: 'email', label: t('crm.fields.email') },
    { key: 'phone', label: t('crm.fields.phone') },
    { key: 'owner', label: t('crm.fields.owner') },
    { key: 'created_at', label: t('crm.fields.created'), sortable: true },
]);

// BaseTable hands rows back untyped.
const asRecord = (row: Record<string, unknown>): CrmContact => row as unknown as CrmContact;
</script>

<template>
    <AppLayout :title="t('crm.contacts.title')">
        <template #actions>
            <div class="flex gap-2">
                <BaseButton v-if="can.edit" :href="createUrl" data-test="new-record">
                    <Plus class="h-4 w-4" aria-hidden="true" />
                    {{ t('crm.contacts.new') }}
                </BaseButton>
            </div>
        </template>

        <BaseCard :title="t('crm.contacts.title')" :description="t('crm.contacts.description')">
            <ListFilterBar
                v-model:search="search"
                :members="members"
                :owner="filters.owner"
                :placeholder="t('crm.contacts.search')"
                :has-filters="hasFilters"
                @owner="(owner) => visit({ owner })"
                @clear="clear"
            />

            <BaseTable :columns="columns" :rows="contacts.data as unknown as Record<string, unknown>[]" :sort="sort" @update:sort="(next) => visit({ sort: next.key, direction: next.direction })">
                <template #cell-name="{ row }">
                    <Link :href="`${indexUrl}/${row.id}`" class="font-semibold text-ink-900 hover:text-mint-700" data-test="open-record">{{ row.name }}</Link>
                </template>
                <template #cell-company="{ row }">{{ asRecord(row).company?.name }}</template>
                <template #cell-owner="{ row }">{{ asRecord(row).owner?.name }}</template>
                <template #cell-created_at="{ row }">{{ formatDate(asRecord(row).created_at) }}</template>
                <template #empty>
                    <EmptyState :icon="Contact" :title="t('crm.empty.title')" :description="t('crm.empty.description')" />
                </template>
            </BaseTable>

            <BasePagination
                v-if="contacts.meta.last_page > 1"
                class="mt-4"
                :current-page="contacts.meta.current_page"
                :last-page="contacts.meta.last_page"
                :from="contacts.meta.from"
                :to="contacts.meta.to"
                :total="contacts.meta.total"
                :url="pageUrl"
            />
        </BaseCard>
    </AppLayout>
</template>
