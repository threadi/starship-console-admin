<?php
/**
 * Tests for the translations of this plugin.
 *
 * @package starship-console-admin
 */

namespace StarshipConsoleAdmin\Tests\Unit\Plugin;

use MO;
use PO;
use StarshipConsoleAdmin\Tests\starshipConsoleAdminTests;

/**
 * Object to test the translation files: up to date with the code and complete.
 */
class Translations extends starshipConsoleAdminTests {

	/**
	 * The gettext functions of WordPress and the position of the text and of the context.
	 *
	 * @var array<string,array{text: int, context: int|null}>
	 */
	private const FUNCTIONS = array(
		'__'         => array(
			'text'    => 0,
			'context' => null,
		),
		'_e'         => array(
			'text'    => 0,
			'context' => null,
		),
		'esc_html__' => array(
			'text'    => 0,
			'context' => null,
		),
		'esc_html_e' => array(
			'text'    => 0,
			'context' => null,
		),
		'esc_attr__' => array(
			'text'    => 0,
			'context' => null,
		),
		'esc_attr_e' => array(
			'text'    => 0,
			'context' => null,
		),
		'_x'         => array(
			'text'    => 0,
			'context' => 1,
		),
		'esc_html_x' => array(
			'text'    => 0,
			'context' => 1,
		),
		'esc_attr_x' => array(
			'text'    => 0,
			'context' => 1,
		),
	);

	/**
	 * Load the PO and MO classes of WordPress.
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();
		require_once ABSPATH . WPINC . '/pomo/po.php';
		require_once ABSPATH . WPINC . '/pomo/mo.php';
	}

	/**
	 * Return the texts of the PHP code of this plugin, as keys like in the translation files ("context\4text").
	 *
	 * @return array<int,string>
	 */
	private function get_texts_from_code(): array {
		$files = array( TESTS_PLUGIN_DIR . '/starship-console-admin.php', TESTS_PLUGIN_DIR . '/uninstall.php' );
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( TESTS_PLUGIN_DIR . '/app', \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			if ( $file instanceof \SplFileInfo && 'php' === $file->getExtension() ) {
				$files[] = $file->getPathname();
			}
		}

		$texts = array();
		foreach ( $files as $file ) {
			$tokens = token_get_all( (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$count  = count( $tokens );
			for ( $i = 0; $i < $count; $i++ ) {
				if ( ! is_array( $tokens[ $i ] ) || T_STRING !== $tokens[ $i ][0] || ! isset( self::FUNCTIONS[ $tokens[ $i ][1] ] ) ) {
					continue;
				}

				// collect the arguments of the call (only string literals).
				$arguments = array();
				$depth     = 0;
				for ( $j = $i + 1; $j < $count; $j++ ) {
					$token = $tokens[ $j ];
					if ( '(' === $token ) {
						++$depth;
					} elseif ( ')' === $token ) {
						--$depth;
						if ( 0 === $depth ) {
							break;
						}
					} elseif ( 1 === $depth && is_array( $token ) && T_CONSTANT_ENCAPSED_STRING === $token[0] ) {
						$arguments[] = stripcslashes( substr( $token[1], 1, -1 ) );
					} elseif ( 1 === $depth && is_array( $token ) && ! in_array( $token[0], array( T_WHITESPACE, T_COMMENT ), true ) ) {
						$arguments[] = null;
					}
				}

				// only texts of this plugin.
				if ( 'starship-console-admin' !== end( $arguments ) ) {
					continue;
				}

				$function = self::FUNCTIONS[ $tokens[ $i ][1] ];
				$text     = $arguments[ $function['text'] ] ?? null;
				$context  = null === $function['context'] ? null : ( $arguments[ $function['context'] ] ?? null );
				if ( is_string( $text ) ) {
					$texts[] = ( is_string( $context ) ? $context . "\4" : '' ) . $text;
				}
			}
		}

		return array_values( array_unique( $texts ) );
	}

	/**
	 * Test if the template (POT) contains every text of the code.
	 *
	 * @return void
	 */
	public function test_pot_contains_all_texts(): void {
		$pot = new PO();
		$this->assertTrue( $pot->import_from_file( TESTS_PLUGIN_DIR . '/languages/starship-console-admin.pot' ) );

		$texts = $this->get_texts_from_code();
		$this->assertNotEmpty( $texts );
		foreach ( $texts as $text ) {
			$this->assertArrayHasKey( $text, $pot->entries, 'Missing in languages/starship-console-admin.pot: ' . $text );
		}

		// the template contains no texts, which are no longer in the code (except the plugin headers).
		$headers = array( 'Starship Console Admin', 'Thomas Zwirner', 'https://www.thomaszwirner.de' );
		$plugin  = get_file_data( STARSHIP_CONSOLE_ADMIN_PLUGIN, array( 'description' => 'Description' ) );
		$headers[] = $plugin['description'];
		foreach ( array_keys( $pot->entries ) as $key ) {
			$this->assertTrue( in_array( $key, $texts, true ) || in_array( $key, $headers, true ), 'No longer used, but in languages/starship-console-admin.pot: ' . $key );
		}
	}

	/**
	 * Test if the German translation contains every text of the template, translated.
	 *
	 * @return void
	 */
	public function test_german_translation_is_complete(): void {
		$pot = new PO();
		$pot->import_from_file( TESTS_PLUGIN_DIR . '/languages/starship-console-admin.pot' );
		$po = new PO();
		$this->assertTrue( $po->import_from_file( TESTS_PLUGIN_DIR . '/languages/starship-console-admin-de_DE.po' ) );
		$mo = new MO();
		$this->assertTrue( $mo->import_from_file( TESTS_PLUGIN_DIR . '/languages/starship-console-admin-de_DE.mo' ) );

		foreach ( $pot->entries as $key => $entry ) {
			// the PO file is translated.
			$this->assertArrayHasKey( $key, $po->entries, 'Missing in the German PO file: ' . $key );
			$this->assertNotEmpty( $po->entries[ $key ]->translations[0] ?? '', 'Not translated in the German PO file: ' . $key );

			// the MO file was created from the actual PO file.
			$this->assertArrayHasKey( $key, $mo->entries, 'Missing in the German MO file (compile the PO file): ' . $key );
			$this->assertSame( $po->entries[ $key ]->translations, $mo->entries[ $key ]->translations, 'MO file differs from the PO file: ' . $key );
		}
	}
}
