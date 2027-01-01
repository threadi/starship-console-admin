import { test, expect, pluginFile } from './fixtures';

// @ts-ignore
test('Plugin is active and the dashboard loads without errors', async ({ page, wp }) => {
    const errors: string[] = [];
    page.on('pageerror', (error: Error) => errors.push(error.message));

    await page.goto(wp.adminUrl('index.php'));
    await expect(page.locator('#wpbody h1')).toBeVisible();

    // the page must not show a PHP error.
    await expect(page.locator('body')).not.toContainText(/Fatal error|Warning:|Notice:|Deprecated:/);

    // the color scheme of the plugin is loaded.
    await expect(page.locator('body')).toHaveClass(/admin-color-starship/);
    await expect(page.locator('link#colors-css')).toHaveAttribute('href', /\/starship-console-admin\/assets\/css\/colors\.min\.css/);

    // no JavaScript error must occur.
    expect(errors).toEqual([]);
});

// @ts-ignore
test('Plugin is listed as active plugin', async ({ page, wp }) => {
    await page.goto(wp.adminUrl('plugins.php'));
    // use only the row of the plugin, not the row with the hint about a new version (it has the same data-plugin).
    await expect(page.locator(`tr[data-plugin="${pluginFile}"]:not(.plugin-update-tr)`)).toHaveClass(/active/);
});

// @ts-ignore
test('Color scheme can be selected in the profile', async ({ page, wp }) => {
    await page.goto(wp.adminUrl('profile.php'));

    const option = page.locator('#admin_color_starship');
    await expect(option).toBeChecked();
    await expect(page.locator('label[for="admin_color_starship"]')).toHaveText('Starship Console');
});
