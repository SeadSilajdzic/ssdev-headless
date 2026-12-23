<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import ConfirmDialog from '@headless/components/ui/ConfirmDialog.vue';

const props = withDefaults(defineProps<{ url: string; label: string; title: string; description: string; variant?: 'ghost' | 'link'; size?: 'sm' | 'md' }>(), { variant: 'ghost', size: 'md' });

const isOpen = ref(false);
const isDeleting = ref(false);

function remove(): void {
    router.delete(props.url, {
        preserveScroll: true,
        onStart: () => (isDeleting.value = true),
        onFinish: () => {
            isDeleting.value = false;
            isOpen.value = false;
        },
    });
}
</script>

<template>
    <BaseButton :variant="variant" :size="size" data-test="delete-record" @click="isOpen = true">{{ label }}</BaseButton>
    <ConfirmDialog v-model:open="isOpen" :title="title" :description="description" :confirm-label="label" :loading="isDeleting" destructive @confirm="remove" />
</template>
