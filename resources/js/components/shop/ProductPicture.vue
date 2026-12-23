<script setup lang="ts">
import { ImageOff } from '@lucide/vue';

// Without a description the picture is only decoration next to the product's name.
withDefaults(defineProps<{ src: string | null; alt?: string }>(), { alt: '' });
</script>

<template>
    <div class="grid place-items-center overflow-hidden rounded-xl bg-ink-50">
        <img v-if="src" :src="src" :alt="alt" loading="lazy" class="h-full w-full object-cover" />
        <ImageOff v-else class="h-1/3 w-1/3 max-w-12 text-ink-300" aria-hidden="true" />
    </div>
</template>
