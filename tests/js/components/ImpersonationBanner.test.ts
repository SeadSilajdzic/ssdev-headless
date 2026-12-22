import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import ImpersonationBanner from '@headless/components/users/ImpersonationBanner.vue';
import { setPageProps } from '../setup';

it('stays hidden without an impersonation', () => {
    expect(mount(ImpersonationBanner).find('[data-test="impersonation-banner"]').exists()).toBe(false);
});

it('returns to the own account', async () => {
    const stop = vi.spyOn(router, 'delete').mockImplementation(() => undefined);
    setPageProps({ impersonation: { name: 'Grace Hopper', stopUrl: '/impersonation' } });

    await mount(ImpersonationBanner).get('[data-test="stop-impersonation"]').trigger('click');

    expect(stop).toHaveBeenCalledWith('/impersonation', expect.anything());
});
