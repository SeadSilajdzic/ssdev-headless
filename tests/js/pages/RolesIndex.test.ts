import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import RolesIndex from '@headless/pages/Roles/Index.vue';

function mountIndex(manage: boolean, lastPage = 1, perPage: number | null = null) {
    return mount(RolesIndex, {
        props: {
            roles: {
                data: [{ id: 3, name: 'Editor', users_count: 2, permissions_count: 1, created_at: null }],
                meta: { current_page: 1, last_page: lastPage, from: 1, to: 1, total: 1 },
            },
            filters: { search: null, sort: null, direction: null, per_page: perPage },
            can: { manage },
            indexUrl: '/roles',
            createUrl: '/roles/create',
        },
        global: { stubs: { AppLayout: { template: '<div><slot name="actions" /><slot /></div>' } } },
    });
}

it('offers managers an edit link in every row', () => {
    const link = mountIndex(true).get('[data-test="open-role"]');

    expect(link.attributes('href')).toBe('/roles/3');
    expect(link.text().toLowerCase()).toContain('edit');
});

it('offers viewers a view link instead', () => {
    expect(mountIndex(false).get('[data-test="open-role"]').text().toLowerCase()).toContain('view');
});

it('drops a pending search when the page is left', async () => {
    vi.useFakeTimers();
    const visit = vi.spyOn(router, 'get').mockImplementation(() => {});
    const wrapper = mountIndex(true);

    await wrapper.get('input[type="search"]').setValue('edi');
    wrapper.unmount();
    vi.advanceTimersByTime(1000);

    expect(visit).not.toHaveBeenCalled();
    vi.useRealTimers();
    visit.mockRestore();
});

it('keeps the page size in the page links', () => {
    const urls = mountIndex(true, 3, 2)
        .findAll('a')
        .map((link) => link.attributes('href'));

    expect(urls).toContain('/roles?per_page=2&page=2');
});

it('adds a sort order to the browser history but not a search being typed', async () => {
    vi.useFakeTimers();
    const visit = vi.spyOn(router, 'get').mockImplementation(() => {});
    const wrapper = mountIndex(true);

    await wrapper.get('th button').trigger('click');
    expect(visit).toHaveBeenLastCalledWith('/roles', expect.anything(), expect.objectContaining({ replace: false }));

    await wrapper.get('input[type="search"]').setValue('edi');
    vi.advanceTimersByTime(1000);
    expect(visit).toHaveBeenLastCalledWith('/roles', expect.anything(), expect.objectContaining({ replace: true }));

    vi.useRealTimers();
    visit.mockRestore();
});
