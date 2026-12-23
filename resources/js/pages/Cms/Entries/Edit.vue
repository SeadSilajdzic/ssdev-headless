<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ExternalLink } from '@lucide/vue';
import { computed, nextTick } from 'vue';
import CoverField from '@headless/components/cms/CoverField.vue';
import MarkdownEditor from '@headless/components/cms/MarkdownEditor.vue';
import PublicationCard from '@headless/components/cms/PublicationCard.vue';
import RevisionList from '@headless/components/cms/RevisionList.vue';
import DeleteButton from '@headless/components/records/DeleteButton.vue';
import BaseAlert from '@headless/components/ui/BaseAlert.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseCard from '@headless/components/ui/BaseCard.vue';
import BaseInput from '@headless/components/ui/BaseInput.vue';
import BaseTextarea from '@headless/components/ui/BaseTextarea.vue';
import FormField from '@headless/components/ui/FormField.vue';
import { useTrans } from '@headless/i18n';
import AppLayout from '@headless/layouts/AppLayout.vue';
import type { CmsAbilities, CmsEntry, CmsRevision, CmsSection, UploadLimits } from '@headless/types/cms';

const props = defineProps<{
    section: CmsSection;
    entry: CmsEntry | null;
    revisions: CmsRevision[];
    can: CmsAbilities;
    upload: UploadLimits;
    mediaUrl: string;
    indexUrl: string;
    submitUrl: string;
    publicUrl: string | null;
}>();

const t = useTrans();
const title = computed(() => props.entry?.title ?? t(`cms.${props.section}.new`));
const isLocked = computed(() => props.entry !== null && props.entry.status !== 'draft' && !props.can.edit && !props.can.publish);

const fieldsOf = (entry: CmsEntry | null) => ({
    title: entry?.title ?? '',
    slug: entry?.slug ?? '',
    excerpt: entry?.excerpt ?? '',
    body: entry?.body ?? '',
    cover: entry?.cover ?? null,
    menu_position: String(entry?.menu_position ?? ''),
});
const form = useForm(fieldsOf(props.entry));

function showSaved(): void {
    nextTick(() => {
        form.defaults(fieldsOf(props.entry));
        form.reset();
    });
}

function submit(): void {
    form.transform(({ cover, ...fields }) => ({ ...fields, cover_id: cover?.id ?? null }) as unknown as typeof fields & { cover: null });
    form.submit(props.entry ? 'put' : 'post', props.submitUrl, { preserveScroll: true, onSuccess: showSaved });
}
</script>

<template>
    <AppLayout :title="title" :breadcrumbs="[{ label: t(`cms.${section}.title`), href: indexUrl }, { label: title }]">
        <template #actions>
            <div class="flex flex-wrap gap-2">
                <a v-if="publicUrl" :href="publicUrl" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-mint-700 hover:text-mint-800" data-test="open-public">
                    <ExternalLink class="h-4 w-4" aria-hidden="true" />{{ entry?.status === 'published' ? t('cms.entries.open') : t('cms.entries.preview') }}
                </a>
                <DeleteButton v-if="entry && can.delete" :url="submitUrl" :label="t(`cms.${section}.delete`)" :title="t('cms.entries.delete_title', { title: entry.title })" :description="t('cms.entries.delete_description')" />
            </div>
        </template>
        <BaseAlert v-if="isLocked" variant="info" class="mb-6">{{ t('cms.entries.locked') }}</BaseAlert>
        <div class="grid items-start gap-6 lg:grid-cols-3">
            <form class="space-y-6 lg:col-span-2" novalidate @submit.prevent="submit">
                <BaseCard :title="t('cms.entries.content')">
                    <fieldset :disabled="!can.edit" class="min-w-0 space-y-5">
                        <FormField v-slot="{ id, describedBy, invalid }" :label="t('cms.fields.title')" :error="form.errors.title" required>
                            <BaseInput :id="id" v-model="form.title" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
                        </FormField>
                        <FormField v-slot="{ id, describedBy, invalid }" :label="t('cms.fields.body')" :error="form.errors.body" :hint="t('cms.editor.hint')">
                            <MarkdownEditor :id="id" v-model="form.body" :invalid="invalid" :aria-describedby="describedBy" :disabled="!can.edit" :media-url="mediaUrl" :upload="upload" />
                        </FormField>
                    </fieldset>
                </BaseCard>
                <BaseCard :title="t('cms.entries.settings')">
                    <fieldset :disabled="!can.edit" class="min-w-0 space-y-5">
                        <FormField v-slot="{ id, describedBy, invalid }" :label="t('cms.fields.excerpt')" :error="form.errors.excerpt" :hint="t('cms.fields.excerpt_hint')">
                            <BaseTextarea :id="id" v-model="form.excerpt" :invalid="invalid" :aria-describedby="describedBy" />
                        </FormField>
                        <FormField v-slot="{ id, describedBy, invalid }" :label="t('cms.fields.slug')" :error="form.errors.slug" :hint="t('cms.fields.slug_hint')">
                            <BaseInput :id="id" v-model="form.slug" autocomplete="off" :invalid="invalid" :aria-describedby="describedBy" />
                        </FormField>
                        <FormField v-if="section === 'pages'" v-slot="{ id, describedBy, invalid }" :label="t('cms.fields.menu_position')" :error="form.errors.menu_position" :hint="t('cms.fields.menu_position_hint')">
                            <BaseInput :id="id" v-model="form.menu_position" type="number" min="1" :invalid="invalid" :aria-describedby="describedBy" />
                        </FormField>
                    </fieldset>
                </BaseCard>
                <BaseButton v-if="can.edit" type="submit" :loading="form.processing" data-test="save">{{ t('common.actions.save') }}</BaseButton>
            </form>
            <div class="space-y-6">
                <PublicationCard v-if="entry" :entry="entry" :url="`${submitUrl}/publication`" :can-publish="can.publish" :has-changes="form.isDirty" />
                <BaseCard :title="t('cms.fields.cover')">
                    <CoverField v-model="form.cover" :media-url="mediaUrl" :upload="upload" :disabled="!can.edit" :error="(form.errors as Record<string, string | undefined>).cover_id" />
                </BaseCard>
                <RevisionList v-if="revisions.length > 0" :revisions="revisions" :url="`${submitUrl}/revisions`" :can-restore="can.edit" @restored="showSaved" />
            </div>
        </div>
    </AppLayout>
</template>
