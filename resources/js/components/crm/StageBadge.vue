<script setup lang="ts">
import BaseBadge from '@headless/components/ui/BaseBadge.vue';
import type { CrmStage } from '@headless/types/crm';

defineProps<{ stage: CrmStage }>();

const colors = { open: 'blue', won: 'mint', lost: 'rose' } as const;
</script>

<template>
    <BaseBadge :color="colors[stage.type]" dot>{{ stage.name }}</BaseBadge>
</template>
