<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { CalendarDays, ListTodo, Mail, Phone, StickyNote } from '@lucide/vue';
import { ref } from 'vue';
import BaseBadge from '@headless/components/ui/BaseBadge.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import ConfirmDialog from '@headless/components/ui/ConfirmDialog.vue';
import { useFormat } from '@headless/composables/useFormat';
import { useTrans } from '@headless/i18n';
import type { CrmActivity } from '@headless/types/crm';

const props = defineProps<{ activity: CrmActivity; activitiesUrl: string; canEdit: boolean }>();

const icons = { note: StickyNote, call: Phone, meeting: CalendarDays, email: Mail, task: ListTodo };

const t = useTrans();
const { formatDate } = useFormat();
const busy = ref(false);
const confirmingDelete = ref(false);
const url = `${props.activitiesUrl}/${props.activity.id}`;

const options = {
    preserveScroll: true,
    onStart: () => (busy.value = true),
    onFinish: () => (busy.value = false),
};

function toggleCompletion(): void {
    if (props.activity.completed_at) {
        router.delete(`${url}/completion`, options);
    } else {
        router.put(`${url}/completion`, {}, options);
    }
}
</script>

<template>
    <li class="flex gap-3 py-4" data-test="activity">
        <div class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-mint-100 text-mint-700">
            <component :is="icons[activity.type]" class="h-4 w-4" aria-hidden="true" />
        </div>
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2 text-xs text-ink-500">
                <span class="font-semibold text-ink-700">{{ t(`crm.activities.types.${activity.type}`) }}</span>
                <span>{{ t('crm.activities.by', { name: activity.author?.name ?? t('crm.activities.someone'), date: formatDate(activity.created_at) }) }}</span>
                <slot name="subject" />
            </div>
            <p class="mt-1 text-sm break-words whitespace-pre-line text-ink-900">{{ activity.body }}</p>
            <div v-if="activity.type === 'task'" class="mt-2 flex flex-wrap items-center gap-2 text-xs text-ink-500">
                <BaseBadge v-if="activity.completed_at" color="mint">{{ t('crm.activities.done') }}</BaseBadge>
                <BaseBadge v-else-if="activity.overdue" color="rose">{{ t('crm.activities.overdue', { date: formatDate(activity.due_on) }) }}</BaseBadge>
                <BaseBadge v-else-if="activity.due_on" color="amber">{{ t('crm.activities.due', { date: formatDate(activity.due_on) }) }}</BaseBadge>
                <span v-if="activity.assignee">{{ t('crm.activities.assigned_to', { name: activity.assignee.name }) }}</span>
            </div>
            <div v-if="(activity.type === 'task' && canEdit) || activity.can_delete" class="mt-2 flex gap-2">
                <BaseButton v-if="activity.type === 'task' && canEdit" variant="ghost" size="sm" :disabled="busy" data-test="toggle-task" @click="toggleCompletion">
                    {{ activity.completed_at ? t('crm.activities.reopen') : t('crm.activities.complete') }}
                </BaseButton>
                <BaseButton v-if="activity.can_delete" variant="link" size="sm" :disabled="busy" data-test="delete-activity" @click="confirmingDelete = true">
                    {{ t('crm.activities.delete') }}
                </BaseButton>
            </div>
        </div>

        <ConfirmDialog
            v-model:open="confirmingDelete"
            :title="t('crm.activities.delete_title')"
            :description="t('crm.activities.delete_description')"
            :confirm-label="t('crm.activities.delete')"
            :loading="busy"
            destructive
            @confirm="router.delete(url, options)"
        />
    </li>
</template>
