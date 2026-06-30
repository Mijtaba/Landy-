<?php
/**
 * Payment request module.
 *
 * This class will create and send payment requests after the admin enters the
 * final laundry price and the deposit has been deducted.
 *
 * @package LaundryServicePlugin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Laundry_Payment_Request {

	const SHORTCODE                  = 'laundry_final_payment';
	const META_PAYMENT_TOKEN         = '_laundry_payment_token';
	const META_PAYMENT_TOKEN_HASH    = '_laundry_payment_token_hash';
	const META_PAYMENT_CHOICE        = '_laundry_payment_choice';
	const META_BALANCE_PAYMENT_FOR   = '_laundry_balance_payment_for';
	const META_BALANCE_PAYMENT_ORDER = '_laundry_balance_payment_order_id';
	const META_REMAINING_PAID        = '_laundry_remaining_payment_paid';
	const DEPOSIT_AMOUNT             = 49;

	/**
	 * Registers payment request hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'render_shortcode' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_payment_action' ) );
		add_action( 'woocommerce_payment_complete', array( __CLASS__, 'mark_remaining_payment_paid' ), 20 );
	}

	/**
	 * Ensures an order has a secure public payment token.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return string
	 */
	public static function ensure_payment_token( $order ) {
		$token = self::generate_payment_token( $order );
		$hash  = (string) $order->get_meta( self::META_PAYMENT_TOKEN_HASH );

		if ( '' === $hash || ! hash_equals( $hash, wp_hash( $token ) ) ) {
			$order->delete_meta_data( self::META_PAYMENT_TOKEN );
			$order->update_meta_data( self::META_PAYMENT_TOKEN_HASH, wp_hash( $token ) );
			$order->save();
		}

		return $token;
	}

	/**
	 * Builds the final payment page URL for an order.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return string
	 */
	public static function get_payment_url( $order ) {
		$token = self::ensure_payment_token( $order );
		$page_id = absint( get_option( LAUNDRY_SERVICE_OPTION_FINAL_PAYMENT_PAGE_ID ) );
		$url     = '';

		if ( $page_id > 0 ) {
			$url = get_permalink( $page_id );
		}

		if ( ! $url ) {
			$page = get_page_by_path( 'laundry-final-payment' );

			if ( ! $page ) {
				$page = get_page_by_path( 'final-payment' );
			}

			$url = $page ? get_permalink( $page ) : home_url( '/laundry-final-payment/' );
		}

		return add_query_arg(
			array(
				'order_id' => $order->get_id(),
				'token'    => $token,
			),
			$url
		);
	}

	/**
	 * Renders the public remaining balance payment page.
	 *
	 * @return string
	 */
	public static function render_shortcode() {
		$order = self::get_validated_order_from_request();

		if ( is_wp_error( $order ) ) {
			return '<p>' . esc_html( $order->get_error_message() ) . '</p>';
		}

		$final_amount     = (float) $order->get_meta( Laundry_Admin_Pricing::META_FINAL_AMOUNT );
		$remaining_amount = (float) $order->get_meta( Laundry_Admin_Pricing::META_REMAINING_AMOUNT );
		$token            = self::get_request_token();
		$nonce            = wp_create_nonce( self::get_action_nonce_key( $order->get_id() ) );

		ob_start();
		?>
		<div class="laundry-final-payment">
			<h2><?php esc_html_e( 'Final Laundry Payment', 'laundry-service-plugin' ); ?></h2>
			<p><strong><?php esc_html_e( 'Order number:', 'laundry-service-plugin' ); ?></strong> <?php echo esc_html( $order->get_order_number() ); ?></p>
			<p><strong><?php esc_html_e( 'Final amount:', 'laundry-service-plugin' ); ?></strong> <?php echo wp_kses_post( wc_price( $final_amount ) ); ?></p>
			<p><strong><?php esc_html_e( 'Deposit paid:', 'laundry-service-plugin' ); ?></strong> <?php echo wp_kses_post( wc_price( self::DEPOSIT_AMOUNT ) ); ?></p>
			<p><strong><?php esc_html_e( 'Remaining amount:', 'laundry-service-plugin' ); ?></strong> <?php echo wp_kses_post( wc_price( $remaining_amount ) ); ?></p>

			<form method="post">
				<input type="hidden" name="laundry_payment_action" value="pay_online" />
				<input type="hidden" name="order_id" value="<?php echo esc_attr( $order->get_id() ); ?>" />
				<input type="hidden" name="token" value="<?php echo esc_attr( $token ); ?>" />
				<input type="hidden" name="laundry_payment_nonce" value="<?php echo esc_attr( $nonce ); ?>" />
				<button type="submit" class="button"><?php esc_html_e( 'Pay Online', 'laundry-service-plugin' ); ?></button>
			</form>

			<form method="post">
				<input type="hidden" name="laundry_payment_action" value="pay_on_delivery" />
				<input type="hidden" name="order_id" value="<?php echo esc_attr( $order->get_id() ); ?>" />
				<input type="hidden" name="token" value="<?php echo esc_attr( $token ); ?>" />
				<input type="hidden" name="laundry_payment_nonce" value="<?php echo esc_attr( $nonce ); ?>" />
				<button type="submit" class="button"><?php esc_html_e( 'Pay on Delivery', 'laundry-service-plugin' ); ?></button>
			</form>
		</div>
		<?php

		return ob_get_clean();
	}

	/**
	 * Handles public payment choice form submissions.
	 *
	 * @return void
	 */
	public static function handle_payment_action() {
		if ( ! isset( $_POST['laundry_payment_action'] ) ) {
			return;
		}

		$order = self::get_validated_order_from_request( true );

		if ( is_wp_error( $order ) ) {
			wp_die( esc_html( $order->get_error_message() ) );
		}

		$action = isset( $_POST['laundry_payment_action'] ) ? sanitize_key( wc_clean( wp_unslash( $_POST['laundry_payment_action'] ) ) ) : '';

		if ( 'pay_on_delivery' === $action ) {
			self::choose_pay_on_delivery( $order );
			wp_safe_redirect( self::get_payment_url( $order ) );
			exit;
		}

		if ( 'pay_online' === $action ) {
			$payment_order = self::create_remaining_balance_order( $order );

			if ( is_wp_error( $payment_order ) ) {
				wp_die( esc_html( $payment_order->get_error_message() ) );
			}

			wp_safe_redirect( $payment_order->get_checkout_payment_url() );
			exit;
		}

		wp_die( esc_html__( 'Invalid payment action.', 'laundry-service-plugin' ) );
	}

	/**
	 * Marks the original laundry order paid after the balance order is paid.
	 *
	 * @param int $payment_order_id Balance payment order ID.
	 * @return void
	 */
	public static function mark_remaining_payment_paid( $payment_order_id ) {
		$payment_order = wc_get_order( $payment_order_id );

		if ( ! $payment_order ) {
			return;
		}

		$parent_order_id = absint( $payment_order->get_meta( self::META_BALANCE_PAYMENT_FOR ) );

		if ( ! $parent_order_id ) {
			return;
		}

		$parent_order = wc_get_order( $parent_order_id );

		if ( ! $parent_order ) {
			return;
		}

		$parent_order->update_meta_data( self::META_PAYMENT_CHOICE, 'pay_online' );
		$parent_order->update_meta_data( self::META_BALANCE_PAYMENT_ORDER, $payment_order_id );
		$parent_order->update_meta_data( self::META_REMAINING_PAID, 'yes' );
		$parent_order->update_status(
			Laundry_Order_Statuses::get_status_slug( Laundry_Order_Statuses::STATUS_FINAL_PAYMENT_PAID ),
			__( 'Remaining balance paid online.', 'laundry-service-plugin' )
		);
		$parent_order->save();
	}

	/**
	 * Saves pay-on-delivery choice for an authenticated workflow.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return bool
	 */
	public static function mark_pay_on_delivery_choice( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return false;
		}

		self::choose_pay_on_delivery( $order );

		return true;
	}

	/**
	 * Saves pay-on-delivery choice and moves the order into laundry processing.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return void
	 */
	private static function choose_pay_on_delivery( $order ) {
		$order->update_meta_data( self::META_PAYMENT_CHOICE, 'pay_on_delivery' );
		$order->update_status(
			Laundry_Order_Statuses::get_status_slug( Laundry_Order_Statuses::STATUS_LAUNDRY_PROCESSING ),
			__( 'Customer chose to pay remaining balance on delivery.', 'laundry-service-plugin' )
		);
		$order->save();
	}

	/**
	 * Creates a WooCommerce order for the remaining balance.
	 *
	 * @param WC_Order $parent_order Original laundry order.
	 * @return WC_Order|WP_Error
	 */
	private static function create_remaining_balance_order( $parent_order ) {
		$remaining_amount = (float) $parent_order->get_meta( Laundry_Admin_Pricing::META_REMAINING_AMOUNT );

		if ( $remaining_amount <= 0 ) {
			$parent_order->update_meta_data( self::META_REMAINING_PAID, 'yes' );
			$parent_order->update_status(
				Laundry_Order_Statuses::get_status_slug( Laundry_Order_Statuses::STATUS_FINAL_PAYMENT_PAID ),
				__( 'No remaining balance is due.', 'laundry-service-plugin' )
			);
			$parent_order->save();

			return new WP_Error( 'laundry_no_balance_due', __( 'No remaining balance is due for this order.', 'laundry-service-plugin' ) );
		}

		$existing_payment_order_id = absint( $parent_order->get_meta( self::META_BALANCE_PAYMENT_ORDER ) );

		if ( $existing_payment_order_id ) {
			$existing_payment_order = wc_get_order( $existing_payment_order_id );

			if ( $existing_payment_order && ! $existing_payment_order->is_paid() ) {
				return $existing_payment_order;
			}
		}

		$payment_order = wc_create_order(
			array(
				'customer_id' => $parent_order->get_customer_id(),
				'created_via' => 'laundry_service_plugin',
			)
		);

		if ( is_wp_error( $payment_order ) ) {
			return $payment_order;
		}

		$payment_order->set_currency( $parent_order->get_currency() );
		self::copy_billing_details( $parent_order, $payment_order );

		$fee = new WC_Order_Item_Fee();
		$fee->set_name( __( 'Laundry remaining balance', 'laundry-service-plugin' ) );
		$fee->set_amount( $remaining_amount );
		$fee->set_total( $remaining_amount );
		$payment_order->add_item( $fee );

		$payment_order->update_meta_data( self::META_BALANCE_PAYMENT_FOR, $parent_order->get_id() );
		$payment_order->calculate_totals();
		$payment_order->update_status( 'pending', __( 'Awaiting online payment for laundry remaining balance.', 'laundry-service-plugin' ) );
		$payment_order->save();

		$parent_order->update_meta_data( self::META_PAYMENT_CHOICE, 'pay_online' );
		$parent_order->update_meta_data( self::META_BALANCE_PAYMENT_ORDER, $payment_order->get_id() );
		$parent_order->save();

		return $payment_order;
	}

	/**
	 * Validates request order ID, token, and nonce for public actions.
	 *
	 * @param bool $require_nonce Whether to verify the POST nonce.
	 * @return WC_Order|WP_Error
	 */
	private static function get_validated_order_from_request( $require_nonce = false ) {
		$order_id = isset( $_REQUEST['order_id'] ) ? absint( $_REQUEST['order_id'] ) : 0;
		$token    = self::get_request_token();

		if ( ! $order_id || '' === $token ) {
			return new WP_Error( 'laundry_missing_payment_request', __( 'Missing payment request details.', 'laundry-service-plugin' ) );
		}

		if ( $require_nonce ) {
			$nonce = isset( $_POST['laundry_payment_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['laundry_payment_nonce'] ) ) : '';

			if ( ! wp_verify_nonce( $nonce, self::get_action_nonce_key( $order_id ) ) ) {
				return new WP_Error( 'laundry_invalid_payment_nonce', __( 'The payment request could not be verified.', 'laundry-service-plugin' ) );
			}
		}

		$order = wc_get_order( $order_id );

		if ( ! $order || ! self::is_valid_token( $order, $token ) ) {
			return new WP_Error( 'laundry_invalid_payment_request', __( 'Invalid payment request.', 'laundry-service-plugin' ) );
		}

		return $order;
	}

	/**
	 * Verifies the public token against the stored order token.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @param string   $token Public payment token.
	 * @return bool
	 */
	private static function is_valid_token( $order, $token ) {
		$stored_hash = (string) $order->get_meta( self::META_PAYMENT_TOKEN_HASH );

		if ( '' === $stored_hash ) {
			$legacy_token = (string) $order->get_meta( self::META_PAYMENT_TOKEN );

			if ( '' !== $legacy_token && hash_equals( $legacy_token, $token ) ) {
				$order->delete_meta_data( self::META_PAYMENT_TOKEN );
				$order->update_meta_data( self::META_PAYMENT_TOKEN_HASH, wp_hash( $token ) );
				$order->save();

				return true;
			}
		}

		return '' !== $stored_hash && hash_equals( $stored_hash, wp_hash( $token ) );
	}

	/**
	 * Generates a stable secure token for an order without storing it in plaintext.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return string
	 */
	private static function generate_payment_token( $order ) {
		return hash_hmac(
			'sha256',
			$order->get_id() . '|' . $order->get_order_key() . '|laundry-final-payment',
			wp_salt( 'auth' )
		);
	}

	/**
	 * Reads the public token from the current request.
	 *
	 * @return string
	 */
	private static function get_request_token() {
		return isset( $_REQUEST['token'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['token'] ) ) : '';
	}

	/**
	 * Builds a nonce action key for a public payment form.
	 *
	 * @param int $order_id Order ID.
	 * @return string
	 */
	private static function get_action_nonce_key( $order_id ) {
		return 'laundry_payment_request_' . absint( $order_id );
	}

	/**
	 * Copies billing fields from the original order to the balance payment order.
	 *
	 * @param WC_Order $source Source order.
	 * @param WC_Order $target Target order.
	 * @return void
	 */
	private static function copy_billing_details( $source, $target ) {
		$fields = array(
			'first_name',
			'last_name',
			'company',
			'address_1',
			'address_2',
			'city',
			'state',
			'postcode',
			'country',
			'email',
			'phone',
		);

		foreach ( $fields as $field ) {
			$getter = 'get_billing_' . $field;
			$setter = 'set_billing_' . $field;

			if ( is_callable( array( $source, $getter ) ) && is_callable( array( $target, $setter ) ) ) {
				$target->{$setter}( $source->{$getter}() );
			}
		}
	}
}
