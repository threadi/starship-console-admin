// @ts-ignore
import { test as base, expect, Page, Locator } from '@playwright/test';
// @ts-ignore
import { runCLI } from '@wp-playground/cli';
// @ts-ignore
import { execSync } from 'node:child_process';
// @ts-ignore
import { cpSync, existsSync, mkdtempSync, readdirSync, readFileSync, rmSync, statSync } from 'node:fs';
// @ts-ignore
import os from 'node:os';
// @ts-ignore
import path from 'node:path';

// @ts-ignore
const repositoryRoot = path.resolve(__dirname, '../..');

/**
 * The directory of the plugin to test: this repository, or e.g. the collected release (dist/starship-console-admin).
 */
// @ts-ignore
const pluginRoot = process.env.STARSHIP_PLAYGROUND_PLUGIN_DIR ? path.resolve(process.env.STARSHIP_PLAYGROUND_PLUGIN_DIR) : repositoryRoot;

/**
 * The slug of this plugin (= the directory name in the Playground).
 */
export const pluginSlug = 'starship-console-admin';

/**
 * The plugin file, as WordPress names it.
 */
export const pluginFile = `${pluginSlug}/${pluginSlug}.php`;

/**
 * The path of this plugin in the Playground.
 */
export const pluginVfsPath = `/wordpress/wp-content/plugins/${pluginSlug}`;

/**
 * The name of the website in the Playground.
 */
export const siteName = 'Starship Console Admin Tests';

/**
 * Return the version of the tested plugin ("@@VersionNumber@@" in the repository, the real version in a release).
 */
export function pluginVersion(): string {
    const header = readFileSync(path.join(pluginRoot, `${pluginSlug}.php`), 'utf8');
    return (header.match(/^\s*\*\s*Version:\s*(.+)$/m) || [])[1]?.trim() || '';
}

/**
 * Return the PHP files of the plugin, which the autoloader must know (relative to the repository, e.g. "app/Plugin/Sound.php").
 */
function classFiles(): string[] {
    const files: string[] = [];
    const walk = (dir: string) => {
        for (const entry of readdirSync(path.join(repositoryRoot, dir), { withFileTypes: true })) {
            const relative = `${dir}/${entry.name}`;
            if (entry.isDirectory()) {
                walk(relative);
            } else if (entry.name.endsWith('.php') && entry.name !== 'index.php') {
                files.push(relative);
            }
        }
    };
    walk('app');
    return files;
}

function ensureComposerDeps(): void {
    // a release contains its autoloader.
    if (pluginRoot !== repositoryRoot) {
        return;
    }

    // install the packages if they are missing or composer.lock has changed.
    const autoloadPath = path.join(repositoryRoot, 'vendor', 'autoload.php');
    const lockPath = path.join(repositoryRoot, 'composer.lock');
    if (!existsSync(autoloadPath) || (existsSync(lockPath) && statSync(lockPath).mtimeMs > statSync(autoloadPath).mtimeMs)) {
        console.log('Running composer install …');
        execSync('composer install --optimize-autoloader', { cwd: repositoryRoot, stdio: 'inherit' });
        return;
    }

    // the autoloader knows only the classes, which existed when it was generated ("classmap-authoritative" in
    // composer.json): generate it again, if a class is missing, otherwise the plugin stops with "Class … not found".
    const classmapPath = path.join(repositoryRoot, 'vendor', 'composer', 'autoload_classmap.php');
    const classmap = existsSync(classmapPath) ? readFileSync(classmapPath, 'utf8') : '';
    const missing = classFiles().filter((file) => !classmap.includes(`'/${file}'`));
    if (missing.length > 0) {
        console.log(`Generating the autoloader again (unknown: ${missing.join(', ')}) …`);
        execSync('composer dump-autoload', { cwd: repositoryRoot, stdio: 'inherit' });
    }
}

/**
 * Return the given string as PHP string literal.
 *
 * @param value The string.
 */
export function phpString(value: string): string {
    return "'" + value.replace(/\\/g, '\\\\').replace(/'/g, "\\'") + "'";
}

type CliServer = Awaited<ReturnType<typeof runCLI>>;

/**
 * Helper to prepare the WordPress in the Playground for single tests.
 *
 * Each call runs PHP directly in the Playground, so no UI interaction is necessary for the preparation.
 */
export class WordPress {
    constructor(private readonly cli: CliServer) {}

    /**
     * Return the URL of the WordPress.
     */
    get url(): string {
        return this.cli.serverUrl;
    }

    /**
     * Return the URL for the given path in wp-admin.
     *
     * @param adminPath The path, e.g. "profile.php".
     */
    adminUrl(adminPath: string): string {
        return `${this.cli.serverUrl}/wp-admin/${adminPath}`;
    }

    /**
     * Run PHP code with loaded WordPress and return its output.
     *
     * @param code The PHP code (without "<?php").
     */
    async php(code: string): Promise<string> {
        // @ts-ignore
        const response = await this.cli.playground.run({
            code: `<?php require_once '/wordpress/wp-load.php'; require_once ABSPATH . 'wp-admin/includes/plugin.php'; ${code}`,
        });
        if (response.errors) {
            throw new Error(`PHP error: ${response.errors}`);
        }
        return response.text;
    }

    /**
     * Set the admin color scheme of a user.
     *
     * @param scheme The key of the color scheme, e.g. "starship" or "fresh".
     * @param login  The login name of the user.
     */
    async setColorScheme(scheme: string, login = 'admin'): Promise<void> {
        await this.php(`update_user_meta( get_user_by( 'login', ${phpString(login)} )->ID, 'admin_color', ${phpString(scheme)} );`);
    }

    /**
     * Switch the sounds of a user on or off (like the setting in the profile).
     *
     * @param on    Whether the sounds are on.
     * @param login The login name of the user.
     */
    async setSound(on: boolean, login = 'admin'): Promise<void> {
        const id = `get_user_by( 'login', ${phpString(login)} )->ID`;
        await this.php(on ? `delete_user_meta( ${id}, 'starship_console_admin_sound' );` : `update_user_meta( ${id}, 'starship_console_admin_sound', 'off' );`);
    }

    /**
     * Write a file in the Playground.
     *
     * @param file    The absolute path in the Playground.
     * @param content The content.
     */
    async writeFile(file: string, content: string): Promise<void> {
        // @ts-ignore
        await this.cli.playground.mkdir(path.posix.dirname(file));
        // @ts-ignore
        await this.cli.playground.writeFile(file, content);
    }

    /**
     * Delete a file in the Playground.
     *
     * @param file The absolute path in the Playground.
     */
    async deleteFile(file: string): Promise<void> {
        await this.php(`wp_delete_file( ${phpString(file)} );`);
    }
}

export const test = base.extend<{}, { cli: CliServer; wp: WordPress }>({
    // worker-scoped: runs once per test worker, not per test.
    cli: [
        // @ts-ignore
        async ({}, use) => {
            ensureComposerDeps();

            // a local WordPress (without internet access) is copied, so each run starts with a new database.
            // @ts-ignore
            const localWordPress = process.env.STARSHIP_PLAYGROUND_WP_DIR;
            let tempDir = '';
            const mountBeforeInstall = [];
            if (localWordPress) {
                tempDir = mkdtempSync(path.join(os.tmpdir(), 'starship-wp-'));
                cpSync(localWordPress, tempDir, { recursive: true, filter: (src: string) => !src.includes('/wp-content/database') && !src.endsWith('/wp-config.php') && !src.endsWith(`/plugins/${pluginSlug}`) });
                mountBeforeInstall.push({ hostPath: tempDir, vfsPath: '/wordpress' });
            }

            const cli = await runCLI({
                command: 'server',
                workers: 2,
                ...(localWordPress ? { 'mount-before-install': mountBeforeInstall, wordpressInstallMode: 'install-from-existing-files' } : {}),
                mount: [
                    {
                        // use the absolute path, so the tests could be started from any directory.
                        hostPath: pluginRoot,
                        vfsPath: pluginVfsPath,
                    },
                ],
                blueprint: {
                    // @ts-ignore
                    preferredVersions: { php: '8.3', wp: process.env.STARSHIP_PLAYGROUND_WP || 'latest' },
                    login: true,
                    steps: [
                        { step: 'activatePlugin', pluginPath: pluginFile },
                        { step: 'setSiteOptions', options: { blogname: siteName } },
                        {
                            step: 'runPHP',
                            code: "<?php require_once '/wordpress/wp-load.php'; update_user_meta( get_user_by( 'login', 'admin' )->ID, 'admin_color', 'starship' );",
                        },
                    ],
                },
            });

            await use(cli);

            await cli?.server?.close();
            if (tempDir) {
                rmSync(tempDir, { recursive: true, force: true });
            }
        },
        { scope: 'worker' },
    ],

    // helper to prepare the WordPress for single tests.
    wp: [
        // @ts-ignore
        async ({ cli }, use) => {
            await use(new WordPress(cli));
        },
        { scope: 'worker' },
    ],
});

/**
 * Return the contrast ratio (WCAG) between the text of an element and its background.
 *
 * The background is the first opaque background of the element or its parents.
 *
 * @param locator The element with the text.
 */
export async function contrastOf(locator: Locator): Promise<{ ratio: number; text: string; color: string; background: string }> {
    return locator.evaluate((el: Element) => {
        const rgb = (value: string) => {
            const parts = (value.match(/[\d.]+/g) || []).map(Number);
            return { r: parts[0], g: parts[1], b: parts[2], a: parts.length > 3 ? parts[3] : 1 };
        };
        const luminance = (c: { r: number; g: number; b: number }) => {
            const channel = (v: number) => {
                v /= 255;
                return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
            };
            return 0.2126 * channel(c.r) + 0.7152 * channel(c.g) + 0.0722 * channel(c.b);
        };
        // the element which holds the text: the deepest element with own text.
        let textElement: Element = el;
        for (const child of Array.from(el.querySelectorAll('*'))) {
            if (Array.from(child.childNodes).some((node) => node.nodeType === 3 && (node.textContent || '').trim())) {
                textElement = child;
            }
        }
        const color = getComputedStyle(textElement).color;
        let background = 'rgb(255, 255, 255)';
        for (let node: Element | null = textElement; node; node = node.parentElement) {
            const value = getComputedStyle(node).backgroundColor;
            if (rgb(value).a > 0.5) {
                background = value;
                break;
            }
        }
        const l1 = luminance(rgb(color));
        const l2 = luminance(rgb(background));
        return {
            ratio: Math.round(((Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05)) * 10) / 10,
            text: (el.textContent || '').trim().replace(/\s+/g, ' '),
            color,
            background,
        };
    });
}

/**
 * Wait until the colors of the admin menu have changed: WordPress fades them in 0.1 seconds.
 *
 * @param page The page.
 */
export async function waitForTransition(page: Page): Promise<void> {
    await page.waitForTimeout(250);
}

export { expect };
