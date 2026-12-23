import { enableAutoUnmount, mount } from '@vue/test-utils';
import Index from '@headless/pages/Crm/Deals/Index.vue';
import type { CrmDeal, CrmStage } from '@headless/types/crm';

enableAutoUnmount(afterEach);

const stages: CrmStage[] = [{ id: 1, name: 'Lead', type: 'open', position: 1 }];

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

it('lists deals and keeps the filters when switching to the board', () => {
    const wrapper = mount(Index, {
        props: {
            deals: { data: [deal(10, 1)], meta: { current_page: 1, last_page: 1, from: 1, to: 1, total: 1 } },
            filters: { search: null, owner: 'me', status: 'open', sort: null, direction: null, per_page: null },
            members: [],
            can: { edit: false, delete: false },
            indexUrl: '/crm/deals',
            createUrl: '/crm/deals/create',
            boardUrl: '/crm/deals/board',
            stages,
            statuses: ['open', 'won', 'lost'],
        },
        attachTo: document.body,
        global: { stubs: { AppLayout: { template: '<div><slot name="actions" /><slot /></div>' } } },
    });

    expect(wrapper.get('[data-test="open-record"]').attributes('href')).toBe('/crm/deals/10');
    expect(wrapper.get('[data-test="show-board"]').attributes('href')).toBe('/crm/deals/board?owner=me&status=open');
    expect(wrapper.find('[data-test="new-record"]').exists()).toBe(false);
    expect(wrapper.text()).toContain('Acme');
});
