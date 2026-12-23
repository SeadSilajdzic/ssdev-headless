<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronLeft } from '@lucide/vue';
import SiteMenu from '@headless/components/cms/SiteMenu.vue';
import BaseAlert from '@headless/components/ui/BaseAlert.vue';
import { useFormat } from '@headless/composables/useFormat';
import { useTrans } from '@headless/i18n';
import PublicLayout from '@headless/layouts/PublicLayout.vue';
import type { MenuLink, PublicEntry } from '@headless/types/cms';

defineProps<{ type: 'page' | 'post'; entry: PublicEntry; isPreview: boolean; menu: MenuLink[]; blogUrl: string }>();

const t = useTrans();
const { formatDate } = useFormat();
</script>

<template>
    <PublicLayout :title="entry.title" :heading="false">
        <template #actions><SiteMenu :menu="menu" :blog-url="blogUrl" /></template>
        <Head>
            <meta v-if="entry.excerpt" head-key="description" name="description" :content="entry.excerpt" />
        </Head>
        <BaseAlert v-if="isPreview" variant="info" class="mb-6">{{ t('cms.public.preview') }}</BaseAlert>
        <Link v-if="type === 'post'" :href="blogUrl" class="mb-6 inline-flex items-center gap-1 text-sm font-medium text-mint-700 hover:text-mint-800"><ChevronLeft class="h-4 w-4" aria-hidden="true" />{{ t('cms.public.back') }}</Link>
        <article>
            <p v-if="type === 'post' && entry.published_at" class="text-sm text-ink-500">{{ formatDate(entry.published_at) }}</p>
            <h1 class="font-display text-3xl font-bold tracking-tight break-words">{{ entry.title }}</h1>
            <img v-if="entry.cover" :src="entry.cover.url" :alt="entry.cover.alt ?? ''" class="mt-6 aspect-video w-full rounded-card object-cover" />
            <!-- The server escapes HTML in the text and drops unsafe links. -->
            <div class="rich-text mt-6" data-test="text" v-html="entry.html" />
        </article>
    </PublicLayout>
</template>
