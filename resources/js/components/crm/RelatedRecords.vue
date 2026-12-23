<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import { useTrans } from '@headless/i18n';

defineProps<{ title: string; items: { id: number; label: string; detail?: string | null }[]; baseUrl: string; allUrl: string; newUrl: string; newLabel: string; emptyText: string; canEdit: boolean }>();

const t = useTrans();
</script>

<template>
    <BaseCard :title="title">
        <template v-if="canEdit" #actions>
            <BaseButton :href="newUrl" variant="ghost" size="sm">{{ newLabel }}</BaseButton>
        </template>
        <ul v-if="items.length" class="divide-y divide-ink-100 text-sm">
            <li v-for="item in items" :key="item.id" class="flex items-center justify-between gap-3 py-2.5">
                <Link :href="`${baseUrl}/${item.id}`" class="min-w-0 truncate font-medium text-ink-900 hover:text-mint-700">{{ item.label }}</Link>
                <span class="shrink-0 text-xs text-ink-500"><slot name="detail" :item="item">{{ item.detail }}</slot></span>
            </li>
        </ul>
        <p v-else class="text-sm text-ink-500">{{ emptyText }}</p>
        <Link v-if="items.length" :href="allUrl" class="mt-3 inline-block text-xs font-semibold text-mint-700 hover:text-mint-800">{{ t('crm.actions.see_all') }}</Link>
    </BaseCard>
</template>
