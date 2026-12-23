import { onBeforeUnmount, ref, type Ref } from 'vue';
import type { DaySlots } from '@headless/types/booking';

export interface AvailabilityQuery {
    service: number;
    provider: number | null;
    from: string;
    days: number;
}

export function useAvailability(url: () => string): {
    days: Ref<DaySlots[]>;
    state: Ref<'idle' | 'loading' | 'ready' | 'failed'>;
    load: (query: AvailabilityQuery) => Promise<void>;
    reset: () => void;
} {
    const days = ref<DaySlots[]>([]);
    const state = ref<'idle' | 'loading' | 'ready' | 'failed'>('idle');
    let request: AbortController | undefined;

    async function load({ service, provider, from, days: count }: AvailabilityQuery): Promise<void> {
        request?.abort();
        const current = (request = new AbortController());
        const query = new URLSearchParams({ service: String(service), from, days: String(count) });
        state.value = 'loading';

        if (provider !== null) {
            query.set('provider', String(provider));
        }

        try {
            const response = await fetch(`${url()}?${query}`, { headers: { Accept: 'application/json' }, signal: current.signal });

            if (!response.ok) {
                throw new Error(`Unexpected status ${response.status}`);
            }

            days.value = (await response.json()).data;
            state.value = 'ready';
        } catch {
            if (!current.signal.aborted) {
                days.value = [];
                state.value = 'failed';
            }
        }
    }

    function reset(): void {
        request?.abort();
        days.value = [];
        state.value = 'idle';
    }

    onBeforeUnmount(() => request?.abort());

    return { days, state, load, reset };
}
