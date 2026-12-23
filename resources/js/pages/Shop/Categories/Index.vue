<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Tag } from '@lucide/vue';
import { ref } from 'vue';
import DeleteButton from '@headless/components/records/DeleteButton.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import BaseInput from '@headless/components/ui/BaseInput.vue';
import BaseTable from '@headless/components/ui/BaseTable.vue';
import EmptyState from '@headless/components/ui/EmptyState.vue';
import FormField from '@headless/components/ui/FormField.vue';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import type { ShopCategory } from '@headless/types/shop';

const props = defineProps<{ categories: ShopCategory[]; indexUrl: string }>();

const t = useTrans();
const editing = ref<ShopCategory | null>(null);
const form = useForm({ name: '' });

function edit(category: ShopCategory | null): void {
    editing.value = category;
    form.name = category?.name ?? '';
    form.clearErrors();
}

function submit(): void {
    form.submit(editing.value ? 'put' : 'post', editing.value ? `${props.indexUrl}/${editing.value.id}` : props.indexUrl, { preserveScroll: true, onSuccess: () => edit(null) });
}

// BaseTable hands rows back untyped.
const asCategory = (row: Record<string, unknown>): ShopCategory => row as unknown as ShopCategory;
</script>

<template>
    <AppLayout :title="t('shop.categories.title')">
        <div class="space-y-6">
            <BaseCard :title="editing ? t('shop.categories.rename') : t('shop.categories.add')">
                <form class="max-w-xl space-y-5" novalidate @submit.prevent="submit">
                    <FormField v-slot="{ id, describedBy, invalid }" :label="t('shop.fields.name')" :error="form.errors.name" required>
                        <BaseInput :id="id" v-model="form.name" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
                    </FormField>
                    <div class="flex gap-2">
                        <BaseButton type="submit" :loading="form.processing">{{ t('common.actions.save') }}</BaseButton>
                        <BaseButton v-if="editing" variant="ghost" @click="edit(null)">{{ t('common.actions.cancel') }}</BaseButton>
                    </div>
                </form>
            </BaseCard>
            <BaseCard :title="t('shop.categories.title')" :description="t('shop.categories.subtitle')">
                <BaseTable
                    :columns="[
                        { key: 'name', label: t('shop.fields.name') },
                        { key: 'products_count', label: t('shop.fields.products_count') },
                        { key: 'actions', label: '' },
                    ]"
                    :rows="categories as unknown as Record<string, unknown>[]"
                >
                    <template #cell-actions="{ row }">
                        <div class="flex justify-end gap-2">
                            <BaseButton variant="link" size="sm" data-test="edit-record" @click="edit(asCategory(row))">{{ t('shop.categories.rename') }}</BaseButton>
                            <DeleteButton
                                :url="`${indexUrl}/${row.id}`"
                                variant="link"
                                size="sm"
                                :label="t('shop.categories.delete')"
                                :title="t('shop.categories.delete_title', { name: asCategory(row).name })"
                                :description="t('shop.categories.delete_description')"
                            />
                        </div>
                    </template>
                    <template #empty><EmptyState :icon="Tag" :title="t('shop.categories.empty_title')" :description="t('shop.categories.empty_description')" /></template>
                </BaseTable>
            </BaseCard>
        </div>
    </AppLayout>
</template>
