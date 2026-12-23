import { router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch, type ComputedRef, type Ref } from 'vue';
import type { TableSort } from '@headless/components/ui/BaseTable.vue';

type QueryValue = string | number | null;

export type ListFilters = Record<string, QueryValue>;

const SEARCH_DELAY_MS = 300;
const NOT_FILTERS = ['sort', 'direction', 'per_page'];

/**
 * Keeps the filters of a list in its URL, so they survive a reload and can be shared.
 */
export function useListFilters(filters: () => ListFilters, url: () => string): {
    search: Ref<string>;
    sort: ComputedRef<TableSort | null>;
    hasFilters: ComputedRef<boolean>;
    visit: (changes: ListFilters) => void;
    clear: () => void;
    pageUrl: (page: number) => string;
    urlWithFilters: (target: string) => string;
} {
    const search = ref(String(filters().search ?? ''));
    let timer: ReturnType<typeof setTimeout> | undefined;

    const sort = computed<TableSort | null>(() => {
        const { sort: key, direction } = filters();

        return key ? { key: String(key), direction: direction === 'desc' ? 'desc' : 'asc' } : null;
    });

    const hasFilters = computed(() => Object.entries(filters()).some(([key, value]) => !NOT_FILTERS.includes(key) && value !== null && value !== ''));

    function query(changes: ListFilters = {}): Record<string, string | number> {
        const merged = { ...filters(), ...changes };

        return Object.fromEntries(Object.entries(merged).filter((entry): entry is [string, string | number] => entry[1] !== null && entry[1] !== ''));
    }

    function withQuery(target: string, changes: ListFilters = {}): string {
        const parameters = new URLSearchParams(Object.entries(query(changes)).map(([key, value]) => [key, String(value)]));

        return parameters.size > 0 ? `${target}?${parameters}` : target;
    }

    function visit(changes: ListFilters): void {
        // Typing a search would otherwise fill the browser history with every pause.
        router.get(url(), query({ ...changes, page: null }), { preserveState: true, preserveScroll: true, replace: 'search' in changes });
    }

    function clear(): void {
        clearTimeout(timer);
        router.get(url(), {}, { preserveScroll: true });
    }

    watch(search, (value) => {
        clearTimeout(timer);
        timer = setTimeout(() => visit({ search: value }), SEARCH_DELAY_MS);
    });

    onBeforeUnmount(() => clearTimeout(timer));

    return { search, sort, hasFilters, visit, clear, pageUrl: (page) => withQuery(url(), { page }), urlWithFilters: (target) => withQuery(target) };
}
