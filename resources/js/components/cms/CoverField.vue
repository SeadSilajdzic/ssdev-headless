<script setup lang="ts">
import { ref } from 'vue';
import MediaPicker from '@headless/components/cms/MediaPicker.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import { useTrans } from '@headless/i18n';
import type { CmsMedia, UploadLimits } from '@headless/types/cms';

defineProps<{ mediaUrl: string; upload: UploadLimits; disabled?: boolean; error?: string }>();

const cover = defineModel<CmsMedia | null>({ default: null });
const t = useTrans();
const isPicking = ref(false);
</script>

<template>
    <div role="group" :aria-label="t('cms.fields.cover')">
        <img v-if="cover" :src="cover.url" :alt="cover.alt ?? cover.name" class="mb-2 aspect-video w-full rounded-xl object-cover" data-test="cover" />
        <div v-if="!disabled" class="flex flex-wrap gap-2">
            <BaseButton variant="ghost" size="sm" data-test="choose-cover" @click="isPicking = true">{{ t('cms.editor.choose_image') }}</BaseButton>
            <BaseButton v-if="cover" variant="ghost" size="sm" @click="cover = null">{{ t('cms.editor.remove_image') }}</BaseButton>
        </div>
        <p v-if="error" role="alert" class="mt-1.5 text-xs text-rose-600">{{ error }}</p>
        <MediaPicker v-model:open="isPicking" :url="mediaUrl" :upload="upload" @choose="(media) => (cover = media)" />
    </div>
</template>
