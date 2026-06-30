<?php
/**
 * Plugin Name: Laundry Service Plugin
 * Description: WooCommerce pickup and delivery laundry service with deposit handling and custom order statuses.
 * Version:     1.0.0
 * Author:      Laundry Service Plugin
 * Text Domain: laundry-service-plugin
 * Domain Path: /languages
 * Requires at least: 6.8
 * Tested up to: 6.8
 * Requires PHP: 8.2
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 * WC tested up to: 9.9
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LAUNDRY_SERVICE_PLUGIN_VERSION', '1.0.0' );
define( 'LAUNDRY_SERVICE_PLUGIN_FILE', __FILE__ );
define( 'LAUNDRY_SERVICE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'LAUNDRY_SERVICE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'LAUNDRY_SERVICE_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

require_once LAUNDRY_SERVICE_PLUGIN_DIR . 'includes/class-laundry-plugin.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-laundry-rest-api.php';

register_activation_hook( __FILE__, 'laundry_service_plugin_activate' );
register_deactivation_hook( __FILE__, 'laundry_service_plugin_deactivate' );

define( 'LAUNDRY_SERVICE_OPTION_DASHBOARD_PAGE_ID', 'laundry_service_dashboard_page_id' );
define( 'LAUNDRY_SERVICE_OPTION_FINAL_PAYMENT_PAGE_ID', 'laundry_service_final_payment_page_id' );
define( 'LAUNDRY_SERVICE_OPTION_BOOK_PICKUP_PAGE_ID', 'laundry_service_book_pickup_page_id' );
define( 'LAUNDRY_SERVICE_OPTION_DRIVER_DASHBOARD_PAGE_ID', 'laundry_service_driver_dashboard_page_id' );

/**
 * Registers rewrite rules needed by the plugin on activation.
 *
 * @return void
 */
function laundry_service_plugin_activate() {
	add_rewrite_endpoint( 'laundry-orders', EP_ROOT | EP_PAGES );
	laundry_service_plugin_add_driver_role();
	laundry_service_plugin_create_required_pages();
	flush_rewrite_rules();
}

/**
 * Flushes rewrite rules on deactivation.
 *
 * @return void
 */
function laundry_service_plugin_deactivate() {
	flush_rewrite_rules();
}

/**
 * Creates the laundry driver role.
 *
 * @return void
 */
function laundry_service_plugin_add_driver_role() {
	$driver_role = add_role(
		'laundry_driver',
		__( 'Laundry Driver', 'laundry-service-plugin' ),
		array(
			'read'                => true,
			'laundry_driver'      => true,
			'view_laundry_driver' => true,
		)
	);

	if ( ! $driver_role ) {
		$driver_role = get_role( 'laundry_driver' );
	}

	if ( $driver_role ) {
		$driver_role->add_cap( 'view_laundry_driver' );
	}

	foreach ( array( 'administrator', 'shop_manager' ) as $role_name ) {
		$role = get_role( $role_name );

		if ( $role ) {
			$role->add_cap( 'view_laundry_driver' );
		}
	}
}

/**
 * Creates or reuses the required plugin pages.
 *
 * @return void
 */
function laundry_service_plugin_create_required_pages() {
	$pages = laundry_service_plugin_get_required_pages();

	foreach ( $pages as $page ) {
		$page_id = laundry_service_plugin_get_or_create_page( $page );

		if ( $page_id > 0 ) {
			update_option( $page['option_name'], $page_id );
		}
	}
}

/**
 * Returns the required plugin pages.
 *
 * @return array<int,array<string,string>>
 */
function laundry_service_plugin_get_required_pages() {
	return array(
		array(
			'option_name' => LAUNDRY_SERVICE_OPTION_DASHBOARD_PAGE_ID,
			'title'       => __( 'Laundry Dashboard', 'laundry-service-plugin' ),
			'slug'        => 'laundry-dashboard',
			'shortcode'   => '[laundry_customer_dashboard]',
		),
		array(
			'option_name' => LAUNDRY_SERVICE_OPTION_FINAL_PAYMENT_PAGE_ID,
			'title'       => __( 'Final Payment', 'laundry-service-plugin' ),
			'slug'        => 'laundry-final-payment',
			'shortcode'   => '[laundry_final_payment]',
		),
		array(
			'option_name' => LAUNDRY_SERVICE_OPTION_BOOK_PICKUP_PAGE_ID,
			'title'       => __( 'Book Pickup', 'laundry-service-plugin' ),
			'slug'        => 'book-pickup',
			'shortcode'   => '[laundry_book_pickup]',
		),
		array(
			'option_name' => LAUNDRY_SERVICE_OPTION_DRIVER_DASHBOARD_PAGE_ID,
			'title'       => __( 'Driver Dashboard', 'laundry-service-plugin' ),
			'slug'        => 'laundry-driver-dashboard',
			'shortcode'   => '[laundry_driver_dashboard]',
		),
	);
}

/**
 * Returns the missing required plugin pages.
 *
 * @return array<int,array<string,string>>
 */
function laundry_service_plugin_get_missing_required_pages() {
	$missing_pages = array();

	foreach ( laundry_service_plugin_get_required_pages() as $page ) {
		$page_id       = absint( get_option( $page['option_name'] ) );
		$stored_page   = $page_id > 0 ? get_post( $page_id ) : null;
		$page_by_slug  = get_page_by_path( $page['slug'] );
		$valid_by_id   = $stored_page instanceof WP_Post && 'page' === $stored_page->post_type && 'publish' === $stored_page->post_status;
		$valid_by_slug = $page_by_slug instanceof WP_Post && 'page' === $page_by_slug->post_type && 'publish' === $page_by_slug->post_status;

		if ( ! $valid_by_id && ! $valid_by_slug ) {
			$missing_pages[] = $page;
		}
	}

	return $missing_pages;
}

/**
 * Gets an existing page by slug or creates it when missing.
 *
 * @param array<string,string> $page Page definition.
 * @return int
 */
function laundry_service_plugin_get_or_create_page( $page ) {
	$existing_page = get_page_by_path( $page['slug'] );

	if ( $existing_page instanceof WP_Post ) {
		$update_args = array(
			'ID'          => $existing_page->ID,
			'post_status' => 'publish',
		);

		if ( '' === trim( (string) $existing_page->post_content ) ) {
			$update_args['post_content'] = $page['shortcode'];
		}

		wp_update_post( $update_args );

		return (int) $existing_page->ID;
	}

	$page_id = wp_insert_post(
		array(
			'post_title'   => $page['title'],
			'post_name'    => $page['slug'],
			'post_content' => $page['shortcode'],
			'post_status'  => 'publish',
			'post_type'    => 'page',
		),
		true
	);

	if ( is_wp_error( $page_id ) ) {
		return 0;
	}

	return (int) $page_id;
}

if ( ! function_exists( 'laundry_service_plugin' ) ) {
	/**
	 * Returns the main plugin instance.
	 *
	 * @return Laundry_Plugin
	 */
	function laundry_service_plugin() {
		return Laundry_Plugin::instance();
	}
}

add_action(
	'plugins_loaded',
	function () {
		if ( class_exists( 'WooCommerce' ) ) {
			new Laundry_REST_API();
		}
	}
);

laundry_service_plugin()->run();
