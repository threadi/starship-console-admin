<?php
/**
 * Tests for class StarshipConsoleAdmin\Plugin\Updates.
 *
 * @package starship-console-admin
 */

namespace StarshipConsoleAdmin\Tests\Unit\Plugin;

use StarshipConsoleAdmin\Plugin\Updates as Updates_Object;
use StarshipConsoleAdmin\Tests\starshipConsoleAdminTests;

/**
 * Object to test functions in class StarshipConsoleAdmin\Plugin\Updates.
 */
class Updates extends starshipConsoleAdminTests {
	/**
	 * The URL of the GitHub API for the latest release.
	 *
	 * @var string
	 */
	private string $github_api_url = 'https://api.github.com/repos/threadi/starship-console-admin/releases/latest';

	/**
	 * Prepare each test.
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();
		Updates_Object::get_instance()->delete_cache();
	}

	/**
	 * Return the release data like the GitHub API returns them.
	 *
	 * @param string                          $tag_name The tag name.
	 * @param array<int,array<string,string>> $assets   The assets of the release.
	 *
	 * @return string
	 */
	private function get_release_json( string $tag_name, array $assets ): string {
		return (string) wp_json_encode(
			array(
				'tag_name' => $tag_name,
				'assets'   => $assets,
			)
		);
	}

	/**
	 * Return a ZIP asset like the GitHub API returns it (the GitHub Action "Build release zip" uploads it).
	 *
	 * @param string $version The version.
	 *
	 * @return array<string,string>
	 */
	private function get_zip_asset( string $version ): array {
		return array(
			'content_type'         => 'application/zip',
			'browser_download_url' => 'https://github.com/threadi/starship-console-admin/releases/download/' . $version . '/starship-console-admin.zip',
		);
	}

	/**
	 * Return the result of the update check for this plugin.
	 *
	 * @param array<string,mixed> $plugin_data The plugin headers.
	 *
	 * @return array<string,mixed>|false
	 */
	private function check( array $plugin_data = array( 'Version' => '1.0.0' ) ): array|false {
		return Updates_Object::get_instance()->check( false, $plugin_data, plugin_basename( STARSHIP_CONSOLE_ADMIN_PLUGIN ) );
	}

	/**
	 * Test if the returned object is always the same.
	 *
	 * @return void
	 */
	public function test_get_instance(): void {
		$instance = Updates_Object::get_instance();
		$this->assertInstanceOf( Updates_Object::class, $instance );
		$this->assertSame( $instance, Updates_Object::get_instance() );
	}

	/**
	 * Test if the plugin header "Update URI" matches the used hook, so WordPress asks this plugin for updates.
	 *
	 * @return void
	 */
	public function test_update_uri(): void {
		$plugin_data = get_plugin_data( STARSHIP_CONSOLE_ADMIN_PLUGIN, false, false );
		$this->assertSame( 'https://github.com/threadi/starship-console-admin', $plugin_data['UpdateURI'] );
		$this->assertSame( Updates_Object::get_instance()->get_repository_url(), $plugin_data['UpdateURI'] );
		$this->assertSame( 'github.com', wp_parse_url( $plugin_data['UpdateURI'], PHP_URL_HOST ) );
		$this->assertIsInt( has_filter( 'update_plugins_github.com', array( Updates_Object::get_instance(), 'check' ) ) );
	}

	/**
	 * Test if the requirements in the update data match the headers of the plugin and of readme.txt.
	 *
	 * @return void
	 */
	public function test_requirements_match_headers(): void {
		$plugin = get_file_data(
			STARSHIP_CONSOLE_ADMIN_PLUGIN,
			array(
				'requires'     => 'Requires at least',
				'requires_php' => 'Requires PHP',
			)
		);
		$readme = get_file_data( TESTS_PLUGIN_DIR . '/readme.txt', array( 'tested' => 'Tested up to' ) );

		$this->assertSame( $plugin['requires'], Updates_Object::REQUIRES );
		$this->assertSame( $plugin['requires_php'], Updates_Object::REQUIRES_PHP );
		$this->assertSame( $readme['tested'], Updates_Object::TESTED );
	}

	/**
	 * Test the update data for a release on GitHub.
	 *
	 * @return void
	 */
	public function test_check(): void {
		$this->add_http_response(
			$this->github_api_url,
			200,
			array( 'Content-Type' => 'application/json' ),
			$this->get_release_json(
				'99.0.0',
				array(
					array(
						'content_type'         => 'application/json',
						'browser_download_url' => 'https://github.com/threadi/starship-console-admin/releases/download/99.0.0/starship-console-admin.spdx.json',
					),
					$this->get_zip_asset( '99.0.0' ),
				)
			)
		);

		$update = $this->check();

		$this->assertIsArray( $update );
		$this->assertSame( '99.0.0', $update['version'] );
		$this->assertSame( 'starship-console-admin', $update['slug'] );
		$this->assertSame( 'https://github.com/threadi/starship-console-admin', $update['url'] );
		$this->assertSame( 'https://github.com/threadi/starship-console-admin/releases/download/99.0.0/starship-console-admin.zip', $update['package'] );
		$this->assertSame( '8.2', $update['requires_php'] );
		$this->assertSame( '6.6', $update['requires'] );
		$this->assertIsArray( $update['icons'] );
		$this->assertStringEndsWith( '/assets/images/icon.svg', $update['icons']['svg'] );

		// the GitHub API is only requested once, as the result is cached.
		$this->assertSame( $update, $this->check() );
		$requests = $this->get_http_requests();
		$this->assertCount( 1, $requests );
		$this->assertIsArray( $requests[0]['args'] );
		$this->assertSame( 'application/vnd.github+json', $requests[0]['args']['headers']['Accept'] );
	}

	/**
	 * Test if a "v" in front of the version number in the tag is removed.
	 *
	 * @return void
	 */
	public function test_check_with_v_in_tag(): void {
		$this->add_http_response( $this->github_api_url, 200, array(), $this->get_release_json( 'v2.1.0', array( $this->get_zip_asset( 'v2.1.0' ) ) ) );

		$update = $this->check();

		$this->assertIsArray( $update );
		$this->assertSame( '2.1.0', $update['version'] );
	}

	/**
	 * Test if the data of other plugins are not changed.
	 *
	 * @return void
	 */
	public function test_check_for_other_plugin(): void {
		$other = array( 'version' => '1.0.0' );
		$this->assertSame( $other, Updates_Object::get_instance()->check( $other, array(), 'other-plugin/other-plugin.php' ) );
		$this->assertFalse( Updates_Object::get_instance()->check( false, array(), 'other-plugin/other-plugin.php' ) );
		$this->assertEmpty( $this->get_http_requests() );
	}

	/**
	 * Test if there is no update check if the plugin runs from the repository (without a version number):
	 * an update would replace the working copy.
	 *
	 * @return void
	 */
	public function test_check_in_repository(): void {
		$this->assertFalse( $this->check( array( 'Version' => '@@VersionNumber@@' ) ) );
		$this->assertEmpty( $this->get_http_requests() );
	}

	/**
	 * Test if nothing is returned if GitHub does not answer with HTTP status 200, and if this is cached.
	 *
	 * @return void
	 */
	public function test_check_with_error_from_github(): void {
		$this->add_http_response( $this->github_api_url, 403 );

		$this->assertFalse( $this->check() );
		$this->assertFalse( $this->check() );
		$this->assertCount( 1, $this->get_http_requests() );
	}

	/**
	 * Test if nothing is returned if the release does not contain a ZIP file.
	 *
	 * @return void
	 */
	public function test_check_without_zip_asset(): void {
		// test 1: without assets.
		$this->add_http_response( $this->github_api_url, 200, array(), $this->get_release_json( '99.0.0', array() ) );
		$this->assertFalse( $this->check() );

		// test 2: without ZIP asset.
		Updates_Object::get_instance()->delete_cache();
		$this->add_http_response(
			$this->github_api_url,
			200,
			array(),
			$this->get_release_json(
				'99.0.0',
				array(
					array(
						'content_type'         => 'text/plain',
						'browser_download_url' => 'https://example.com/readme.txt',
					),
				)
			)
		);
		$this->assertFalse( $this->check() );
	}

	/**
	 * Test if nothing is returned if GitHub answers with invalid JSON.
	 *
	 * @return void
	 */
	public function test_check_with_invalid_json(): void {
		$this->add_http_response( $this->github_api_url, 200, array(), 'no json' );
		$this->assertFalse( $this->check() );
	}

	/**
	 * Test if WordPress uses the update data for this plugin.
	 *
	 * @return void
	 */
	public function test_update_in_wordpress(): void {
		$this->add_http_response( $this->github_api_url, 200, array(), $this->get_release_json( '2.0.0', array( $this->get_zip_asset( '2.0.0' ) ) ) );

		// run the hook like wp_update_plugins() does it, with the headers of a release.
		$plugin_data            = get_plugin_data( STARSHIP_CONSOLE_ADMIN_PLUGIN, false, false );
		$plugin_data['Version'] = '1.0.0';
		$update                 = apply_filters( 'update_plugins_github.com', false, $plugin_data, plugin_basename( STARSHIP_CONSOLE_ADMIN_PLUGIN ), array() );

		$this->assertIsArray( $update );
		$this->assertSame( '2.0.0', $update['version'] );
	}
}
