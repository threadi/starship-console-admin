import { test, expect, waitForTransition } from './fixtures';

// @ts-ignore
test('Toolbar on the website in the console style for users with the color scheme', async ({ page, wp }) => {
    await wp.setColorScheme('starship');
    await page.goto(`${wp.url}/`);

    await expect(page.locator('#wpadminbar')).toBeVisible();
    await expect(page.locator('link#starship-console-admin-bar-css')).toHaveAttribute('href', /\/starship-console-admin\/assets\/css\/admin-bar\.min\.css/);
    await expect(page.locator('#wpadminbar .ab-item').first()).toHaveCSS('font-family', /Antonio/);

    // the segmented bar below the toolbar.
    // @ts-ignore
    const bar = await page.locator('#wpadminbar').evaluate((el: Element) => getComputedStyle(el, '::after').backgroundImage);
    expect(bar).toContain('linear-gradient');

    // the dropdown of the site name as a console panel.
    await page.locator('#wp-admin-bar-site-name > a').hover();
    const dropdown = page.locator('#wp-admin-bar-site-name .ab-sub-wrapper');
    await expect(dropdown).toBeVisible();
    await expect(dropdown).toHaveCSS('background-color', 'rgb(0, 0, 0)');
    const entry = dropdown.locator('a').first();
    await entry.hover();
    await waitForTransition(page);
    await expect(entry).toHaveCSS('background-color', 'rgb(235, 148, 58)');
    await expect(entry).toHaveCSS('color', 'rgb(0, 0, 0)');

    // no sounds on the website (the theme Starship Console has its own).
    await expect(page.locator('script[src*="/starship-console-admin/assets/js/sound.js"]')).toHaveCount(0);
});

// @ts-ignore
test('Toolbar on the website stays as it is with another color scheme', async ({ page, wp }) => {
    await wp.setColorScheme('fresh');
    try {
        await page.goto(`${wp.url}/`);
        await expect(page.locator('#wpadminbar')).toBeVisible();
        await expect(page.locator('link#starship-console-admin-bar-css')).toHaveCount(0);
    } finally {
        await wp.setColorScheme('starship');
    }
});
