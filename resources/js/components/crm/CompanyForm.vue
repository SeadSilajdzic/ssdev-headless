<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import MemberSelect from '@headless/components/crm/MemberSelect.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseInput from '@headless/components/ui/BaseInput.vue';
import FormField from '@headless/components/ui/FormField.vue';
import { useTrans } from '@headless/i18n';
import type { CrmCompany, CrmReference } from '@headless/types/crm';

const props = defineProps<{ record?: CrmCompany; members: CrmReference[]; submitUrl: string }>();
const emit = defineEmits<{ saved: [] }>();

const t = useTrans();
const page = usePage();
const form = useForm({
    name: props.record?.name ?? '',
    website: props.record?.website ?? '',
    email: props.record?.email ?? '',
    phone: props.record?.phone ?? '',
    address: props.record?.address ?? '',
    city: props.record?.city ?? '',
    country: props.record?.country ?? '',
    owner_id: props.record ? (props.record.owner?.id ?? null) : (page.props.auth.user?.id ?? null),
});

function submit(): void {
    form.submit(props.record ? 'put' : 'post', props.submitUrl, { preserveScroll: true, onSuccess: () => emit('saved') });
}
</script>

<template>
    <form class="max-w-xl space-y-5" novalidate @submit.prevent="submit">
        <FormField v-slot="{ id, describedBy, invalid }" :label="t('crm.fields.name')" :error="form.errors.name" required>
            <BaseInput :id="id" v-model="form.name" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
        </FormField>
        <FormField v-slot="{ id, describedBy, invalid }" :label="t('crm.fields.website')" :hint="t('crm.fields.website_hint')" :error="form.errors.website">
            <BaseInput :id="id" v-model="form.website" type="url" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
        </FormField>
        <FormField v-slot="{ id, describedBy, invalid }" :label="t('crm.fields.email')" :error="form.errors.email">
            <BaseInput :id="id" v-model="form.email" type="email" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
        </FormField>
        <FormField v-slot="{ id, describedBy, invalid }" :label="t('crm.fields.phone')" :error="form.errors.phone">
            <BaseInput :id="id" v-model="form.phone" type="tel" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
        </FormField>
        <FormField v-slot="{ id, describedBy, invalid }" :label="t('crm.fields.address')" :error="form.errors.address">
            <BaseInput :id="id" v-model="form.address" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
        </FormField>
        <FormField v-slot="{ id, describedBy, invalid }" :label="t('crm.fields.city')" :error="form.errors.city">
            <BaseInput :id="id" v-model="form.city" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
        </FormField>
        <FormField v-slot="{ id, describedBy, invalid }" :label="t('crm.fields.country')" :error="form.errors.country">
            <BaseInput :id="id" v-model="form.country" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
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
