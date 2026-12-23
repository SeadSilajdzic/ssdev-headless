<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ExternalLink } from '@lucide/vue';
import { computed, nextTick } from 'vue';
import DeleteButton from '@headless/components/records/DeleteButton.vue';
import ProductImages from '@headless/components/shop/ProductImages.vue';
import VariantEditor from '@headless/components/shop/VariantEditor.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import BaseInput from '@headless/components/ui/BaseInput.vue';
import BaseSelect from '@headless/components/ui/BaseSelect.vue';
import BaseSwitch from '@headless/components/ui/BaseSwitch.vue';
import BaseTextarea from '@headless/components/ui/BaseTextarea.vue';
import FormField from '@headless/components/ui/FormField.vue';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import { emptyVariant, variantFields, variantPayload } from '@headless/support/variants';
import type { Reference } from '@headless/types/records';
import type { ShopProduct } from '@headless/types/shop';

const props = defineProps<{
    product: ShopProduct | null;
    categories: Reference[];
    currency: string;
    images: { accept: string[]; maxKilobytes: number; max: number };
    can: { edit: boolean };
    indexUrl: string;
    submitUrl: string;
    imagesUrl: string | null;
    publicUrl: string | null;
}>();

// Select options cannot be empty, so "no category" needs a value of its own.
const NO_CATEGORY = 'none';

const t = useTrans();
const title = computed(() => props.product?.name ?? t('shop.products.new'));
const categoryOptions = computed(() => [{ value: NO_CATEGORY, label: t('shop.fields.no_category') }, ...props.categories.map(({ id, name }) => ({ value: String(id), label: name }))]);

const fieldsOf = (product: ShopProduct | null) => ({
    name: product?.name ?? '',
    slug: product?.slug ?? '',
    category_id: String(product?.category?.id ?? NO_CATEGORY),
    description: product?.description ?? '',
    is_active: product?.is_active ?? true,
    variants: product?.variants.map(variantFields) ?? [emptyVariant()],
});
const form = useForm(fieldsOf(props.product));

function submit(): void {
    form.transform((fields) => ({ ...fields, category_id: fields.category_id === NO_CATEGORY ? null : fields.category_id, variants: fields.variants.map(variantPayload) }) as unknown as typeof fields);
    form.submit(props.product ? 'put' : 'post', props.submitUrl, {
        preserveScroll: true,
        // Saved variants come back with their id and the current stock, which the next save needs.
        onSuccess: () =>
            nextTick(() => {
                form.defaults(fieldsOf(props.product));
                form.reset();
            }),
    });
}
</script>

<template>
    <AppLayout :title="title" :breadcrumbs="[{ label: t('shop.products.title'), href: indexUrl }, { label: title }]">
        <template #actions>
            <div class="flex flex-wrap gap-2">
                <a v-if="publicUrl" :href="publicUrl" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-mint-700 hover:text-mint-800">
                    <ExternalLink class="h-4 w-4" aria-hidden="true" />{{ t('shop.products.open_product') }}
                </a>
                <DeleteButton v-if="product && can.edit" :url="submitUrl" :label="t('shop.products.delete')" :title="t('shop.products.delete_title', { name: product.name })" :description="t('shop.products.delete_description')" />
            </div>
        </template>
        <div class="space-y-6">
            <form class="space-y-6" novalidate @submit.prevent="submit">
                <BaseCard :title="t('shop.products.details')">
                    <fieldset :disabled="!can.edit" class="max-w-xl space-y-5">
                        <FormField v-slot="{ id, describedBy, invalid }" :label="t('shop.fields.name')" :error="form.errors.name" required>
                            <BaseInput :id="id" v-model="form.name" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
                        </FormField>
                        <FormField v-slot="{ id, describedBy, invalid }" :label="t('shop.fields.category')" :error="form.errors.category_id">
                            <BaseSelect :id="id" v-model="form.category_id" :options="categoryOptions" :invalid="invalid" :aria-describedby="describedBy" />
                        </FormField>
                        <FormField v-slot="{ id, describedBy, invalid }" :label="t('shop.fields.description')" :error="form.errors.description">
                            <BaseTextarea :id="id" v-model="form.description" :invalid="invalid" :aria-describedby="describedBy" />
                        </FormField>
                        <FormField v-slot="{ id, describedBy, invalid }" :label="t('shop.fields.slug')" :error="form.errors.slug" :hint="t('shop.fields.slug_hint')">
                            <BaseInput :id="id" v-model="form.slug" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
                        </FormField>
                        <BaseSwitch v-model="form.is_active" :label="t('shop.fields.is_active')" />
                    </fieldset>
                </BaseCard>
                <BaseCard :title="t('shop.products.variants')" :description="t('shop.products.variants_hint')">
                    <VariantEditor v-model="form.variants" :errors="form.errors as Record<string, string | undefined>" :currency="currency" :disabled="!can.edit" />
                </BaseCard>
                <BaseButton v-if="can.edit" type="submit" :loading="form.processing" data-test="save">{{ t('common.actions.save') }}</BaseButton>
            </form>
            <BaseCard :title="t('shop.products.images')">
                <ProductImages v-if="product && imagesUrl" :images="product.images" :name="product.name" :url="imagesUrl" v-bind="images" :disabled="!can.edit" />
                <p v-else class="text-sm text-ink-500">{{ t('shop.products.images_later') }}</p>
            </BaseCard>
        </div>
    </AppLayout>
</template>
