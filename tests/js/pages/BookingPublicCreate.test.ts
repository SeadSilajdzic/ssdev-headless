import { enableAutoUnmount, flushPromises, mount } from '@vue/test-utils';
import Create from '@headless/pages/Booking/Public/Create.vue';
import type { BookableService } from '@headless/types/booking';

enableAutoUnmount(afterEach);
afterEach(() => vi.unstubAllGlobals());

const service = (id: number, providers = [{ id: 1, name: 'Ana' }]): BookableService => ({ id, name: `Service ${id}`, description: null, duration_minutes: 30, price: '25.00', currency: 'EUR', providers });

function stubTimes(slots: string[]) {
    const fetch = vi.fn((_url: string) => Promise.resolve(new Response(JSON.stringify({ data: [{ date: '2027-03-02', slots }] }))));
    vi.stubGlobal('fetch', fetch);

    return fetch;
}

function mountPage(services: BookableService[]) {
    return mount(Create, {
        props: { services, today: '2027-03-01', lastDay: '2027-03-10', timezone: 'Europe/Sarajevo', availabilityUrl: '/book/availability', storeUrl: '/book' },
        attachTo: document.body,
        global: { stubs: { PublicLayout: { template: '<div><slot /></div>' } } },
    });
}

it('shows times in the booking timezone and asks for details once one is chosen', async () => {
    const fetch = stubTimes(['2027-03-02T09:00:00+01:00']);
    const wrapper = mountPage([service(1)]);
    await flushPromises();

    expect(fetch.mock.calls[0][0]).toBe('/book/availability?service=1&from=2027-03-01&days=7');
    expect(wrapper.get('[data-test="slot"]').text()).toMatch(/09:00/);
    expect(wrapper.find('[data-test="book"]').exists()).toBe(false);

    await wrapper.get('[data-test="slot"]').trigger('click');
    expect(wrapper.find('[data-test="book"]').exists()).toBe(true);
});

it('asks for the chosen provider and stays within the bookable days', async () => {
    const fetch = stubTimes([]);
    const wrapper = mountPage([
        service(1, [
            { id: 1, name: 'Ana' },
            { id: 2, name: 'Emir' },
        ]),
    ]);
    await wrapper.findAll('[data-test="provider"]')[1].trigger('click');
    await flushPromises();

    expect(fetch.mock.calls.at(-1)![0]).toContain('provider=2');
    expect(wrapper.find('[data-test="no-times"]').exists()).toBe(true);
    expect(wrapper.get('[data-test="previous-week"]').attributes('disabled')).toBeDefined();

    await wrapper.get('[data-test="next-week"]').trigger('click');
    expect(fetch.mock.calls.at(-1)![0]).toContain('from=2027-03-08');
    expect(wrapper.get('[data-test="next-week"]').attributes('disabled')).toBeDefined();
});

it('loads nothing before a service is chosen', () => {
    const fetch = stubTimes([]);
    mountPage([service(1), service(2)]);

    expect(fetch).not.toHaveBeenCalled();
});
