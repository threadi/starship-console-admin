<?php
/**
 * Base class for the tests of this plugin.
 *
 * @package starship-console-admin
 */

namespace StarshipConsoleAdmin\Tests;

use WP_UnitTestCase;

/**
 * Base class for the tests of this plugin.
 */
abstract class starshipConsoleAdminTests extends WP_UnitTestCase {

	/**
	 * Remove the styles registered by a test, so the next test starts without them.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		foreach ( array( 'starship-console-admin-bar', 'starship-console-admin-login' ) as $handle ) {
			wp_dequeue_style( $handle );
			wp_deregister_style( $handle );
		}

		parent::tear_down();
	}

	/**
	 * Create a user with the given color scheme and log in as this user.
	 *
	 * @param string $color_scheme The admin color scheme of the user.
	 * @param string $role         The role of the user.
	 *
	 * @return int The ID of the user.
	 */
	protected function log_in_with_color_scheme( string $color_scheme, string $role = 'administrator' ): int {
		$user_id = self::factory()->user->create( array( 'role' => $role ) );
		update_user_option( $user_id, 'admin_color', $color_scheme, true );
		wp_set_current_user( $user_id );

		return $user_id;
	}
}
