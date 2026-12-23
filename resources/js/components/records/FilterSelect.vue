<script setup lang="ts">
import { computed } from 'vue';
import BaseSelect from '@headless/components/ui/BaseSelect.vue';
import FormField from '@headless/components/ui/FormField.vue';
import { useTrans } from '@headless/i18n';

const props = defineProps<{ label: string; options: { value: string; label: string }[]; value: string | number | null }>();
const emit = defineEmits<{ change: [value: string | null] }>();

// Select options cannot be empty, so "every value" needs a value of its own.
const ALL = 'all';

const t = useTrans();
const withAll = computed(() => [{ value: ALL, label: t('common.list.all') }, ...props.options]);
</script>

<template>
    <FormField v-slot="{ id }" :label="label">
        <BaseSelect :id="id" :model-value="String(value ?? ALL)" :options="withAll" @update:model-value="(next) => emit('change', next === ALL ? null : next)" />
    </FormField>
</template>
