<script setup lang="ts">
import { Check, X } from '@lucide/vue';
import { ComboboxAnchor, ComboboxContent, ComboboxInput, ComboboxItem, ComboboxItemIndicator, ComboboxPortal, ComboboxRoot, ComboboxViewport } from 'reka-ui';
import { onBeforeUnmount, ref, watch } from 'vue';
import { inputClasses } from '@headless/components/ui/inputClasses';
import { useTrans } from '@headless/i18n';
import type { CrmReference } from '@headless/types/crm';

const props = defineProps<{ url: string; invalid?: boolean }>();

// The id and aria-* from FormField belong on the input.
defineOptions({ inheritAttrs: false });

const SEARCH_DELAY_MS = 250;

const model = defineModel<CrmReference | null>({ default: null });
const t = useTrans();
const open = ref(false);
const matches = ref<CrmReference[]>([]);
const state = ref<'loading' | 'ready' | 'failed'>('loading');

let timer: ReturnType<typeof setTimeout> | undefined;
let request: AbortController | undefined;

function displayName(record: CrmReference | null): string {
    return record?.name ?? '';
}

async function load(search: string): Promise<void> {
    request?.abort();
    const current = (request = new AbortController());
    state.value = 'loading';

    try {
        const response = await fetch(`${props.url}?${new URLSearchParams({ search })}`, { headers: { Accept: 'application/json' }, signal: current.signal });

        if (!response.ok) {
            throw new Error(`Unexpected status ${response.status}`);
        }

        matches.value = (await response.json()).data;
        state.value = 'ready';
    } catch {
        if (!current.signal.aborted) {
            matches.value = [];
            state.value = 'failed';
        }
    }
}

function search(value: string): void {
    clearTimeout(timer);
    timer = setTimeout(() => load(value), SEARCH_DELAY_MS);
}

watch(open, (isOpen) => {
    if (isOpen) {
        load('');
    }
});

onBeforeUnmount(() => {
    clearTimeout(timer);
    request?.abort();
});
</script>

<template>
    <ComboboxRoot v-model="model" v-model:open="open" by="id" ignore-filter open-on-click>
        <ComboboxAnchor class="relative">
            <ComboboxInput
                v-bind="$attrs"
                :display-value="displayName"
                :placeholder="t('crm.picker.placeholder')"
                :aria-invalid="invalid ? 'true' : undefined"
                autocomplete="off"
                :class="[inputClasses(invalid ?? false), 'pr-11']"
                @input="search(($event.target as HTMLInputElement).value)"
            />
            <button
                v-if="model"
                type="button"
                class="absolute top-1/2 right-3 -translate-y-1/2 rounded p-1 text-ink-400 hover:text-ink-700"
                :aria-label="t('crm.picker.clear')"
                data-test="clear-picker"
                @click="model = null"
            >
                <X class="h-4 w-4" aria-hidden="true" />
            </button>
        </ComboboxAnchor>
        <ComboboxPortal>
            <ComboboxContent position="popper" :side-offset="6" class="z-50 max-h-64 w-[var(--reka-combobox-trigger-width)] overflow-y-auto rounded-xl border border-ink-100 bg-white p-1 shadow-pop">
                <ComboboxViewport>
                    <p v-if="state === 'failed'" role="alert" class="px-3 py-2 text-sm text-rose-600">{{ t('crm.picker.failed') }}</p>
                    <p v-else-if="state === 'ready' && matches.length === 0" role="status" class="px-3 py-2 text-sm text-ink-500">{{ t('crm.picker.empty') }}</p>
                    <ComboboxItem
                        v-for="match in matches"
                        :key="match.id"
                        :value="match"
                        :text-value="match.name"
                        class="flex cursor-pointer items-center justify-between rounded-lg px-3 py-2 text-sm text-ink-700 outline-none data-[highlighted]:bg-ink-50"
                    >
                        {{ match.name }}
                        <ComboboxItemIndicator><Check class="h-4 w-4 text-mint-600" aria-hidden="true" /></ComboboxItemIndicator>
                    </ComboboxItem>
                </ComboboxViewport>
            </ComboboxContent>
        </ComboboxPortal>
    </ComboboxRoot>
</template>
