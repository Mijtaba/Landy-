<?php
/**
 * WooCommerce My Account laundry orders module.
 *
 * This class adds a custom My Account endpoint where customers can view their
 * laundry orders, pickup details, payment status, and final payment links.
 *
 * @package LaundryServicePlugin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Laundry_My_Account {

	const ENDPOINT = 'laundry-orders';

	/**
	 * Registers My Account endpoint hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'add_endpoint' ) );
		add_filter( 'woocommerce_account_menu_items', array( __CLASS__, 'add_menu_item' ) );
		add_action( 'woocommerce_account_' . self::ENDPOINT . '_endpoint', array( __CLASS__, 'render_endpoint' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	/**
	 * Adds the laundry orders rewrite endpoint.
	 *
	 * @return void
	 */
	public static function add_endpoint() {
		add_rewrite_endpoint( self::ENDPOINT, EP_ROOT | EP_PAGES );
	}

	/**
	 * Adds Laundry Orders to the WooCommerce My Account menu.
	 *
	 * @param array<string,string> $items Existing account menu items.
	 * @return array<string,string>
	 */
	public static function add_menu_item( $items ) {
		$updated_items = array();
		$was_added     = false;

		foreach ( $items as $endpoint => $label ) {
			if ( 'customer-logout' === $endpoint ) {
				$updated_items[ self::ENDPOINT ] = __( 'Laundry Orders', 'laundry-service-plugin' );
				$was_added = true;
			}

			$updated_items[ $endpoint ] = $label;
		}

		if ( ! $was_added ) {
			$updated_items[ self::ENDPOINT ] = __( 'Laundry Orders', 'laundry-service-plugin' );
		}

		return $updated_items;
	}

	/**
	 * Enqueues account endpoint styles.
	 *
	 * @return void
	 */
	public static function enqueue_assets() {
		if ( ! function_exists( 'is_wc_endpoint_url' ) || ! is_wc_endpoint_url( self::ENDPOINT ) ) {
			return;
		}

		wp_enqueue_style(
			'laundry-account',
			LAUNDRY_SERVICE_PLUGIN_URL . 'assets/css/account.css',
			array(),
			LAUNDRY_SERVICE_PLUGIN_VERSION
		);
	}

	/**
	 * Renders the Laundry Orders account endpoint.
	 *
	 * @return void
	 */
	public static function render_endpoint() {
		$orders = self::get_customer_laundry_orders();

		echo '<div class="laundry-account-orders">';
		echo '<h2>' . esc_html__( 'Laundry Orders', 'laundry-service-plugin' ) . '</h2>';

		if ( empty( $orders ) ) {
			echo '<p>' . esc_html__( 'You do not have any laundry orders yet.', 'laundry-service-plugin' ) . '</p>';
			echo '</div>';
			return;
		}

		foreach ( $orders as $order ) {
			self::render_order_card( $order );
		}

		echo '</div>';
	}

	/**
	 * Gets the current customer's laundry orders.
	 *
	 * @return WC_Order[]
	 */
	private static function get_customer_laundry_orders() {
		if ( ! is_user_logged_in() ) {
			return array();
		}

		return wc_get_orders(
			array(
				'customer_id' => get_current_user_id(),
				'limit'       => -1,
				'orderby'     => 'date',
				'order'       => 'DESC',
				'meta_query'  => array(
					array(
						'key'     => Laundry_Checkout_Fields::META_PICKUP_DATE,
						'compare' => 'EXISTS',
					),
				),
			)
		);
	}

	/**
	 * Renders a single laundry order card.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return void
	 */
	private static function render_order_card( $order ) {
		$pickup_date      = $order->get_meta( Laundry_Checkout_Fields::META_PICKUP_DATE );
		$pickup_time_slot = $order->get_meta( Laundry_Checkout_Fields::META_PICKUP_TIME_SLOT );
		$final_amount     = (float) $order->get_meta( Laundry_Admin_Pricing::META_FINAL_AMOUNT );
		$deposit_amount   = (float) $order->get_meta( Laundry_Checkout_Fields::META_DEPOSIT_AMOUNT );
		$remaining_amount = (float) $order->get_meta( Laundry_Admin_Pricing::META_REMAINING_AMOUNT );
		$payment_status   = self::get_payment_status_label( $order, $remaining_amount );
		$payment_link     = self::get_pending_payment_link( $order, $remaining_amount );

		if ( 0.0 === $deposit_amount ) {
			$deposit_amount = Laundry_Checkout_Fields::DEPOSIT_AMOUNT;
		}

		echo '<article class="laundry-order-card">';
		echo '<div class="laundry-order-card__header">';
		echo '<div>';
		echo '<h3>' . esc_html__( 'Order', 'laundry-service-plugin' ) . ' #' . esc_html( $order->get_order_number() ) . '</h3>';
		echo '<span class="laundry-status-badge laundry-status-badge--current">' . esc_html( self::get_order_status_label( $order ) ) . '</span>';
		echo '</div>';
		echo '<div class="laundry-payment-badge">' . esc_html( $payment_status ) . '</div>';
		echo '</div>';

		self::render_timeline( $order );

		echo '<dl class="laundry-order-details">';
		self::render_detail( __( 'Pickup date', 'laundry-service-plugin' ), $pickup_date );
		self::render_detail( __( 'Pickup time slot', 'laundry-service-plugin' ), $pickup_time_slot );
		self::render_detail( __( 'Final price', 'laundry-service-plugin' ), wc_price( $final_amount ), true );
		self::render_detail( __( 'Deposit paid', 'laundry-service-plugin' ), wc_price( $deposit_amount ), true );
		self::render_detail( __( 'Remaining balance', 'laundry-service-plugin' ), wc_price( $remaining_amount ), true );
		self::render_detail( __( 'Payment status', 'laundry-service-plugin' ), $payment_status );
		echo '</dl>';

		if ( $payment_link ) {
			echo '<p class="laundry-order-actions"><a class="button laundry-payment-link" href="' . esc_url( $payment_link ) . '">' . esc_html__( 'View payment options', 'laundry-service-plugin' ) . '</a></p>';
		}

		echo '</article>';
	}

	/**
	 * Renders the order status timeline.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return void
	 */
	private static function render_timeline( $order ) {
		$statuses       = Laundry_Order_Statuses::get_status_labels();
		$current_status = 'wc-' . $order->get_status();
		$status_keys    = array_keys( $statuses );
		$current_index  = array_search( $current_status, $status_keys, true );

		echo '<ol class="laundry-status-timeline">';

		foreach ( $statuses as $status => $label ) {
			$index = array_search( $status, $status_keys, true );
			$class = 'laundry-status-timeline__step';

			if ( false !== $current_index && $index < $current_index ) {
				$class .= ' is-complete';
			} elseif ( $status === $current_status ) {
				$class .= ' is-current';
			}

			echo '<li class="' . esc_attr( $class ) . '"><span></span>' . esc_html( $label ) . '</li>';
		}

		echo '</ol>';
	}

	/**
	 * Renders one label/value detail item.
	 *
	 * @param string $label   Detail label.
	 * @param string $value   Detail value.
	 * @param bool   $is_html Whether the value contains safe WooCommerce HTML.
	 * @return void
	 */
	private static function render_detail( $label, $value, $is_html = false ) {
		if ( '' === (string) $value ) {
			$value = __( 'Not available yet', 'laundry-service-plugin' );
		}

		echo '<div class="laundry-order-details__item">';
		echo '<dt>' . esc_html( $label ) . '</dt>';
		echo '<dd>';
		echo $is_html ? wp_kses_post( $value ) : esc_html( $value );
		echo '</dd>';
		echo '</div>';
	}

	/**
	 * Gets a readable order status label.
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
	 * Gets a readable payment status label for the order.
	 *
	 * @param WC_Order $order            WooCommerce order object.
	 * @param float    $remaining_amount Remaining balance.
	 * @return string
	 */
	private static function get_payment_status_label( $order, $remaining_amount ) {
		$choice = $order->get_meta( Laundry_Payment_Request::META_PAYMENT_CHOICE );

		if ( 'yes' === $order->get_meta( Laundry_Payment_Request::META_REMAINING_PAID ) ) {
			return __( 'Paid online', 'laundry-service-plugin' );
		}

		if ( 'pay_on_delivery' === $choice ) {
			return __( 'Pay on delivery', 'laundry-service-plugin' );
		}

		if ( $remaining_amount <= 0 ) {
			return __( 'No balance due', 'laundry-service-plugin' );
		}

		return __( 'Pending final payment', 'laundry-service-plugin' );
	}

	/**
	 * Gets the payment link when the remaining balance is still pending.
	 *
	 * @param WC_Order $order            WooCommerce order object.
	 * @param float    $remaining_amount Remaining balance.
	 * @return string
	 */
	private static function get_pending_payment_link( $order, $remaining_amount ) {
		if ( $remaining_amount <= 0 ) {
			return '';
		}

		if ( 'yes' === $order->get_meta( Laundry_Payment_Request::META_REMAINING_PAID ) ) {
			return '';
		}

		if ( 'pay_on_delivery' === $order->get_meta( Laundry_Payment_Request::META_PAYMENT_CHOICE ) ) {
			return '';
		}

		return Laundry_Payment_Request::get_payment_url( $order );
	}
}
