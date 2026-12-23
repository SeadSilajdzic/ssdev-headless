<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppointmentForm from '@headless/components/booking/AppointmentForm.vue';
import AppointmentStatusBadge from '@headless/components/booking/AppointmentStatusBadge.vue';
import RecordDetails, { type RecordDetail } from '@headless/components/crm/RecordDetails.vue';
import DeleteButton from '@headless/components/records/DeleteButton.vue';
import BaseAlert from '@headless/components/ui/BaseAlert.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import { useFormat } from '@headless/composables/useFormat';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import { wallClock } from '@headless/support/dates';
import type { Appointment, AppointmentStatus, BookingProvider, BookingService } from '@headless/types/booking';
import type { RecordAbilities } from '@headless/types/records';

const props = defineProps<{
    appointment: Appointment;
    services: BookingService[];
    providers: BookingProvider[];
    statuses: AppointmentStatus[];
    timezone: string;
    availabilityUrl: string;
    can: RecordAbilities;
    indexUrl: string;
    scheduleUrl: string;
    updateUrl: string;
    statusUrl: string;
    deleteUrl: string;
}>();

const t = useTrans();
const page = usePage();
const { formatDate, formatDay, formatMoney, formatTime } = useFormat();
const isEditing = ref(false);
const isChanging = ref(false);

// While editing, the form shows the same message under the date.
const statusError = computed(() => (isEditing.value ? undefined : page.props.errors.starts_at));
const time = computed(() => {
    const { starts_at, ends_at } = props.appointment;

    return `${formatDay(wallClock(starts_at).date)}, ${formatTime(starts_at, props.timezone)}–${formatTime(ends_at, props.timezone)}`;
});

const details = computed<RecordDetail[]>(() => [
    { label: t('booking.fields.starts_at'), value: time.value, href: props.scheduleUrl },
    { label: t('booking.fields.service'), value: props.appointment.service.name },
    { label: t('booking.fields.provider'), value: props.appointment.provider.name },
    { label: t('booking.fields.price', { currency: props.appointment.currency }), value: props.appointment.price && formatMoney(props.appointment.price, props.appointment.currency) },
    { label: t('booking.fields.email'), value: props.appointment.customer_email, external: `mailto:${props.appointment.customer_email}` },
    { label: t('booking.fields.phone'), value: props.appointment.customer_phone, external: `tel:${props.appointment.customer_phone}` },
    { label: t('booking.fields.note'), value: props.appointment.note },
    { label: t('booking.fields.created'), value: formatDate(props.appointment.created_at) },
    { label: t('booking.fields.cancelled'), value: formatDate(props.appointment.cancelled_at) },
]);

function changeStatus(status: AppointmentStatus): void {
    router.put(props.statusUrl, { status }, { preserveScroll: true, onStart: () => (isChanging.value = true), onFinish: () => (isChanging.value = false) });
}
</script>

<template>
    <AppLayout :title="appointment.customer_name" :breadcrumbs="[{ label: t('booking.appointments.title'), href: indexUrl }, { label: appointment.customer_name }]">
        <div class="space-y-6">
            <BaseAlert v-if="statusError" variant="error">{{ statusError }}</BaseAlert>
            <BaseCard :title="t('booking.appointments.details')">
                <template v-if="!isEditing" #actions>
                    <div class="flex gap-2">
                        <BaseButton v-if="can.edit" variant="ghost" size="sm" data-test="edit-record" @click="isEditing = true">{{ t('common.actions.edit') }}</BaseButton>
                        <DeleteButton
                            v-if="can.delete"
                            size="sm"
                            :url="deleteUrl"
                            :label="t('booking.appointments.delete')"
                            :title="t('booking.appointments.delete_title')"
                            :description="t('booking.appointments.delete_description')"
                        />
                    </div>
                </template>
                <AppointmentForm
                    v-if="isEditing"
                    :appointment="appointment"
                    :services="services"
                    :providers="providers"
                    :timezone="timezone"
                    :availability-url="availabilityUrl"
                    :submit-url="updateUrl"
                    @saved="isEditing = false"
                >
                    <template #actions>
                        <BaseButton variant="ghost" @click="isEditing = false">{{ t('common.actions.cancel') }}</BaseButton>
                    </template>
                </AppointmentForm>
                <template v-else>
                    <AppointmentStatusBadge class="mb-5" :status="appointment.status" data-test="status" />
                    <RecordDetails :details="details" />
                </template>
            </BaseCard>
            <BaseCard v-if="can.edit && !isEditing" :title="t('booking.appointments.change_status')">
                <div class="flex flex-wrap gap-2">
                    <BaseButton
                        v-for="status in statuses.filter((candidate) => candidate !== appointment.status)"
                        :key="status"
                        variant="ghost"
                        :disabled="isChanging"
                        :data-test="`status-${status}`"
                        @click="changeStatus(status)"
                    >
                        {{ t(`booking.statuses.${status}`) }}
                    </BaseButton>
                </div>
            </BaseCard>
        </div>
    </AppLayout>
</template>
