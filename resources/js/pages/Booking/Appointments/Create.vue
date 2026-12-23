<script setup lang="ts">
import AppointmentForm from '@headless/components/booking/AppointmentForm.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import type { BookingProvider, BookingService } from '@headless/types/booking';

defineProps<{
    services: BookingService[];
    providers: BookingProvider[];
    timezone: string;
    availabilityUrl: string;
    preset: { date: string; provider: number | null };
    indexUrl: string;
    storeUrl: string;
}>();

const t = useTrans();
</script>

<template>
    <AppLayout :title="t('booking.appointments.new')" :breadcrumbs="[{ label: t('booking.appointments.title'), href: indexUrl }, { label: t('booking.appointments.new') }]">
        <BaseCard>
            <AppointmentForm :services="services" :providers="providers" :timezone="timezone" :availability-url="availabilityUrl" :preset="preset" :submit-url="storeUrl" />
        </BaseCard>
    </AppLayout>
</template>
