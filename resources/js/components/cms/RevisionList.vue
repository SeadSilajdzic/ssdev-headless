<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import ConfirmDialog from '@headless/components/ui/ConfirmDialog.vue';
import { useFormat } from '@headless/composables/useFormat';
import { useTrans } from '@headless/i18n';
import type { CmsRevision } from '@headless/types/cms';

const props = defineProps<{ revisions: CmsRevision[]; url: string; canRestore: boolean }>();
const emit = defineEmits<{ restored: [] }>();

const t = useTrans();
const { formatDate, formatTime } = useFormat();
const chosen = ref<number | null>(null);
const isOpen = ref(false);
const isRestoring = ref(false);

function describe({ replaced_at: replacedAt, replaced_by: replacedBy }: CmsRevision): string {
    const time = replacedAt ? `${formatDate(replacedAt)} ${formatTime(replacedAt, Intl.DateTimeFormat().resolvedOptions().timeZone)}` : '';

    return replacedBy ? t('cms.entries.replaced_by', { time, name: replacedBy.name }) : t('cms.entries.replaced', { time });
}

function ask(id: number): void {
    chosen.value = id;
    isOpen.value = true;
}

function restore(): void {
    router.post(`${props.url}/${chosen.value}/restore`, {}, {
        preserveScroll: true,
        onStart: () => (isRestoring.value = true),
        onSuccess: () => emit('restored'),
        onFinish: () => {
            isRestoring.value = false;
            isOpen.value = false;
        },
    });
}
</script>

<template>
    <BaseCard :title="t('cms.entries.revisions')" :description="t('cms.entries.revisions_hint')">
        <ul class="divide-y divide-ink-100">
            <li v-for="revision in revisions" :key="revision.id" class="flex items-center justify-between gap-3 py-3" data-test="revision">
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium">{{ revision.title }}</p>
                    <p class="text-xs text-ink-500">{{ describe(revision) }}</p>
                </div>
                <BaseButton v-if="canRestore" variant="ghost" size="sm" data-test="restore" @click="ask(revision.id)">{{ t('cms.entries.restore') }}</BaseButton>
            </li>
        </ul>
        <ConfirmDialog v-model:open="isOpen" :title="t('cms.entries.restore_title')" :description="t('cms.entries.restore_description')" :confirm-label="t('cms.entries.restore')" :loading="isRestoring" @confirm="restore" />
    </BaseCard>
</template>
