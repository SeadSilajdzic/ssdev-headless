<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { ListTodo } from '@lucide/vue';
import { computed } from 'vue';
import ActivityItem from '@headless/components/crm/ActivityItem.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import BasePagination from '@headless/components/ui/BasePagination.vue';
import BaseSelect from '@headless/components/ui/BaseSelect.vue';
import EmptyState from '@headless/components/ui/EmptyState.vue';
import FormField from '@headless/components/ui/FormField.vue';
import { useListFilters } from '@headless/composables/useListFilters';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import type { CrmActivity, CrmReference, Paginated, RecordAbilities, SubjectType } from '@headless/types/crm';

const props = defineProps<{
    tasks: Paginated<CrmActivity>;
    filters: { assignee: string; status: string; per_page: number | null };
    members: CrmReference[];
    can: RecordAbilities;
    indexUrl: string;
    activitiesUrl: string;
    subjectUrls: Record<SubjectType, string>;
}>();

const t = useTrans();
const { visit, pageUrl } = useListFilters(
    () => props.filters,
    () => props.indexUrl,
);

const assigneeOptions = computed(() => [
    { value: 'me', label: t('crm.tasks.me') },
    { value: 'all', label: t('crm.tasks.everyone') },
    ...props.members.map((member) => ({ value: String(member.id), label: member.name })),
]);
const statusOptions = computed(() => ['open', 'completed'].map((status) => ({ value: status, label: t(`crm.tasks.statuses.${status}`) })));
</script>

<template>
    <AppLayout :title="t('crm.tasks.title')">
        <BaseCard :title="t('crm.tasks.title')" :description="t('crm.tasks.description')">
            <div class="mb-2 grid gap-3 sm:grid-cols-3">
                <FormField v-slot="{ id }" :label="t('crm.tasks.assignee')">
                    <BaseSelect :id="id" :model-value="filters.assignee" :options="assigneeOptions" @update:model-value="(assignee) => visit({ assignee })" />
                </FormField>
                <FormField v-slot="{ id }" :label="t('crm.filters.status')">
                    <BaseSelect :id="id" :model-value="filters.status" :options="statusOptions" @update:model-value="(status) => visit({ status })" />
                </FormField>
            </div>

            <ul v-if="tasks.data.length" class="divide-y divide-ink-100">
                <ActivityItem v-for="task in tasks.data" :key="task.id" :activity="task" :activities-url="activitiesUrl" :can-edit="can.edit">
                    <template #subject>
                        <Link :href="`${subjectUrls[task.subject.type]}/${task.subject.id}`" class="font-semibold text-mint-700 hover:text-mint-800" data-test="task-subject">{{ task.subject.name }}</Link>
                    </template>
                </ActivityItem>
            </ul>
            <EmptyState v-else class="mt-4" :icon="ListTodo" :title="t('crm.tasks.empty')" :description="t('crm.tasks.empty_description')" />

            <BasePagination
                v-if="tasks.meta.last_page > 1"
                class="mt-4"
                :current-page="tasks.meta.current_page"
                :last-page="tasks.meta.last_page"
                :from="tasks.meta.from"
                :to="tasks.meta.to"
                :total="tasks.meta.total"
                :url="pageUrl"
            />
        </BaseCard>
    </AppLayout>
</template>
