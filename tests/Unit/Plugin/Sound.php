<?php
/**
 * Tests for class StarshipConsoleAdmin\Plugin\Sound.
 *
 * @package starship-console-admin
 */

namespace StarshipConsoleAdmin\Tests\Unit\Plugin;

use StarshipConsoleAdmin\Plugin\Sound as Sound_Object;
use StarshipConsoleAdmin\Tests\starshipConsoleAdminTests;

/**
 * Object to test functions in class StarshipConsoleAdmin\Plugin\Sound.
 */
class Sound extends starshipConsoleAdminTests {

	/**
	 * Remove the form data and go back to the front end after each test.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		$_POST = array();
		set_current_screen( 'front' );
		parent::tear_down();
	}

	/**
	 * Show the dashboard in the current request.
	 *
	 * @return void
	 */
	private function go_to_dashboard(): void {
		set_current_screen( 'dashboard' );
	}

	/**
	 * Test if the hooks are registered.
	 *
	 * @return void
	 */
	public function test_init(): void {
		$sound = Sound_Object::get_instance();
		$this->assertSame( 10, has_action( 'admin_enqueue_scripts', array( $sound, 'enqueue_script' ) ) );
		$this->assertSame( 10, has_action( 'personal_options', array( $sound, 'show_field' ) ) );
		$this->assertSame( 10, has_action( 'personal_options_update', array( $sound, 'save_field' ) ) );
		$this->assertSame( 10, has_action( 'edit_user_profile_update', array( $sound, 'save_field' ) ) );
	}

	/**
	 * Test if the sounds are on by default and can be switched off per user.
	 *
	 * @return void
	 */
	public function test_is_enabled_for(): void {
		$user_1 = $this->log_in_with_color_scheme( 'starship' );
		$user_2 = $this->log_in_with_color_scheme( 'starship' );

		// test 1: on by default.
		$this->assertTrue( Sound_Object::get_instance()->is_enabled_for( $user_1 ) );

		// test 2: off for one user only.
		update_user_meta( $user_1, Sound_Object::META_KEY, 'off' );
		$this->assertFalse( Sound_Object::get_instance()->is_enabled_for( $user_1 ) );
		$this->assertTrue( Sound_Object::get_instance()->is_enabled_for( $user_2 ) );

		// test 3: the current user (user 2 is logged in).
		$this->assertTrue( Sound_Object::get_instance()->is_enabled_for() );
	}

	/**
	 * Test if the script is loaded in the dashboard for users with the color scheme "Starship Console".
	 *
	 * @return void
	 */
	public function test_enqueue_script(): void {
		$this->log_in_with_color_scheme( 'starship' );
		$this->go_to_dashboard();

		$this->assertTrue( Sound_Object::get_instance()->is_needed() );
		do_action( 'admin_enqueue_scripts', 'index.php' );
		$this->assertTrue( wp_script_is( Sound_Object::HANDLE, 'enqueued' ) );

		$script = wp_scripts()->registered[ Sound_Object::HANDLE ];
		$this->assertStringEndsWith( 'assets/js/sound.js', $script->src );

		// the settings are passed to the script.
		$before = wp_scripts()->get_data( Sound_Object::HANDLE, 'before' );
		$this->assertIsArray( $before );
		$this->assertStringContainsString( 'window.starshipConsoleAdminSound = {"volume":40,"delay":110};', implode( '', $before ) );
	}

	/**
	 * Test if the settings of the script can be changed with the filter.
	 *
	 * @return void
	 */
	public function test_enqueue_script_with_filter(): void {
		$this->log_in_with_color_scheme( 'starship' );
		$this->go_to_dashboard();
		add_filter(
			'starship_console_admin_sound_config',
			static fn(): array => array(
				'volume' => 10,
				'delay'  => 0,
			)
		);

		do_action( 'admin_enqueue_scripts', 'index.php' );

		$before = wp_scripts()->get_data( Sound_Object::HANDLE, 'before' );
		$this->assertIsArray( $before );
		$this->assertStringContainsString( '{"volume":10,"delay":0}', implode( '', $before ) );
	}

	/**
	 * Test if the script is not loaded for other color schemes, switched off sounds or on the front end.
	 *
	 * @return void
	 */
	public function test_not_loaded(): void {
		// test 1: another color scheme.
		$this->log_in_with_color_scheme( 'ocean' );
		$this->go_to_dashboard();
		$this->assertFalse( Sound_Object::get_instance()->is_needed() );

		// test 2: "Starship Console", but the sounds are switched off.
		$user_id = $this->log_in_with_color_scheme( 'starship' );
		update_user_meta( $user_id, Sound_Object::META_KEY, 'off' );
		$this->assertFalse( Sound_Object::get_instance()->is_needed() );
		do_action( 'admin_enqueue_scripts', 'index.php' );
		$this->assertFalse( wp_script_is( Sound_Object::HANDLE, 'enqueued' ) );

		// test 3: "Starship Console" on the front end.
		delete_user_meta( $user_id, Sound_Object::META_KEY );
		set_current_screen( 'front' );
		$this->assertFalse( Sound_Object::get_instance()->is_needed() );
	}

	/**
	 * Test the field in the profile.
	 *
	 * @return void
	 */
	public function test_show_field(): void {
		$user_id = $this->log_in_with_color_scheme( 'starship' );
		$user    = get_userdata( $user_id );
		$this->assertInstanceOf( \WP_User::class, $user );

		// test 1: checked by default, with a nonce.
		ob_start();
		Sound_Object::get_instance()->show_field( $user );
		$html = (string) ob_get_clean();
		$this->assertStringContainsString( 'name="' . Sound_Object::FIELD . '"', $html );
		$this->assertStringContainsString( "checked='checked'", $html );
		$this->assertStringContainsString( 'name="' . Sound_Object::FIELD . '_nonce"', $html );

		// test 2: not checked if the sounds are switched off.
		update_user_meta( $user_id, Sound_Object::META_KEY, 'off' );
		ob_start();
		Sound_Object::get_instance()->show_field( $user );
		$html = (string) ob_get_clean();
		$this->assertStringNotContainsString( "checked='checked'", $html );
	}

	/**
	 * Test saving the field from the profile.
	 *
	 * @return void
	 */
	public function test_save_field(): void {
		$user_id = $this->log_in_with_color_scheme( 'starship' );

		// test 1: without nonce nothing is saved.
		$_POST = array();
		Sound_Object::get_instance()->save_field( $user_id );
		$this->assertSame( '', get_user_meta( $user_id, Sound_Object::META_KEY, true ) );

		// test 2: unchecked box switches the sounds off.
		$_POST = array( Sound_Object::FIELD . '_nonce' => wp_create_nonce( Sound_Object::NONCE_ACTION ) );
		Sound_Object::get_instance()->save_field( $user_id );
		$this->assertSame( 'off', get_user_meta( $user_id, Sound_Object::META_KEY, true ) );

		// test 3: checked box switches them on again (and removes the setting).
		$_POST[ Sound_Object::FIELD ] = '1';
		Sound_Object::get_instance()->save_field( $user_id );
		$this->assertSame( '', get_user_meta( $user_id, Sound_Object::META_KEY, true ) );
	}

	/**
	 * Test if nothing is saved with an invalid nonce.
	 *
	 * @return void
	 */
	public function test_save_field_with_invalid_nonce(): void {
		$user_id = $this->log_in_with_color_scheme( 'starship' );

		// test 1: a nonce for another action.
		$_POST = array( Sound_Object::FIELD . '_nonce' => wp_create_nonce( 'another-action' ) );
		Sound_Object::get_instance()->save_field( $user_id );
		$this->assertSame( '', get_user_meta( $user_id, Sound_Object::META_KEY, true ) );

		// test 2: no valid nonce at all.
		$_POST = array( Sound_Object::FIELD . '_nonce' => 'invalid' );
		Sound_Object::get_instance()->save_field( $user_id );
		$this->assertSame( '', get_user_meta( $user_id, Sound_Object::META_KEY, true ) );
	}

	/**
	 * Test if the setting is saved via the hooks of the profile: own profile and profile of another user.
	 *
	 * @return void
	 */
	public function test_save_field_via_profile_hooks(): void {
		$editor_id = $this->log_in_with_color_scheme( 'starship', 'editor' );
		$admin_id  = $this->log_in_with_color_scheme( 'starship' );
		if ( is_multisite() ) {
			grant_super_admin( $admin_id );
		}
		$_POST = array( Sound_Object::FIELD . '_nonce' => wp_create_nonce( Sound_Object::NONCE_ACTION ) );

		// WordPress itself checks a changed e-mail address on this hook; the form here has no e-mail field.
		remove_action( 'personal_options_update', 'send_confirmation_on_profile_email' );

		// test 1: the administrator saves the own profile ("Profile" page).
		do_action( 'personal_options_update', $admin_id );
		$this->assertSame( 'off', get_user_meta( $admin_id, Sound_Object::META_KEY, true ) );

		// test 2: the administrator saves the profile of the editor ("Edit User" page).
		do_action( 'edit_user_profile_update', $editor_id );
		$this->assertSame( 'off', get_user_meta( $editor_id, Sound_Object::META_KEY, true ) );

		// test 3: the setting of the administrator is not changed by that.
		$_POST[ Sound_Object::FIELD ] = '1';
		do_action( 'edit_user_profile_update', $editor_id );
		$this->assertSame( '', get_user_meta( $editor_id, Sound_Object::META_KEY, true ) );
		$this->assertSame( 'off', get_user_meta( $admin_id, Sound_Object::META_KEY, true ) );
	}

	/**
	 * Test if the setting is shown on the profile page of WordPress.
	 *
	 * @return void
	 */
	public function test_field_on_profile_page(): void {
		$user_id = $this->log_in_with_color_scheme( 'starship' );
		$user    = get_userdata( $user_id );
		$this->assertInstanceOf( \WP_User::class, $user );

		ob_start();
		do_action( 'personal_options', $user );
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'user-starship-console-admin-sound-wrap', $html );
	}

	/**
	 * Test if users may not change the setting of other users without permission.
	 *
	 * @return void
	 */
	public function test_save_field_without_permission(): void {
		$admin_id = $this->log_in_with_color_scheme( 'starship' );
		$this->log_in_with_color_scheme( 'starship', 'subscriber' );

		$_POST = array( Sound_Object::FIELD . '_nonce' => wp_create_nonce( Sound_Object::NONCE_ACTION ) );
		Sound_Object::get_instance()->save_field( $admin_id );

		$this->assertSame( '', get_user_meta( $admin_id, Sound_Object::META_KEY, true ) );
	}
}
