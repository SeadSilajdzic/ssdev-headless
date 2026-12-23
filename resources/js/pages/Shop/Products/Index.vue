<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ExternalLink, Package, Plus } from '@lucide/vue';
import { computed } from 'vue';
import FilterBar from '@headless/components/records/FilterBar.vue';
import FilterSelect from '@headless/components/records/FilterSelect.vue';
import ProductPicture from '@headless/components/shop/ProductPicture.vue';
import BaseBadge from '@headless/components/ui/BaseBadge.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import BasePagination from '@headless/components/ui/BasePagination.vue';
import BaseTable, { type TableColumn } from '@headless/components/ui/BaseTable.vue';
import EmptyState from '@headless/components/ui/EmptyState.vue';
import { useListFilters, type ListFilters } from '@headless/composables/useListFilters';
import { usePriceLabel } from '@headless/composables/usePriceLabel';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import type { Paginated, Reference } from '@headless/types/records';
import type { ShopProduct } from '@headless/types/shop';

const props = defineProps<{ products: Paginated<ShopProduct>; filters: ListFilters; categories: Reference[]; can: { edit: boolean }; indexUrl: string; createUrl: string; publicUrl: string | null }>();

const SOLD_OUT = 'sold_out';

const t = useTrans();
const priceLabel = usePriceLabel();
const { search, sort, hasFilters, visit, clear, pageUrl } = useListFilters(
    () => props.filters,
    () => props.indexUrl,
);

const columns = computed<TableColumn[]>(() => [
    { key: 'name', label: t('shop.fields.name'), sortable: true },
    { key: 'category', label: t('shop.fields.category') },
    { key: 'price', label: t('shop.fields.price', { currency: props.products.data[0]?.currency ?? '' }) },
    { key: 'stock', label: t('shop.fields.stock') },
]);
const categoryOptions = computed(() => props.categories.map(({ id, name }) => ({ value: String(id), label: name })));

// BaseTable hands rows back untyped.
const asProduct = (row: Record<string, unknown>): ShopProduct => row as unknown as ShopProduct;
const isSoldOut = (product: ShopProduct): boolean => product.variants.some(({ stock }) => stock === 0);

function stockLabel({ variants }: ShopProduct): string {
    const counted = variants.filter(({ stock }) => stock !== null);

    return counted.length === 0 ? t('shop.products.unlimited') : String(counted.reduce((sum, { stock }) => sum + (stock ?? 0), 0));
}
</script>

<template>
    <AppLayout :title="t('shop.products.title')">
        <template #actions>
            <div class="flex flex-wrap items-center gap-2">
                <a v-if="publicUrl" :href="publicUrl" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-mint-700 hover:text-mint-800">
                    <ExternalLink class="h-4 w-4" aria-hidden="true" />{{ t('shop.products.open') }}
                </a>
                <BaseButton v-if="can.edit" :href="createUrl" data-test="new-record"><Plus class="h-4 w-4" aria-hidden="true" />{{ t('shop.products.new') }}</BaseButton>
            </div>
        </template>

        <BaseCard :title="t('shop.products.title')" :description="t('shop.products.subtitle')">
            <FilterBar v-model:search="search" :placeholder="t('shop.products.search')" :has-filters="hasFilters" @clear="clear">
                <FilterSelect :label="t('shop.fields.category')" :options="categoryOptions" :value="filters.category" @change="(category) => visit({ category })" />
                <FilterSelect :label="t('shop.products.stock_filter')" :options="[{ value: SOLD_OUT, label: t('shop.products.sold_out') }]" :value="filters.stock" @change="(stock) => visit({ stock })" />
            </FilterBar>
            <BaseTable :columns="columns" :rows="products.data as unknown as Record<string, unknown>[]" :sort="sort" @update:sort="(next) => visit({ sort: next.key, direction: next.direction })">
                <template #cell-name="{ row }">
                    <div class="flex items-center gap-3">
                        <ProductPicture :src="asProduct(row).images[0]?.url ?? null" class="h-10 w-10 shrink-0" />
                        <Link :href="`${indexUrl}/${row.id}`" class="font-semibold text-ink-900 hover:text-mint-700" data-test="open-record">{{ row.name }}</Link>
                        <BaseBadge v-if="!asProduct(row).is_active" color="ink">{{ t('shop.products.hidden') }}</BaseBadge>
                    </div>
                </template>
                <template #cell-category="{ row }">{{ asProduct(row).category?.name }}</template>
                <template #cell-price="{ row }">{{ priceLabel(asProduct(row)) }}</template>
                <template #cell-stock="{ row }">
                    {{ stockLabel(asProduct(row)) }}
                    <BaseBadge v-if="isSoldOut(asProduct(row))" color="amber" class="ml-1">{{ t('shop.products.sold_out') }}</BaseBadge>
                </template>
                <template #empty>
                    <EmptyState :icon="Package" :title="t('common.list.empty_title')" :description="t('common.list.empty_description')" />
                </template>
            </BaseTable>
            <BasePagination
                v-if="products.meta.last_page > 1"
                class="mt-4"
                :current-page="products.meta.current_page"
                :last-page="products.meta.last_page"
                :from="products.meta.from"
                :to="products.meta.to"
                :total="products.meta.total"
                :url="pageUrl"
            />
        </BaseCard>
    </AppLayout>
</template>
