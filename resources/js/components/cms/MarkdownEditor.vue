<script setup lang="ts">
import { Bold, Heading2, ImagePlus, Italic, Link as LinkIcon, List, Quote } from '@lucide/vue';
import { nextTick, ref } from 'vue';
import MediaPicker from '@headless/components/cms/MediaPicker.vue';
import BaseIconButton from '@headless/components/ui/BaseIconButton.vue';
import BaseTextarea from '@headless/components/ui/BaseTextarea.vue';
import { useTrans } from '@headless/i18n';
import { insertImage, prefixLines, wrapSelection, type TextSelection } from '@headless/support/markdown';
import type { UploadLimits } from '@headless/types/cms';

// Attributes from FormField (id, aria-*) belong on the text field.
defineOptions({ inheritAttrs: false });
defineProps<{ invalid?: boolean; disabled?: boolean; mediaUrl: string; upload: UploadLimits }>();

const model = defineModel<string>({ default: '' });
const t = useTrans();
const field = ref<InstanceType<typeof BaseTextarea> | null>(null);
const isPicking = ref(false);

const tools = [
    { key: 'bold', icon: Bold, change: (selection: TextSelection) => wrapSelection(selection, '**', '**') },
    { key: 'italic', icon: Italic, change: (selection: TextSelection) => wrapSelection(selection, '*', '*') },
    { key: 'heading', icon: Heading2, change: (selection: TextSelection) => prefixLines(selection, '## ') },
    { key: 'list', icon: List, change: (selection: TextSelection) => prefixLines(selection, '- ') },
    { key: 'quote', icon: Quote, change: (selection: TextSelection) => prefixLines(selection, '> ') },
    { key: 'link', icon: LinkIcon, change: (selection: TextSelection) => wrapSelection(selection, '[', '](https://)') },
];

async function apply(change: (selection: TextSelection) => TextSelection): Promise<void> {
    const textarea = field.value?.$el as HTMLTextAreaElement;
    const { text, start, end } = change({ text: model.value, start: textarea.selectionStart, end: textarea.selectionEnd });
    model.value = text;
    await nextTick();
    textarea.focus();
    textarea.setSelectionRange(start, end);
}
</script>

<template>
    <div>
        <div v-if="!disabled" role="group" :aria-label="t('cms.editor.toolbar')" class="mb-1 flex flex-wrap">
            <BaseIconButton v-for="tool in tools" :key="tool.key" :label="t(`cms.editor.${tool.key}`)" :title="t(`cms.editor.${tool.key}`)" @click="apply(tool.change)"><component :is="tool.icon" class="h-4 w-4" aria-hidden="true" /></BaseIconButton>
            <BaseIconButton :label="t('cms.editor.image')" :title="t('cms.editor.image')" @click="isPicking = true"><ImagePlus class="h-4 w-4" aria-hidden="true" /></BaseIconButton>
        </div>
        <BaseTextarea v-bind="$attrs" ref="field" v-model="model" :rows="16" :invalid="invalid" />
        <MediaPicker v-model:open="isPicking" :url="mediaUrl" :upload="upload" @choose="({ id }) => apply((selection) => insertImage(selection, id))" />
    </div>
</template>
