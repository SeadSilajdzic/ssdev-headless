<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import MemberSelect from '@headless/components/crm/MemberSelect.vue';
import RecordPicker from '@headless/components/crm/RecordPicker.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseInput from '@headless/components/ui/BaseInput.vue';
import BaseSelect from '@headless/components/ui/BaseSelect.vue';
import FormField from '@headless/components/ui/FormField.vue';
import { useTrans } from '@headless/i18n';
import type { CrmDeal, CrmReference, CrmStage, RecordPreset, SuggestUrls } from '@headless/types/crm';

const props = defineProps<{ record?: CrmDeal; members: CrmReference[]; submitUrl: string; suggestUrls: SuggestUrls; currency: string; stages?: CrmStage[]; preset?: RecordPreset }>();
const emit = defineEmits<{ saved: [] }>();

const t = useTrans();
const page = usePage();
const stageOptions = computed(() => (props.stages ?? []).map((stage) => ({ value: String(stage.id), label: stage.name })));
const form = useForm({
    title: props.record?.title ?? '',
    amount: props.record?.amount ?? '',
    expected_close_on: props.record?.expected_close_on ?? '',
    stage_id: String(props.stages?.find((stage) => stage.type === 'open')?.id ?? ''),
    contact: props.record ? props.record.contact : (props.preset?.contact ?? null),
    company: props.record ? props.record.company : (props.preset?.company ?? null),
    owner_id: props.record ? (props.record.owner?.id ?? null) : (page.props.auth.user?.id ?? null),
});

// Pickers hold a whole record, while the server validates its ID.
const errors = computed(() => form.errors as Record<string, string | undefined>);

function submit(): void {
    form.transform(({ contact, company, stage_id, ...fields }) => ({
        ...fields,
        contact_id: contact?.id ?? null,
        company_id: company?.id ?? null,
        // An existing deal changes its stage by being moved.
        ...(props.record ? {} : { stage_id }),
    }));
    form.submit(props.record ? 'put' : 'post', props.submitUrl, { preserveScroll: true, onSuccess: () => emit('saved') });
}
</script>

<template>
    <form class="max-w-xl space-y-5" novalidate @submit.prevent="submit">
        <FormField v-slot="{ id, describedBy, invalid }" :label="t('crm.fields.title')" :error="form.errors.title" required>
            <BaseInput :id="id" v-model="form.title" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
        </FormField>
        <FormField v-slot="{ id, describedBy, invalid }" :label="t('crm.fields.amount', { currency })" :error="form.errors.amount">
            <BaseInput :id="id" v-model="form.amount" inputmode="decimal" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
        </FormField>
        <FormField v-if="!record" v-slot="{ id, describedBy, invalid }" :label="t('crm.fields.stage')" :error="form.errors.stage_id">
            <BaseSelect :id="id" v-model="form.stage_id" :options="stageOptions" :invalid="invalid" :aria-describedby="describedBy" />
        </FormField>
        <FormField v-slot="{ id, describedBy, invalid }" :label="t('crm.fields.expected_close_on')" :error="form.errors.expected_close_on">
            <BaseInput :id="id" v-model="form.expected_close_on" type="date" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
        </FormField>
        <FormField v-slot="{ id, describedBy, invalid }" :label="t('crm.fields.contact')" :error="errors.contact_id">
            <RecordPicker :id="id" v-model="form.contact" :url="suggestUrls.contact" :invalid="invalid" :aria-describedby="describedBy" />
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
