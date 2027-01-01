<?php
/**
 * Tests for class StarshipConsoleAdmin\Plugin\Color_Scheme.
 *
 * @package starship-console-admin
 */

namespace StarshipConsoleAdmin\Tests\Unit\Plugin;

use StarshipConsoleAdmin\Tests\starshipConsoleAdminTests;

/**
 * Object to test functions in class StarshipConsoleAdmin\Plugin\Color_Scheme.
 */
class Color_Scheme extends starshipConsoleAdminTests {

	/**
	 * Test if the color scheme is registered with its name, colors and style file during admin_init.
	 *
	 * @return void
	 */
	public function test_register(): void {
		global $_wp_admin_css_colors;

		// the hook is registered by the initialization of the plugin.
		$this->assertSame( 10, has_action( 'admin_init', array( \StarshipConsoleAdmin\Plugin\Color_Scheme::get_instance(), 'register' ) ) );

		\StarshipConsoleAdmin\Plugin\Color_Scheme::get_instance()->register();

		$this->assertIsArray( $_wp_admin_css_colors );
		$this->assertArrayHasKey( 'starship', $_wp_admin_css_colors );

		$scheme = $_wp_admin_css_colors['starship'];
		$this->assertSame( 'Starship Console', $scheme->name );
		$this->assertSame( array( '#000000', '#eb943a', '#baa4e5', '#8899ff' ), $scheme->colors );
		$this->assertSame( '#baa4e5', $scheme->icon_colors['base'] );
		$this->assertStringContainsString( 'starship-console-admin/assets/css/colors', $scheme->url );
	}

	/**
	 * Test if the URL of the style file points to the minified file and contains the version.
	 *
	 * @return void
	 */
	public function test_get_style_url(): void {
		$url = \StarshipConsoleAdmin\Plugin\Color_Scheme::get_instance()->get_style_url();
		$this->assertIsString( $url );
		$this->assertStringContainsString( '/assets/css/colors.min.css', $url );
		$this->assertStringContainsString( 'ver=', $url );
	}

	/**
	 * Test if the URL of the style file points to the unminified file if the suffix is empty (as with SCRIPT_DEBUG).
	 *
	 * @return void
	 */
	public function test_get_style_url_without_suffix(): void {
		add_filter( 'starship_console_admin_style_suffix', '__return_empty_string' );

		$url = \StarshipConsoleAdmin\Plugin\Color_Scheme::get_instance()->get_style_url();
		$this->assertStringContainsString( '/assets/css/colors.css', $url );
		$this->assertStringNotContainsString( '.min.css', $url );
	}

	/**
	 * Test if the check for the use of the color scheme respects the setting of the user.
	 *
	 * @return void
	 */
	public function test_is_used_by(): void {
		$color_scheme = \StarshipConsoleAdmin\Plugin\Color_Scheme::get_instance();

		// test 1: no user is logged in.
		wp_set_current_user( 0 );
		$this->assertFalse( $color_scheme->is_used_by() );

		// test 2: a user with another color scheme.
		$other_user_id = $this->log_in_with_color_scheme( 'ocean' );
		$this->assertFalse( $color_scheme->is_used_by() );
		$this->assertFalse( $color_scheme->is_used_by( $other_user_id ) );

		// test 3: a user with the color scheme "Starship Console".
		$starship_user_id = $this->log_in_with_color_scheme( 'starship' );
		$this->assertTrue( $color_scheme->is_used_by() );
		$this->assertTrue( $color_scheme->is_used_by( $starship_user_id ) );

		// test 4: another user given explicitly while the console user is logged in.
		$this->assertFalse( $color_scheme->is_used_by( $other_user_id ) );
	}
}
