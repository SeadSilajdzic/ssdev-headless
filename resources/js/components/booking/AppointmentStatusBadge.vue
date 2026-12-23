<script setup lang="ts">
import BaseBadge from '@headless/components/ui/BaseBadge.vue';
import { useTrans } from '@headless/i18n';
import type { AppointmentStatus } from '@headless/types/booking';

defineProps<{ status: AppointmentStatus }>();

const colors = { booked: 'blue', completed: 'mint', no_show: 'amber', cancelled: 'rose' } as const;
const t = useTrans();
</script>

<template>
    <BaseBadge :color="colors[status]">{{ t(`booking.statuses.${status}`) }}</BaseBadge>
</template>
