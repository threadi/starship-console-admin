<?php
/**
 * Tests for this plugin in a multisite.
 *
 * Run with: composer test-multisite
 *
 * @package starship-console-admin
 */

namespace StarshipConsoleAdmin\Tests\Unit\Plugin;

use StarshipConsoleAdmin\Plugin\Admin_Bar;
use StarshipConsoleAdmin\Plugin\Color_Scheme;
use StarshipConsoleAdmin\Plugin\Sound;
use StarshipConsoleAdmin\Plugin\Uninstall;
use StarshipConsoleAdmin\Tests\starshipConsoleAdminTests;

/**
 * Object to test this plugin in a multisite.
 *
 * @group multisite
 */
class Multisite extends starshipConsoleAdminTests {

	/**
	 * The ID of the second website of the network.
	 *
	 * @var int
	 */
	private int $site_id = 0;

	/**
	 * Create a second website, only in a multisite.
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();

		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Only in a multisite (composer test-multisite).' );
		}

		$this->site_id = (int) self::factory()->blog->create();
		$_POST         = array();
	}

	/**
	 * Go back to the main website after each test.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		restore_current_blog();
		$_POST = array();
		set_current_screen( 'front' );
		parent::tear_down();
	}

	/**
	 * Test if the color scheme of a user applies to all websites of the network.
	 *
	 * @return void
	 */
	public function test_color_scheme_on_all_websites(): void {
		$user_id = $this->log_in_with_color_scheme( 'starship' );
		add_user_to_blog( $this->site_id, $user_id, 'editor' );

		switch_to_blog( $this->site_id );

		// the color scheme is registered on the second website as well.
		Color_Scheme::get_instance()->register();
		global $_wp_admin_css_colors;
		$this->assertArrayHasKey( Color_Scheme::KEY, $_wp_admin_css_colors );

		// the user uses it there, too.
		$this->assertTrue( Color_Scheme::get_instance()->is_used_by( $user_id ) );
	}

	/**
	 * Test if the toolbar style is loaded on the front end of the second website.
	 *
	 * @return void
	 */
	public function test_admin_bar_on_second_website(): void {
		$user_id = $this->log_in_with_color_scheme( 'starship' );
		add_user_to_blog( $this->site_id, $user_id, 'editor' );
		add_filter( 'show_admin_bar', '__return_true' );

		switch_to_blog( $this->site_id );

		$this->assertTrue( Admin_Bar::get_instance()->is_needed() );
	}

	/**
	 * Test if the sound setting of a user applies to all websites of the network.
	 *
	 * @return void
	 */
	public function test_sound_setting_on_all_websites(): void {
		$user_id = $this->log_in_with_color_scheme( 'starship' );
		add_user_to_blog( $this->site_id, $user_id, 'administrator' );

		// switch the sounds off on the second website.
		switch_to_blog( $this->site_id );
		$_POST = array( Sound::FIELD . '_nonce' => wp_create_nonce( Sound::NONCE_ACTION ) );
		Sound::get_instance()->save_field( $user_id );
		restore_current_blog();

		// they are off on the main website, too.
		$this->assertFalse( Sound::get_instance()->is_enabled_for( $user_id ) );
	}

	/**
	 * Test if only super admins may change the sound setting of other users (as WordPress allows
	 * only them to edit other users in a multisite).
	 *
	 * @return void
	 */
	public function test_sound_setting_of_other_users(): void {
		$other_id = $this->log_in_with_color_scheme( 'starship', 'editor' );
		$admin_id = $this->log_in_with_color_scheme( 'starship' );
		$_POST    = array( Sound::FIELD . '_nonce' => wp_create_nonce( Sound::NONCE_ACTION ) );

		// test 1: an administrator of the website, but no super admin.
		Sound::get_instance()->save_field( $other_id );
		$this->assertSame( '', get_user_meta( $other_id, Sound::META_KEY, true ) );

		// test 2: a super admin.
		grant_super_admin( $admin_id );
		Sound::get_instance()->save_field( $other_id );
		$this->assertSame( 'off', get_user_meta( $other_id, Sound::META_KEY, true ) );
		revoke_super_admin( $admin_id );
	}

	/**
	 * Test if the uninstallation resets the users of all websites.
	 *
	 * @return void
	 */
	public function test_uninstall_in_network(): void {
		$user_main   = $this->log_in_with_color_scheme( 'starship' );
		$user_second = $this->log_in_with_color_scheme( 'starship' );
		add_user_to_blog( $this->site_id, $user_second, 'editor' );
		remove_user_from_blog( $user_second, get_main_site_id() );
		update_user_meta( $user_second, Sound::META_KEY, 'off' );

		Uninstall::get_instance()->run();

		$this->assertSame( '', get_user_meta( $user_main, 'admin_color', true ) );
		$this->assertSame( '', get_user_meta( $user_second, 'admin_color', true ) );
		$this->assertSame( '', get_user_meta( $user_second, Sound::META_KEY, true ) );
	}
}
