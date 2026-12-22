<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { UserCheck } from '@lucide/vue';
import { ref } from 'vue';
import BaseButton from '@headless/components/ui/BaseButton.vue';
import { useTrans } from '@headless/i18n';

const page = usePage();
const t = useTrans();
const busy = ref(false);

function stop(url: string): void {
    router.delete(url, { onStart: () => (busy.value = true), onFinish: () => (busy.value = false) });
}
</script>

<template>
    <div
        v-if="page.props.impersonation"
        role="status"
        class="flex flex-wrap items-center justify-between gap-3 border-b border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-900 sm:px-8"
        data-test="impersonation-banner"
    >
        <span class="flex items-center gap-2">
            <UserCheck class="h-4 w-4 shrink-0" aria-hidden="true" />
            {{ t('users.impersonation.banner', { name: page.props.impersonation.name }) }}
        </span>
        <BaseButton variant="ghost" size="sm" data-test="stop-impersonation" :loading="busy" @click="stop(page.props.impersonation.stopUrl)">
            {{ t('users.impersonation.stop') }}
        </BaseButton>
    </div>
</template>
