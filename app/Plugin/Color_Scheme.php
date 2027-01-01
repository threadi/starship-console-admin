<?php
/**
 * This file contains the object which registers the admin color scheme "Starship Console".
 *
 * @package starship-console-admin
 */

namespace StarshipConsoleAdmin\Plugin;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

/**
 * Object which registers the admin color scheme "Starship Console".
 */
class Color_Scheme {

	/**
	 * The key of the color scheme, saved in the user meta "admin_color".
	 */
	public const KEY = 'starship';

	/**
	 * Instance of actual object.
	 *
	 * @var ?Color_Scheme
	 */
	private static ?Color_Scheme $instance = null;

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
	 * @return Color_Scheme
	 */
	public static function get_instance(): Color_Scheme {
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
		add_action( 'admin_init', array( $this, 'register' ) );
	}

	/**
	 * Register the admin color scheme.
	 *
	 * Selectable under Users → Profile → Administration Color Scheme.
	 *
	 * @return void
	 */
	public function register(): void {
		wp_admin_css_color(
			self::KEY,
			_x( 'Starship Console', 'admin color scheme', 'starship-console-admin' ),
			$this->get_style_url(),
			array( '#000000', '#eb943a', '#baa4e5', '#8899ff' ),
			array(
				'base'    => '#baa4e5',
				'focus'   => '#000000',
				'current' => '#000000',
			)
		);
	}

	/**
	 * Return the URL of the style file of the color scheme, including its version.
	 *
	 * @return string
	 */
	public function get_style_url(): string {
		return add_query_arg(
			'ver',
			rawurlencode( Helper::get_version() ),
			Helper::get_plugin_url( 'assets/css/colors' . Helper::get_style_suffix() . '.css' )
		);
	}

	/**
	 * Return whether the given user (or the current user) uses this color scheme.
	 *
	 * @param int $user_id The ID of the user, 0 for the current user.
	 *
	 * @return bool
	 */
	public function is_used_by( int $user_id = 0 ): bool {
		if ( 0 === $user_id ) {
			$user_id = get_current_user_id();
		}

		if ( 0 === $user_id ) {
			return false;
		}

		return self::KEY === get_user_option( 'admin_color', $user_id );
	}
}
