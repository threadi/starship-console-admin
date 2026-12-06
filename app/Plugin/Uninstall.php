<?php
/**
 * This file contains the tasks for the uninstallation of this plugin.
 *
 * @package starship-console-admin
 */

namespace StarshipConsoleAdmin\Plugin;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

/**
 * Tasks for the uninstallation of this plugin.
 */
class Uninstall {

	/**
	 * Instance of actual object.
	 *
	 * @var ?Uninstall
	 */
	private static ?Uninstall $instance = null;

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
	 * @return Uninstall
	 */
	public static function get_instance(): Uninstall {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Run the uninstallation.
	 *
	 * Users who use the color scheme “LCARS” get the default color scheme of WordPress back,
	 * as the scheme no longer exists without the plugin. The setting of the sounds and the
	 * cached data of the latest release on GitHub are removed.
	 *
	 * @return void
	 */
	public function run(): void {
		delete_metadata( 'user', 0, 'admin_color', Color_Scheme::KEY, true );
		delete_metadata( 'user', 0, Sound::META_KEY, '', true );
		Updates::get_instance()->delete_cache();
	}
}
