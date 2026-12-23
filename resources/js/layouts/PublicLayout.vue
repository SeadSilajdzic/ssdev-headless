<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import AppLogo from '@headless/components/layout/AppLogo.vue';
import ToastViewport from '@headless/components/ui/ToastViewport.vue';
import ImpersonationBanner from '@headless/components/users/ImpersonationBanner.vue';
import { useFlashToasts } from '@headless/composables/useFlashToasts';

// Pages for visitors; the heading can be left out when the content brings its own.
withDefaults(defineProps<{ title: string; subtitle?: string; heading?: boolean; wide?: boolean }>(), { heading: true });

const page = usePage();
useFlashToasts();
</script>

<template>
    <Head :title="title" />
    <div class="flex min-h-screen flex-col bg-mint-50 text-ink-900">
        <ImpersonationBanner />
        <header class="border-b border-ink-100 bg-white">
            <div class="mx-auto flex flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-6" :class="wide ? 'max-w-6xl' : 'max-w-3xl'">
                <Link href="/"><AppLogo /></Link>
                <slot name="actions" />
            </div>
        </header>
        <main class="mx-auto w-full flex-1 px-4 py-8 sm:px-6 sm:py-12" :class="wide ? 'max-w-6xl' : 'max-w-3xl'">
            <div v-if="heading" class="mb-8">
                <h1 class="font-display text-3xl font-bold tracking-tight">{{ title }}</h1>
                <p v-if="subtitle" class="mt-2 text-ink-500">{{ subtitle }}</p>
            </div>
            <slot />
        </main>
        <footer class="py-6 text-center text-xs text-ink-500">© {{ new Date().getFullYear() }} {{ page.props.headless.appName }}</footer>
        <ToastViewport />
    </div>
</template>
