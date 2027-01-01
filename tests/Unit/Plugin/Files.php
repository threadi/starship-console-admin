<?php
/**
 * Tests for the files the plugin ships: styles, font, translations and file headers.
 *
 * @package starship-console-admin
 */

namespace StarshipConsoleAdmin\Tests\Unit\Plugin;

use StarshipConsoleAdmin\Tests\starshipConsoleAdminTests;

/**
 * Object to test the files of the plugin.
 */
class Files extends starshipConsoleAdminTests {

	/**
	 * Return the style and script files and a text each of them must contain.
	 *
	 * @return array<string,array{0: string, 1: string}>
	 */
	public static function provide_style_files(): array {
		return array(
			'color scheme'           => array( 'assets/css/colors.css', '--wp-admin-theme-color: #a85a0f' ),
			'color scheme minified'  => array( 'assets/css/colors.min.css', '--wp-admin-theme-color: #a85a0f' ),
			'toolbar'                => array( 'assets/css/admin-bar.css', '#wpadminbar::after' ),
			'toolbar minified'       => array( 'assets/css/admin-bar.min.css', '#wpadminbar::after' ),
			'login page'             => array( 'assets/css/login.css', '.login form' ),
			'flyout menus'           => array( 'assets/css/colors.min.css', '#adminmenu .wp-not-current-submenu .wp-submenu' ),
			'wp 6.6 active plugins'  => array( 'assets/css/colors.min.css', '.plugins .active td' ),
			'wp 6.6 check mark'      => array( 'assets/css/colors.min.css', 'input[type=checkbox]:checked::before' ),
			'toolbar dropdowns'      => array( 'assets/css/admin-bar.min.css', '#wpadminbar .menupop .ab-sub-wrapper' ),
			'sound script'           => array( 'assets/js/sound.js', 'AudioContext' ),
		);
	}

	/**
	 * Test if the compiled style files exist and contain the expected rules.
	 *
	 * @dataProvider provide_style_files
	 *
	 * @param string $file   The file, relative to the plugin directory.
	 * @param string $needle A text the file must contain.
	 *
	 * @return void
	 */
	public function test_style_files( string $file, string $needle ): void {
		$path = TESTS_PLUGIN_DIR . '/' . $file;
		$this->assertFileExists( $path );

		$content = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$this->assertIsString( $content );
		$this->assertStringContainsString( $needle, $content );

		// every style which loads the font references the font file of this plugin.
		if ( str_contains( $content, '@font-face' ) ) {
			$this->assertStringContainsString( '../fonts/Antonio-Variable.woff2', $content );
		}
	}

	/**
	 * Test if the font and its license are shipped.
	 *
	 * @return void
	 */
	public function test_font(): void {
		$this->assertFileExists( TESTS_PLUGIN_DIR . '/assets/fonts/Antonio-Variable.woff2' );
		$this->assertFileExists( TESTS_PLUGIN_DIR . '/assets/fonts/OFL.txt' );
	}

	/**
	 * Test if the translation files exist.
	 *
	 * @return void
	 */
	public function test_translation_files(): void {
		$this->assertFileExists( TESTS_PLUGIN_DIR . '/languages/starship-console-admin.pot' );
		$this->assertFileExists( TESTS_PLUGIN_DIR . '/languages/starship-console-admin-de_DE.po' );
		$this->assertFileExists( TESTS_PLUGIN_DIR . '/languages/starship-console-admin-de_DE.mo' );
	}

	/**
	 * Test that no brand names are used in the files which are shipped.
	 *
	 * @return void
	 */
	public function test_no_brand_names(): void {
		$files = array( 'starship-console-admin.php', 'uninstall.php', 'readme.txt', 'composer.json' );
		foreach ( array( 'app/Plugin/*.php', 'assets/css/*.css', 'assets/js/*.js', 'languages/*.po*', 'languages/*.mo' ) as $pattern ) {
			$matches = (array) glob( TESTS_PLUGIN_DIR . '/' . $pattern );
			$this->assertNotEmpty( $matches, $pattern );
			foreach ( $matches as $file ) {
				$files[] = substr( (string) $file, strlen( TESTS_PLUGIN_DIR ) + 1 );
			}
		}
		foreach ( $files as $file ) {
			$content = (string) file_get_contents( TESTS_PLUGIN_DIR . '/' . $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$this->assertDoesNotMatchRegularExpression( '/star ?trek|lcars|paramount|\bCBS\b|starfleet|okuda|\bTNG\b|\bNCC\b|holodeck|jefferies/i', $content, $file );
		}
	}

	/**
	 * Test if the plugin header and readme.txt use the same requirements and the placeholder for the version.
	 *
	 * @return void
	 */
	public function test_headers(): void {
		$plugin = get_file_data(
			STARSHIP_CONSOLE_ADMIN_PLUGIN,
			array(
				'version'     => 'Version',
				'requires'    => 'Requires at least',
				'requires_php' => 'Requires PHP',
				'text_domain' => 'Text Domain',
				'license'     => 'License',
			)
		);
		$readme = get_file_data(
			TESTS_PLUGIN_DIR . '/readme.txt',
			array(
				'stable'       => 'Stable tag',
				'requires'     => 'Requires at least',
				'requires_php' => 'Requires PHP',
			)
		);

		// the version is set during the build of the release.
		$this->assertSame( '@@VersionNumber@@', $plugin['version'] );
		$this->assertSame( '@@VersionNumber@@', $readme['stable'] );

		$this->assertSame( $plugin['requires'], $readme['requires'] );
		$this->assertSame( $plugin['requires_php'], $readme['requires_php'] );
		$this->assertSame( 'starship-console-admin', $plugin['text_domain'] );
		$this->assertSame( 'GPL-3.0-or-later', $plugin['license'] );
	}
}
