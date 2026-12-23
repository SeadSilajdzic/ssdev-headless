<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { CalendarDays, ChevronLeft, ChevronRight, ExternalLink, Plus } from '@lucide/vue';
import { computed } from 'vue';
import AppointmentStatusBadge from '@headless/components/booking/AppointmentStatusBadge.vue';
import BaseBadge from '@headless/components/ui/BaseBadge.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseIconButton from '@headless/components/ui/BaseIconButton.vue';
import BaseInput from '@headless/components/ui/BaseInput.vue';
import EmptyState from '@headless/components/ui/EmptyState.vue';
import { useFormat } from '@headless/composables/useFormat';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import { addDays } from '@headless/support/dates';
import type { Appointment, BookingProvider, TimeOff } from '@headless/types/booking';
import type { RecordAbilities } from '@headless/types/records';

const props = defineProps<{
    date: string;
    today: string;
    weekday: number;
    timezone: string;
    providers: BookingProvider[];
    appointments: Appointment[];
    timeOff: TimeOff[];
    can: RecordAbilities;
    scheduleUrl: string;
    appointmentsUrl: string;
    createUrl: string;
    publicUrl: string | null;
}>();

const t = useTrans();
const { formatDay, formatTime } = useFormat();

const columns = computed(() =>
    props.providers
        .map((provider) => ({
            provider,
            hours: provider.hours.filter((hours) => hours.weekday === props.weekday).map((hours) => `${hours.starts_at}–${hours.ends_at}`),
            timeOff: props.timeOff.filter((entry) => entry.provider === null || entry.provider.id === provider.id),
            appointments: props.appointments.filter((appointment) => appointment.provider.id === provider.id),
        }))
        .filter(({ provider, appointments }) => provider.is_active || appointments.length > 0),
);

function show(date: string): void {
    if (date) {
        router.get(props.scheduleUrl, { date }, { preserveState: true, preserveScroll: true });
    }
}
</script>

<template>
    <AppLayout :title="t('booking.schedule.title')">
        <template #actions>
            <div class="flex flex-wrap gap-2">
                <a v-if="publicUrl" :href="publicUrl" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-btn border border-ink-200 px-[18px] py-2.5 text-sm font-semibold text-ink-600 hover:bg-ink-50">
                    <ExternalLink class="h-4 w-4" aria-hidden="true" />
                    {{ t('booking.schedule.public') }}
                </a>
                <BaseButton v-if="can.edit" :href="`${createUrl}?date=${date}`" data-test="new-record">
                    <Plus class="h-4 w-4" aria-hidden="true" />
                    {{ t('booking.appointments.new') }}
                </BaseButton>
            </div>
        </template>

        <div class="mb-6 flex flex-wrap items-center gap-2">
            <BaseIconButton :label="t('booking.schedule.previous')" data-test="previous-day" @click="show(addDays(date, -1))"><ChevronLeft class="h-5 w-5" aria-hidden="true" /></BaseIconButton>
            <BaseInput :model-value="date" type="date" class="w-44" :aria-label="t('booking.schedule.date')" @change="show(($event.target as HTMLInputElement).value)" />
            <BaseIconButton :label="t('booking.schedule.next')" data-test="next-day" @click="show(addDays(date, 1))"><ChevronRight class="h-5 w-5" aria-hidden="true" /></BaseIconButton>
            <BaseButton v-if="date !== today" variant="ghost" size="sm" data-test="today" @click="show(today)">{{ t('booking.schedule.today') }}</BaseButton>
            <h2 class="ml-2 font-display text-xl font-bold" aria-live="polite" data-test="day">{{ formatDay(date) }}</h2>
            <p class="w-full text-xs text-ink-500">{{ t('booking.timezone', { timezone }) }}</p>
        </div>

        <EmptyState v-if="columns.length === 0" :icon="CalendarDays" :title="t('booking.schedule.empty_title')" :description="t('booking.schedule.empty_description')" />
        <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <section v-for="column in columns" :key="column.provider.id" :aria-label="column.provider.name" class="rounded-card border border-ink-100 bg-white p-4 shadow-card" data-test="provider-column">
                <header class="mb-3 flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <h3 class="truncate font-semibold">{{ column.provider.name }}</h3>
                        <p class="text-xs text-ink-500">{{ column.hours.join(', ') || t('booking.schedule.closed') }}</p>
                    </div>
                    <Link
                        v-if="can.edit"
                        :href="`${createUrl}?date=${date}&provider=${column.provider.id}`"
                        :aria-label="t('booking.schedule.add', { provider: column.provider.name })"
                        class="rounded-lg p-1.5 text-ink-500 hover:bg-ink-50 hover:text-ink-900"
                    >
                        <Plus class="h-4 w-4" aria-hidden="true" />
                    </Link>
                </header>
                <p v-for="entry in column.timeOff" :key="entry.id" class="mb-2"><BaseBadge color="amber">{{ entry.reason ?? t('booking.schedule.time_off') }}</BaseBadge></p>
                <p v-if="column.appointments.length === 0" class="text-sm text-ink-500">{{ t('booking.schedule.free') }}</p>
                <ul class="space-y-2">
                    <li v-for="appointment in column.appointments" :key="appointment.id">
                        <Link
                            :href="`${appointmentsUrl}/${appointment.id}`"
                            class="block rounded-xl border border-ink-100 p-3 hover:border-mint-400"
                            :class="{ 'opacity-60': appointment.status === 'cancelled' }"
                            data-test="appointment"
                        >
                            <span class="flex items-center justify-between gap-2">
                                <span class="text-sm font-semibold">{{ formatTime(appointment.starts_at, timezone) }}–{{ formatTime(appointment.ends_at, timezone) }}</span>
                                <AppointmentStatusBadge v-if="appointment.status !== 'booked'" :status="appointment.status" />
                            </span>
                            <span class="mt-1 block truncate text-sm">{{ appointment.customer_name }}</span>
                            <span class="block truncate text-xs text-ink-500">{{ appointment.service.name }}</span>
                        </Link>
                    </li>
                </ul>
            </section>
        </div>
    </AppLayout>
</template>
