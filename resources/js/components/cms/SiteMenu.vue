<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useTrans } from '@headless/i18n';
import type { MenuLink } from '@headless/types/cms';

defineProps<{ menu: MenuLink[]; blogUrl: string }>();

const t = useTrans();
const linkClasses = 'text-sm font-medium text-ink-700 hover:text-mint-700';
</script>

<template>
    <nav :aria-label="t('cms.public.menu')" class="flex flex-wrap gap-x-5 gap-y-2">
        <Link v-for="link in menu" :key="link.url" :href="link.url" :class="linkClasses">{{ link.title }}</Link>
        <Link :href="blogUrl" :class="linkClasses">{{ t('cms.public.blog') }}</Link>
    </nav>
</template>
