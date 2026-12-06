/**
 * Updates from GitHub, as WordPress shows them.
 *
 * Runs only with a release (STARSHIP_PLAYGROUND_PLUGIN_DIR=dist/starship-console-admin), as the plugin does not
 * check for updates while it runs from the repository. The requests to WordPress.org and GitHub are answered by a
 * must-use plugin in the Playground, so the test does not depend on these services.
 */
import { test, expect, pluginFile, pluginVersion } from './fixtures';

const FAKE_SERVICES = '/wordpress/wp-content/mu-plugins/starship-test-fake-services.php';

const FAKE_SERVICES_CODE = `<?php
add_filter( 'pre_http_request', function ( $response, $args, $url ) {
	$ok = static fn( string $body ) => array( 'headers' => array(), 'body' => $body, 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => null );
	// no updates from WordPress.org (WordPress asks other sources only after this request).
	if ( str_contains( $url, 'api.wordpress.org/plugins/update-check/' ) ) {
		return $ok( wp_json_encode( array( 'plugins' => array(), 'translations' => array(), 'no_update' => array() ) ) );
	}
	// the latest release on GitHub.
	if ( 'https://api.github.com/repos/threadi/starship-console-admin/releases/latest' === $url ) {
		return $ok( wp_json_encode( array(
			'tag_name' => '99.0.0',
			'assets'   => array(
				array( 'content_type' => 'application/json', 'browser_download_url' => 'https://github.com/threadi/starship-console-admin/releases/download/99.0.0/starship-console-admin.spdx.json' ),
				array( 'content_type' => 'application/zip', 'browser_download_url' => 'https://github.com/threadi/starship-console-admin/releases/download/99.0.0/starship-console-admin.zip' ),
			),
		) ) );
	}
	return $response;
}, 10, 3 );
`;

// @ts-ignore
test.describe('Updates from GitHub', () => {
    // @ts-ignore
    test.skip(pluginVersion().startsWith('@@'), 'Only with a release: from the repository the plugin does not check for updates.');

    // @ts-ignore
    test.beforeEach(async ({ wp }) => {
        await wp.writeFile(FAKE_SERVICES, FAKE_SERVICES_CODE);
        await wp.php("delete_site_transient( 'update_plugins' ); delete_site_transient( 'starship_console_admin_latest_release' );");
    });

    // @ts-ignore
    test.afterEach(async ({ wp }) => {
        await wp.deleteFile(FAKE_SERVICES);
        await wp.php("delete_site_transient( 'update_plugins' ); delete_site_transient( 'starship_console_admin_latest_release' );");
    });

    // @ts-ignore
    test('WordPress shows the new release', async ({ page, wp }) => {
        // the update check of WordPress.
        await page.goto(wp.adminUrl('update-core.php?force-check=1'));
        const row = page.locator('#update-plugins-table tr', { hasText: 'Starship Console Admin' });
        await expect(row).toContainText(`You have version ${pluginVersion()} installed. Update to 99.0.0.`);
        await expect(row.locator('img')).toHaveAttribute('src', /\/starship-console-admin\/assets\/images\/icon\.svg$/);

        // the notice in the plugin list, with the option for auto-updates.
        await page.goto(wp.adminUrl('plugins.php'));
        await expect(page.locator(`tr.plugin-update-tr[data-plugin="${pluginFile}"]`)).toContainText('There is a new version of Starship Console Admin available.');
        await expect(page.locator(`tr[data-plugin="${pluginFile}"]:not(.plugin-update-tr) .column-auto-updates`)).toContainText(/auto-updates/i);
    });
});
