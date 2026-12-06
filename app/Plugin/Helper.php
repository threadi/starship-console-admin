<?php
/**
 * This file contains helper functions for this plugin.
 *
 * @package starship-console-admin
 */

namespace StarshipConsoleAdmin\Plugin;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

/**
 * Helper functions for this plugin.
 */
class Helper {

	/**
	 * Return the URL of a file of this plugin.
	 *
	 * @param string $path Path of the file, relative to the plugin directory.
	 *
	 * @return string
	 */
	public static function get_plugin_url( string $path ): string {
		return plugins_url( $path, STARSHIP_CONSOLE_ADMIN_PLUGIN );
	}

	/**
	 * Return the absolute path of a file of this plugin.
	 *
	 * @param string $path Path of the file, relative to the plugin directory.
	 *
	 * @return string
	 */
	public static function get_plugin_path( string $path ): string {
		return plugin_dir_path( STARSHIP_CONSOLE_ADMIN_PLUGIN ) . ltrim( $path, '/' );
	}

	/**
	 * Return the suffix for style files: minified, unless SCRIPT_DEBUG is enabled.
	 *
	 * @return string
	 */
	public static function get_style_suffix(): string {
		$suffix = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '' : '.min';

		/**
		 * Filter the suffix of the style files of this plugin.
		 *
		 * @since 0.4.0 Available since 0.4.0.
		 * @param string $suffix The suffix: '.min' or an empty string.
		 */
		return apply_filters( 'starship_console_admin_style_suffix', $suffix );
	}

	/**
	 * Return the version of this plugin, used for the versions of its files.
	 *
	 * @return string
	 */
	public static function get_version(): string {
		return STARSHIP_CONSOLE_ADMIN_VERSION;
	}
}
