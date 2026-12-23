import { router } from '@inertiajs/vue3';
import { enableAutoUnmount, mount } from '@vue/test-utils';
import Board from '@headless/pages/Crm/Deals/Board.vue';
import type { CrmDeal, CrmStage } from '@headless/types/crm';

enableAutoUnmount(afterEach);
afterEach(() => vi.restoreAllMocks());

const stages: CrmStage[] = [
    { id: 1, name: 'Lead', type: 'open', position: 1 },
    { id: 2, name: 'Won', type: 'won', position: 2 },
];

function deal(id: number, stageId: number): CrmDeal {
    return {
        id,
        title: `Deal ${id}`,
        amount: '1200.50',
        currency: 'EUR',
        stage: stages.find((stage) => stage.id === stageId)!,
        contact: null,
        company: { id: 3, name: 'Acme' },
        owner: null,
        expected_close_on: '2027-01-01',
        closed_at: null,
        created_at: null,
    };
}

function mountBoard(edit: boolean) {
    return mount(Board, {
        props: {
            columns: [
                { stage: stages[0], count: 60, total: '72030.00', deals: [deal(10, 1)] },
                { stage: stages[1], count: 0, total: '0.00', deals: [] },
            ],
            filters: { search: null, owner: 'me', sort: null, direction: null, per_page: null },
            currency: 'EUR',
            members: [],
            can: { edit, delete: false },
            boardUrl: '/crm/deals/board',
            indexUrl: '/crm/deals',
            createUrl: '/crm/deals/create',
        },
        attachTo: document.body,
        global: { stubs: { AppLayout: { template: '<div><slot name="actions" /><slot /></div>' } } },
    });
}

it('moves a deal dropped on another stage', async () => {
    const put = vi.spyOn(router, 'put').mockImplementation(() => {});
    const wrapper = mountBoard(true);

    await wrapper.get('[data-test="deal-card"]').trigger('dragstart');
    await wrapper.findAll('[data-test="board-column"]')[1].trigger('drop');

    expect(put).toHaveBeenCalledWith('/crm/deals/10/stage', { stage_id: 2 }, expect.anything());
});

it('does nothing when a deal is dropped where it was', async () => {
    const put = vi.spyOn(router, 'put').mockImplementation(() => {});
    const wrapper = mountBoard(true);

    await wrapper.get('[data-test="deal-card"]').trigger('dragstart');
    await wrapper.findAll('[data-test="board-column"]')[0].trigger('drop');

    expect(put).not.toHaveBeenCalled();
});

it('lets people without crm.edit only look', () => {
    const wrapper = mountBoard(false);

    expect(wrapper.get('[data-test="deal-card"]').attributes('draggable')).toBe('false');
    expect(wrapper.find('[data-test="new-record"]').exists()).toBe(false);
    expect(wrapper.find('[aria-haspopup="menu"]').exists()).toBe(false);
});

it('links to the rest of a long stage with the current filters', () => {
    const wrapper = mountBoard(true);

    expect(wrapper.get('[data-test="column-more"]').attributes('href')).toBe('/crm/deals?owner=me&stage=1');
    expect(wrapper.findAll('[data-test="column-more"]')).toHaveLength(1);
});
