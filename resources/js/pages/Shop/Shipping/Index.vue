<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Truck } from '@lucide/vue';
import { ref } from 'vue';
import DeleteButton from '@headless/components/records/DeleteButton.vue';
import BaseBadge from '@headless/components/ui/BaseBadge.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import BaseInput from '@headless/components/ui/BaseInput.vue';
import BaseSwitch from '@headless/components/ui/BaseSwitch.vue';
import BaseTable from '@headless/components/ui/BaseTable.vue';
import EmptyState from '@headless/components/ui/EmptyState.vue';
import FormField from '@headless/components/ui/FormField.vue';
import { useFormat } from '@headless/composables/useFormat';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import type { ShippingMethod } from '@headless/types/shop';

const props = defineProps<{ methods: ShippingMethod[]; currency: string; indexUrl: string }>();

const t = useTrans();
const { formatMoney } = useFormat();
const editing = ref<ShippingMethod | null>(null);
const fieldsOf = (method: ShippingMethod | null) => ({ name: method?.name ?? '', price: method?.price ?? '', free_from: method?.free_from ?? '', is_active: method?.is_active ?? true });
const form = useForm(fieldsOf(null));

function edit(method: ShippingMethod | null): void {
    editing.value = method;
    Object.assign(form, fieldsOf(method));
    form.clearErrors();
}

function submit(): void {
    form.submit(editing.value ? 'put' : 'post', editing.value ? `${props.indexUrl}/${editing.value.id}` : props.indexUrl, { preserveScroll: true, onSuccess: () => edit(null) });
}

// BaseTable hands rows back untyped.
const asMethod = (row: Record<string, unknown>): ShippingMethod => row as unknown as ShippingMethod;
</script>

<template>
    <AppLayout :title="t('shop.shipping.title')">
        <div class="space-y-6">
            <BaseCard :title="editing ? t('shop.shipping.edit') : t('shop.shipping.add')">
                <form class="max-w-xl space-y-5" novalidate @submit.prevent="submit">
                    <FormField v-slot="{ id, describedBy, invalid }" :label="t('shop.fields.name')" :error="form.errors.name" required>
                        <BaseInput :id="id" v-model="form.name" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
                    </FormField>
                    <FormField v-slot="{ id, describedBy, invalid }" :label="t('shop.fields.price', { currency })" :error="form.errors.price" required>
                        <BaseInput :id="id" v-model="form.price" inputmode="decimal" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
                    </FormField>
                    <FormField v-slot="{ id, describedBy, invalid }" :label="t('shop.fields.free_from', { currency })" :error="form.errors.free_from" :hint="t('shop.fields.free_from_hint')">
                        <BaseInput :id="id" v-model="form.free_from" inputmode="decimal" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
                    </FormField>
                    <BaseSwitch v-model="form.is_active" :label="t('shop.fields.is_offered')" />
                    <div class="flex gap-2">
                        <BaseButton type="submit" :loading="form.processing">{{ t('common.actions.save') }}</BaseButton>
                        <BaseButton v-if="editing" variant="ghost" @click="edit(null)">{{ t('common.actions.cancel') }}</BaseButton>
                    </div>
                </form>
            </BaseCard>
            <BaseCard :title="t('shop.shipping.title')" :description="t('shop.shipping.subtitle')">
                <BaseTable
                    :columns="[
                        { key: 'name', label: t('shop.fields.name') },
                        { key: 'price', label: t('shop.fields.price', { currency }) },
                        { key: 'actions', label: '' },
                    ]"
                    :rows="methods as unknown as Record<string, unknown>[]"
                >
                    <template #cell-name="{ row }">
                        <span class="font-semibold">{{ row.name }}</span>
                        <BaseBadge v-if="!asMethod(row).is_active" color="ink" class="ml-2">{{ t('shop.shipping.not_offered') }}</BaseBadge>
                    </template>
                    <template #cell-price="{ row }">
                        {{ formatMoney(asMethod(row).price, currency) }}
                        <span v-if="asMethod(row).free_from" class="block text-xs text-ink-500">{{ t('shop.shipping.free_from', { amount: formatMoney(asMethod(row).free_from!, currency) }) }}</span>
                    </template>
                    <template #cell-actions="{ row }">
                        <div class="flex justify-end gap-2">
                            <BaseButton variant="link" size="sm" data-test="edit-record" @click="edit(asMethod(row))">{{ t('common.actions.edit') }}</BaseButton>
                            <DeleteButton
                                :url="`${indexUrl}/${row.id}`"
                                variant="link"
                                size="sm"
                                :label="t('shop.shipping.delete')"
                                :title="t('shop.shipping.delete_title', { name: asMethod(row).name })"
                                :description="t('shop.shipping.delete_description')"
                            />
                        </div>
                    </template>
                    <template #empty><EmptyState :icon="Truck" :title="t('shop.shipping.empty_title')" :description="t('shop.shipping.empty_description')" /></template>
                </BaseTable>
            </BaseCard>
        </div>
    </AppLayout>
</template>
