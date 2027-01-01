<?php
/**
 * This file contains the object which plays sounds in the dashboard.
 *
 * @package starship-console-admin
 */

namespace StarshipConsoleAdmin\Plugin;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use WP_User;

/**
 * Object which plays short signal tones on clicks in the dashboard.
 *
 * Only for users with the color scheme "Starship Console". Each user can switch the sounds off in the profile.
 */
class Sound {

	/**
	 * The handle of the script.
	 */
	public const HANDLE = 'starship-console-admin-sound';

	/**
	 * The user meta key for the setting. Saved only if the user switched the sounds off.
	 */
	public const META_KEY = 'starship_console_admin_sound';

	/**
	 * The name of the field and of the nonce in the profile.
	 */
	public const FIELD = 'starship_console_admin_sound';

	/**
	 * The action of the nonce in the profile.
	 */
	public const NONCE_ACTION = 'starship-console-admin-sound';

	/**
	 * Instance of actual object.
	 *
	 * @var ?Sound
	 */
	private static ?Sound $instance = null;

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
	 * @return Sound
	 */
	public static function get_instance(): Sound {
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
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_script' ) );
		add_action( 'personal_options', array( $this, 'show_field' ) );
		add_action( 'personal_options_update', array( $this, 'save_field' ) );
		add_action( 'edit_user_profile_update', array( $this, 'save_field' ) );
	}

	/**
	 * Return whether the sounds are switched on for a user.
	 *
	 * They are on unless the user switched them off.
	 *
	 * @param int $user_id The ID of the user, 0 for the current user.
	 *
	 * @return bool
	 */
	public function is_enabled_for( int $user_id = 0 ): bool {
		if ( 0 === $user_id ) {
			$user_id = get_current_user_id();
		}

		return 'off' !== get_user_meta( $user_id, self::META_KEY, true );
	}

	/**
	 * Return whether the sounds should be played in this request.
	 *
	 * In the dashboard, for users with the color scheme "Starship Console" who did not switch the sounds off.
	 *
	 * @return bool
	 */
	public function is_needed(): bool {
		if ( ! is_admin() || ! Color_Scheme::get_instance()->is_used_by() ) {
			return false;
		}

		return $this->is_enabled_for();
	}

	/**
	 * Load the script for the sounds.
	 *
	 * @return void
	 */
	public function enqueue_script(): void {
		if ( ! $this->is_needed() ) {
			return;
		}

		wp_enqueue_script(
			self::HANDLE,
			Helper::get_plugin_url( 'assets/js/sound.js' ),
			array(),
			Helper::get_version(),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		/**
		 * Filter the settings of the sounds in the dashboard.
		 *
		 * @since 1.0.0 Available since 1.0.0.
		 *
		 * @param array{volume: int, delay: int} $config Volume in percent (0-100) and delay of page changes in milliseconds, so the tone is not cut off.
		 */
		$config = apply_filters(
			'starship_console_admin_sound_config',
			array(
				'volume' => 40,
				'delay'  => 110,
			)
		);

		wp_add_inline_script( self::HANDLE, 'window.starshipConsoleAdminSound = ' . wp_json_encode( $config ) . ';', 'before' );
	}

	/**
	 * Show the setting in the personal options of the profile.
	 *
	 * @param WP_User $user The user whose profile is shown.
	 *
	 * @return void
	 */
	public function show_field( WP_User $user ): void {
		?>
		<tr class="user-starship-console-admin-sound-wrap">
			<th scope="row"><?php echo esc_html__( 'Sounds', 'starship-console-admin' ); ?></th>
			<td>
				<?php wp_nonce_field( self::NONCE_ACTION, self::FIELD . '_nonce' ); ?>
				<label for="<?php echo esc_attr( self::FIELD ); ?>">
					<input type="checkbox" name="<?php echo esc_attr( self::FIELD ); ?>" id="<?php echo esc_attr( self::FIELD ); ?>" value="1" <?php checked( $this->is_enabled_for( $user->ID ) ); ?> />
					<?php echo esc_html__( 'Play short signal tones when clicking controls', 'starship-console-admin' ); ?>
				</label>
				<p class="description"><?php echo esc_html__( 'Only with the color scheme "Starship Console".', 'starship-console-admin' ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Save the setting from the profile.
	 *
	 * @param int $user_id The ID of the user whose profile is saved.
	 *
	 * @return void
	 */
	public function save_field( int $user_id ): void {
		// bail if this is not a valid user ID.
		if ( $user_id < 1 ) {
			return;
		}

		// only with the field from the form, which contains the nonce.
		if ( ! isset( $_POST[ self::FIELD . '_nonce' ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::FIELD . '_nonce' ] ) ), self::NONCE_ACTION ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}

		// the sounds are on by default, so only "off" is saved.
		if ( isset( $_POST[ self::FIELD ] ) ) {
			delete_user_meta( $user_id, self::META_KEY );
			return;
		}

		update_user_meta( $user_id, self::META_KEY, 'off' );
	}
}
