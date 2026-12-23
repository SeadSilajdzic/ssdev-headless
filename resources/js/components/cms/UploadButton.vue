<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import { useTrans } from '@headless/i18n';

const props = defineProps<{ url: string; accept: string[]; maxKilobytes: number }>();
const emit = defineEmits<{ uploaded: [] }>();

const t = useTrans();
const input = ref<HTMLInputElement | null>(null);
const form = useForm<{ image: File | null }>({ image: null });
const hint = computed(() => t('cms.media.upload_hint', { formats: props.accept.map((extension) => extension.slice(1).toUpperCase()).join(', '), size: props.maxKilobytes }));

function upload(event: Event): void {
    const field = event.target as HTMLInputElement;
    form.image = field.files?.[0] ?? null;

    if (!form.image) {
        return;
    }

    form.post(props.url, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => emit('uploaded'),
        onFinish: () => {
            form.reset();
            field.value = '';
        },
    });
}
</script>

<template>
    <div>
        <BaseButton size="sm" :loading="form.processing" @click="input?.click()">{{ t('cms.media.upload') }}</BaseButton>
        <input ref="input" type="file" class="hidden" :accept="accept.join(',')" data-test="media-input" @change="upload" />
        <p class="mt-1.5 text-xs text-ink-500">{{ hint }}</p>
        <p v-if="form.errors.image" role="alert" class="mt-1.5 text-xs text-rose-600">{{ form.errors.image }}</p>
    </div>
</template>
