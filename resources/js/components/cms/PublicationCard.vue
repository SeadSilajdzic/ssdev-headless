<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import EntryStatusBadge from '@headless/components/cms/EntryStatusBadge.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import BaseInput from '@headless/components/ui/BaseInput.vue';
import FormField from '@headless/components/ui/FormField.vue';
import { useFormat } from '@headless/composables/useFormat';
import { useTrans } from '@headless/i18n';
import type { CmsEntry } from '@headless/types/cms';

const props = defineProps<{ entry: CmsEntry; url: string; canPublish: boolean; hasChanges: boolean }>();

const t = useTrans();
const { formatDate, formatTime } = useFormat();
const chosenTime = ref('');
const isUnpublishing = ref(false);
const form = useForm<{ published_at: string | null }>({ published_at: null });

const explanation = computed(() => {
    const { status, published_at: publishedAt } = props.entry;
    const time = publishedAt ? `${formatDate(publishedAt)} ${formatTime(publishedAt, Intl.DateTimeFormat().resolvedOptions().timeZone)}` : '';

    return t(`cms.entries.is_${status}`, { time });
});

function publish(at: string | null): void {
    form.published_at = at;
    form.put(props.url, { preserveScroll: true, onSuccess: () => (chosenTime.value = '') });
}

function unpublish(): void {
    router.delete(props.url, { preserveScroll: true, onStart: () => (isUnpublishing.value = true), onFinish: () => (isUnpublishing.value = false) });
}
</script>

<template>
    <BaseCard :title="t('cms.entries.publication')">
        <EntryStatusBadge :status="entry.status" data-test="status" />
        <p class="mt-2 text-sm text-ink-600">{{ explanation }}</p>
        <div v-if="canPublish" class="mt-4 space-y-4">
            <p v-if="hasChanges && entry.status !== 'published'" class="text-sm text-amber-700">{{ t('cms.entries.save_first') }}</p>
            <BaseButton v-if="entry.status !== 'published'" :disabled="hasChanges" :loading="form.processing" data-test="publish" @click="publish(null)">{{ t('cms.entries.publish_now') }}</BaseButton>
            <!-- The field holds the wall clock of whoever fills it in; the server gets the moment itself. -->
            <form v-if="entry.status !== 'published'" class="space-y-2" novalidate @submit.prevent="publish(new Date(chosenTime).toISOString())">
                <FormField v-slot="{ id, describedBy, invalid }" :label="t('cms.entries.publish_later')" :error="form.errors.published_at">
                    <BaseInput :id="id" v-model="chosenTime" type="datetime-local" :invalid="invalid" :aria-describedby="describedBy" />
                </FormField>
                <BaseButton type="submit" variant="ghost" size="sm" :disabled="!chosenTime || hasChanges" data-test="schedule">{{ t('cms.entries.schedule') }}</BaseButton>
            </form>
            <BaseButton v-if="entry.status !== 'draft'" variant="ghost" :loading="isUnpublishing" data-test="unpublish" @click="unpublish">{{ t('cms.entries.unpublish') }}</BaseButton>
        </div>
    </BaseCard>
</template>
