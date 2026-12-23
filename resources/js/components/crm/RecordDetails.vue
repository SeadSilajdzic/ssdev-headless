<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

export interface RecordDetail {
    label: string;
    value: string | null | undefined;
    // Inside the application; opens without a page load.
    href?: string;
    // An address for the browser itself, such as mailto: or another website.
    external?: string;
}

defineProps<{ details: RecordDetail[] }>();
</script>

<template>
    <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
        <div v-for="detail in details.filter((entry) => entry.value)" :key="detail.label" class="min-w-0">
            <dt class="text-xs font-medium text-ink-500">{{ detail.label }}</dt>
            <dd class="mt-0.5 break-words text-ink-900">
                <Link v-if="detail.href" :href="detail.href" class="font-medium text-mint-700 hover:text-mint-800">{{ detail.value }}</Link>
                <a v-else-if="detail.external" :href="detail.external" rel="noopener noreferrer" class="font-medium text-mint-700 hover:text-mint-800">{{ detail.value }}</a>
                <template v-else>{{ detail.value }}</template>
            </dd>
        </div>
    </dl>
</template>
