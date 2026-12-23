<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import ActivityTimeline from '@headless/components/crm/ActivityTimeline.vue';
import DealForm from '@headless/components/crm/DealForm.vue';
import RecordCard from '@headless/components/crm/RecordCard.vue';
import type { RecordDetail } from '@headless/components/crm/RecordDetails.vue';
import StageBadge from '@headless/components/crm/StageBadge.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import BaseSelect from '@headless/components/ui/BaseSelect.vue';
import FormField from '@headless/components/ui/FormField.vue';
import { useFormat } from '@headless/composables/useFormat';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import type { ActivityType, CrmActivity, CrmDeal, CrmReference, CrmStage, Paginated, RecordAbilities, SuggestUrls } from '@headless/types/crm';

const props = defineProps<{
    deal: CrmDeal;
    members: CrmReference[];
    suggestUrls: SuggestUrls;
    activities: Paginated<CrmActivity>;
    activityTypes: ActivityType[];
    activitiesUrl: string;
    can: RecordAbilities;
    indexUrl: string;
    updateUrl: string;
    deleteUrl: string;
    stages: CrmStage[];
    stageUrl: string;
    contactBaseUrl: string;
    companyBaseUrl: string;
}>();

const t = useTrans();
const { formatDate, formatMoney } = useFormat();
const moving = ref(false);
const stageOptions = computed(() => props.stages.map((stage) => ({ value: String(stage.id), label: stage.name })));

function move(stageId: string | null): void {
    router.put(props.stageUrl, { stage_id: stageId }, {
        preserveScroll: true,
        onStart: () => (moving.value = true),
        onFinish: () => (moving.value = false),
    });
}

const details = computed<RecordDetail[]>(() => [
    { label: t('crm.columns.amount'), value: formatMoney(props.deal.amount, props.deal.currency) },
    { label: t('crm.fields.contact'), value: props.deal.contact?.name, href: `${props.contactBaseUrl}/${props.deal.contact?.id}` },
    { label: t('crm.fields.company'), value: props.deal.company?.name, href: `${props.companyBaseUrl}/${props.deal.company?.id}` },
    { label: t('crm.fields.expected_close_on'), value: formatDate(props.deal.expected_close_on) },
    { label: t('crm.columns.closed'), value: formatDate(props.deal.closed_at) },
    { label: t('crm.fields.owner'), value: props.deal.owner?.name },
    { label: t('crm.fields.created'), value: formatDate(props.deal.created_at) },
]);
</script>

<template>
    <AppLayout :title="deal.title" :breadcrumbs="[{ label: t('crm.deals.title'), href: indexUrl }, { label: deal.title }]">
        <div class="grid items-start gap-6 xl:grid-cols-3">
            <div class="min-w-0 space-y-6 xl:col-span-2">
                <RecordCard :title="t('crm.deals.details')" :name="deal.title" :details="details" :can="can" :delete-label="t('crm.deals.delete')" :delete-url="deleteUrl">
                    <template #form="{ close }">
                        <DealForm :record="deal" :members="members" :submit-url="updateUrl" :suggest-urls="suggestUrls" :currency="deal.currency" @saved="close">
                            <template #actions>
                                <BaseButton variant="ghost" @click="close">{{ t('common.actions.cancel') }}</BaseButton>
                            </template>
                        </DealForm>
                    </template>
                </RecordCard>
                <ActivityTimeline
                    :subject="{ type: 'deal', id: deal.id }"
                    :activities="activities"
                    :types="activityTypes"
                    :members="members"
                    :activities-url="activitiesUrl"
                    :record-url="updateUrl"
                    :can-edit="can.edit"
                />
            </div>
            <BaseCard :title="t('crm.fields.stage')">
                <FormField v-if="can.edit" v-slot="{ id }" :label="t('crm.deals.move_label')">
                    <BaseSelect :id="id" :model-value="String(deal.stage.id)" :options="stageOptions" :disabled="moving" @update:model-value="move" />
                </FormField>
                <StageBadge v-else :stage="deal.stage" />
            </BaseCard>
        </div>
    </AppLayout>
</template>
