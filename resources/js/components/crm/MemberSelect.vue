<script setup lang="ts">
import { computed } from 'vue';
import BaseSelect from '@headless/components/ui/BaseSelect.vue';
import { useTrans } from '@headless/i18n';
import type { CrmReference } from '@headless/types/crm';

const props = defineProps<{ members: CrmReference[]; current?: CrmReference | null; invalid?: boolean }>();

// Select options cannot be empty, so "nobody" needs a value of its own.
const NOBODY = 'nobody';

const model = defineModel<number | null>({ default: null });
const t = useTrans();

const options = computed(() => {
    const isListed = !props.current || props.members.some((member) => member.id === props.current?.id);
    // Someone who lost access to the CRM may keep what they have.
    const members = isListed ? props.members : [props.current as CrmReference, ...props.members];

    return [{ value: NOBODY, label: t('crm.fields.nobody') }, ...members.map((member) => ({ value: String(member.id), label: member.name }))];
});
</script>

<template>
    <BaseSelect
        :options="options"
        :invalid="invalid"
        :model-value="model === null ? NOBODY : String(model)"
        @update:model-value="(value) => (model = value === NOBODY || value === null ? null : Number(value))"
    />
</template>
