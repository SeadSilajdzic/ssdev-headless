import { onBeforeUnmount, ref, type Ref } from 'vue';
import type { CmsMedia } from '@headless/types/cms';

export function useMediaOptions(url: () => string): {
    media: Ref<CmsMedia[]>;
    hasMore: Ref<boolean>;
    hasFailed: Ref<boolean>;
    load: (search: string) => Promise<void>;
} {
    const media = ref<CmsMedia[]>([]);
    const hasMore = ref(false);
    const hasFailed = ref(false);
    let request: AbortController | undefined;

    async function load(search: string): Promise<void> {
        request?.abort();
        const current = (request = new AbortController());

        try {
            const response = await fetch(`${url()}?${new URLSearchParams({ search })}`, { headers: { Accept: 'application/json' }, signal: current.signal });

            if (!response.ok) {
                throw new Error(`Unexpected status ${response.status}`);
            }

            const { data, meta } = await response.json();
            media.value = data;
            hasMore.value = meta.last_page > 1;
            hasFailed.value = false;
        } catch {
            if (!current.signal.aborted) {
                media.value = [];
                hasMore.value = false;
                hasFailed.value = true;
            }
        }
    }

    onBeforeUnmount(() => request?.abort());

    return { media, hasMore, hasFailed, load };
}
