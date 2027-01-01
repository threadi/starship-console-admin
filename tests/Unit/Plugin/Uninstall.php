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
	 * Test if the uninstallation resets only the users with the color scheme "Starship Console".
	 *
	 * @return void
	 */
	public function test_run(): void {
		$starship_user_1 = $this->log_in_with_color_scheme( 'starship' );
		$starship_user_2 = $this->log_in_with_color_scheme( 'starship', 'editor' );
		$ocean_user   = $this->log_in_with_color_scheme( 'ocean' );

		\StarshipConsoleAdmin\Plugin\Uninstall::get_instance()->run();

		// the users with "Starship Console" get the default color scheme of WordPress back.
		$this->assertSame( '', get_user_meta( $starship_user_1, 'admin_color', true ) );
		$this->assertSame( '', get_user_meta( $starship_user_2, 'admin_color', true ) );

		// other users keep their color scheme.
		$this->assertSame( 'ocean', get_user_meta( $ocean_user, 'admin_color', true ) );
	}

	/**
	 * Test if the uninstallation removes the setting of the sounds of all users.
	 *
	 * @return void
	 */
	public function test_run_removes_sound_setting(): void {
		$starship_user = $this->log_in_with_color_scheme( 'starship' );
		$ocean_user = $this->log_in_with_color_scheme( 'ocean' );
		update_user_meta( $starship_user, \StarshipConsoleAdmin\Plugin\Sound::META_KEY, 'off' );
		update_user_meta( $ocean_user, \StarshipConsoleAdmin\Plugin\Sound::META_KEY, 'off' );

		\StarshipConsoleAdmin\Plugin\Uninstall::get_instance()->run();

		$this->assertSame( '', get_user_meta( $starship_user, \StarshipConsoleAdmin\Plugin\Sound::META_KEY, true ) );
		$this->assertSame( '', get_user_meta( $ocean_user, \StarshipConsoleAdmin\Plugin\Sound::META_KEY, true ) );
	}

	/**
	 * Test if uninstall.php runs the uninstallation when WordPress calls it.
	 *
	 * @return void
	 */
	public function test_uninstall_file(): void {
		$starship_user = $this->log_in_with_color_scheme( 'starship' );

		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'starship-console-admin/starship-console-admin.php' );
		}
		require TESTS_PLUGIN_DIR . '/uninstall.php';

		$this->assertSame( '', get_user_meta( $starship_user, 'admin_color', true ) );
	}
}
