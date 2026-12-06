<?php
/**
 * File, which handles the updates from the GitHub repository for this plugin.
 *
 * @package starship-console-admin
 */

namespace StarshipConsoleAdmin\Plugin;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

/**
 * Object to handle updates from the GitHub repository for this plugin.
 *
 * The plugin uses the header "Update URI", so WordPress asks this object for updates (and not WordPress.org).
 * This enables the updates and the auto-updates for this plugin.
 */
class Updates {
	/**
	 * The GitHub user.
	 */
	public const GITHUB_USER = 'threadi';

	/**
	 * The GitHub repository.
	 */
	public const GITHUB_REPOSITORY = 'starship-console-admin';

	/**
	 * Name of the transient, which caches the data of the latest release.
	 */
	public const TRANSIENT_NAME = 'starship_console_admin_latest_release';

	/**
	 * The latest WordPress version the plugin is tested with (as "Tested up to" in readme.txt).
	 */
	public const TESTED = '7.2';

	/**
	 * The required WordPress version (as "Requires at least" in the plugin header).
	 */
	public const REQUIRES = '6.6';

	/**
	 * The required PHP version (as "Requires PHP" in the plugin header).
	 */
	public const REQUIRES_PHP = '8.2';

	/**
	 * Instance of actual object.
	 *
	 * @var ?Updates
	 */
	private static ?Updates $instance = null;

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
	 * @return Updates
	 */
	public static function get_instance(): Updates {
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
		add_filter( 'update_plugins_github.com', array( $this, 'check' ), 10, 3 );
	}

	/**
	 * Return the URL of the GitHub repository.
	 *
	 * @return string
	 */
	public function get_repository_url(): string {
		return 'https://github.com/' . self::GITHUB_USER . '/' . self::GITHUB_REPOSITORY;
	}

	/**
	 * Return the update data for this plugin from its latest release on GitHub.
	 *
	 * WordPress decides itself, whether this is an update (newer version) or not.
	 *
	 * @param array<string,mixed>|false $update      The update data.
	 * @param array<string,mixed>       $plugin_data The plugin headers.
	 * @param string                    $plugin_file The plugin file.
	 *
	 * @return array<string,mixed>|false
	 */
	public function check( array|false $update, array $plugin_data, string $plugin_file ): array|false {
		// bail if this is not our plugin, as the hook is used for all plugins with a GitHub Update URI.
		if ( plugin_basename( STARSHIP_CONSOLE_ADMIN_PLUGIN ) !== $plugin_file ) {
			return $update;
		}

		// bail if we are in development mode.
		if ( wp_is_development_mode( 'plugin' ) ) {
			return $update;
		}

		// bail if the plugin runs from the repository (the version number is only set in a release):
		// an update would replace the working copy.
		if ( isset( $plugin_data['Version'] ) && is_string( $plugin_data['Version'] ) && str_starts_with( $plugin_data['Version'], '@@' ) ) {
			return $update;
		}

		// get the latest release.
		$release = $this->get_latest_release();

		// bail if no release is available.
		if ( empty( $release ) ) {
			return $update;
		}

		// return the update data.
		return array(
			'slug'         => self::GITHUB_REPOSITORY,
			'version'      => $release['version'],
			'url'          => $this->get_repository_url(),
			'package'      => $release['package'],
			'tested'       => self::TESTED,
			'requires'     => self::REQUIRES,
			'requires_php' => self::REQUIRES_PHP,
			'icons'        => array(
				'svg'     => Helper::get_plugin_url( 'assets/images/icon.svg' ),
				'default' => Helper::get_plugin_url( 'assets/images/icon.svg' ),
			),
		);
	}

	/**
	 * Return the version and the ZIP file of the latest release on GitHub.
	 *
	 * The result is cached to respect the rate limit of the GitHub API.
	 *
	 * @return array<string,string>
	 */
	public function get_latest_release(): array {
		// use the cached release, if available.
		$release = get_site_transient( self::TRANSIENT_NAME );
		if ( is_array( $release ) ) {
			return $release;
		}

		// request the latest release from GitHub.
		$response = wp_remote_get(
			'https://api.github.com/repos/' . self::GITHUB_USER . '/' . self::GITHUB_REPOSITORY . '/releases/latest',
			array(
				'timeout' => 30,
				'headers' => array(
					'Accept' => 'application/vnd.github+json',
				),
			)
		);

		// remember errors for one hour, so a failing API is not requested on each page load.
		if ( is_wp_error( $response ) || 200 !== absint( wp_remote_retrieve_response_code( $response ) ) ) {
			set_site_transient( self::TRANSIENT_NAME, array(), HOUR_IN_SECONDS );
			return array();
		}

		// get the release data.
		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		// get the ZIP file of the release.
		$release = array();
		if ( is_array( $data ) && ! empty( $data['tag_name'] ) && ! empty( $data['assets'] ) && is_array( $data['assets'] ) ) {
			foreach ( $data['assets'] as $asset ) {
				// bail if this is not a ZIP file.
				if ( ! is_array( $asset ) || empty( $asset['browser_download_url'] ) || 'application/zip' !== ( $asset['content_type'] ?? '' ) ) {
					continue;
				}

				// use this ZIP file.
				$release = array(
					'version' => (string) preg_replace( '/[^0-9.]/', '', (string) $data['tag_name'] ),
					'package' => (string) $asset['browser_download_url'],
				);
				break;
			}
		}

		// cache the result.
		set_site_transient( self::TRANSIENT_NAME, $release, 6 * HOUR_IN_SECONDS );

		// return the result.
		return $release;
	}

	/**
	 * Remove the cached release data.
	 *
	 * @return void
	 */
	public function delete_cache(): void {
		delete_site_transient( self::TRANSIENT_NAME );
	}
}
