<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Newspaper } from '@lucide/vue';
import SiteMenu from '@headless/components/cms/SiteMenu.vue';
import BasePagination from '@headless/components/ui/BasePagination.vue';
import EmptyState from '@headless/components/ui/EmptyState.vue';
import { useFormat } from '@headless/composables/useFormat';
import { useTrans } from '@headless/i18n';
import PublicLayout from '@headless/layouts/PublicLayout.vue';
import type { MenuLink, PublicEntrySummary } from '@headless/types/cms';
import type { Paginated } from '@headless/types/records';

defineProps<{ posts: Paginated<PublicEntrySummary>; menu: MenuLink[]; blogUrl: string }>();

const t = useTrans();
const { formatDate } = useFormat();
</script>

<template>
    <PublicLayout :title="t('cms.public.blog')">
        <template #actions><SiteMenu :menu="menu" :blog-url="blogUrl" /></template>
        <EmptyState v-if="posts.data.length === 0" :icon="Newspaper" :title="t('cms.public.empty_title')" :description="t('cms.public.empty_description')" />
        <ul v-else class="space-y-6">
            <li v-for="post in posts.data" :key="post.slug" data-test="post">
                <Link :href="`${blogUrl}/${post.slug}`" class="group block overflow-hidden rounded-card border border-ink-100 bg-white shadow-card transition hover:border-mint-400 sm:flex">
                    <img v-if="post.cover" :src="post.cover.url" :alt="post.cover.alt ?? ''" loading="lazy" class="aspect-video w-full object-cover sm:w-64 sm:shrink-0" />
                    <span class="block min-w-0 p-6">
                        <span class="block text-sm text-ink-500">{{ formatDate(post.published_at) }}</span>
                        <span class="mt-1 block font-display text-xl font-bold break-words group-hover:text-mint-700">{{ post.title }}</span>
                        <span v-if="post.excerpt" class="mt-2 block break-words text-ink-600">{{ post.excerpt }}</span>
                    </span>
                </Link>
            </li>
        </ul>
        <BasePagination
            v-if="posts.meta.last_page > 1"
            class="mt-8"
            :current-page="posts.meta.current_page"
            :last-page="posts.meta.last_page"
            :from="posts.meta.from"
            :to="posts.meta.to"
            :total="posts.meta.total"
            :url="(page) => `${blogUrl}?page=${page}`"
        />
    </PublicLayout>
</template>
