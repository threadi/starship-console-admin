<?php
/**
 * This file contains the object which styles the login page.
 *
 * @package starship-console-admin
 */

namespace StarshipConsoleAdmin\Plugin;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

/**
 * Object which shows the login page in the console style.
 */
class Login {

	/**
	 * The handle of the style file.
	 */
	public const HANDLE = 'starship-console-admin-login';

	/**
	 * Instance of actual object.
	 *
	 * @var ?Login
	 */
	private static ?Login $instance = null;

	/**
	 * Constructor, not used as this a Singleton object.
	 */
	private function __construct() {}

	/**
	 * Prevent cloning of this object.
	 *
	 * @return void
	 */
	private function __clone() {}

	/**
	 * Return instance of this object as singleton.
	 *
	 * @return Login
	 */
	public static function get_instance(): Login {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Initialize this object.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'login_enqueue_scripts', array( $this, 'enqueue_style' ) );
		add_filter( 'login_headertext', array( $this, 'get_header_text' ) );
		add_filter( 'login_headerurl', array( $this, 'get_header_url' ) );
	}

	/**
	 * Load the style file of the login page.
	 *
	 * @return void
	 */
	public function enqueue_style(): void {
		wp_enqueue_style(
			self::HANDLE,
			Helper::get_plugin_url( 'assets/css/login.css' ),
			array( 'login' ),
			Helper::get_version()
		);
	}

	/**
	 * Return the site name as heading of the login page instead of "Powered by WordPress".
	 *
	 * @return string
	 */
	public function get_header_text(): string {
		return get_bloginfo( 'name', 'display' );
	}

	/**
	 * Return the front page as link of the heading of the login page.
	 *
	 * @return string
	 */
	public function get_header_url(): string {
		return home_url( '/' );
	}
}
