<?php
/**
 * Setup notice and settings admin module.
 *
 * This class manages setup warnings, a small settings screen, and a repair
 * action for the required plugin pages.
 *
 * @package LaundryServicePlugin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Laundry_Setup_Admin {

	const TOP_LEVEL_SLUG      = 'laundry-service';
	const MENU_SLUG           = 'laundry-service-settings';
	const API_MENU_SLUG       = 'laundry-service-api-settings';
	const PAGE_TITLE          = 'Laundry Service Settings';
	const API_PAGE_TITLE      = 'Laundry Service API Settings';
	const REPAIR_ACTION       = 'laundry_service_repair_pages';
	const SUCCESS_QUERY_ARG   = 'laundry_pages_repaired';
	const API_OPTION_NAME     = 'laundry_service_api_settings';

	/**
	 * Registers setup admin hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register_api_settings' ) );
		add_action( 'admin_menu', array( __CLASS__, 'register_settings_page' ) );
		add_action( 'admin_notices', array( __CLASS__, 'render_setup_notice' ) );
		add_action( 'admin_post_' . self::REPAIR_ACTION, array( __CLASS__, 'handle_repair_pages' ) );
	}

	/**
	 * Registers the settings page.
	 *
	 * @return void
	 */
	public static function register_settings_page() {
		add_menu_page(
			__( 'Laundry Service', 'laundry-service-plugin' ),
			__( 'Laundry Service', 'laundry-service-plugin' ),
			'manage_woocommerce',
			self::TOP_LEVEL_SLUG,
			array( __CLASS__, 'render_settings_page' ),
			'dashicons-admin-generic',
			55
		);

		add_submenu_page(
			self::TOP_LEVEL_SLUG,
			__( self::PAGE_TITLE, 'laundry-service-plugin' ),
			__( 'Settings', 'laundry-service-plugin' ),
			'manage_woocommerce',
			self::MENU_SLUG,
			array( __CLASS__, 'render_settings_page' )
		);

		add_submenu_page(
			self::TOP_LEVEL_SLUG,
			__( self::API_PAGE_TITLE, 'laundry-service-plugin' ),
			__( 'API Settings', 'laundry-service-plugin' ),
			'manage_woocommerce',
			self::API_MENU_SLUG,
			array( __CLASS__, 'render_api_settings_page' )
		);
	}

	/**
	 * Registers API settings fields.
	 *
	 * @return void
	 */
	public static function register_api_settings() {
		register_setting(
			'laundry_service_api_settings_group',
			self::API_OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_api_settings' ),
				'default'           => self::get_default_api_settings(),
			)
		);
	}

	/**
	 * Renders the setup notice when the plugin is incomplete.
	 *
	 * @return void
	 */
	public static function render_setup_notice() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$woocommerce_active = class_exists( 'WooCommerce' );
		$missing_pages      = laundry_service_plugin_get_missing_required_pages();

		if ( $woocommerce_active && empty( $missing_pages ) ) {
			return;
		}

		$settings_url = self::get_settings_url();
		$repair_url   = self::get_repair_url();
		$status_url   = admin_url( 'admin.php?page=wc-status' );

		echo '<div class="notice notice-warning">';
		echo '<p><strong>' . esc_html__( 'Laundry Service setup is not complete.', 'laundry-service-plugin' ) . '</strong></p>';

		if ( ! $woocommerce_active ) {
			echo '<p>' . esc_html__( 'WooCommerce is inactive. Activate WooCommerce before using the plugin.', 'laundry-service-plugin' ) . '</p>';
		}

		if ( ! empty( $missing_pages ) ) {
			echo '<p>' . esc_html__( 'One or more required pages are missing.', 'laundry-service-plugin' ) . '</p>';
		}

		echo '<p>';
		echo '<a class="button button-primary" href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Go to Settings', 'laundry-service-plugin' ) . '</a> ';
		echo '<a class="button" href="' . esc_url( $repair_url ) . '">' . esc_html__( 'Create Missing Pages', 'laundry-service-plugin' ) . '</a> ';
		echo '<a class="button" href="' . esc_url( $status_url ) . '">' . esc_html__( 'Check System Status', 'laundry-service-plugin' ) . '</a>';
		echo '</p>';
		echo '</div>';
	}

	/**
	 * Renders the settings page.
	 *
	 * @return void
	 */
	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'laundry-service-plugin' ) );
		}

		$missing_pages = laundry_service_plugin_get_missing_required_pages();
		$repair_url    = self::get_repair_url();

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( self::PAGE_TITLE, 'laundry-service-plugin' ) . '</h1>';

		if ( isset( $_GET[ self::SUCCESS_QUERY_ARG ] ) && 1 === absint( $_GET[ self::SUCCESS_QUERY_ARG ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Required pages were verified and repaired successfully.', 'laundry-service-plugin' ) . '</p></div>';
		}

		echo '<div class="card" style="max-width: 900px; padding: 20px;">';
		echo '<h2>' . esc_html__( 'Create / Repair Required Pages', 'laundry-service-plugin' ) . '</h2>';
		echo '<p>' . esc_html__( 'This tool verifies all required Laundry Service pages, creates missing ones, updates stored page IDs, and flushes rewrite rules.', 'laundry-service-plugin' ) . '</p>';

		if ( empty( $missing_pages ) ) {
			echo '<p><strong>' . esc_html__( 'All required pages are currently present.', 'laundry-service-plugin' ) . '</strong></p>';
		} else {
			echo '<p><strong>' . esc_html__( 'Missing pages detected:', 'laundry-service-plugin' ) . '</strong></p>';
			echo '<ul>';

			foreach ( $missing_pages as $page ) {
				echo '<li>' . esc_html( $page['title'] . ' (' . $page['slug'] . ')' ) . '</li>';
			}

			echo '</ul>';
		}

		echo '<p><a class="button button-primary" href="' . esc_url( $repair_url ) . '">' . esc_html__( 'Create / Repair Required Pages', 'laundry-service-plugin' ) . '</a></p>';
		echo '</div>';
		echo '</div>';
	}

	/**
	 * Renders the API settings page.
	 *
	 * @return void
	 */
	public static function render_api_settings_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'laundry-service-plugin' ) );
		}

		$settings = self::get_api_settings();
		$base_url = home_url( '/wp-json/' . trim( $settings['namespace'], '/' ) . '/' );

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( self::API_PAGE_TITLE, 'laundry-service-plugin' ) . '</h1>';
		echo '<p>' . esc_html__( 'Configure how the Laundry Service REST API is exposed to the web app and WordPress clients.', 'laundry-service-plugin' ) . '</p>';

		echo '<div class="card" style="max-width: 900px; padding: 20px; margin-bottom: 20px;">';
		echo '<h2>' . esc_html__( 'Current API Base URL', 'laundry-service-plugin' ) . '</h2>';
		echo '<p><code>' . esc_html( $base_url ) . '</code></p>';
		echo '</div>';

		echo '<form method="post" action="options.php">';
		settings_fields( 'laundry_service_api_settings_group' );

		echo '<table class="form-table" role="presentation"><tbody>';

		echo '<tr>';
		echo '<th scope="row"><label for="laundry-service-api-namespace">' . esc_html__( 'REST namespace', 'laundry-service-plugin' ) . '</label></th>';
		echo '<td>';
		echo '<input id="laundry-service-api-namespace" name="' . esc_attr( self::API_OPTION_NAME ) . '[namespace]" type="text" class="regular-text" value="' . esc_attr( $settings['namespace'] ) . '" />';
		echo '<p class="description">' . esc_html__( 'Example: laundry/v1', 'laundry-service-plugin' ) . '</p>';
		echo '</td>';
		echo '</tr>';

		self::render_checkbox_row(
			'enable_customer_routes',
			__( 'Enable customer routes', 'laundry-service-plugin' ),
			__( 'Expose customer order endpoints.', 'laundry-service-plugin' ),
			$settings['enable_customer_routes']
		);
		self::render_checkbox_row(
			'enable_admin_routes',
			__( 'Enable admin routes', 'laundry-service-plugin' ),
			__( 'Expose admin dashboard and order management endpoints.', 'laundry-service-plugin' ),
			$settings['enable_admin_routes']
		);
		self::render_checkbox_row(
			'enable_driver_routes',
			__( 'Enable driver routes', 'laundry-service-plugin' ),
			__( 'Expose pickup and delivery job endpoints for drivers.', 'laundry-service-plugin' ),
			$settings['enable_driver_routes']
		);
		self::render_checkbox_row(
			'require_write_nonce',
			__( 'Require REST nonce on write requests', 'laundry-service-plugin' ),
			__( 'Require X-WP-Nonce for POST, PUT, PATCH, and DELETE requests when no Authorization header is present.', 'laundry-service-plugin' ),
			$settings['require_write_nonce']
		);

		echo '</tbody></table>';

		submit_button( __( 'Save API Settings', 'laundry-service-plugin' ) );
		echo '</form>';
		echo '</div>';
	}

	/**
	 * Handles the repair pages action.
	 *
	 * @return void
	 */
	public static function handle_repair_pages() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to run this tool.', 'laundry-service-plugin' ) );
		}

		check_admin_referer( self::REPAIR_ACTION );

		laundry_service_plugin_create_required_pages();
		add_rewrite_endpoint( 'laundry-orders', EP_ROOT | EP_PAGES );
		flush_rewrite_rules();

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'                   => self::MENU_SLUG,
					self::SUCCESS_QUERY_ARG  => 1,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Returns the settings page URL.
	 *
	 * @return string
	 */
	private static function get_settings_url() {
		return add_query_arg(
			array(
				'page' => self::MENU_SLUG,
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Returns the secured repair action URL.
	 *
	 * @return string
	 */
	private static function get_repair_url() {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::REPAIR_ACTION,
				),
				admin_url( 'admin-post.php' )
			),
			self::REPAIR_ACTION
		);
	}

	/**
	 * Sanitizes API settings before saving.
	 *
	 * @param mixed $settings Raw settings value.
	 * @return array<string,mixed>
	 */
	public static function sanitize_api_settings( $settings ) {
		$defaults = self::get_default_api_settings();

		if ( ! is_array( $settings ) ) {
			return $defaults;
		}

		$namespace = isset( $settings['namespace'] ) ? sanitize_text_field( wp_unslash( $settings['namespace'] ) ) : $defaults['namespace'];
		$namespace = trim( $namespace, '/' );

		if ( '' === $namespace ) {
			$namespace = $defaults['namespace'];
		}

		return array(
			'namespace'              => $namespace,
			'enable_customer_routes' => ! empty( $settings['enable_customer_routes'] ),
			'enable_admin_routes'    => ! empty( $settings['enable_admin_routes'] ),
			'enable_driver_routes'   => ! empty( $settings['enable_driver_routes'] ),
			'require_write_nonce'    => ! empty( $settings['require_write_nonce'] ),
		);
	}

	/**
	 * Returns saved API settings merged with defaults.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_api_settings() {
		$saved = get_option( self::API_OPTION_NAME, array() );

		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::get_default_api_settings() );
	}

	/**
	 * Returns default API settings.
	 *
	 * @return array<string,mixed>
	 */
	private static function get_default_api_settings() {
		return array(
			'namespace'              => 'laundry/v1',
			'enable_customer_routes' => true,
			'enable_admin_routes'    => true,
			'enable_driver_routes'   => true,
			'require_write_nonce'    => true,
		);
	}

	/**
	 * Renders one settings checkbox row.
	 *
	 * @param string $key         Setting key.
	 * @param string $label       Row label.
	 * @param string $description Row description.
	 * @param bool   $checked     Checked state.
	 * @return void
	 */
	private static function render_checkbox_row( $key, $label, $description, $checked ) {
		echo '<tr>';
		echo '<th scope="row">' . esc_html( $label ) . '</th>';
		echo '<td>';
		echo '<label>';
		echo '<input type="checkbox" name="' . esc_attr( self::API_OPTION_NAME ) . '[' . esc_attr( $key ) . ']" value="1" ' . checked( $checked, true, false ) . ' />';
		echo ' ' . esc_html( $description );
		echo '</label>';
		echo '</td>';
		echo '</tr>';
	}
}
