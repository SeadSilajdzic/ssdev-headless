<script setup lang="ts">
import { computed } from 'vue';
import ActivityTimeline from '@headless/components/crm/ActivityTimeline.vue';
import ContactForm from '@headless/components/crm/ContactForm.vue';
import RecordCard from '@headless/components/crm/RecordCard.vue';
import type { RecordDetail } from '@headless/components/crm/RecordDetails.vue';
import RelatedRecords from '@headless/components/crm/RelatedRecords.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import { useFormat } from '@headless/composables/useFormat';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import type { ActivityType, CrmActivity, CrmContact, CrmDeal, CrmReference, Paginated, RecordAbilities, SuggestUrls } from '@headless/types/crm';

const props = defineProps<{
    contact: CrmContact;
    members: CrmReference[];
    suggestUrls: SuggestUrls;
    activities: Paginated<CrmActivity>;
    activityTypes: ActivityType[];
    activitiesUrl: string;
    can: RecordAbilities;
    indexUrl: string;
    updateUrl: string;
    deleteUrl: string;
    deals: CrmDeal[];
    dealsUrl: string;
    newDealUrl: string;
    dealBaseUrl: string;
    companyBaseUrl: string;
}>();

const t = useTrans();
const { formatDate, formatMoney } = useFormat();
const dealItems = computed(() => props.deals.map((deal) => ({ id: deal.id, label: deal.title, detail: `${formatMoney(deal.amount, deal.currency)} · ${deal.stage.name}` })));

const details = computed<RecordDetail[]>(() => [
    { label: t('crm.fields.job_title'), value: props.contact.job_title },
    { label: t('crm.fields.company'), value: props.contact.company?.name, href: `${props.companyBaseUrl}/${props.contact.company?.id}` },
    { label: t('crm.fields.email'), value: props.contact.email, external: `mailto:${props.contact.email}` },
    { label: t('crm.fields.phone'), value: props.contact.phone, external: `tel:${props.contact.phone}` },
    { label: t('crm.fields.owner'), value: props.contact.owner?.name },
    { label: t('crm.fields.created'), value: formatDate(props.contact.created_at) },
]);
</script>

<template>
    <AppLayout :title="contact.name" :breadcrumbs="[{ label: t('crm.contacts.title'), href: indexUrl }, { label: contact.name }]">
        <div class="grid items-start gap-6 xl:grid-cols-3">
            <div class="min-w-0 space-y-6 xl:col-span-2">
                <RecordCard :title="t('crm.contacts.details')" :name="contact.name" :details="details" :can="can" :delete-label="t('crm.contacts.delete')" :delete-url="deleteUrl">
                    <template #form="{ close }">
                        <ContactForm :record="contact" :members="members" :submit-url="updateUrl" :suggest-urls="suggestUrls" @saved="close">
                            <template #actions>
                                <BaseButton variant="ghost" @click="close">{{ t('common.actions.cancel') }}</BaseButton>
                            </template>
                        </ContactForm>
                    </template>
                </RecordCard>
                <ActivityTimeline
                    :subject="{ type: 'contact', id: contact.id }"
                    :activities="activities"
                    :types="activityTypes"
                    :members="members"
                    :activities-url="activitiesUrl"
                    :record-url="updateUrl"
                    :can-edit="can.edit"
                />
            </div>
            <div class="min-w-0">
                <RelatedRecords
                    :title="t('crm.deals.title')"
                    :items="dealItems"
                    :base-url="dealBaseUrl"
                    :all-url="dealsUrl"
                    :new-url="newDealUrl"
                    :new-label="t('crm.deals.new')"
                    :empty-text="t('crm.deals.none')"
                    :can-edit="can.edit"
                />
            </div>
        </div>
    </AppLayout>
</template>
