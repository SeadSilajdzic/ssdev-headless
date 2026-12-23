<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppointmentStatusBadge from '@headless/components/booking/AppointmentStatusBadge.vue';
import RecordDetails, { type RecordDetail } from '@headless/components/crm/RecordDetails.vue';
import BaseAlert from '@headless/components/ui/BaseAlert.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import ConfirmDialog from '@headless/components/ui/ConfirmDialog.vue';
import { useFormat } from '@headless/composables/useFormat';
import { useTrans } from '@headless/i18n';
import PublicLayout from '@headless/layouts/PublicLayout.vue';
import { wallClock } from '@headless/support/dates';
import type { CustomerAppointment } from '@headless/types/booking';

const props = defineProps<{ appointment: CustomerAppointment; timezone: string; bookUrl: string; cancelUrl: string }>();

const t = useTrans();
const page = usePage();
const { formatDay, formatMoney, formatTime } = useFormat();
const isConfirming = ref(false);
const isCancelling = ref(false);

const details = computed<RecordDetail[]>(() => {
    const { starts_at, ends_at, price, currency } = props.appointment;

    return [
        { label: t('booking.fields.service'), value: props.appointment.service },
        { label: t('booking.fields.provider'), value: props.appointment.provider },
        { label: t('booking.fields.starts_at'), value: `${formatDay(wallClock(starts_at).date)}, ${formatTime(starts_at, props.timezone)}–${formatTime(ends_at, props.timezone)}` },
        { label: t('booking.fields.customer'), value: props.appointment.customer_name },
        { label: t('booking.fields.price', { currency }), value: price && formatMoney(price, currency) },
    ];
});

function cancel(): void {
    router.delete(props.cancelUrl, {
        onStart: () => (isCancelling.value = true),
        onFinish: () => {
            isCancelling.value = false;
            isConfirming.value = false;
        },
    });
}
</script>

<template>
    <PublicLayout :title="t('booking.public.your_appointment')" :subtitle="t('booking.timezone', { timezone })">
        <BaseAlert v-if="page.props.errors.appointment" variant="error" class="mb-6">{{ page.props.errors.appointment }}</BaseAlert>
        <BaseCard>
            <AppointmentStatusBadge class="mb-5" :status="appointment.status" data-test="status" />
            <RecordDetails :details="details" />
            <p v-if="appointment.status === 'booked'" class="mt-6 text-sm text-ink-500">{{ t('booking.public.keep_link') }}</p>
            <div class="mt-6 flex flex-wrap gap-2">
                <BaseButton :href="bookUrl">{{ t('booking.public.book_another') }}</BaseButton>
                <BaseButton v-if="appointment.can_cancel" variant="ghost" data-test="cancel-appointment" @click="isConfirming = true">{{ t('booking.public.cancel') }}</BaseButton>
            </div>
        </BaseCard>
        <ConfirmDialog
            v-model:open="isConfirming"
            :title="t('booking.public.cancel_title')"
            :description="t('booking.public.cancel_description')"
            :confirm-label="t('booking.public.cancel')"
            :cancel-label="t('booking.public.keep')"
            :loading="isCancelling"
            destructive
            @confirm="cancel"
        />
    </PublicLayout>
</template>
