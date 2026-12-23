<script setup lang="ts">
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseInput from '@headless/components/ui/BaseInput.vue';
import FormField from '@headless/components/ui/FormField.vue';
import { useTrans } from '@headless/i18n';

defineProps<{ placeholder: string; hasFilters: boolean }>();
const emit = defineEmits<{ clear: [] }>();

const search = defineModel<string>('search', { required: true });
const t = useTrans();
</script>

<template>
    <div class="mb-4 space-y-3">
        <div class="grid gap-3 sm:grid-cols-4">
            <FormField v-slot="{ id }" class="sm:col-span-2" :label="t('common.list.search')">
                <BaseInput :id="id" v-model="search" type="search" :placeholder="placeholder" />
            </FormField>
            <slot />
        </div>
        <BaseButton v-if="hasFilters" variant="ghost" size="sm" data-test="clear-filters" @click="emit('clear')">{{ t('common.list.clear') }}</BaseButton>
    </div>
</template>
