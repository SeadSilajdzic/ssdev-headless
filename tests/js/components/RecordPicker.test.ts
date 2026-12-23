import { enableAutoUnmount, flushPromises, mount } from '@vue/test-utils';
import RecordPicker from '@headless/components/crm/RecordPicker.vue';

enableAutoUnmount(afterEach);
afterEach(() => vi.unstubAllGlobals());

function mountPicker(modelValue: { id: number; name: string } | null) {
    return mount(RecordPicker, { props: { url: '/crm/companies/suggest', modelValue }, attachTo: document.body });
}

it('offers what the server suggests', async () => {
    const fetch = vi.fn().mockResolvedValue({ ok: true, json: async () => ({ data: [{ id: 3, name: 'Acme' }] }) });
    vi.stubGlobal('fetch', fetch);

    await mountPicker(null).get('input').trigger('click');
    await flushPromises();

    expect(fetch).toHaveBeenCalledWith('/crm/companies/suggest?search=', expect.anything());
    await vi.waitFor(() => expect(document.querySelector('[role="option"]')?.textContent).toContain('Acme'));
});

it('says so when the search fails', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ ok: false, status: 500 }));

    await mountPicker(null).get('input').trigger('click');
    await flushPromises();

    await vi.waitFor(() => expect(document.querySelector('[role="alert"]')?.textContent).toBe('crm.picker.failed'));
});

it('shows and clears the current choice', async () => {
    const wrapper = mountPicker({ id: 3, name: 'Acme' });
    await flushPromises();

    expect(wrapper.get('input').element.value).toBe('Acme');
    await wrapper.get('[data-test="clear-picker"]').trigger('click');

    expect(wrapper.emitted('update:modelValue')).toEqual([[null]]);
});
