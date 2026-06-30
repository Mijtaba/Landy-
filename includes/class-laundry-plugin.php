<?php
/**
 * Main plugin coordinator.
 *
 * This class loads all plugin modules, checks whether WooCommerce is active,
 * and initializes the feature classes from one central place.
 *
 * @package LaundryServicePlugin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Laundry_Plugin {

	/**
	 * Singleton plugin instance.
	 *
	 * @var Laundry_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Gets the single plugin instance.
	 *
	 * @return Laundry_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Registers the base WordPress hooks.
	 *
	 * @return void
	 */
	public function run() {
		add_action( 'before_woocommerce_init', array( $this, 'declare_woocommerce_compatibility' ) );
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'plugins_loaded', array( $this, 'load_classes' ), 10 );
		add_action( 'plugins_loaded', array( $this, 'init_core_admin_modules' ), 15 );
		add_action( 'plugins_loaded', array( $this, 'init' ), 20 );
	}

	/**
	 * Declares compatibility with WooCommerce custom order tables.
	 *
	 * @return void
	 */
	public function declare_woocommerce_compatibility() {
		if ( ! class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			return;
		}

		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
			'custom_order_tables',
			LAUNDRY_SERVICE_PLUGIN_FILE,
			true
		);
	}

	/**
	 * Loads translation files from the languages directory.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'laundry-service-plugin',
			false,
			dirname( LAUNDRY_SERVICE_PLUGIN_BASENAME ) . '/languages'
		);
	}

	/**
	 * Loads all class files from the includes directory.
	 *
	 * @return void
	 */
	public function load_classes() {
		require_once LAUNDRY_SERVICE_PLUGIN_DIR . 'includes/class-laundry-setup-admin.php';
		require_once LAUNDRY_SERVICE_PLUGIN_DIR . 'includes/class-laundry-checkout-fields.php';
		require_once LAUNDRY_SERVICE_PLUGIN_DIR . 'includes/class-laundry-order-statuses.php';
		require_once LAUNDRY_SERVICE_PLUGIN_DIR . 'includes/class-laundry-admin-pricing.php';
		require_once LAUNDRY_SERVICE_PLUGIN_DIR . 'includes/class-laundry-payment-request.php';
		require_once LAUNDRY_SERVICE_PLUGIN_DIR . 'includes/class-laundry-emails.php';
		require_once LAUNDRY_SERVICE_PLUGIN_DIR . 'includes/class-laundry-my-account.php';
		require_once LAUNDRY_SERVICE_PLUGIN_DIR . 'includes/class-laundry-driver-dashboard.php';
	}

	/**
	 * Initializes admin modules that should run even when WooCommerce is inactive.
	 *
	 * @return void
	 */
	public function init_core_admin_modules() {
		Laundry_Setup_Admin::init();
	}

	/**
	 * Initializes plugin modules only when WooCommerce is available.
	 *
	 * @return void
	 */
	public function init() {
		if ( ! $this->is_woocommerce_active() ) {
			return;
		}

		Laundry_Checkout_Fields::init();
		Laundry_Order_Statuses::init();
		Laundry_Admin_Pricing::init();
		Laundry_Payment_Request::init();
		Laundry_Emails::init();
		Laundry_My_Account::init();
		Laundry_Driver_Dashboard::init();
	}

	/**
	 * Displays an admin notice when WooCommerce is not active.
	 *
	 * @return void
	 */
	public function show_woocommerce_missing_notice() {
		if ( $this->is_woocommerce_active() || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		echo '<div class="notice notice-error"><p>';
		echo esc_html__( 'Laundry Service Plugin requires WooCommerce to be installed and active.', 'laundry-service-plugin' );
		echo '</p></div>';
	}

	/**
	 * Checks whether WooCommerce is active.
	 *
	 * @return bool
	 */
	private function is_woocommerce_active() {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * Prevents cloning the singleton.
	 */
	private function __clone() {}

	/**
	 * Prevents unserializing the singleton.
	 *
	 * @return void
	 */
	public function __wakeup() {
		_doing_it_wrong( __FUNCTION__, esc_html__( 'Unserializing plugin instances is not allowed.', 'laundry-service-plugin' ), '1.0.0' );
	}
}
