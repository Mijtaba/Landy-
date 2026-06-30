<?php
/**
 * Laundry order statuses module.
 *
 * This class will register custom WooCommerce order statuses for the laundry
 * workflow, such as pickup scheduled, collected, processing, and delivery.
 *
 * @package LaundryServicePlugin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Laundry_Order_Statuses {

	const STATUS_PICKUP_SCHEDULED      = 'wc-pickup-scheduled';
	const STATUS_COLLECTED             = 'wc-collected';
	const STATUS_AT_LAUNDRY            = 'wc-at-laundry';
	const STATUS_PRICING_COMPLETED     = 'wc-pricing-completed';
	const STATUS_WAITING_FINAL_PAYMENT = 'wc-wait-final-pay';
	const STATUS_FINAL_PAYMENT_PAID    = 'wc-final-paid';
	const STATUS_LAUNDRY_PROCESSING    = 'wc-laundry-proc';
	const STATUS_READY_DELIVERY        = 'wc-ready-delivery';
	const STATUS_OUT_FOR_DELIVERY      = 'wc-out-for-delivery';
	const STATUS_DELIVERED             = 'wc-delivered';

	/**
	 * Registers order status hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_statuses' ) );
		add_filter( 'wc_order_statuses', array( __CLASS__, 'add_statuses_to_dropdown' ) );
		add_action( 'woocommerce_payment_complete', array( __CLASS__, 'set_pickup_scheduled_after_deposit_payment' ) );
	}

	/**
	 * Registers custom laundry order statuses with WordPress.
	 *
	 * @return void
	 */
	public static function register_statuses() {
		foreach ( self::get_status_labels() as $status => $label ) {
			register_post_status(
				$status,
				array(
					'label'                     => $label,
					'public'                    => true,
					'exclude_from_search'       => false,
					'show_in_admin_all_list'    => true,
					'show_in_admin_status_list' => true,
					'label_count'               => _n_noop(
						$label . ' <span class="count">(%s)</span>',
						$label . ' <span class="count">(%s)</span>',
						'laundry-service-plugin'
					),
				)
			);
		}
	}

	/**
	 * Adds custom laundry statuses to the WooCommerce order status dropdown.
	 *
	 * @param array<string,string> $order_statuses Existing WooCommerce order statuses.
	 * @return array<string,string>
	 */
	public static function add_statuses_to_dropdown( $order_statuses ) {
		$laundry_statuses = self::get_status_labels();
		$updated_statuses = array();

		foreach ( $order_statuses as $status => $label ) {
			$updated_statuses[ $status ] = $label;

			if ( 'wc-processing' === $status ) {
				$updated_statuses = array_merge( $updated_statuses, $laundry_statuses );
			}
		}

		if ( empty( $updated_statuses ) ) {
			return array_merge( $order_statuses, $laundry_statuses );
		}

		return $updated_statuses;
	}

	/**
	 * Sets the order to pickup scheduled after the deposit payment succeeds.
	 *
	 * @param int $order_id WooCommerce order ID.
	 * @return void
	 */
	public static function set_pickup_scheduled_after_deposit_payment( $order_id ) {
		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			return;
		}

		if ( $order->get_meta( Laundry_Payment_Request::META_BALANCE_PAYMENT_FOR ) ) {
			return;
		}

		$order->update_status(
			self::get_status_slug_without_prefix( self::STATUS_PICKUP_SCHEDULED ),
			__( 'Deposit payment completed. Pickup scheduled.', 'laundry-service-plugin' )
		);
	}

	/**
	 * Returns readable labels for all custom laundry statuses.
	 *
	 * @return array<string,string>
	 */
	public static function get_status_labels() {
		return array(
			self::STATUS_PICKUP_SCHEDULED      => __( 'Pickup Scheduled', 'laundry-service-plugin' ),
			self::STATUS_COLLECTED             => __( 'Collected', 'laundry-service-plugin' ),
			self::STATUS_AT_LAUNDRY            => __( 'At Laundry', 'laundry-service-plugin' ),
			self::STATUS_PRICING_COMPLETED     => __( 'Pricing Completed', 'laundry-service-plugin' ),
			self::STATUS_WAITING_FINAL_PAYMENT => __( 'Waiting Final Payment', 'laundry-service-plugin' ),
			self::STATUS_FINAL_PAYMENT_PAID    => __( 'Final Payment Paid', 'laundry-service-plugin' ),
			self::STATUS_LAUNDRY_PROCESSING    => __( 'Laundry Processing', 'laundry-service-plugin' ),
			self::STATUS_READY_DELIVERY        => __( 'Ready for Delivery', 'laundry-service-plugin' ),
			self::STATUS_OUT_FOR_DELIVERY      => __( 'Out for Delivery', 'laundry-service-plugin' ),
			self::STATUS_DELIVERED             => __( 'Delivered', 'laundry-service-plugin' ),
		);
	}

	/**
	 * Converts a registered wc-* status into WooCommerce's update_status slug.
	 *
	 * @param string $status Registered order status.
	 * @return string
	 */
	private static function get_status_slug_without_prefix( $status ) {
		return 0 === strpos( $status, 'wc-' ) ? substr( $status, 3 ) : $status;
	}

	/**
	 * Converts a registered wc-* status into a WooCommerce status slug.
	 *
	 * @param string $status Registered order status.
	 * @return string
	 */
	public static function get_status_slug( $status ) {
		return self::get_status_slug_without_prefix( $status );
	}
}
