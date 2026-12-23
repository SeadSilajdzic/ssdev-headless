<script setup lang="ts">
import { Plus, X } from '@lucide/vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseIconButton from '@headless/components/ui/BaseIconButton.vue';
import BaseInput from '@headless/components/ui/BaseInput.vue';
import FormField from '@headless/components/ui/FormField.vue';
import { useTrans } from '@headless/i18n';
import type { VariantFields } from '@headless/support/variants';
import { emptyVariant } from '@headless/support/variants';

// Keyed like the server's messages: "variants.2.price".
defineProps<{ errors: Record<string, string | undefined>; currency: string; disabled?: boolean }>();

const model = defineModel<VariantFields[]>({ required: true });
const t = useTrans();

function change(index: number, changes: Partial<VariantFields>): void {
    model.value = model.value.map((variant, position) => (position === index ? { ...variant, ...changes } : variant));
}
</script>

<template>
    <div class="space-y-4">
        <div v-for="(variant, index) in model" :key="index" class="flex items-start gap-2 border-b border-ink-100 pb-4" data-test="variant">
            <div class="grid flex-1 grid-cols-2 gap-3 lg:grid-cols-4">
                <FormField v-if="model.length > 1 || variant.name" v-slot="{ id, describedBy, invalid }" :label="t('shop.fields.variant')" :error="errors[`variants.${index}.name`]" required>
                    <BaseInput :id="id" :model-value="variant.name" autocomplete="off" :disabled="disabled" :invalid="invalid" :aria-describedby="describedBy" @update:model-value="(name) => change(index, { name })" />
                </FormField>
                <FormField v-slot="{ id, describedBy, invalid }" :label="t('shop.fields.price', { currency })" :error="errors[`variants.${index}.price`]" required>
                    <BaseInput :id="id" :model-value="variant.price" inputmode="decimal" autocomplete="off" :disabled="disabled" :invalid="invalid" :aria-describedby="describedBy" @update:model-value="(price) => change(index, { price })" />
                </FormField>
                <FormField v-slot="{ id, describedBy, invalid }" :label="t('shop.fields.stock')" :error="errors[`variants.${index}.stock`]">
                    <BaseInput :id="id" :model-value="variant.stock" inputmode="numeric" autocomplete="off" :disabled="disabled" :invalid="invalid" :aria-describedby="describedBy" @update:model-value="(stock) => change(index, { stock })" />
                </FormField>
                <FormField v-slot="{ id, describedBy, invalid }" :label="t('shop.fields.sku')" :error="errors[`variants.${index}.sku`]">
                    <BaseInput :id="id" :model-value="variant.sku" autocomplete="off" :disabled="disabled" :invalid="invalid" :aria-describedby="describedBy" @update:model-value="(sku) => change(index, { sku })" />
                </FormField>
            </div>
            <BaseIconButton v-if="model.length > 1 && !disabled" class="mt-6" :label="t('shop.products.remove_variant', { number: index + 1 })" @click="model = model.filter((_, position) => position !== index)">
                <X class="h-4 w-4" aria-hidden="true" />
            </BaseIconButton>
        </div>
        <p v-if="errors.variants" role="alert" class="text-xs text-rose-600">{{ errors.variants }}</p>
        <BaseButton v-if="!disabled" variant="ghost" size="sm" data-test="add-variant" @click="model = [...model, emptyVariant()]"><Plus class="h-4 w-4" aria-hidden="true" />{{ t('shop.products.add_variant') }}</BaseButton>
    </div>
</template>
