<script setup lang="ts">
import { computed } from 'vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseInput from '@headless/components/ui/BaseInput.vue';
import BaseSelect from '@headless/components/ui/BaseSelect.vue';
import FormField from '@headless/components/ui/FormField.vue';
import { useTrans } from '@headless/i18n';
import type { CrmReference } from '@headless/types/crm';

const props = defineProps<{ members: CrmReference[]; owner: string | number | null; placeholder: string; hasFilters: boolean }>();
const emit = defineEmits<{ owner: [value: string | null]; clear: [] }>();

// Select options cannot be empty, so "every value" needs a value of its own.
const ALL = 'all';
const ME = 'me';

const search = defineModel<string>('search', { required: true });
const t = useTrans();

const ownerOptions = computed(() => [
    { value: ALL, label: t('crm.filters.all') },
    { value: ME, label: t('crm.filters.mine') },
    ...props.members.map((member) => ({ value: String(member.id), label: member.name })),
]);
</script>

<template>
    <div class="mb-4 space-y-3">
        <div class="grid gap-3 sm:grid-cols-4">
            <FormField v-slot="{ id }" class="sm:col-span-2" :label="t('crm.filters.search')">
                <BaseInput :id="id" v-model="search" type="search" :placeholder="placeholder" />
            </FormField>
            <FormField v-slot="{ id }" :label="t('crm.filters.owner')">
                <BaseSelect :id="id" :model-value="String(owner ?? ALL)" :options="ownerOptions" @update:model-value="(value) => emit('owner', value === ALL ? null : value)" />
            </FormField>
            <slot />
        </div>
        <BaseButton v-if="hasFilters" variant="ghost" size="sm" data-test="clear-filters" @click="emit('clear')">{{ t('crm.filters.clear') }}</BaseButton>
    </div>
</template>
