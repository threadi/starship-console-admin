import { test, expect } from './fixtures';

/**
 * Record the frequencies of all tones instead of only playing them.
 */
const RECORD_TONES = `
window.__tones = [];
const AudioContextClass = window.AudioContext || window.webkitAudioContext;
if (AudioContextClass) {
    const createOscillator = AudioContextClass.prototype.createOscillator;
    AudioContextClass.prototype.createOscillator = function () {
        const oscillator = createOscillator.call(this);
        const setValueAtTime = oscillator.frequency.setValueAtTime.bind(oscillator.frequency);
        oscillator.frequency.setValueAtTime = (value, time) => {
            window.__tones.push(Math.round(value));
            return setValueAtTime(value, time);
        };
        return oscillator;
    };
}
`;

/**
 * Return the tones played since the last call.
 *
 * @param page The page.
 */
// @ts-ignore
async function playedTones(page): Promise<number[]> {
    // @ts-ignore
    return page.evaluate(() => window.__tones.splice(0));
}

// @ts-ignore
test.beforeEach(async ({ page, wp }) => {
    await wp.setColorScheme('starship');
    await wp.setSound(true);
    await page.addInitScript(RECORD_TONES);
});

// @ts-ignore
test('Controls play their tones', async ({ page, wp }) => {
    await page.goto(wp.adminUrl('index.php'));
    await expect(page.locator('script[src*="/starship-console-admin/assets/js/sound.js"]')).toHaveCount(1);

    // a button.
    await page.locator('#show-settings-link').click();
    await expect.poll(() => playedTones(page)).toEqual([1046]);

    // a checkbox.
    await page.locator('#screen-options-wrap input[type="checkbox"]').first().click();
    await expect.poll(() => playedTones(page)).toEqual([660, 990]);

    // links, which stay on the page: in the content and in the admin menu.
    await page.evaluate(() => {
        const link = document.createElement('a');
        link.id = 'starship-test-anchor';
        link.href = '#wpbody';
        link.textContent = 'Anchor';
        document.querySelector('#wpbody-content')!.prepend(link);
        const menuLink = document.createElement('a');
        menuLink.id = 'starship-test-menu-anchor';
        menuLink.href = '#wpbody';
        menuLink.textContent = 'Menu anchor';
        document.querySelector('#adminmenu')!.prepend(menuLink);
    });
    await page.locator('#starship-test-anchor').click();
    await expect.poll(() => playedTones(page)).toEqual([1568]);
    await page.locator('#starship-test-menu-anchor').click();
    await expect.poll(() => playedTones(page)).toEqual([1318, 1760]);
});

// @ts-ignore
test('Links open their page after the tone', async ({ page, wp }) => {
    await page.goto(wp.adminUrl('index.php'));

    await Promise.all([page.waitForURL(/edit\.php\?post_type=page/), page.locator('#menu-pages > a').click()]);
    await expect(page.locator('#wpbody h1')).toBeVisible();
});

// @ts-ignore
test('Links cancelled by other scripts are not followed', async ({ page, wp }) => {
    await page.goto(wp.adminUrl('index.php'));

    // a link with a confirmation, as WordPress uses it (handler of jQuery on document).
    await page.evaluate(() => {
        const link = document.createElement('a');
        link.id = 'starship-test-link';
        link.href = 'plugins.php';
        link.textContent = 'Delete';
        document.querySelector('#wpbody-content')!.prepend(link);
        // @ts-ignore
        window.jQuery(document).on('click', '#starship-test-link', (event: Event) => {
            if (!window.confirm('Really?')) {
                event.preventDefault();
            }
        });
    });

    page.once('dialog', (dialog: { dismiss: () => Promise<void> }) => dialog.dismiss());
    await page.locator('#starship-test-link').click();
    await page.waitForTimeout(500);
    await expect(page).toHaveURL(/index\.php/);
});

// @ts-ignore
test('Sounds can be switched off and on in the profile', async ({ page, wp }) => {
    await page.goto(wp.adminUrl('profile.php'));

    const field = page.locator('#starship_console_admin_sound');
    await expect(field).toBeChecked();

    // switch off: the script is no longer loaded and nothing plays.
    await field.uncheck();
    await Promise.all([page.waitForURL(/updated=1/), page.locator('#submit').click()]);
    await expect(page.locator('#starship_console_admin_sound')).not.toBeChecked();
    await expect(page.locator('script[src*="/starship-console-admin/assets/js/sound.js"]')).toHaveCount(0);
    await playedTones(page);
    await page.locator('#comment_shortcuts').click();
    await page.waitForTimeout(300);
    expect(await playedTones(page)).toEqual([]);
    await page.locator('#comment_shortcuts').click();

    // switch on again.
    await page.locator('#starship_console_admin_sound').check();
    await Promise.all([page.waitForURL(/updated=1/), page.locator('#submit').click()]);
    await expect(page.locator('#starship_console_admin_sound')).toBeChecked();
    await expect(page.locator('script[src*="/starship-console-admin/assets/js/sound.js"]')).toHaveCount(1);
});

// @ts-ignore
test('No sounds with another color scheme', async ({ page, wp }) => {
    await wp.setColorScheme('fresh');
    try {
        await page.goto(wp.adminUrl('index.php'));
        await expect(page.locator('script[src*="/starship-console-admin/assets/js/sound.js"]')).toHaveCount(0);
    } finally {
        await wp.setColorScheme('starship');
    }
});
