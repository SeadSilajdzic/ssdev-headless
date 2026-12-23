<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Package } from '@lucide/vue';
import { computed } from 'vue';
import FilterSelect from '@headless/components/records/FilterSelect.vue';
import CartLink from '@headless/components/shop/CartLink.vue';
import ProductPicture from '@headless/components/shop/ProductPicture.vue';
import BaseInput from '@headless/components/ui/BaseInput.vue';
import BasePagination from '@headless/components/ui/BasePagination.vue';
import BaseSelect from '@headless/components/ui/BaseSelect.vue';
import EmptyState from '@headless/components/ui/EmptyState.vue';
import FormField from '@headless/components/ui/FormField.vue';
import { useListFilters, type ListFilters } from '@headless/composables/useListFilters';
import { usePriceLabel } from '@headless/composables/usePriceLabel';
import { useTrans } from '@headless/i18n';
import PublicLayout from '@headless/layouts/PublicLayout.vue';
import type { Paginated } from '@headless/types/records';
import type { PublicProduct } from '@headless/types/shop';

const props = defineProps<{ products: Paginated<PublicProduct>; filters: ListFilters; categories: { name: string; slug: string }[]; cartCount: number; indexUrl: string; cartUrl: string }>();

const t = useTrans();
const priceLabel = usePriceLabel();
const { search, visit, pageUrl } = useListFilters(
    () => props.filters,
    () => props.indexUrl,
);

const sortOptions = computed(() => [
    { value: 'created_at-desc', label: t('shop.public.sort_newest') },
    { value: 'name-asc', label: t('shop.public.sort_name') },
    { value: 'price-asc', label: t('shop.public.sort_price_asc') },
    { value: 'price-desc', label: t('shop.public.sort_price_desc') },
]);
const chosenSort = computed(() => (props.filters.sort ? `${props.filters.sort}-${props.filters.direction ?? 'asc'}` : 'created_at-desc'));
const categoryOptions = computed(() => props.categories.map(({ name, slug }) => ({ value: slug, label: name })));

function changeSort(value: string | null): void {
    const [sort, direction] = (value ?? 'created_at-desc').split('-');
    visit({ sort, direction });
}
</script>

<template>
    <PublicLayout :title="t('shop.public.title')" wide>
        <template #actions><CartLink :href="cartUrl" :count="cartCount" /></template>
        <div class="mb-8 grid gap-3 sm:grid-cols-4">
            <FormField v-slot="{ id }" class="sm:col-span-2" :label="t('common.list.search')">
                <BaseInput :id="id" v-model="search" type="search" :placeholder="t('shop.public.search')" />
            </FormField>
            <FilterSelect v-if="categories.length > 0" :label="t('shop.public.category')" :options="categoryOptions" :value="filters.category" @change="(category) => visit({ category })" />
            <FormField v-slot="{ id }" :label="t('shop.public.sort')">
                <BaseSelect :id="id" :model-value="chosenSort" :options="sortOptions" @update:model-value="changeSort" />
            </FormField>
        </div>
        <EmptyState v-if="products.data.length === 0" :icon="Package" :title="t('shop.public.none_title')" :description="t('shop.public.none_description')" />
        <ul v-else class="grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
            <li v-for="product in products.data" :key="product.slug" data-test="product">
                <Link :href="`${indexUrl}/products/${product.slug}`" class="group block rounded-card border border-ink-100 bg-white p-3 shadow-card transition hover:border-mint-400">
                    <ProductPicture :src="product.images[0] ?? null" class="aspect-square" />
                    <span class="mt-3 block font-semibold break-words group-hover:text-mint-700">{{ product.name }}</span>
                    <span class="mt-1 block text-sm text-ink-600">{{ priceLabel(product) }}</span>
                    <span v-if="product.variants.every((variant) => !variant.in_stock)" class="mt-1 block text-xs font-semibold text-rose-600">{{ t('shop.public.sold_out') }}</span>
                </Link>
            </li>
        </ul>
        <BasePagination
            v-if="products.meta.last_page > 1"
            class="mt-8"
            :current-page="products.meta.current_page"
            :last-page="products.meta.last_page"
            :from="products.meta.from"
            :to="products.meta.to"
            :total="products.meta.total"
            :url="pageUrl"
        />
    </PublicLayout>
</template>
