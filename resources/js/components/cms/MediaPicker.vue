<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue';
import UploadButton from '@headless/components/cms/UploadButton.vue';
import BaseInput from '@headless/components/ui/BaseInput.vue';
import BaseModal from '@headless/components/ui/BaseModal.vue';
import { useMediaOptions } from '@headless/composables/useMediaOptions';
import { useTrans } from '@headless/i18n';
import type { CmsMedia, UploadLimits } from '@headless/types/cms';

const props = defineProps<{ url: string; upload: UploadLimits }>();
const emit = defineEmits<{ choose: [media: CmsMedia] }>();
const open = defineModel<boolean>('open', { default: false });

const SEARCH_DELAY_MS = 300;

const t = useTrans();
const search = ref('');
const { media, hasMore, hasFailed, load } = useMediaOptions(() => `${props.url}/options`);
let timer: ReturnType<typeof setTimeout> | undefined;

watch(open, (isOpen) => isOpen && load(search.value), { immediate: true });
watch(search, (value) => {
    clearTimeout(timer);
    timer = setTimeout(() => load(value), SEARCH_DELAY_MS);
});
onBeforeUnmount(() => clearTimeout(timer));

function choose(chosen: CmsMedia): void {
    emit('choose', chosen);
    open.value = false;
}
</script>

<template>
    <BaseModal v-model:open="open" :title="t('cms.editor.choose_image')">
        <div class="space-y-4">
            <BaseInput v-model="search" type="search" :placeholder="t('cms.media.search')" :aria-label="t('cms.media.search')" />
            <p v-if="hasFailed" role="alert" class="text-sm text-rose-600">{{ t('cms.editor.images_failed') }}</p>
            <p v-else-if="media.length === 0" class="text-sm text-ink-500">{{ t('cms.media.empty_title') }}</p>
            <ul v-else class="grid max-h-72 grid-cols-3 gap-2 overflow-y-auto p-1">
                <li v-for="item in media" :key="item.id">
                    <button type="button" class="block w-full overflow-hidden rounded-xl bg-ink-50 hover:ring-2 hover:ring-mint-400" :aria-label="item.alt ?? item.name" :title="item.name" data-test="media-option" @click="choose(item)">
                        <img :src="item.url" alt="" loading="lazy" class="aspect-square w-full object-cover" />
                    </button>
                </li>
            </ul>
            <p v-if="hasMore" class="text-xs text-ink-500">{{ t('cms.editor.more_images') }}</p>
            <UploadButton :url="url" v-bind="upload" @uploaded="load(search)" />
        </div>
    </BaseModal>
</template>
