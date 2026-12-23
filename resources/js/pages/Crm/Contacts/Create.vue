<script setup lang="ts">
import ContactForm from '@headless/components/crm/ContactForm.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import type { CrmReference, RecordPreset, SuggestUrls } from '@headless/types/crm';

defineProps<{ members: CrmReference[]; indexUrl: string; storeUrl: string; suggestUrls: SuggestUrls; preset: RecordPreset }>();

const t = useTrans();
</script>

<template>
    <AppLayout :title="t('crm.contacts.new')" :breadcrumbs="[{ label: t('crm.contacts.title'), href: indexUrl }, { label: t('crm.contacts.new') }]">
        <BaseCard>
            <ContactForm :members="members" :submit-url="storeUrl" :suggest-urls="suggestUrls" :preset="preset" />
        </BaseCard>
    </AppLayout>
</template>
