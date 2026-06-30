<?php
/**
 * Uninstall handler for Laundry Service Plugin.
 *
 * @package LaundryServicePlugin
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$driver_role = get_role( 'laundry_driver' );

if ( $driver_role ) {
	$driver_role->remove_cap( 'view_laundry_driver' );
	$driver_role->remove_cap( 'laundry_driver' );
}

remove_role( 'laundry_driver' );

foreach ( array( 'administrator', 'shop_manager' ) as $role_name ) {
	$role = get_role( $role_name );

	if ( $role ) {
		$role->remove_cap( 'view_laundry_driver' );
	}
}

/*
 * WooCommerce order metadata is intentionally preserved for customer service,
 * accounting, and legal recordkeeping.
 */
