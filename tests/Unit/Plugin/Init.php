<?php
/**
 * Tests for class StarshipConsoleAdmin\Plugin\Init.
 *
 * @package starship-console-admin
 */

namespace StarshipConsoleAdmin\Tests\Unit\Plugin;

use StarshipConsoleAdmin\Tests\starshipConsoleAdminTests;

/**
 * Object to test functions in class StarshipConsoleAdmin\Plugin\Init.
 */
class Init extends starshipConsoleAdminTests {

	/**
	 * Restore the language after each test.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		unload_textdomain( 'starship-console-admin' );
		parent::tear_down();
	}

	/**
	 * Test if the plugin constants are defined.
	 *
	 * @return void
	 */
	public function test_constants(): void {
		$this->assertTrue( defined( 'STARSHIP_CONSOLE_ADMIN_PLUGIN' ) );
		$this->assertTrue( defined( 'STARSHIP_CONSOLE_ADMIN_VERSION' ) );
		$this->assertFileExists( STARSHIP_CONSOLE_ADMIN_PLUGIN );
	}

	/**
	 * Test if the singleton always returns the same object.
	 *
	 * @return void
	 */
	public function test_get_instance(): void {
		$this->assertSame( \StarshipConsoleAdmin\Plugin\Init::get_instance(), \StarshipConsoleAdmin\Plugin\Init::get_instance() );
	}

	/**
	 * Test if init() registers the hooks of all features.
	 *
	 * The plugin is already initialized when the tests start; a second call must not register anything twice.
	 *
	 * @return void
	 */
	public function test_init_registers_all_features(): void {
		\StarshipConsoleAdmin\Plugin\Init::get_instance()->init();

		$this->assertSame( 10, has_action( 'init', array( \StarshipConsoleAdmin\Plugin\Init::get_instance(), 'load_textdomain' ) ) );
		$this->assertSame( 10, has_action( 'admin_init', array( \StarshipConsoleAdmin\Plugin\Color_Scheme::get_instance(), 'register' ) ) );
		$this->assertSame( 10, has_action( 'wp_enqueue_scripts', array( \StarshipConsoleAdmin\Plugin\Admin_Bar::get_instance(), 'enqueue_style' ) ) );
		$this->assertSame( 10, has_action( 'login_enqueue_scripts', array( \StarshipConsoleAdmin\Plugin\Login::get_instance(), 'enqueue_style' ) ) );
		$this->assertSame( 10, has_action( 'admin_enqueue_scripts', array( \StarshipConsoleAdmin\Plugin\Sound::get_instance(), 'enqueue_script' ) ) );
		$this->assertSame( 10, has_filter( 'update_plugins_github.com', array( \StarshipConsoleAdmin\Plugin\Updates::get_instance(), 'check' ) ) );

		// each callback is registered only once.
		global $wp_filter;
		$callbacks = $wp_filter['admin_enqueue_scripts']->callbacks[10] ?? array();
		$sound     = array_filter(
			$callbacks,
			static fn( array $callback ): bool => is_array( $callback['function'] ) && $callback['function'][0] instanceof \StarshipConsoleAdmin\Plugin\Sound
		);
		$this->assertCount( 1, $sound );
	}

	/**
	 * Return the classes of the plugin, which are singletons.
	 *
	 * @return array<string,array{0: class-string}>
	 */
	public static function provide_singletons(): array {
		return array(
			'Init'         => array( \StarshipConsoleAdmin\Plugin\Init::class ),
			'Color_Scheme' => array( \StarshipConsoleAdmin\Plugin\Color_Scheme::class ),
			'Admin_Bar'    => array( \StarshipConsoleAdmin\Plugin\Admin_Bar::class ),
			'Login'        => array( \StarshipConsoleAdmin\Plugin\Login::class ),
			'Sound'        => array( \StarshipConsoleAdmin\Plugin\Sound::class ),
			'Updates'      => array( \StarshipConsoleAdmin\Plugin\Updates::class ),
			'Uninstall'    => array( \StarshipConsoleAdmin\Plugin\Uninstall::class ),
		);
	}

	/**
	 * Test if a singleton creates its object on the first call and returns it afterwards.
	 *
	 * The object of the running plugin is restored at the end, as its hooks refer to it.
	 *
	 * @dataProvider provide_singletons
	 *
	 * @param class-string $class_name The class.
	 *
	 * @return void
	 */
	public function test_singleton( string $class_name ): void {
		$property = new \ReflectionProperty( $class_name, 'instance' );
		$original = $property->getValue();

		// no object can be created from outside.
		$this->assertTrue( ( new \ReflectionMethod( $class_name, '__construct' ) )->isPrivate() );
		$this->assertTrue( ( new \ReflectionMethod( $class_name, '__clone' ) )->isPrivate() );

		// the first call creates the object, the next calls return it.
		$property->setValue( null, null );
		$created = $class_name::get_instance();
		$this->assertInstanceOf( $class_name, $created );
		$this->assertSame( $created, $class_name::get_instance() );

		// restore the object of the running plugin (if there was none yet, the next call creates it).
		$property->setValue( null, $original );
		if ( null !== $original ) {
			$this->assertSame( $original, $class_name::get_instance() );
		}
	}

	/**
	 * Test if the translations are loaded on init.
	 *
	 * @return void
	 */
	public function test_load_textdomain(): void {
		$this->assertSame( 10, has_action( 'init', array( \StarshipConsoleAdmin\Plugin\Init::get_instance(), 'load_textdomain' ) ) );
	}

	/**
	 * Test if the German translation is used with the German locale.
	 *
	 * @return void
	 */
	public function test_german_translation(): void {
		$description = 'Admin color scheme “LCARS” and a login page in the LCARS style. Companion plugin for the Starship Console theme, but works without it.';

		// test 1: English is the default.
		// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
		$this->assertSame( $description, __( $description, 'starship-console-admin' ) );

		// test 2: German with the German locale (set via filter, as the test system has no German language pack).
		// WordPress loads the translation just in time with the first translated text.
		add_filter( 'locale', static fn(): string => 'de_DE' );
		\StarshipConsoleAdmin\Plugin\Init::get_instance()->load_textdomain();
		// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
		$this->assertSame( 'Admin-Farbschema „LCARS“ und eine Login-Seite im LCARS-Stil. Begleit-Plugin zum Theme Starship Console, funktioniert aber auch ohne es.', __( $description, 'starship-console-admin' ) );
		$this->assertTrue( is_textdomain_loaded( 'starship-console-admin' ) );
	}
}
