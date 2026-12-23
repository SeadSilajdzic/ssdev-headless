import { enableAutoUnmount, mount } from '@vue/test-utils';
import Checkout from '@headless/pages/Shop/Public/Checkout.vue';

enableAutoUnmount(afterEach);

const cart = { lines: [{ variant_id: 1, product: 'Shirt', slug: 'shirt', variant: null, image: null, unit_price: '19.90', quantity: 3, total: '59.70' }], subtotal: '59.70', currency: 'EUR', is_adjusted: false };
const shippingMethods = [
    { id: 1, name: 'Courier', price: '5.10', free_from: null },
    { id: 2, name: 'Post', price: '3.00', free_from: '59.70' },
];

const mountPage = (overrides = {}) =>
    mount(Checkout, {
        props: { cart, shippingMethods, paymentMethods: [{ key: 'cash', label: 'Cash' }], cartUrl: '/shop/cart', indexUrl: '/shop', submitUrl: '/shop/checkout', ...overrides },
        global: { stubs: { PublicLayout: { template: '<div><slot /></div>' } } },
    });

it('adds the chosen shipping, free from the set amount', async () => {
    const wrapper = mountPage();
    expect(wrapper.get('[data-test="total"]').text()).toContain('64.80');

    await wrapper.findAll('input[name="shipping_method_id"]')[1].setValue();
    expect(wrapper.get('[data-test="total"]').text()).toContain('59.70');
});

it('does not offer ordering without a way to ship or pay', () => {
    expect(mountPage({ shippingMethods: [] }).find('[data-test="place-order"]').exists()).toBe(false);
    expect(mountPage({ paymentMethods: [] }).find('[data-test="place-order"]').exists()).toBe(false);
});
