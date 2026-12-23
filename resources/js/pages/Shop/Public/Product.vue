<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { ChevronLeft } from '@lucide/vue';
import { computed, ref } from 'vue';
import CartLink from '@headless/components/shop/CartLink.vue';
import ProductPicture from '@headless/components/shop/ProductPicture.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseInput from '@headless/components/ui/BaseInput.vue';
import FormField from '@headless/components/ui/FormField.vue';
import { useFormat } from '@headless/composables/useFormat';
import { usePriceLabel } from '@headless/composables/usePriceLabel';
import { useTrans } from '@headless/i18n';
import PublicLayout from '@headless/layouts/PublicLayout.vue';
import type { PublicProduct } from '@headless/types/shop';

const props = defineProps<{ product: PublicProduct; maxQuantity: number; cartCount: number; indexUrl: string; cartUrl: string }>();

const t = useTrans();
const { formatMoney } = useFormat();
const priceLabel = usePriceLabel();
const shown = ref(0);
const onlyVariant = props.product.variants.length === 1 ? props.product.variants[0].id : null;
const form = useForm({ variant_id: onlyVariant, quantity: '1' });

const chosen = computed(() => props.product.variants.find(({ id }) => id === form.variant_id));
const isSoldOut = computed(() => props.product.variants.every(({ in_stock }) => !in_stock));
const price = computed(() => (chosen.value ? formatMoney(chosen.value.price, props.product.currency) : priceLabel(props.product)));

function submit(): void {
    form.post(props.cartUrl, { preserveScroll: true, onSuccess: () => (form.quantity = '1') });
}
</script>

<template>
    <PublicLayout :title="product.name" :heading="false" wide>
        <template #actions><CartLink :href="cartUrl" :count="cartCount" /></template>
        <Link :href="indexUrl" class="mb-6 inline-flex items-center gap-1 text-sm font-medium text-mint-700 hover:text-mint-800"><ChevronLeft class="h-4 w-4" aria-hidden="true" />{{ t('shop.public.back') }}</Link>
        <div class="grid gap-8 md:grid-cols-2">
            <div>
                <ProductPicture :src="product.images[shown] ?? null" :alt="product.name" class="aspect-square" />
                <div v-if="product.images.length > 1" class="mt-3 grid grid-cols-5 gap-2">
                    <button v-for="(image, index) in product.images" :key="image" type="button" :aria-label="t('shop.public.show_image', { number: index + 1 })" :aria-pressed="shown === index" class="rounded-xl" :class="{ 'ring-2 ring-mint-600': shown === index }" @click="shown = index">
                        <ProductPicture :src="image" class="aspect-square" />
                    </button>
                </div>
            </div>
            <div>
                <p v-if="product.category" class="text-sm text-ink-500">{{ product.category }}</p>
                <h1 class="font-display text-3xl font-bold tracking-tight break-words">{{ product.name }}</h1>
                <p class="mt-3 text-xl font-semibold" data-test="price">{{ price }}</p>
                <form class="mt-6 space-y-5" novalidate @submit.prevent="submit">
                    <fieldset v-if="product.variants.length > 1">
                        <legend class="mb-2 text-sm font-medium text-ink-700">{{ t('shop.public.choose_variant') }}</legend>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="variant in product.variants"
                                :key="variant.id"
                                type="button"
                                class="rounded-lg border px-4 py-2 text-sm font-medium transition disabled:cursor-not-allowed disabled:line-through disabled:opacity-40"
                                :class="form.variant_id === variant.id ? 'border-mint-900 bg-mint-900 text-white' : 'border-ink-200 bg-white text-ink-700 enabled:hover:border-mint-400'"
                                :aria-pressed="form.variant_id === variant.id"
                                :disabled="!variant.in_stock"
                                data-test="variant"
                                @click="form.variant_id = variant.id"
                            >
                                {{ variant.name }}
                            </button>
                        </div>
                    </fieldset>
                    <p v-if="isSoldOut" class="font-semibold text-rose-600">{{ t('shop.public.sold_out') }}</p>
                    <div v-else class="flex items-end gap-3">
                        <FormField v-slot="{ id }" :label="t('shop.fields.quantity')">
                            <BaseInput :id="id" v-model="form.quantity" type="number" min="1" :max="maxQuantity" class="w-24" />
                        </FormField>
                        <BaseButton type="submit" :disabled="!form.variant_id" :loading="form.processing" data-test="add-to-cart">{{ t('shop.public.add_to_cart') }}</BaseButton>
                    </div>
                    <p v-if="form.errors.quantity ?? form.errors.variant_id" role="alert" class="text-sm text-rose-600">{{ form.errors.quantity ?? form.errors.variant_id }}</p>
                </form>
                <p v-if="product.description" class="mt-8 break-words whitespace-pre-line text-ink-700">{{ product.description }}</p>
            </div>
        </div>
    </PublicLayout>
</template>
