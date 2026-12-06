<?php
/**
 * Tests for class StarshipConsoleAdmin\Plugin\Uninstall.
 *
 * @package starship-console-admin
 */

namespace StarshipConsoleAdmin\Tests\Unit\Plugin;

use StarshipConsoleAdmin\Tests\starshipConsoleAdminTests;

/**
 * Object to test functions in class StarshipConsoleAdmin\Plugin\Uninstall.
 */
class Uninstall extends starshipConsoleAdminTests {

	/**
	 * Test if the uninstallation resets only the users with the color scheme "LCARS".
	 *
	 * @return void
	 */
	public function test_run(): void {
		$lcars_user_1 = $this->log_in_with_color_scheme( 'lcars' );
		$lcars_user_2 = $this->log_in_with_color_scheme( 'lcars', 'editor' );
		$ocean_user   = $this->log_in_with_color_scheme( 'ocean' );

		\StarshipConsoleAdmin\Plugin\Uninstall::get_instance()->run();

		// the users with "LCARS" get the default color scheme of WordPress back.
		$this->assertSame( '', get_user_meta( $lcars_user_1, 'admin_color', true ) );
		$this->assertSame( '', get_user_meta( $lcars_user_2, 'admin_color', true ) );

		// other users keep their color scheme.
		$this->assertSame( 'ocean', get_user_meta( $ocean_user, 'admin_color', true ) );
	}

	/**
	 * Test if the uninstallation removes the setting of the sounds of all users.
	 *
	 * @return void
	 */
	public function test_run_removes_sound_setting(): void {
		$lcars_user = $this->log_in_with_color_scheme( 'lcars' );
		$ocean_user = $this->log_in_with_color_scheme( 'ocean' );
		update_user_meta( $lcars_user, \StarshipConsoleAdmin\Plugin\Sound::META_KEY, 'off' );
		update_user_meta( $ocean_user, \StarshipConsoleAdmin\Plugin\Sound::META_KEY, 'off' );

		\StarshipConsoleAdmin\Plugin\Uninstall::get_instance()->run();

		$this->assertSame( '', get_user_meta( $lcars_user, \StarshipConsoleAdmin\Plugin\Sound::META_KEY, true ) );
		$this->assertSame( '', get_user_meta( $ocean_user, \StarshipConsoleAdmin\Plugin\Sound::META_KEY, true ) );
	}

	/**
	 * Test if the uninstallation removes the cached data of the latest release on GitHub.
	 *
	 * @return void
	 */
	public function test_run_removes_release_cache(): void {
		set_site_transient( \StarshipConsoleAdmin\Plugin\Updates::TRANSIENT_NAME, array( 'version' => '1.0.0' ) );

		\StarshipConsoleAdmin\Plugin\Uninstall::get_instance()->run();

		$this->assertFalse( get_site_transient( \StarshipConsoleAdmin\Plugin\Updates::TRANSIENT_NAME ) );
	}

	/**
	 * Test if uninstall.php runs the uninstallation when WordPress calls it.
	 *
	 * @return void
	 */
	public function test_uninstall_file(): void {
		$lcars_user = $this->log_in_with_color_scheme( 'lcars' );

		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'starship-console-admin/starship-console-admin.php' );
		}
		require TESTS_PLUGIN_DIR . '/uninstall.php';

		$this->assertSame( '', get_user_meta( $lcars_user, 'admin_color', true ) );
	}
}
