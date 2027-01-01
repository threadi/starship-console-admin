import { test, expect, contrastOf, waitForTransition } from './fixtures';

/**
 * Minimum contrast between text and background of the menu entries.
 *
 * 3 is the WCAG minimum for large text and controls; it catches unreadable entries such as
 * orange text on an orange pill.
 */
const MIN_CONTRAST = 3;

// @ts-ignore
test.beforeEach(async ({ wp }) => {
    await wp.setColorScheme('starship');
});

for (const adminPage of ['index.php', 'upload.php']) {
    // @ts-ignore
    test(`Entries of the admin menu are readable on hover and focus (${adminPage})`, async ({ page, wp }) => {
        await page.goto(wp.adminUrl(adminPage));

        const problems: string[] = [];
        const links = page.locator('#adminmenu a.menu-top, #adminmenu .wp-submenu a');
        const count = await links.count();
        expect(count).toBeGreaterThan(10);

        for (let i = 0; i < count; i++) {
            const link = links.nth(i);

            // keyboard focus: WordPress opens the flyout itself.
            await link.focus();
            await waitForTransition(page);
            if (await link.isVisible()) {
                const result = await contrastOf(link);
                if (result.ratio < MIN_CONTRAST) {
                    problems.push(`focus "${result.text}": ${result.color} on ${result.background} (${result.ratio})`);
                }
            }

            // mouse: hover the menu item first, so its flyout opens.
            const isSubmenuEntry = await link.evaluate((el: Element) => !!el.closest('.wp-submenu'));
            if (isSubmenuEntry) {
                await link.locator('xpath=ancestor::li[contains(@class, "menu-top")]/a').hover();
                await waitForTransition(page);
            }
            if (!(await link.isVisible())) {
                continue;
            }
            try {
                await link.hover({ timeout: 2000 });
            } catch {
                // outside the window: checked with the keyboard focus above.
                continue;
            }
            await waitForTransition(page);
            const result = await contrastOf(link);
            if (result.ratio < MIN_CONTRAST) {
                problems.push(`hover "${result.text}": ${result.color} on ${result.background} (${result.ratio})`);
            }
        }

        await page.mouse.move(800, 700);
        expect(problems).toEqual([]);
    });
}

// @ts-ignore
test('Entries of the toolbar dropdowns are readable on hover and focus', async ({ page, wp }) => {
    await page.goto(wp.adminUrl('index.php'));

    const problems: string[] = [];
    const links = page.locator('#wpadminbar .ab-submenu a.ab-item');
    const count = await links.count();
    expect(count).toBeGreaterThan(3);

    for (let i = 0; i < count; i++) {
        const link = links.nth(i);
        await link.locator('xpath=ancestor::li[contains(@class, "menupop")][last()]/*[contains(@class, "ab-item")][1]').hover();
        await waitForTransition(page);
        if (!(await link.isVisible())) {
            continue;
        }
        await link.hover();
        await waitForTransition(page);
        const result = await contrastOf(link);
        if (result.ratio < MIN_CONTRAST) {
            problems.push(`hover "${result.text}": ${result.color} on ${result.background} (${result.ratio})`);
        }
    }

    expect(problems).toEqual([]);
});

// @ts-ignore
test('Flyout menus are console panels', async ({ page, wp }) => {
    await page.goto(wp.adminUrl('index.php'));

    // the flyout of "Posts" (not the current menu item).
    await page.locator('#menu-posts > a').hover();
    await waitForTransition(page);
    const flyout = page.locator('#menu-posts .wp-submenu');
    await expect(flyout).toBeVisible();
    await expect(flyout).toHaveCSS('border-top-right-radius', '18px');
    await expect(flyout).toHaveCSS('background-color', 'rgb(0, 0, 0)');
    await expect(flyout).toHaveCSS('box-shadow', /rgb\(186, 164, 229\)/);

    // the hovered menu item is a pill without the arrow of WordPress.
    const item = page.locator('#menu-posts > a');
    await expect(item).toHaveCSS('background-color', 'rgb(235, 148, 58)');
    await expect(page.locator('#menu-posts')).toHaveCSS('background-color', 'rgba(0, 0, 0, 0)');
    // @ts-ignore
    const arrow = await page.locator('#menu-posts').evaluate((el: Element) => getComputedStyle(el, '::after').display);
    expect(arrow).toBe('none');

    // an entry of the flyout becomes a pill on hover.
    const entry = flyout.locator('a').nth(1);
    await entry.hover();
    await waitForTransition(page);
    await expect(entry).toHaveCSS('background-color', 'rgb(235, 148, 58)');
    await expect(entry).toHaveCSS('color', 'rgb(0, 0, 0)');
});

// @ts-ignore
test('Toolbar dropdowns are console panels', async ({ page, wp }) => {
    await page.goto(wp.adminUrl('index.php'));

    await page.locator('#wp-admin-bar-new-content > a').hover();
    const dropdown = page.locator('#wp-admin-bar-new-content .ab-sub-wrapper');
    await expect(dropdown).toBeVisible();
    await expect(dropdown).toHaveCSS('background-color', 'rgb(0, 0, 0)');
    await expect(dropdown).toHaveCSS('border-bottom-right-radius', '18px');

    const entry = dropdown.locator('a').first();
    await entry.hover();
    await waitForTransition(page);
    await expect(entry).toHaveCSS('background-color', 'rgb(235, 148, 58)');
});
