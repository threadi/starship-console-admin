<?php
/**
 * This file contains the object which styles the toolbar on the front end.
 *
 * @package starship-console-admin
 */

namespace StarshipConsoleAdmin\Plugin;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

/**
 * Object which loads the console toolbar on the front end.
 */
class Admin_Bar {

	/**
	 * The handle of the style file.
	 */
	public const HANDLE = 'starship-console-admin-bar';

	/**
	 * Instance of actual object.
	 *
	 * @var ?Admin_Bar
	 */
	private static ?Admin_Bar $instance = null;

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
	 * @return Admin_Bar
	 */
	public static function get_instance(): Admin_Bar {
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
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_style' ) );
	}

	/**
	 * Return whether the console toolbar should be loaded in this request.
	 *
	 * Only on the front end, for logged-in users who see the toolbar and use the color scheme "Starship Console".
	 *
	 * @return bool
	 */
	public function is_needed(): bool {
		if ( is_admin() || ! is_admin_bar_showing() ) {
			return false;
		}

		return Color_Scheme::get_instance()->is_used_by();
	}

	/**
	 * Load the style file of the console toolbar.
	 *
	 * @return void
	 */
	public function enqueue_style(): void {
		if ( ! $this->is_needed() ) {
			return;
		}

		wp_enqueue_style(
			self::HANDLE,
			Helper::get_plugin_url( 'assets/css/admin-bar' . Helper::get_style_suffix() . '.css' ),
			array( 'admin-bar' ),
			Helper::get_version()
		);
	}
}
