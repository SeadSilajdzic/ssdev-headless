(() => {
    const POLL_MS = 1500;
    const setup = JSON.parse(document.getElementById('setup-data').textContent);
    const root = document.getElementById('setup');
    const modules = new Map(setup.modules.map((module) => [module.key, module]));

    // What was clicked on, and which suggestions were turned down.
    const chosen = new Set();
    const declined = new Set();
    let replaceFiles = true;

    const el = (tag, attributes = {}, ...children) => {
        const node = document.createElement(tag);

        for (const [name, value] of Object.entries(attributes)) {
            if (name.startsWith('on')) {
                node.addEventListener(name.slice(2), value);
            } else if (typeof value === 'boolean') {
                node[name] = value;
            } else {
                node.setAttribute(name, value);
            }
        }

        node.append(...children.filter((child) => child !== null));

        return node;
    };

    const isOpen = (key) => modules.has(key) && !modules.get(key).installed;

    /** Selected key => why it was added, or null when it was clicked on. */
    const selection = () => {
        const selected = new Map([...chosen].map((key) => [key, null]));

        for (const key of selected.keys()) {
            const { companions, label } = modules.get(key);

            for (const [companion, reason] of Object.entries(companions)) {
                if (isOpen(companion) && !selected.has(companion) && !declined.has(companion)) {
                    selected.set(companion, `Added with ${label}. ${reason} You can remove it.`);
                }
            }
        }

        return selected;
    };

    const toggle = (key) => {
        if (selection().has(key)) {
            chosen.delete(key);
            declined.add(key);
        } else {
            chosen.add(key);
            declined.delete(key);
        }

        // A suggestion turned down once is made again when nothing that suggests it is left.
        for (const other of declined) {
            if (![...chosen].some((chosenKey) => other in modules.get(chosenKey).companions)) {
                declined.delete(other);
            }
        }

        updateChooser();
    };

    const why = (key, place, reason) => {
        const id = `why-${place}-${key}`;
        const wrapper = el(
            'span',
            { class: 'why', onmouseenter: () => wrapper.classList.remove('is-dismissed'), onfocusin: () => wrapper.classList.remove('is-dismissed') },
            el('button', { type: 'button', 'aria-label': `Why ${modules.get(key).label} is included`, 'aria-describedby': id }, '?'),
            el('span', { role: 'tooltip', id }, reason),
        );

        wrapper.addEventListener('keydown', (event) => event.key === 'Escape' && wrapper.classList.add('is-dismissed'));

        return wrapper;
    };

    const rows = new Map();
    const summary = el('aside', { class: 'summary', 'aria-label': 'Your selection' });

    const moduleRow = (module) => {
        const input = el('input', { type: 'checkbox', id: `module-${module.key}`, checked: module.installed, disabled: module.installed, onchange: () => toggle(module.key) });
        const extra = el('span');
        const row = el(
            'li',
            { class: `row${module.installed ? ' is-locked' : ''}` },
            el(
                'label',
                { for: input.id },
                input,
                el(
                    'span',
                    {},
                    el('span', { class: 'name' }, module.label),
                    module.installed ? el('span', { class: 'tag' }, 'Installed') : null,
                    extra,
                    el('span', { class: 'description' }, module.description),
                ),
            ),
        );
        rows.set(module.key, { row, input, extra });

        return row;
    };

    const coreRow = () =>
        el(
            'li',
            { class: 'row is-locked' },
            el(
                'label',
                {},
                el('input', { type: 'checkbox', checked: true, disabled: true, 'aria-label': 'Core' }),
                el(
                    'span',
                    {},
                    el('span', { class: 'name' }, 'Core'),
                    el('span', { class: 'tag' }, setup.coreInstalled ? 'Installed' : 'Always included'),
                    el('span', { class: 'description' }, 'Sign-in, registration, profile, sessions, API tokens and the JSON API.'),
                ),
            ),
        );

    const updateChooser = () => {
        const selected = selection();

        for (const [key, { row, input, extra }] of rows) {
            if (!isOpen(key)) {
                continue;
            }

            const reason = selected.get(key);
            input.checked = selected.has(key);
            row.classList.toggle('is-selected', selected.has(key));
            extra.replaceChildren(...(reason ? [why(key, 'row', reason)] : []));
        }

        updateSummary(selected);
    };

    const updateSummary = (selected, error = null) => {
        const picked = [...modules.values()].filter((module) => selected.has(module.key));
        const packages = picked.flatMap((module) => module.packages);
        const items = picked.map((module) =>
            el(
                'li',
                {},
                el('span', {}, module.label, selected.get(module.key) ? why(module.key, 'summary', selected.get(module.key)) : null),
                el('button', { type: 'button', class: 'remove', 'aria-label': `Remove ${module.label}`, onclick: () => toggle(module.key) }, 'Remove'),
            ),
        );
        const nothingToDo = setup.coreInstalled && picked.length === 0;

        const content = [
            el('h2', {}, 'Your selection'),
            el('ul', {}, setup.coreInstalled ? null : el('li', {}, 'Core'), ...items),
            nothingToDo ? el('p', { class: 'note' }, 'Pick at least one module to install.') : null,
            packages.length ? el('p', { class: 'note' }, `Composer will also install ${packages.join(', ')}.`) : null,
            nothingToDo ? null : el('p', { class: 'note' }, 'Installing also runs the migrations and builds the frontend.'),
            setup.replaceableFiles.length && !nothingToDo ? replaceChoice() : null,
            error ? el('p', { class: 'error', role: 'alert' }, error) : null,
            el('button', { type: 'button', class: 'primary', disabled: nothingToDo, onclick: (event) => start([...selected.keys()], event.currentTarget) }, 'Install'),
        ];
        summary.replaceChildren(...content.filter((item) => item !== null));
    };

    const replaceChoice = () =>
        el(
            'label',
            { class: 'replace' },
            el('input', { type: 'checkbox', checked: replaceFiles, onchange: (event) => (replaceFiles = event.target.checked) }),
            el('span', {}, 'Replace these files with the package’s versions. Untick if you changed them, and merge by hand later.', ...setup.replaceableFiles.map((file) => el('code', {}, file))),
        );

    const showChooser = (error = null) => {
        rows.clear();
        root.replaceChildren(
            el('h1', {}, setup.coreInstalled ? 'Add modules' : 'Set up your application'),
            el('p', { class: 'lead' }, 'Choose what this application needs. You can come back and add more at any time.'),
            el(
                'div',
                { class: 'columns' },
                el(
                    'main',
                    {},
                    el('section', { class: 'group' }, el('h2', {}, 'Foundation'), el('ul', { class: 'rows' }, coreRow())),
                    ...setup.groups.map((group) =>
                        el('section', { class: 'group' }, el('h2', {}, group.label), el('ul', { class: 'rows' }, ...setup.modules.filter((module) => module.group === group.key).map(moduleRow))),
                    ),
                ),
                summary,
            ),
        );
        updateChooser();

        if (error) {
            updateSummary(selection(), error);
        }
    };

    const request = async (url, options = {}) => {
        const response = await fetch(url, { ...options, headers: { Accept: 'application/json', 'Content-Type': 'application/json', [setup.tokenHeader]: setup.token } });

        return { status: response.status, body: await response.json() };
    };

    const start = async (features, button = null) => {
        if (button) {
            button.disabled = true;
        }

        try {
            const { status, body } = await request(setup.urls.store, { method: 'POST', body: JSON.stringify({ features, replace_files: replaceFiles }) });

            // 409 means an installation is already under way, so its progress is what there is to show.
            if (status !== 202 && status !== 409) {
                throw new Error(body.message);
            }

            showRun();
            follow(body);
        } catch (error) {
            showChooser(`The installation could not be started. ${error.message}`);
        }
    };

    const command = (progress) => `php artisan headless:install --features=${progress.features.join(',')} --migrate --npm`;

    const run = {};

    const showRun = () => {
        run.title = el('h1', { tabindex: '-1' });
        run.lead = el('p', { class: 'lead', role: 'status' });
        run.phases = el('ol', { class: 'phases' });
        run.result = el('div');
        run.log = el('pre', { tabindex: '0', 'aria-label': 'Installation log' });
        root.replaceChildren(el('main', { class: 'run' }, run.title, run.lead, run.phases, run.result, el('details', {}, el('summary', {}, 'Show the log'), run.log)));
        run.title.focus();
    };

    const TITLES = { running: 'Installing', done: 'Your application is ready', failed: 'The installation stopped' };
    const LEADS = {
        running: 'This takes a few minutes. It goes on in the background, also when you close this page.',
        done: 'The modules are installed.',
        failed: 'Fix the problem and try again. Steps that already finished are not repeated.',
    };

    const showProgress = (progress) => {
        const { status, phase, log } = progress;
        const current = setup.phases.findIndex((item) => item.key === phase);
        const left = leftToDo(progress).length > 0;

        run.title.textContent = status === 'done' && left ? 'Installed, with a few steps left for you' : TITLES[status];
        run.lead.textContent = LEADS[status];
        run.phases.replaceChildren(
            ...setup.phases.map((item, index) => {
                const isPast = status === 'done' || index < current;
                const isCurrent = index === Math.max(current, 0);

                return el('li', { class: isPast ? 'is-done' : isCurrent ? (status === 'failed' ? 'is-failed' : 'is-active') : '' }, item.label);
            }),
        );

        const atEnd = run.log.scrollTop + run.log.clientHeight >= run.log.scrollHeight - 20;
        run.log.textContent = log || 'Nothing has been written yet.';

        if (atEnd) {
            run.log.scrollTop = run.log.scrollHeight;
        }
    };

    /** Tenancy refuses every host it does not know, so on another one the application would only answer 404. */
    const tenancyStep = (features) =>
        features.includes('tenancy') && window.location.hostname !== setup.centralDomain
            ? [`Multi-tenancy answers only on its own domains. Set tenancy.central_domain and tenancy.base_domain in config/headless.php to ${window.location.hostname} before you open the application here.`]
            : [];

    /** The computer's own names lead to the same server, so only the port tells them apart. */
    const origin = (address) => {
        try {
            const url = new URL(address);

            return url.origin.replace(/\/\/(127\.0\.0\.1|\[::1\])/, '//localhost');
        } catch {
            return null;
        }
    };

    const addressStep = () =>
        origin(setup.appUrl) === origin(window.location.href)
            ? []
            : [`APP_URL in .env is ${setup.appUrl || 'empty'}, but the application is open at ${window.location.origin}. Uploaded images and some links use APP_URL, so set it to ${window.location.origin}.`];

    const leftToDo = ({ features, manual_steps: steps }) => [...steps, ...tenancyStep(features), ...addressStep()];

    const showDone = (steps) => {
        run.result.replaceChildren(
            ...(steps.length ? [el('section', { class: 'panel' }, el('h2', {}, 'Left for you to do'), el('ol', {}, ...steps.map((step) => el('li', {}, step))))] : []),
            el('section', { class: 'panel' }, el('h2', {}, 'Create an administrator'), el('p', { class: 'note' }, 'An account with every permission, unless you have one already. Run this in the project:'), el('code', {}, 'php artisan headless:create-admin')),
            el(
                'div',
                { class: 'actions' },
                el('a', { class: 'primary', href: setup.urls.app }, 'Open the application'),
                el('button', { type: 'button', class: 'secondary', onclick: () => window.location.reload() }, 'Add more modules'),
            ),
        );
    };

    const showFailed = (progress) => {
        run.result.replaceChildren(
            el('p', { class: 'error', role: 'alert' }, progress.error),
            el('section', { class: 'panel' }, el('h2', {}, 'Or run it in the terminal'), el('p', { class: 'note' }, 'The same installation, run in the project:'), el('code', {}, command(progress))),
            el(
                'div',
                { class: 'actions' },
                el('button', { type: 'button', class: 'primary', onclick: (event) => start(progress.features, event.currentTarget) }, 'Try again'),
                el('button', { type: 'button', class: 'secondary', onclick: () => showChooser() }, 'Back to the modules'),
            ),
        );
        root.querySelector('details').open = true;
    };

    const follow = async (progress) => {
        showProgress(progress);

        if (progress.status === 'done') {
            return showDone(leftToDo(progress));
        }

        if (progress.status === 'failed') {
            return showFailed(progress);
        }

        await new Promise((resolve) => setTimeout(resolve, POLL_MS));

        // The application may answer with an error for a moment while its packages and files change.
        const next = await request(setup.urls.progress).then(
            ({ status, body }) => (status === 200 ? body : progress),
            () => progress,
        );

        return follow(next);
    };

    if (['running', 'failed'].includes(setup.progress.status)) {
        showRun();
        void follow(setup.progress);
    } else {
        showChooser();
    }
})();
