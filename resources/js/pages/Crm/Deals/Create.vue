<script setup lang="ts">
import DealForm from '@headless/components/crm/DealForm.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import type { CrmReference, CrmStage, RecordPreset, SuggestUrls } from '@headless/types/crm';

defineProps<{ members: CrmReference[]; indexUrl: string; storeUrl: string; suggestUrls: SuggestUrls; preset: RecordPreset; stages: CrmStage[]; currency: string }>();

const t = useTrans();
</script>

<template>
    <AppLayout :title="t('crm.deals.new')" :breadcrumbs="[{ label: t('crm.deals.title'), href: indexUrl }, { label: t('crm.deals.new') }]">
        <BaseCard>
            <DealForm :members="members" :submit-url="storeUrl" :suggest-urls="suggestUrls" :preset="preset" :stages="stages" :currency="currency" />
        </BaseCard>
    </AppLayout>
</template>
