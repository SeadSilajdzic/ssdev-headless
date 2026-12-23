<script setup lang="ts">
import BaseBadge from '@headless/components/ui/BaseBadge.vue';
import { useTrans } from '@headless/i18n';
import type { OrderStatus } from '@headless/types/shop';

defineProps<{ status: OrderStatus }>();

const colors = { new: 'blue', processing: 'amber', shipped: 'mint', completed: 'ink', cancelled: 'rose' } as const;
const t = useTrans();
</script>

<template>
    <BaseBadge :color="colors[status]">{{ t(`shop.statuses.${status}`) }}</BaseBadge>
</template>
