<?php
/**
 * Tests for class StarshipConsoleAdmin\Plugin\Init.
 *
 * @package starship-console-admin
 */

namespace StarshipConsoleAdmin\Tests\Unit\Plugin;

use StarshipConsoleAdmin\Tests\starshipConsoleAdminTests;

/**
 * Object to test functions in class StarshipConsoleAdmin\Plugin\Init.
 */
class Init extends starshipConsoleAdminTests {

	/**
	 * Restore the language after each test.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		unload_textdomain( 'starship-console-admin' );
		parent::tear_down();
	}

	/**
	 * Test if the plugin constants are defined.
	 *
	 * @return void
	 */
	public function test_constants(): void {
		$this->assertTrue( defined( 'STARSHIP_CONSOLE_ADMIN_PLUGIN' ) );
		$this->assertTrue( defined( 'STARSHIP_CONSOLE_ADMIN_VERSION' ) );
		$this->assertFileExists( STARSHIP_CONSOLE_ADMIN_PLUGIN );
	}

	/**
	 * Test if the singleton always returns the same object.
	 *
	 * @return void
	 */
	public function test_get_instance(): void {
		$this->assertSame( \StarshipConsoleAdmin\Plugin\Init::get_instance(), \StarshipConsoleAdmin\Plugin\Init::get_instance() );
	}

	/**
	 * Test if the translations are loaded on init.
	 *
	 * @return void
	 */
	public function test_load_textdomain(): void {
		$this->assertSame( 10, has_action( 'init', array( \StarshipConsoleAdmin\Plugin\Init::get_instance(), 'load_textdomain' ) ) );
	}

	/**
	 * Test if the German translation is used with the German locale.
	 *
	 * @return void
	 */
	public function test_german_translation(): void {
		$description = 'Admin color scheme “LCARS” and a login page in the LCARS style. Companion plugin for the Starship Console theme, but works without it.';

		// test 1: English is the default.
		// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
		$this->assertSame( $description, __( $description, 'starship-console-admin' ) );

		// test 2: German with the German locale (set via filter, as the test system has no German language pack).
		// WordPress loads the translation just in time with the first translated text.
		add_filter( 'locale', static fn(): string => 'de_DE' );
		\StarshipConsoleAdmin\Plugin\Init::get_instance()->load_textdomain();
		// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
		$this->assertSame( 'Admin-Farbschema „LCARS“ und eine Login-Seite im LCARS-Stil. Begleit-Plugin zum Theme Starship Console, funktioniert aber auch ohne es.', __( $description, 'starship-console-admin' ) );
		$this->assertTrue( is_textdomain_loaded( 'starship-console-admin' ) );
	}
}
