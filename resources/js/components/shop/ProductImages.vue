<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Star, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import ProductPicture from '@headless/components/shop/ProductPicture.vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import BaseIconButton from '@headless/components/ui/BaseIconButton.vue';
import { useTrans } from '@headless/i18n';
import type { ShopImage } from '@headless/types/shop';

const props = defineProps<{ images: ShopImage[]; name: string; url: string; accept: string[]; maxKilobytes: number; max: number; disabled?: boolean }>();

const t = useTrans();
const input = ref<HTMLInputElement | null>(null);
const isBusy = ref(false);
const form = useForm<{ image: File | null }>({ image: null });
const hint = computed(() => t('shop.products.images_hint', { formats: props.accept.map((extension) => extension.slice(1).toUpperCase()).join(', '), size: props.maxKilobytes, max: props.max }));
const busyOptions = { preserveScroll: true, onStart: () => (isBusy.value = true), onFinish: () => (isBusy.value = false) };

function upload(event: Event): void {
    const field = event.target as HTMLInputElement;
    form.image = field.files?.[0] ?? null;

    if (!form.image) {
        return;
    }

    form.post(props.url, {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => {
            form.reset();
            field.value = '';
        },
    });
}
</script>

<template>
    <div class="space-y-4">
        <ul v-if="images.length > 0" class="grid grid-cols-2 gap-4 sm:grid-cols-4">
            <li v-for="(image, index) in images" :key="image.id" data-test="image">
                <ProductPicture :src="image.url" :alt="t('shop.products.image', { number: index + 1, name })" class="aspect-square" />
                <div v-if="!disabled" class="mt-1 flex justify-end">
                    <BaseIconButton v-if="index > 0" :label="t('shop.products.image_first', { number: index + 1 })" :disabled="isBusy" @click="router.put(`${url}/${image.id}/first`, {}, busyOptions)"><Star class="h-4 w-4" aria-hidden="true" /></BaseIconButton>
                    <BaseIconButton :label="t('shop.products.image_remove', { number: index + 1 })" :disabled="isBusy" @click="router.delete(`${url}/${image.id}`, busyOptions)"><Trash2 class="h-4 w-4" aria-hidden="true" /></BaseIconButton>
                </div>
            </li>
        </ul>
        <template v-if="!disabled">
            <p class="text-xs text-ink-500">{{ hint }}</p>
            <p v-if="form.errors.image" role="alert" class="text-xs text-rose-600">{{ form.errors.image }}</p>
            <BaseButton v-if="images.length < max" variant="ghost" size="sm" :loading="form.processing" @click="input?.click()">{{ t('shop.products.add_image') }}</BaseButton>
            <input ref="input" type="file" class="hidden" :accept="accept.join(',')" data-test="image-input" @change="upload" />
        </template>
    </div>
</template>
