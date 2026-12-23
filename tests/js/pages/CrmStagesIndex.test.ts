import { router } from '@inertiajs/vue3';
import { enableAutoUnmount, mount } from '@vue/test-utils';
import Stages from '@headless/pages/Crm/Stages/Index.vue';

enableAutoUnmount(afterEach);
afterEach(() => vi.restoreAllMocks());

function mountStages() {
    return mount(Stages, {
        props: {
            stages: [
                { id: 1, name: 'Lead', type: 'open', position: 1 },
                { id: 2, name: 'Won', type: 'won', position: 2 },
                { id: 3, name: 'Lost', type: 'lost', position: 3 },
            ],
            types: ['open', 'won', 'lost'],
            indexUrl: '/crm/stages',
            orderUrl: '/crm/stages/order',
        },
        attachTo: document.body,
        global: { stubs: { AppLayout: { template: '<div><slot /></div>' } } },
    });
}

it('swaps a stage with its neighbour', async () => {
    const put = vi.spyOn(router, 'put').mockImplementation(() => {});

    await mountStages().findAll('[data-test="move-down"]')[0].trigger('click');

    expect(put).toHaveBeenCalledWith('/crm/stages/order', { stages: [2, 1, 3] }, expect.anything());
});

it('cannot move the ends further', () => {
    const wrapper = mountStages();

    expect(wrapper.findAll('[data-test="move-up"]')[0].attributes('disabled')).toBeDefined();
    expect(wrapper.findAll('[data-test="move-down"]')[2].attributes('disabled')).toBeDefined();
});

it('starts a rename with the current name', async () => {
    const wrapper = mountStages();

    await wrapper.findAll('[data-test="rename-stage"]')[1].trigger('click');

    expect(wrapper.get<HTMLInputElement>('[data-test="rename-input"]').element.value).toBe('Won');
});
