const EXTENSIONS = ['', '.ts', '.vue', '.js', '/index.ts'];

// The first directory under pages/ => the feature whose routes render it. Directories not listed belong to the core.
export const FEATURE_PAGES = {
    TwoFactor: 'two-factor',
    Roles: 'roles',
    Users: 'users',
    Teams: 'teams',
    Tenancy: 'tenancy',
    Tenants: 'tenancy',
    Crm: 'crm',
    Booking: 'booking',
    Shop: 'shop',
    Cms: 'cms',
};

const normalize = (path) => path.replaceAll('\\', '/').replace(/\/+$/, '');

/**
 * @param {string} subpath
 * @param {{ packageDir: string, overrideDir: string, exists: (path: string) => boolean }} options
 * @returns {string | null}
 */
export function resolveOverride(subpath, { packageDir, overrideDir, exists }) {
    for (const dir of [overrideDir, packageDir]) {
        for (const extension of EXTENSIONS) {
            const candidate = `${normalize(dir)}/${normalize(subpath)}${extension}`;

            if (exists(candidate)) {
                return candidate;
            }
        }
    }

    return null;
}

/**
 * @param {{ packagePagesDir: string, overridePagesDir: string, listVueFiles: (dir: string) => string[] }} options
 * @returns {Record<string, string>}
 */
export function collectPages({ packagePagesDir, overridePagesDir, listVueFiles }) {
    const overrides = new Set(listVueFiles(overridePagesDir).map(normalize));
    const pages = {};

    for (const file of listVueFiles(packagePagesDir).map(normalize)) {
        const dir = overrides.has(file) ? overridePagesDir : packagePagesDir;
        pages[file.replace(/\.vue$/, '')] = `${normalize(dir)}/${file}`;
    }

    return pages;
}

/**
 * Reads the enabled features from config/headless.php. Anything but a plain list of names gives null, which keeps every page.
 *
 * @param {string} config
 * @returns {string[] | null}
 */
export function enabledFeatures(config) {
    const code = config.replace(/\/\*[\s\S]*?\*\/|^\s*(\/\/|#).*$/gm, '');
    const list = /['"]features['"]\s*=>\s*\[([^\]]*)\]\s*,/.exec(code)?.[1].replace(/\s*\/\/.*$/gm, '');

    if (list === undefined || !/^\s*((['"])[\w-]+\2\s*(,\s*|$))*$/.test(list)) {
        return null;
    }

    return [...list.matchAll(/['"]([\w-]+)['"]/g)].map((match) => match[1]);
}

/**
 * @param {Record<string, string>} pages
 * @param {string[] | null} features
 * @returns {Record<string, string>}
 */
export function pagesOfFeatures(pages, features) {
    if (features === null) {
        return pages;
    }

    return Object.fromEntries(
        Object.entries(pages).filter(([name]) => {
            const feature = FEATURE_PAGES[name.split('/')[0]];

            return feature === undefined || features.includes(feature);
        }),
    );
}

/**
 * @param {Record<string, string>} pages
 * @returns {string}
 */
export function renderPagesModule(pages) {
    const entries = Object.keys(pages)
        .sort()
        .map((name) => `  ${JSON.stringify(name)}: () => import(${JSON.stringify(pages[name])}),\n`)
        .join('');

    return `export default {\n${entries}};\n`;
}
