<script setup lang="ts">
import CompanyForm from '@headless/components/crm/CompanyForm.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import type { CrmReference } from '@headless/types/crm';

defineProps<{ members: CrmReference[]; indexUrl: string; storeUrl: string }>();

const t = useTrans();
</script>

<template>
    <AppLayout :title="t('crm.companies.new')" :breadcrumbs="[{ label: t('crm.companies.title'), href: indexUrl }, { label: t('crm.companies.new') }]">
        <BaseCard>
            <CompanyForm :members="members" :submit-url="storeUrl" />
        </BaseCard>
    </AppLayout>
</template>
