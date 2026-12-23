<script setup lang="ts">
import { computed } from 'vue';
import ActivityTimeline from '@headless/components/crm/ActivityTimeline.vue';
import CompanyForm from '@headless/components/crm/CompanyForm.vue';
import RecordCard from '@headless/components/crm/RecordCard.vue';
import type { RecordDetail } from '@headless/components/crm/RecordDetails.vue';
import RelatedRecords from '@headless/components/crm/RelatedRecords.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import { useFormat } from '@headless/composables/useFormat';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import type { ActivityType, CrmActivity, CrmCompany, CrmContact, CrmDeal, CrmReference, Paginated, RecordAbilities, SuggestUrls } from '@headless/types/crm';

const props = defineProps<{
    company: CrmCompany;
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
    contacts: CrmContact[];
    contactsUrl: string;
    newContactUrl: string;
    contactBaseUrl: string;
}>();

const t = useTrans();
const { formatDate, formatMoney } = useFormat();
const dealItems = computed(() => props.deals.map((deal) => ({ id: deal.id, label: deal.title, detail: `${formatMoney(deal.amount, deal.currency)} · ${deal.stage.name}` })));
const contactItems = computed(() => props.contacts.map((contact) => ({ id: contact.id, label: contact.name, detail: contact.job_title })));

const details = computed<RecordDetail[]>(() => [
    { label: t('crm.fields.website'), value: props.company.website, external: props.company.website ?? undefined },
    { label: t('crm.fields.email'), value: props.company.email, external: `mailto:${props.company.email}` },
    { label: t('crm.fields.phone'), value: props.company.phone, external: `tel:${props.company.phone}` },
    { label: t('crm.fields.address'), value: props.company.address },
    { label: t('crm.fields.city'), value: props.company.city },
    { label: t('crm.fields.country'), value: props.company.country },
    { label: t('crm.fields.owner'), value: props.company.owner?.name },
    { label: t('crm.fields.created'), value: formatDate(props.company.created_at) },
]);
</script>

<template>
    <AppLayout :title="company.name" :breadcrumbs="[{ label: t('crm.companies.title'), href: indexUrl }, { label: company.name }]">
        <div class="grid items-start gap-6 xl:grid-cols-3">
            <div class="min-w-0 space-y-6 xl:col-span-2">
                <RecordCard :title="t('crm.companies.details')" :name="company.name" :details="details" :can="can" :delete-label="t('crm.companies.delete')" :delete-url="deleteUrl">
                    <template #form="{ close }">
                        <CompanyForm :record="company" :members="members" :submit-url="updateUrl" @saved="close">
                            <template #actions>
                                <BaseButton variant="ghost" @click="close">{{ t('common.actions.cancel') }}</BaseButton>
                            </template>
                        </CompanyForm>
                    </template>
                </RecordCard>
                <ActivityTimeline
                    :subject="{ type: 'company', id: company.id }"
                    :activities="activities"
                    :types="activityTypes"
                    :members="members"
                    :activities-url="activitiesUrl"
                    :record-url="updateUrl"
                    :can-edit="can.edit"
                />
            </div>
            <div class="min-w-0 space-y-6">
                <RelatedRecords
                    :title="t('crm.contacts.title')"
                    :items="contactItems"
                    :base-url="contactBaseUrl"
                    :all-url="contactsUrl"
                    :new-url="newContactUrl"
                    :new-label="t('crm.contacts.new')"
                    :empty-text="t('crm.contacts.none')"
                    :can-edit="can.edit"
                />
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
