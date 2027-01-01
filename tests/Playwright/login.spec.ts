import { test, expect, siteName } from './fixtures';

// @ts-ignore
test('Login page in the console style', async ({ page, wp }) => {
    await page.goto(`${wp.url}/wp-login.php?loggedout=true`);

    // the style of the plugin is loaded.
    await expect(page.locator('link[href*="/starship-console-admin/assets/css/login.css"]')).toHaveCount(1);

    // the site name instead of the WordPress logo, linked to the website.
    const heading = page.locator('#login h1 a');
    await expect(heading).toHaveText(siteName);
    await expect(heading).toHaveAttribute('href', new RegExp(`^${wp.url.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}/?$`));
    await expect(heading).toHaveCSS('font-family', /Antonio/);

    // the form as a panel on black, the button as a pill.
    await expect(page.locator('body')).toHaveCSS('background-color', 'rgb(0, 0, 0)');
    await expect(page.locator('#wp-submit')).toHaveCSS('border-top-left-radius', '999px');
});
