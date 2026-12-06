<?php
/**
 * Tests for class StarshipConsoleAdmin\Plugin\Login.
 *
 * @package starship-console-admin
 */

namespace StarshipConsoleAdmin\Tests\Unit\Plugin;

use StarshipConsoleAdmin\Tests\starshipConsoleAdminTests;

/**
 * Object to test functions in class StarshipConsoleAdmin\Plugin\Login.
 */
class Login extends starshipConsoleAdminTests {

	/**
	 * Test if the hooks of the login page are registered.
	 *
	 * @return void
	 */
	public function test_init(): void {
		$login = \StarshipConsoleAdmin\Plugin\Login::get_instance();
		$this->assertSame( 10, has_action( 'login_enqueue_scripts', array( $login, 'enqueue_style' ) ) );
		$this->assertSame( 10, has_filter( 'login_headertext', array( $login, 'get_header_text' ) ) );
		$this->assertSame( 10, has_filter( 'login_headerurl', array( $login, 'get_header_url' ) ) );
	}

	/**
	 * Test if the style of the login page is loaded with its dependency.
	 *
	 * @return void
	 */
	public function test_enqueue_style(): void {
		do_action( 'login_enqueue_scripts' );

		$this->assertTrue( wp_style_is( \StarshipConsoleAdmin\Plugin\Login::HANDLE, 'enqueued' ) );
		$style = wp_styles()->registered[ \StarshipConsoleAdmin\Plugin\Login::HANDLE ];
		$this->assertContains( 'login', $style->deps );
		$this->assertStringEndsWith( '/assets/css/login.css', $style->src );
	}

	/**
	 * Test if the heading of the login page shows the site name.
	 *
	 * @return void
	 */
	public function test_header_text(): void {
		update_option( 'blogname', 'USS Test & Co' );

		$header_text = apply_filters( 'login_headertext', 'Powered by WordPress' );
		$this->assertIsString( $header_text );
		$this->assertSame( get_bloginfo( 'name', 'display' ), $header_text );
		$this->assertStringContainsString( 'USS Test', $header_text );
	}

	/**
	 * Test if the heading of the login page links to the front page.
	 *
	 * @return void
	 */
	public function test_header_url(): void {
		$header_url = apply_filters( 'login_headerurl', 'https://wordpress.org/' );
		$this->assertIsString( $header_url );
		$this->assertSame( home_url( '/' ), $header_url );
	}
}
