import { router } from '@inertiajs/vue3';
import { enableAutoUnmount, mount } from '@vue/test-utils';
import { defineComponent } from 'vue';
import { useListFilters, type ListFilters } from '@headless/composables/useListFilters';

enableAutoUnmount(afterEach);

function setup(filters: ListFilters) {
    let list!: ReturnType<typeof useListFilters>;
    mount(
        defineComponent({
            setup() {
                list = useListFilters(
                    () => filters,
                    () => '/deals',
                );

                return () => null;
            },
        }),
    );

    return list;
}

afterEach(() => {
    vi.useRealTimers();
    vi.restoreAllMocks();
});

it('keeps the other filters in page links and leaves out empty ones', () => {
    expect(setup({ search: 'a b', owner: null, per_page: 10 }).pageUrl(2)).toBe('/deals?search=a+b&per_page=10&page=2');
    expect(setup({ search: null }).urlWithFilters('/board')).toBe('/board');
});

it('counts neither the order nor the page size as a filter', () => {
    expect(setup({ sort: 'title', direction: 'asc', per_page: 10, owner: null }).hasFilters.value).toBe(false);
    expect(setup({ sort: null, company: 4 }).hasFilters.value).toBe(true);
});

it('searches once after typing stops', async () => {
    vi.useFakeTimers();
    const get = vi.spyOn(router, 'get').mockImplementation(() => {});
    const list = setup({ search: null, owner: 'me' });

    list.search.value = 'ac';
    await Promise.resolve();
    list.search.value = 'acme';
    await Promise.resolve();
    vi.advanceTimersByTime(1000);

    expect(get).toHaveBeenCalledOnce();
    expect(get).toHaveBeenCalledWith('/deals', { search: 'acme', owner: 'me' }, expect.objectContaining({ replace: true }));
});
