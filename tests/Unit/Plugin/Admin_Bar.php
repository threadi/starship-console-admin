<?php
/**
 * Tests for class StarshipConsoleAdmin\Plugin\Admin_Bar.
 *
 * @package starship-console-admin
 */

namespace StarshipConsoleAdmin\Tests\Unit\Plugin;

use StarshipConsoleAdmin\Tests\starshipConsoleAdminTests;

/**
 * Object to test functions in class StarshipConsoleAdmin\Plugin\Admin_Bar.
 */
class Admin_Bar extends starshipConsoleAdminTests {

	/**
	 * Show the toolbar in the tests (WordPress hides it on the command line).
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();
		add_filter( 'show_admin_bar', '__return_true' );
	}

	/**
	 * Test if the hook for the front end is registered.
	 *
	 * @return void
	 */
	public function test_init(): void {
		$this->assertSame( 10, has_action( 'wp_enqueue_scripts', array( \StarshipConsoleAdmin\Plugin\Admin_Bar::get_instance(), 'enqueue_style' ) ) );
	}

	/**
	 * Test if the style is not loaded for visitors.
	 *
	 * @return void
	 */
	public function test_not_loaded_for_visitors(): void {
		wp_set_current_user( 0 );
		remove_all_filters( 'show_admin_bar' );

		$this->assertFalse( \StarshipConsoleAdmin\Plugin\Admin_Bar::get_instance()->is_needed() );
		do_action( 'wp_enqueue_scripts' );
		$this->assertFalse( wp_style_is( \StarshipConsoleAdmin\Plugin\Admin_Bar::HANDLE, 'enqueued' ) );
	}

	/**
	 * Test if the style is not loaded for users with another color scheme.
	 *
	 * @return void
	 */
	public function test_not_loaded_for_other_color_schemes(): void {
		$this->log_in_with_color_scheme( 'modern' );

		$this->assertFalse( \StarshipConsoleAdmin\Plugin\Admin_Bar::get_instance()->is_needed() );
		do_action( 'wp_enqueue_scripts' );
		$this->assertFalse( wp_style_is( \StarshipConsoleAdmin\Plugin\Admin_Bar::HANDLE, 'enqueued' ) );
	}

	/**
	 * Test if the style is loaded on the front end for users with the color scheme "Starship Console".
	 *
	 * @return void
	 */
	public function test_loaded_for_starship_users(): void {
		$this->log_in_with_color_scheme( 'starship' );

		$this->assertTrue( \StarshipConsoleAdmin\Plugin\Admin_Bar::get_instance()->is_needed() );
		do_action( 'wp_enqueue_scripts' );
		$this->assertTrue( wp_style_is( \StarshipConsoleAdmin\Plugin\Admin_Bar::HANDLE, 'enqueued' ) );

		// the style depends on the style of the toolbar and uses the minified file.
		$style = wp_styles()->registered[ \StarshipConsoleAdmin\Plugin\Admin_Bar::HANDLE ];
		$this->assertContains( 'admin-bar', $style->deps );
		$this->assertStringEndsWith( '/assets/css/admin-bar.min.css', $style->src );
	}

	/**
	 * Test if the style is not loaded if the user has hidden the toolbar on the front end.
	 *
	 * @return void
	 */
	public function test_not_loaded_without_toolbar(): void {
		$this->log_in_with_color_scheme( 'starship' );
		remove_all_filters( 'show_admin_bar' );
		add_filter( 'show_admin_bar', '__return_false' );

		$this->assertFalse( \StarshipConsoleAdmin\Plugin\Admin_Bar::get_instance()->is_needed() );
	}

	/**
	 * Test if the style is not loaded in the admin area: there the color scheme styles the toolbar.
	 *
	 * @return void
	 */
	public function test_not_loaded_in_admin(): void {
		$this->log_in_with_color_scheme( 'starship' );
		set_current_screen( 'dashboard' );

		$this->assertFalse( \StarshipConsoleAdmin\Plugin\Admin_Bar::get_instance()->is_needed() );

		set_current_screen( 'front' );
	}
}
