<?php
/**
 * This file contains the main initialization object for this plugin.
 *
 * @package starship-console-admin
 */

namespace StarshipConsoleAdmin\Plugin;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

/**
 * Initialize the plugin, connect all together.
 */
class Init {

	/**
	 * Instance of actual object.
	 *
	 * @var ?Init
	 */
	private static ?Init $instance = null;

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
	 * @return Init
	 */
	public static function get_instance(): Init {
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
		// load the translations.
		add_action( 'init', array( $this, 'load_textdomain' ) );

		// initialize the features.
		Color_Scheme::get_instance()->init();
		Admin_Bar::get_instance()->init();
		Login::get_instance()->init();
		Sound::get_instance()->init();
	}

	/**
	 * Load the translations of this plugin.
	 *
	 * Only used in the repository: languages/ is not part of a release, where the translations come from
	 * translate.wordpress.org. WordPress loads those itself, and they take precedence over this directory.
	 *
	 * @return void
	 */
	public function load_textdomain(): void {
		// bail if the directory is missing, as in a release.
		if ( ! is_dir( Helper::get_plugin_path( 'languages' ) ) ) {
			return;
		}

		// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- only in the repository, see above.
		load_plugin_textdomain( 'starship-console-admin', false, dirname( plugin_basename( STARSHIP_CONSOLE_ADMIN_PLUGIN ) ) . '/languages' );
	}
}
