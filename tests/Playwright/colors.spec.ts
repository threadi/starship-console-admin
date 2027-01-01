/**
 * Colors, which WordPress before 7.0 sets as fixed blue values (see the section "WordPress before 7.0"
 * in src/scss/colors.scss). With every supported WordPress version they must look the same.
 */
import { test, expect, pluginFile } from './fixtures';

// @ts-ignore
test.beforeEach(async ({ wp }) => {
    await wp.setColorScheme('starship');
});

// @ts-ignore
test('Form elements, delete links and active plugins use the colors of the scheme', async ({ page, wp }) => {
    await page.goto(wp.adminUrl('plugins.php'));

    // add the elements to the page, so they do not depend on the content of the page.
    const values = await page.evaluate(() => {
        const add = (html: string): HTMLElement => {
            const wrapper = document.createElement('div');
            wrapper.className = 'wp-core-ui';
            wrapper.innerHTML = html;
            document.querySelector('#wpbody-content')!.prepend(wrapper);
            return wrapper.firstElementChild as HTMLElement;
        };
        const checkbox = add('<input type="checkbox" checked>');
        const radio = add('<input type="radio" checked>');
        const deleteLink = add('<button type="button" class="button-link button-link-delete">Delete</button>');
        return {
            checkboxBackground: getComputedStyle(checkbox).backgroundColor,
            checkMark: getComputedStyle(checkbox, '::before').content,
            radioBackground: getComputedStyle(radio).backgroundColor,
            radioDot: getComputedStyle(radio, '::before').backgroundColor,
            deleteLink: getComputedStyle(deleteLink).color,
        };
    });

    expect(values.checkboxBackground).toBe('rgb(168, 90, 15)');
    // white check mark (the SVG of WordPress with fill="#ffffff").
    expect(values.checkMark).toContain('%23ffffff');
    expect(values.radioBackground).toBe('rgb(168, 90, 15)');
    expect(values.radioDot).toBe('rgb(255, 255, 255)');
    expect(values.deleteLink).toBe('rgb(204, 24, 24)');

    // the row of this (active) plugin in the theme color instead of blue.
    await expect(page.locator(`tr.active[data-plugin="${pluginFile}"]:not(.plugin-update-tr) td`).first()).toHaveCSS('background-color', 'rgba(168, 90, 15, 0.08)');
});

// @ts-ignore
test('Primary buttons are orange pills with black text', async ({ page, wp }) => {
    await page.goto(wp.adminUrl('options-general.php'));

    const button = page.locator('#submit');
    await expect(button).toHaveCSS('background-color', 'rgb(235, 148, 58)');
    await expect(button).toHaveCSS('color', 'rgb(0, 0, 0)');
    await expect(button).toHaveCSS('border-top-left-radius', '999px');
});

// @ts-ignore
test('Notices are pills with a colored cap', async ({ page, wp }) => {
    await page.goto(wp.adminUrl('index.php'));

    // a notice as WordPress and plugins output them.
    await page.evaluate(() => {
        document.querySelector('#wpbody-content .wrap h1')!.insertAdjacentHTML('afterend', '<div id="starship-test-notice" class="notice notice-success"><p>Test notice</p></div>');
    });
    const notice = page.locator('#starship-test-notice');
    await expect(notice).toBeVisible();
    await expect(notice).toHaveCSS('border-left-width', '20px');
    // horizontal radius = width of the cap, vertical radius = half of the height.
    await expect(notice).toHaveCSS('border-top-left-radius', /^20px /);
});

// @ts-ignore
test('Other color schemes are not changed', async ({ page, wp }) => {
    await wp.setColorScheme('fresh');
    try {
        await page.goto(wp.adminUrl('index.php'));
        await expect(page.locator('body')).toHaveClass(/admin-color-fresh/);
        await expect(page.locator('link[href*="/starship-console-admin/assets/css/colors"]')).toHaveCount(0);
        await expect(page.locator('#adminmenu .wp-menu-name').first()).not.toHaveCSS('font-family', /Antonio/);
    } finally {
        await wp.setColorScheme('starship');
    }
});
