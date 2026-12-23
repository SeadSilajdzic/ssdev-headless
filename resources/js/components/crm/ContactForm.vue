<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import MemberSelect from '@headless/components/crm/MemberSelect.vue';
import RecordPicker from '@headless/components/crm/RecordPicker.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseInput from '@headless/components/ui/BaseInput.vue';
import FormField from '@headless/components/ui/FormField.vue';
import { useTrans } from '@headless/i18n';
import type { CrmContact, CrmReference, RecordPreset, SuggestUrls } from '@headless/types/crm';

const props = defineProps<{ record?: CrmContact; members: CrmReference[]; submitUrl: string; suggestUrls: SuggestUrls; preset?: RecordPreset }>();
const emit = defineEmits<{ saved: [] }>();

const t = useTrans();
const page = usePage();
const form = useForm({
    name: props.record?.name ?? '',
    email: props.record?.email ?? '',
    phone: props.record?.phone ?? '',
    job_title: props.record?.job_title ?? '',
    company: props.record ? props.record.company : (props.preset?.company ?? null),
    owner_id: props.record ? (props.record.owner?.id ?? null) : (page.props.auth.user?.id ?? null),
});

// Pickers hold a whole record, while the server validates its ID.
const errors = computed(() => form.errors as Record<string, string | undefined>);

function submit(): void {
    form.transform(({ company, ...fields }) => ({ ...fields, company_id: company?.id ?? null }));
    form.submit(props.record ? 'put' : 'post', props.submitUrl, { preserveScroll: true, onSuccess: () => emit('saved') });
}
</script>

<template>
    <form class="max-w-xl space-y-5" novalidate @submit.prevent="submit">
        <FormField v-slot="{ id, describedBy, invalid }" :label="t('crm.fields.name')" :error="form.errors.name" required>
            <BaseInput :id="id" v-model="form.name" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
        </FormField>
        <FormField v-slot="{ id, describedBy, invalid }" :label="t('crm.fields.email')" :error="form.errors.email">
            <BaseInput :id="id" v-model="form.email" type="email" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
        </FormField>
        <FormField v-slot="{ id, describedBy, invalid }" :label="t('crm.fields.phone')" :error="form.errors.phone">
            <BaseInput :id="id" v-model="form.phone" type="tel" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
        </FormField>
        <FormField v-slot="{ id, describedBy, invalid }" :label="t('crm.fields.job_title')" :error="form.errors.job_title">
            <BaseInput :id="id" v-model="form.job_title" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
        </FormField>
        <FormField v-slot="{ id, describedBy, invalid }" :label="t('crm.fields.company')" :error="errors.company_id">
            <RecordPicker :id="id" v-model="form.company" :url="suggestUrls.company" :invalid="invalid" :aria-describedby="describedBy" />
        </FormField>
        <FormField v-slot="{ id, describedBy, invalid }" :label="t('crm.fields.owner')" :error="form.errors.owner_id">
            <MemberSelect :id="id" v-model="form.owner_id" :members="members" :current="record?.owner" :invalid="invalid" :aria-describedby="describedBy" />
        </FormField>

        <div class="flex gap-2">
            <BaseButton type="submit" :loading="form.processing">{{ t('crm.actions.save') }}</BaseButton>
            <slot name="actions" />
        </div>
    </form>
</template>
