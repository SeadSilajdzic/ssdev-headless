<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ActivityItem from '@headless/components/crm/ActivityItem.vue';
import MemberSelect from '@headless/components/crm/MemberSelect.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import BaseInput from '@headless/components/ui/BaseInput.vue';
import BasePagination from '@headless/components/ui/BasePagination.vue';
import BaseSelect from '@headless/components/ui/BaseSelect.vue';
import BaseTextarea from '@headless/components/ui/BaseTextarea.vue';
import FormField from '@headless/components/ui/FormField.vue';
import { useTrans } from '@headless/i18n';
import type { ActivityType, CrmActivity, CrmReference, Paginated, SubjectType } from '@headless/types/crm';

const props = defineProps<{
    subject: { type: SubjectType; id: number };
    activities: Paginated<CrmActivity>;
    types: ActivityType[];
    members: CrmReference[];
    activitiesUrl: string;
    recordUrl: string;
    canEdit: boolean;
}>();

const t = useTrans();
const page = usePage();
const form = useForm({ type: props.types[0] as string, body: '', due_on: '', assignee_id: page.props.auth.user?.id ?? null });

const isTask = computed(() => form.type === 'task');
const typeOptions = computed(() => props.types.map((type) => ({ value: type, label: t(`crm.activities.types.${type}`) })));

function add(): void {
    form.transform(({ due_on, assignee_id, ...fields }) => ({
        ...fields,
        subject_type: props.subject.type,
        subject_id: props.subject.id,
        // The server refuses these on anything but a task.
        ...(isTask.value ? { due_on, assignee_id } : {}),
    }));
    form.post(props.activitiesUrl, { preserveScroll: true, onSuccess: () => form.reset('body', 'due_on') });
}
</script>

<template>
    <BaseCard :title="t('crm.activities.title')">
        <form v-if="canEdit" class="space-y-4 border-b border-ink-100 pb-6" novalidate @submit.prevent="add">
            <div class="grid gap-4 sm:grid-cols-3">
                <FormField v-slot="{ id, describedBy, invalid }" :label="t('crm.activities.type')" :error="form.errors.type">
                    <BaseSelect :id="id" v-model="form.type" :options="typeOptions" :invalid="invalid" :aria-describedby="describedBy" />
                </FormField>
                <template v-if="isTask">
                    <FormField v-slot="{ id, describedBy, invalid }" :label="t('crm.activities.due_on')" :error="form.errors.due_on">
                        <BaseInput :id="id" v-model="form.due_on" type="date" :invalid="invalid" :aria-describedby="describedBy" />
                    </FormField>
                    <FormField v-slot="{ id, describedBy, invalid }" :label="t('crm.activities.assignee')" :error="form.errors.assignee_id">
                        <MemberSelect :id="id" v-model="form.assignee_id" :members="members" :invalid="invalid" :aria-describedby="describedBy" />
                    </FormField>
                </template>
            </div>
            <FormField v-slot="{ id, describedBy, invalid }" :label="isTask ? t('crm.activities.task_body') : t('crm.activities.body')" :error="form.errors.body" required>
                <BaseTextarea :id="id" v-model="form.body" :invalid="invalid" :aria-describedby="describedBy" />
            </FormField>
            <BaseButton type="submit" size="sm" :loading="form.processing" data-test="add-activity">{{ t('crm.activities.add') }}</BaseButton>
        </form>

        <ul v-if="activities.data.length" class="divide-y divide-ink-100">
            <ActivityItem v-for="activity in activities.data" :key="activity.id" :activity="activity" :activities-url="activitiesUrl" :can-edit="canEdit" />
        </ul>
        <p v-else class="pt-6 text-sm text-ink-500">{{ t('crm.activities.none') }}</p>

        <BasePagination
            v-if="activities.meta.last_page > 1"
            class="mt-4"
            :current-page="activities.meta.current_page"
            :last-page="activities.meta.last_page"
            :from="activities.meta.from"
            :to="activities.meta.to"
            :total="activities.meta.total"
            :url="(number) => `${recordUrl}?activities_page=${number}`"
        />
    </BaseCard>
</template>
