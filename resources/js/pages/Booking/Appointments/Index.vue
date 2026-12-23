<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CalendarDays, Plus } from '@lucide/vue';
import { computed } from 'vue';
import AppointmentStatusBadge from '@headless/components/booking/AppointmentStatusBadge.vue';
import FilterBar from '@headless/components/records/FilterBar.vue';
import FilterSelect from '@headless/components/records/FilterSelect.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import BaseInput from '@headless/components/ui/BaseInput.vue';
import BasePagination from '@headless/components/ui/BasePagination.vue';
import BaseTable, { type TableColumn } from '@headless/components/ui/BaseTable.vue';
import EmptyState from '@headless/components/ui/EmptyState.vue';
import FormField from '@headless/components/ui/FormField.vue';
import { useFormat } from '@headless/composables/useFormat';
import { useListFilters, type ListFilters } from '@headless/composables/useListFilters';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import { wallClock } from '@headless/support/dates';
import type { Appointment, AppointmentStatus } from '@headless/types/booking';
import type { Paginated, RecordAbilities, Reference } from '@headless/types/records';

const props = defineProps<{
    appointments: Paginated<Appointment>;
    filters: ListFilters;
    services: Reference[];
    providers: Reference[];
    statuses: AppointmentStatus[];
    timezone: string;
    can: RecordAbilities;
    indexUrl: string;
    createUrl: string;
}>();

const t = useTrans();
const { formatDay, formatTime } = useFormat();
const { search, sort, hasFilters, visit, clear, pageUrl } = useListFilters(
    () => props.filters,
    () => props.indexUrl,
);

const columns = computed<TableColumn[]>(() => [
    { key: 'starts_at', label: t('booking.fields.starts_at'), sortable: true },
    { key: 'customer_name', label: t('booking.fields.customer'), sortable: true },
    { key: 'service', label: t('booking.fields.service') },
    { key: 'provider', label: t('booking.fields.provider') },
    { key: 'status', label: t('booking.fields.status') },
]);
const toOptions = (records: Reference[]) => records.map((record) => ({ value: String(record.id), label: record.name }));
const statusOptions = computed(() => props.statuses.map((status) => ({ value: status, label: t(`booking.statuses.${status}`) })));

// BaseTable hands rows back untyped.
const asAppointment = (row: Record<string, unknown>): Appointment => row as unknown as Appointment;
</script>

<template>
    <AppLayout :title="t('booking.appointments.title')">
        <template v-if="can.edit" #actions>
            <BaseButton :href="createUrl" data-test="new-record">
                <Plus class="h-4 w-4" aria-hidden="true" />
                {{ t('booking.appointments.new') }}
            </BaseButton>
        </template>

        <BaseCard :title="t('booking.appointments.title')" :description="t('booking.appointments.description')">
            <FilterBar v-model:search="search" :placeholder="t('booking.appointments.search')" :has-filters="hasFilters" @clear="clear">
                <FilterSelect :label="t('booking.fields.status')" :options="statusOptions" :value="filters.status" @change="(status) => visit({ status })" />
                <FilterSelect :label="t('booking.fields.provider')" :options="toOptions(providers)" :value="filters.provider" @change="(provider) => visit({ provider })" />
                <FilterSelect :label="t('booking.fields.service')" :options="toOptions(services)" :value="filters.service" @change="(service) => visit({ service })" />
                <FormField v-slot="{ id }" :label="t('booking.fields.from')">
                    <BaseInput :id="id" type="date" :model-value="String(filters.from ?? '')" @change="visit({ from: ($event.target as HTMLInputElement).value })" />
                </FormField>
                <FormField v-slot="{ id }" :label="t('booking.fields.to')">
                    <BaseInput :id="id" type="date" :model-value="String(filters.to ?? '')" @change="visit({ to: ($event.target as HTMLInputElement).value })" />
                </FormField>
            </FilterBar>

            <BaseTable :columns="columns" :rows="appointments.data as unknown as Record<string, unknown>[]" :sort="sort" @update:sort="(next) => visit({ sort: next.key, direction: next.direction })">
                <template #cell-starts_at="{ row }">
                    <Link :href="`${indexUrl}/${row.id}`" class="font-semibold whitespace-nowrap text-ink-900 hover:text-mint-700" data-test="open-record">
                        {{ formatDay(wallClock(asAppointment(row).starts_at).date) }}, {{ formatTime(asAppointment(row).starts_at, timezone) }}
                    </Link>
                </template>
                <template #cell-service="{ row }">{{ asAppointment(row).service.name }}</template>
                <template #cell-provider="{ row }">{{ asAppointment(row).provider.name }}</template>
                <template #cell-status="{ row }"><AppointmentStatusBadge :status="asAppointment(row).status" /></template>
                <template #empty>
                    <EmptyState :icon="CalendarDays" :title="t('common.list.empty_title')" :description="t('common.list.empty_description')" />
                </template>
            </BaseTable>

            <BasePagination
                v-if="appointments.meta.last_page > 1"
                class="mt-4"
                :current-page="appointments.meta.current_page"
                :last-page="appointments.meta.last_page"
                :from="appointments.meta.from"
                :to="appointments.meta.to"
                :total="appointments.meta.total"
                :url="pageUrl"
            />
        </BaseCard>
    </AppLayout>
</template>
