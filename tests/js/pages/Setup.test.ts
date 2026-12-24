import { readFileSync } from 'node:fs';
import { flushPromises } from '@vue/test-utils';

const script = readFileSync('resources/setup/setup.js', 'utf8');
const idle = { status: 'idle', phase: null, features: [], manual_steps: [], error: null, log: '' };
const module = (key: string, label: string, extra = {}) => ({ key, label, description: `${label}.`, group: 'access', companions: {}, packages: [], installed: false, ...extra });
const modules = [
    module('two-factor', 'Two-factor', { companions: { users: 'Phones get lost.' } }),
    module('users', 'Users'),
    module('roles', 'Roles', { installed: true }),
    module('crm', 'CRM', { companions: { roles: 'Permissions.' } }),
    module('tenancy', 'Tenancy', { packages: ['spatie/laravel-multitenancy'] }),
];

function open(overrides = {}) {
    const data = {
        groups: [{ key: 'access', label: 'Access' }],
        modules,
        phases: [
            { key: 'files', label: 'Files' },
            { key: 'database', label: 'Database' },
            { key: 'frontend', label: 'Frontend' },
        ],
        coreInstalled: true,
        replaceableFiles: [],
        progress: idle,
        appUrl: window.location.origin,
        centralDomain: 'localhost',
        tokenHeader: 'X-Headless-Setup',
        token: 'secret',
        urls: { store: '/ssdev-headless', progress: '/ssdev-headless/progress', app: '/dashboard' },
        ...overrides,
    };
    document.body.innerHTML = '<div id="setup"></div><script id="setup-data" type="application/json"></script>';
    document.getElementById('setup-data')!.textContent = JSON.stringify(data);
    new Function(script)();
}

const box = (key: string) => document.querySelector<HTMLInputElement>(`#module-${key}`)!;
const summary = () => document.querySelector('.summary')!.textContent!;
const button = (text: string) => [...document.querySelectorAll('button')].find((item) => item.textContent === text)!;
const answer = (status: number, body: object) => ({ status, json: () => Promise.resolve(body) });

afterEach(() => {
    vi.unstubAllGlobals();
    vi.useRealTimers();
});

it('adds the module that belongs with a chosen one and says why', () => {
    open();
    box('two-factor').click();

    expect(box('users').checked).toBe(true);
    expect(summary()).toContain('Users');
    expect(summary()).not.toContain('null');
    expect(document.querySelector('#why-row-users')!.textContent).toBe('Added with Two-factor. Phones get lost. You can remove it.');
});

it('lets the added module be removed, and drops it with the one that brought it', () => {
    open();
    box('two-factor').click();
    box('users').click();
    expect([box('two-factor').checked, box('users').checked]).toEqual([true, false]);

    box('two-factor').click();
    box('two-factor').click();
    expect(box('users').checked).toBe(true);

    box('two-factor').click();
    expect(box('users').checked).toBe(false);
});

it('keeps a module that was chosen on its own', () => {
    open();
    box('users').click();
    box('two-factor').click();
    expect(document.querySelector('#why-row-users')).toBeNull();

    box('two-factor').click();
    expect(box('users').checked).toBe(true);
});

it('locks installed modules and does not suggest them', () => {
    open();
    box('crm').click();

    expect(box('roles').disabled).toBe(true);
    expect(summary()).not.toContain('Roles');
});

it('names the packages Composer will install', () => {
    open();
    expect(button('Install').disabled).toBe(true);
    box('tenancy').click();

    expect(summary()).toContain('spatie/laravel-multitenancy');
    expect(button('Install').disabled).toBe(false);
});

it('installs, rides out errors on the way and shows what is left', async () => {
    vi.useFakeTimers();
    const fetch = vi
        .fn()
        .mockResolvedValueOnce(answer(202, { ...idle, status: 'running', features: ['two-factor', 'users'] }))
        .mockRejectedValueOnce(new Error('down'))
        .mockResolvedValueOnce(answer(500, {}))
        .mockResolvedValueOnce(answer(200, { ...idle, status: 'done', phase: 'frontend', manual_steps: ['Do <b>this</b>'] }));
    vi.stubGlobal('fetch', fetch);
    open({ replaceableFiles: ['vite.config.js'] });
    box('two-factor').click();
    button('Install').click();
    await flushPromises();

    expect(JSON.parse(fetch.mock.calls[0][1].body)).toEqual({ features: ['two-factor', 'users'], replace_files: true });
    expect(fetch.mock.calls[0][1].headers['X-Headless-Setup']).toBe('secret');
    expect(document.querySelector('.is-active')!.textContent).toBe('Files');

    await vi.advanceTimersByTimeAsync(4600);
    expect(document.querySelector('h1')!.textContent).toBe('Installed, with a few steps left for you');
    expect(document.querySelector('.panel')!.textContent).toContain('Do <b>this</b>');
});

it('offers another try after a failure', () => {
    open({ progress: { ...idle, status: 'failed', phase: 'database', features: ['crm'], error: 'No database.' } });

    expect(document.querySelector('[role=alert]')!.textContent).toBe('No database.');
    expect(document.querySelector('.is-failed')!.textContent).toBe('Database');
    expect(document.body.textContent).toContain('--features=crm');
    button('Back to the modules').click();
    expect(box('crm')).not.toBeNull();
});

it('says why an installation could not be started', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(answer(422, { message: 'Unknown module.' })));
    open();
    box('crm').click();
    button('Install').click();
    await flushPromises();

    expect(document.querySelector('[role=alert]')!.textContent).toContain('Unknown module.');
    expect(box('crm').checked).toBe(true);
});

it('says which domain to set when tenancy would refuse this one', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(answer(202, { ...idle, status: 'done', phase: 'frontend', features: ['tenancy'] })));
    open({ centralDomain: 'app.example.com' });
    box('tenancy').click();
    button('Install').click();
    await flushPromises();

    expect(document.querySelector('.panel')!.textContent).toContain('config/headless.php to localhost');
});

it.each([
    ['http://my-app.test:8000', true],
    ['', true],
    [window.location.origin, false],
    [window.location.origin.replace('localhost', '127.0.0.1'), false],
])('compares APP_URL %s with the address in use', async (appUrl, isDifferent) => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(answer(202, { ...idle, status: 'done', phase: 'frontend', features: ['crm'] })));
    open({ appUrl });
    box('crm').click();
    button('Install').click();
    await flushPromises();

    expect(document.body.textContent!.includes(`set it to ${window.location.origin}`)).toBe(isDifferent);
});
