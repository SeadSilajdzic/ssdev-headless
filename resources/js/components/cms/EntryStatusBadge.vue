<script setup lang="ts">
import BaseBadge from '@headless/components/ui/BaseBadge.vue';
import { useTrans } from '@headless/i18n';
import type { EntryStatus } from '@headless/types/cms';

defineProps<{ status: EntryStatus }>();

const colors = { draft: 'ink', scheduled: 'amber', published: 'mint' } as const;
const t = useTrans();
</script>

<template>
    <BaseBadge :color="colors[status]">{{ t(`cms.statuses.${status}`) }}</BaseBadge>
</template>
