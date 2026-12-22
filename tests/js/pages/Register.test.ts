import { mount } from '@vue/test-utils';
import Register from '@headless/pages/Auth/Register.vue';

it('shows the password strength while typing', async () => {
    const wrapper = mount(Register, { props: { submitUrl: '/register', loginUrl: '/login' } });

    await wrapper.get('input[autocomplete="new-password"]').setValue('S3cure-password!');

    expect(wrapper.text()).toContain('Strong');
});

it('shows the fields the application added', () => {
    const wrapper = mount(Register, { props: { submitUrl: '/register', loginUrl: '/login', fields: [{ name: 'phone', label: 'Phone', type: 'tel', required: true }] } });

    expect(wrapper.text()).toContain('Phone');
    expect(wrapper.get('input[name="phone"]').attributes('type')).toBe('tel');
});
