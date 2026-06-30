<?php
/**
 * Driver dashboard admin module.
 *
 * This class adds a restricted WordPress admin page where administrators and
 * laundry drivers can view today's pickup/delivery work and update order status.
 *
 * @package LaundryServicePlugin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Laundry_Driver_Dashboard {

	const MENU_SLUG     = 'laundry-driver-dashboard';
	const DRIVER_ROLE   = 'laundry_driver';
	const DRIVER_CAP    = 'view_laundry_driver';
	const ACTION_STATUS = 'laundry_driver_update_status';

	/**
	 * Registers dashboard hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'ensure_driver_role' ) );
		add_action( 'admin_menu', array( __CLASS__, 'register_menu_page' ) );
		add_action( 'admin_post_' . self::ACTION_STATUS, array( __CLASS__, 'handle_status_action' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	/**
	 * Ensures the driver role exists for already-active plugin installs.
	 *
	 * @return void
	 */
	public static function ensure_driver_role() {
		$driver_role = get_role( self::DRIVER_ROLE );

		if ( ! $driver_role ) {
			$driver_role = add_role(
				self::DRIVER_ROLE,
				__( 'Laundry Driver', 'laundry-service-plugin' ),
				array(
					'read'           => true,
					'laundry_driver' => true,
					self::DRIVER_CAP => true,
				)
			);
		}

		if ( $driver_role ) {
			$driver_role->add_cap( self::DRIVER_CAP );
		}

		foreach ( array( 'administrator', 'shop_manager' ) as $role_name ) {
			$role = get_role( $role_name );

			if ( $role ) {
				$role->add_cap( self::DRIVER_CAP );
			}
		}
	}

	/**
	 * Registers the driver dashboard admin page.
	 *
	 * @return void
	 */
	public static function register_menu_page() {
		add_menu_page(
			__( 'Laundry Driver Dashboard', 'laundry-service-plugin' ),
			__( 'Laundry Driver', 'laundry-service-plugin' ),
			self::DRIVER_CAP,
			self::MENU_SLUG,
			array( __CLASS__, 'render_page' ),
			'dashicons-location-alt',
			56
		);
	}

	/**
	 * Enqueues admin dashboard styles.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public static function enqueue_assets( $hook_suffix ) {
		if ( 'toplevel_page_' . self::MENU_SLUG !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'laundry-admin',
			LAUNDRY_SERVICE_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			LAUNDRY_SERVICE_PLUGIN_VERSION
		);
	}

	/**
	 * Renders the driver dashboard page.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! self::current_user_can_access() ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'laundry-service-plugin' ) );
		}

		$today      = current_time( 'Y-m-d' );
		$pickups    = self::get_todays_pickups( $today );
		$deliveries = self::get_todays_deliveries();

		echo '<div class="wrap laundry-driver-dashboard">';
		echo '<h1>' . esc_html__( 'Laundry Driver Dashboard', 'laundry-service-plugin' ) . '</h1>';

		if ( isset( $_GET['laundry_driver_updated'] ) && 1 === absint( $_GET['laundry_driver_updated'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Order status updated.', 'laundry-service-plugin' ) . '</p></div>';
		}

		echo '<div class="laundry-driver-grid">';
		self::render_order_section( __( "Today's pickups", 'laundry-service-plugin' ), $pickups, 'pickup' );
		self::render_order_section( __( "Today's deliveries", 'laundry-service-plugin' ), $deliveries, 'delivery' );
		echo '</div>';
		echo '</div>';
	}

	/**
	 * Handles status update button submissions.
	 *
	 * @return void
	 */
	public static function handle_status_action() {
		if ( ! self::current_user_can_access() ) {
			wp_die( esc_html__( 'You do not have permission to update laundry orders.', 'laundry-service-plugin' ) );
		}

		$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
		$status   = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
		$nonce    = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';

		if ( ! $order_id || ! wp_verify_nonce( $nonce, self::ACTION_STATUS . '_' . $order_id ) ) {
			wp_die( esc_html__( 'The status update could not be verified.', 'laundry-service-plugin' ) );
		}

		if ( ! in_array( $status, self::get_allowed_status_actions(), true ) ) {
			wp_die( esc_html__( 'Invalid laundry status.', 'laundry-service-plugin' ) );
		}

		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			wp_die( esc_html__( 'Order not found.', 'laundry-service-plugin' ) );
		}

		$order->update_status(
			$status,
			__( 'Status updated from Laundry Driver Dashboard.', 'laundry-service-plugin' )
		);

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'                   => self::MENU_SLUG,
					'laundry_driver_updated' => 1,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Gets today's pickup orders.
	 *
	 * @param string $today Current date in Y-m-d format.
	 * @return WC_Order[]
	 */
	private static function get_todays_pickups( $today ) {
		return wc_get_orders(
			array(
				'limit'      => -1,
				'orderby'    => 'date',
				'order'      => 'ASC',
				'meta_query' => array(
					array(
						'key'   => Laundry_Checkout_Fields::META_PICKUP_DATE,
						'value' => $today,
					),
				),
			)
		);
	}

	/**
	 * Gets orders currently ready for delivery work.
	 *
	 * @return WC_Order[]
	 */
	private static function get_todays_deliveries() {
		return wc_get_orders(
			array(
				'limit'   => -1,
				'orderby' => 'date',
				'order'   => 'ASC',
				'status'  => array(
					Laundry_Order_Statuses::get_status_slug( Laundry_Order_Statuses::STATUS_READY_DELIVERY ),
					Laundry_Order_Statuses::get_status_slug( Laundry_Order_Statuses::STATUS_OUT_FOR_DELIVERY ),
				),
			)
		);
	}

	/**
	 * Renders one dashboard section.
	 *
	 * @param string     $title   Section title.
	 * @param WC_Order[] $orders  Orders to display.
	 * @param string     $context pickup or delivery context.
	 * @return void
	 */
	private static function render_order_section( $title, $orders, $context ) {
		echo '<section class="laundry-driver-section">';
		echo '<h2>' . esc_html( $title ) . '</h2>';

		if ( empty( $orders ) ) {
			echo '<p class="laundry-driver-empty">' . esc_html__( 'No orders found.', 'laundry-service-plugin' ) . '</p>';
			echo '</section>';
			return;
		}

		echo '<div class="laundry-driver-cards">';

		foreach ( $orders as $order ) {
			self::render_order_card( $order, $context );
		}

		echo '</div>';
		echo '</section>';
	}

	/**
	 * Renders a driver order card.
	 *
	 * @param WC_Order $order   WooCommerce order object.
	 * @param string   $context pickup or delivery context.
	 * @return void
	 */
	private static function render_order_card( $order, $context ) {
		$customer_name = trim( $order->get_formatted_billing_full_name() );
		$phone         = $order->get_billing_phone();
		$address       = self::get_order_address( $order );
		$time_slot     = $order->get_meta( Laundry_Checkout_Fields::META_PICKUP_TIME_SLOT );
		$status_label  = self::get_order_status_label( $order );

		echo '<article class="laundry-driver-card">';
		echo '<div class="laundry-driver-card__header">';
		echo '<h3>' . esc_html__( 'Order', 'laundry-service-plugin' ) . ' #' . esc_html( $order->get_order_number() ) . '</h3>';
		echo '<span class="laundry-driver-status">' . esc_html( $status_label ) . '</span>';
		echo '</div>';
		echo '<dl class="laundry-driver-details">';
		self::render_detail( __( 'Customer name', 'laundry-service-plugin' ), $customer_name );
		self::render_detail( __( 'Phone', 'laundry-service-plugin' ), $phone );
		self::render_detail( __( 'Address', 'laundry-service-plugin' ), $address );
		self::render_detail( __( 'Pickup time slot', 'laundry-service-plugin' ), $time_slot );
		self::render_detail( __( 'Order status', 'laundry-service-plugin' ), $status_label );
		echo '</dl>';
		self::render_action_buttons( $order, $context );
		echo '</article>';
	}

	/**
	 * Renders status action buttons.
	 *
	 * @param WC_Order $order   WooCommerce order object.
	 * @param string   $context pickup or delivery context.
	 * @return void
	 */
	private static function render_action_buttons( $order, $context ) {
		$buttons = array(
			'pickup'   => array(
				'collected' => __( 'Mark as Collected', 'laundry-service-plugin' ),
			),
			'delivery' => array(
				'out-for-delivery' => __( 'Mark as Out for Delivery', 'laundry-service-plugin' ),
				'delivered'        => __( 'Mark as Delivered', 'laundry-service-plugin' ),
			),
		);

		if ( empty( $buttons[ $context ] ) ) {
			return;
		}

		echo '<div class="laundry-driver-actions">';

		foreach ( $buttons[ $context ] as $status => $label ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION_STATUS ) . '" />';
			echo '<input type="hidden" name="order_id" value="' . esc_attr( $order->get_id() ) . '" />';
			echo '<input type="hidden" name="status" value="' . esc_attr( $status ) . '" />';
			wp_nonce_field( self::ACTION_STATUS . '_' . $order->get_id() );
			echo '<button type="submit" class="button button-primary">' . esc_html( $label ) . '</button>';
			echo '</form>';
		}

		echo '</div>';
	}

	/**
	 * Renders one detail row.
	 *
	 * @param string $label Detail label.
	 * @param string $value Detail value.
	 * @return void
	 */
	private static function render_detail( $label, $value ) {
		if ( '' === (string) $value ) {
			$value = __( 'Not available', 'laundry-service-plugin' );
		}

		echo '<div>';
		echo '<dt>' . esc_html( $label ) . '</dt>';
		echo '<dd>' . esc_html( $value ) . '</dd>';
		echo '</div>';
	}

	/**
	 * Builds the address displayed to drivers.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return string
	 */
	private static function get_order_address( $order ) {
		$address = trim(
			implode(
				', ',
				array_filter(
					array(
						$order->get_meta( Laundry_Checkout_Fields::META_PICKUP_ADDRESS ),
						$order->get_meta( Laundry_Checkout_Fields::META_POSTAL_CODE ),
						$order->get_meta( Laundry_Checkout_Fields::META_CITY ),
					)
				)
			)
		);

		if ( '' !== $address ) {
			return $address;
		}

		return trim( wp_strip_all_tags( $order->get_formatted_billing_address() ) );
	}

	/**
	 * Returns a readable status label.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return string
	 */
	private static function get_order_status_label( $order ) {
		$status = 'wc-' . $order->get_status();
		$labels = array_merge( wc_get_order_statuses(), Laundry_Order_Statuses::get_status_labels() );

		return isset( $labels[ $status ] ) ? $labels[ $status ] : wc_get_order_status_name( $order->get_status() );
	}

	/**
	 * Returns status slugs allowed from the dashboard.
	 *
	 * @return string[]
	 */
	private static function get_allowed_status_actions() {
		return array(
			Laundry_Order_Statuses::get_status_slug( Laundry_Order_Statuses::STATUS_COLLECTED ),
			Laundry_Order_Statuses::get_status_slug( Laundry_Order_Statuses::STATUS_OUT_FOR_DELIVERY ),
			Laundry_Order_Statuses::get_status_slug( Laundry_Order_Statuses::STATUS_DELIVERED ),
		);
	}

	/**
	 * Checks whether the current user can access the dashboard.
	 *
	 * @return bool
	 */
	private static function current_user_can_access() {
		return current_user_can( 'manage_woocommerce' ) || current_user_can( self::DRIVER_CAP );
	}
}
