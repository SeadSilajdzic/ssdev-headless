import { usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import Login from '@headless/pages/Auth/Login.vue';

const urls = { loginUrl: '/login', passwordRequestUrl: '/forgot-password', status: null };

it('links to registration only when it is available', () => {
    expect(mount(Login, { props: { ...urls, registerUrl: '/register' } }).find('a[href="/register"]').exists()).toBe(true);
    expect(mount(Login, { props: { ...urls, registerUrl: null } }).find('a[href="/register"]').exists()).toBe(false);
});

it('shows the status message', () => {
    expect(mount(Login, { props: { ...urls, registerUrl: null, status: 'Check your inbox.' } }).text()).toContain('Check your inbox.');
});

it('shows why the server sent the visitor here', () => {
    usePage().props.errors = { email: 'This account is blocked.' } as unknown as ReturnType<typeof usePage>['props']['errors'];

    expect(mount(Login, { props: { ...urls, registerUrl: null } }).text()).toContain('This account is blocked.');
});
