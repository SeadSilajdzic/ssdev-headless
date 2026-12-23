<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ImageOff } from '@lucide/vue';
import { computed, ref } from 'vue';
import UploadButton from '@headless/components/cms/UploadButton.vue';
import DeleteButton from '@headless/components/records/DeleteButton.vue';
import FilterBar from '@headless/components/records/FilterBar.vue';
import BaseAlert from '@headless/components/ui/BaseAlert.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import BaseInput from '@headless/components/ui/BaseInput.vue';
import BaseModal from '@headless/components/ui/BaseModal.vue';
import BasePagination from '@headless/components/ui/BasePagination.vue';
import EmptyState from '@headless/components/ui/EmptyState.vue';
import FormField from '@headless/components/ui/FormField.vue';
import { useListFilters, type ListFilters } from '@headless/composables/useListFilters';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import type { CmsAbilities, CmsMedia, UploadLimits } from '@headless/types/cms';
import type { Paginated } from '@headless/types/records';

const props = defineProps<{ media: Paginated<CmsMedia>; filters: ListFilters; can: CmsAbilities; upload: UploadLimits; indexUrl: string; errors?: Record<string, string> }>();

const t = useTrans();
const { search, hasFilters, clear, pageUrl } = useListFilters(
    () => props.filters,
    () => props.indexUrl,
);
const edited = ref<CmsMedia | null>(null);
const form = useForm({ alt: '' });
const isEditing = computed({ get: () => edited.value !== null, set: (isOpen) => !isOpen && (edited.value = null) });

function edit(media: CmsMedia): void {
    form.clearErrors();
    form.alt = media.alt ?? '';
    edited.value = media;
}

function save(): void {
    form.put(`${props.indexUrl}/${edited.value?.id}`, { preserveScroll: true, onSuccess: () => (edited.value = null) });
}
</script>

<template>
    <AppLayout :title="t('cms.media.title')">
        <BaseCard :title="t('cms.media.title')" :description="t('cms.media.subtitle')">
            <UploadButton v-if="can.edit" class="mb-6" :url="indexUrl" v-bind="upload" />
            <BaseAlert v-if="errors?.media" variant="error" class="mb-6">{{ errors.media }}</BaseAlert>
            <FilterBar v-model:search="search" :placeholder="t('cms.media.search')" :has-filters="hasFilters" @clear="clear" />
            <EmptyState v-if="media.data.length === 0" :icon="ImageOff" :title="t('cms.media.empty_title')" :description="t('cms.media.empty_description')" />
            <ul v-else class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                <li v-for="item in media.data" :key="item.id" class="min-w-0" data-test="media">
                    <img :src="item.url" :alt="item.alt ?? ''" loading="lazy" class="aspect-square w-full rounded-xl bg-ink-50 object-cover" />
                    <p class="mt-2 truncate text-sm font-medium" :title="item.name">{{ item.name }}</p>
                    <p class="truncate text-xs text-ink-500">{{ item.alt }}</p>
                    <div class="flex flex-wrap gap-3">
                        <BaseButton v-if="can.edit" variant="link" size="sm" data-test="edit-alt" @click="edit(item)">{{ t('cms.fields.alt') }}</BaseButton>
                        <DeleteButton v-if="can.delete" variant="link" size="sm" :url="`${indexUrl}/${item.id}`" :label="t('cms.media.delete')" :title="t('cms.media.delete_title', { name: item.name })" :description="t('cms.media.delete_description')" />
                    </div>
                </li>
            </ul>
            <BasePagination
                v-if="media.meta.last_page > 1"
                class="mt-6"
                :current-page="media.meta.current_page"
                :last-page="media.meta.last_page"
                :from="media.meta.from"
                :to="media.meta.to"
                :total="media.meta.total"
                :url="pageUrl"
            />
        </BaseCard>
        <BaseModal v-model:open="isEditing" :title="t('cms.fields.alt')">
            <form novalidate @submit.prevent="save">
                <FormField v-slot="{ id, describedBy, invalid }" :label="t('cms.fields.alt')" :hint="t('cms.fields.alt_hint')" :error="form.errors.alt">
                    <BaseInput :id="id" v-model="form.alt" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
                </FormField>
                <div class="mt-6 flex justify-end"><BaseButton type="submit" :loading="form.processing">{{ t('common.actions.save') }}</BaseButton></div>
            </form>
        </BaseModal>
    </AppLayout>
</template>
