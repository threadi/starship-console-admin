<?php
/**
 * Tests for class StarshipConsoleAdmin\Plugin\Helper.
 *
 * @package starship-console-admin
 */

namespace StarshipConsoleAdmin\Tests\Unit\Plugin;

use StarshipConsoleAdmin\Tests\starshipConsoleAdminTests;

/**
 * Object to test functions in class StarshipConsoleAdmin\Plugin\Helper.
 */
class Helper extends starshipConsoleAdminTests {

	/**
	 * Test if the URL of a file points into the plugin directory.
	 *
	 * @return void
	 */
	public function test_get_plugin_url(): void {
		$url = \StarshipConsoleAdmin\Plugin\Helper::get_plugin_url( 'assets/css/login.css' );
		$this->assertIsString( $url );
		$this->assertStringStartsWith( 'http', $url );
		$this->assertStringEndsWith( '/assets/css/login.css', $url );
	}

	/**
	 * Test if the path of a file points to an existing file in the plugin directory.
	 *
	 * @return void
	 */
	public function test_get_plugin_path(): void {
		$this->assertFileExists( \StarshipConsoleAdmin\Plugin\Helper::get_plugin_path( 'assets/css/login.css' ) );
		$this->assertFileExists( \StarshipConsoleAdmin\Plugin\Helper::get_plugin_path( '/assets/css/login.css' ) );
	}

	/**
	 * Test if the suffix for style files is ".min" and can be changed via filter.
	 *
	 * @return void
	 */
	public function test_get_style_suffix(): void {
		// test 1: the default (SCRIPT_DEBUG is not set in the tests).
		$this->assertSame( '.min', \StarshipConsoleAdmin\Plugin\Helper::get_style_suffix() );

		// test 2: changed via filter.
		add_filter( 'starship_console_admin_style_suffix', '__return_empty_string' );
		$this->assertSame( '', \StarshipConsoleAdmin\Plugin\Helper::get_style_suffix() );
	}

	/**
	 * Test if the version is the version of the plugin.
	 *
	 * @return void
	 */
	public function test_get_version(): void {
		$this->assertSame( STARSHIP_CONSOLE_ADMIN_VERSION, \StarshipConsoleAdmin\Plugin\Helper::get_version() );
	}
}
