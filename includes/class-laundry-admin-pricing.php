<?php
/**
 * Admin final pricing module.
 *
 * This class will provide admin order controls for final laundry items, final
 * price entry, deposit deduction, and remaining balance calculation.
 *
 * @package LaundryServicePlugin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Laundry_Admin_Pricing {

	const META_ITEMS            = '_laundry_items';
	const META_FINAL_AMOUNT     = '_laundry_final_amount';
	const META_REMAINING_AMOUNT = '_laundry_remaining_amount';
	const DEPOSIT_AMOUNT        = 49;
	const NONCE_ACTION          = 'laundry_save_admin_pricing';
	const NONCE_NAME            = 'laundry_admin_pricing_nonce';
	const NOTICE_TRANSIENT      = 'laundry_admin_pricing_notice_';

	/**
	 * Tracks orders already processed during the current request.
	 *
	 * @var array<int,bool>
	 */
	private static $processed_order_ids = array();

	/**
	 * Registers admin pricing hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'register_metabox' ) );
		add_action( 'save_post_shop_order', array( __CLASS__, 'save_legacy_order_metabox' ), 10, 2 );
		add_action( 'woocommerce_process_shop_order_meta', array( __CLASS__, 'save_hpos_order_metabox' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'show_success_notice' ) );
	}

	/**
	 * Registers the final pricing metabox on WooCommerce order edit screens.
	 *
	 * @return void
	 */
	public static function register_metabox() {
		$screens = array( 'shop_order' );

		if ( function_exists( 'wc_get_page_screen_id' ) ) {
			$screens[] = wc_get_page_screen_id( 'shop-order' );
		}

		foreach ( array_unique( $screens ) as $screen ) {
			add_meta_box(
				'laundry-admin-pricing',
				__( 'Laundry Final Pricing', 'laundry-service-plugin' ),
				array( __CLASS__, 'render_metabox' ),
				$screen,
				'normal',
				'high'
			);
		}
	}

	/**
	 * Renders the final pricing controls.
	 *
	 * @param WP_Post|WC_Order $post_or_order Current order object or post object.
	 * @return void
	 */
	public static function render_metabox( $post_or_order ) {
		$order = self::get_order_from_context( $post_or_order );

		if ( ! $order ) {
			return;
		}

		$items            = $order->get_meta( self::META_ITEMS );
		$items            = is_array( $items ) ? $items : array();
		$final_amount     = (float) $order->get_meta( self::META_FINAL_AMOUNT );
		$remaining_amount = (float) $order->get_meta( self::META_REMAINING_AMOUNT );

		if ( empty( $items ) ) {
			$items[] = self::get_empty_item();
		}

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		echo '<div class="laundry-pricing-metabox" data-deposit="' . esc_attr( self::DEPOSIT_AMOUNT ) . '">';
		echo '<table class="widefat laundry-pricing-table">';
		echo '<thead><tr>';
		echo '<th>' . esc_html__( 'Item name', 'laundry-service-plugin' ) . '</th>';
		echo '<th>' . esc_html__( 'Quantity', 'laundry-service-plugin' ) . '</th>';
		echo '<th>' . esc_html__( 'Unit price', 'laundry-service-plugin' ) . '</th>';
		echo '<th>' . esc_html__( 'Line total', 'laundry-service-plugin' ) . '</th>';
		echo '<th>' . esc_html__( 'Remove', 'laundry-service-plugin' ) . '</th>';
		echo '</tr></thead>';
		echo '<tbody id="laundry-pricing-rows">';

		foreach ( $items as $index => $item ) {
			self::render_item_row( $index, wp_parse_args( $item, self::get_empty_item() ) );
		}

		echo '</tbody></table>';
		echo '<p><button type="button" class="button" id="laundry-add-pricing-row">' . esc_html__( 'Add row', 'laundry-service-plugin' ) . '</button></p>';

		echo '<div class="laundry-pricing-summary">';
		echo '<p><strong>' . esc_html__( 'Final amount:', 'laundry-service-plugin' ) . '</strong> <span id="laundry-final-amount-display">' . wp_kses_post( wc_price( $final_amount ) ) . '</span></p>';
		echo '<p><strong>' . esc_html__( 'Deposit:', 'laundry-service-plugin' ) . '</strong> <span>' . wp_kses_post( wc_price( self::DEPOSIT_AMOUNT ) ) . '</span></p>';
		echo '<p><strong>' . esc_html__( 'Remaining amount:', 'laundry-service-plugin' ) . '</strong> <span id="laundry-remaining-amount-display">' . wp_kses_post( wc_price( $remaining_amount ) ) . '</span></p>';
		echo '</div>';

		echo '<input type="hidden" id="laundry-final-amount" name="laundry_final_amount" value="' . esc_attr( wc_format_decimal( $final_amount ) ) . '" />';
		echo '<input type="hidden" id="laundry-remaining-amount" name="laundry_remaining_amount" value="' . esc_attr( wc_format_decimal( $remaining_amount ) ) . '" />';
		echo '<p><button type="submit" class="button button-primary" name="laundry_save_final_price" value="1">' . esc_html__( 'Save Final Price', 'laundry-service-plugin' ) . '</button></p>';
		echo '</div>';
	}

	/**
	 * Saves metabox data for legacy WooCommerce order storage.
	 *
	 * @param int     $post_id Order post ID.
	 * @param WP_Post $post    Order post object.
	 * @return void
	 */
	public static function save_legacy_order_metabox( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || 'shop_order' !== $post->post_type ) {
			return;
		}

		self::save_order_pricing( $post_id );
	}

	/**
	 * Saves metabox data for WooCommerce HPOS order storage.
	 *
	 * @param int      $order_id Order ID.
	 * @param WC_Order $order    WooCommerce order object.
	 * @return void
	 */
	public static function save_hpos_order_metabox( $order_id, $order ) {
		unset( $order );

		self::save_order_pricing( $order_id );
	}

	/**
	 * Enqueues admin assets for the pricing metabox.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public static function enqueue_assets( $hook_suffix ) {
		if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php', 'woocommerce_page_wc-orders' ), true ) ) {
			return;
		}

		wp_enqueue_style(
			'laundry-admin',
			LAUNDRY_SERVICE_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			LAUNDRY_SERVICE_PLUGIN_VERSION
		);

		wp_enqueue_script(
			'laundry-admin',
			LAUNDRY_SERVICE_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			LAUNDRY_SERVICE_PLUGIN_VERSION,
			true
		);

		wp_localize_script(
			'laundry-admin',
			'LaundryAdminPricing',
			array(
				'currencySymbol' => get_woocommerce_currency_symbol(),
				'depositAmount'  => self::DEPOSIT_AMOUNT,
				'removeText'     => __( 'Remove', 'laundry-service-plugin' ),
			)
		);
	}

	/**
	 * Displays a success notice after final pricing is saved.
	 *
	 * @return void
	 */
	public static function show_success_notice() {
		$user_id = get_current_user_id();

		if ( ! $user_id ) {
			return;
		}

		$notice = get_transient( self::NOTICE_TRANSIENT . $user_id );

		if ( ! $notice ) {
			return;
		}

		delete_transient( self::NOTICE_TRANSIENT . $user_id );

		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $notice ) . '</p></div>';
	}

	/**
	 * Saves sanitized pricing data on an order and triggers follow-up actions.
	 *
	 * @param WC_Order   $order              WooCommerce order object.
	 * @param array      $items              Sanitized laundry items.
	 * @param float|null $final_amount_input Optional explicit final amount from the API.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function save_pricing_for_order( $order, $items, $final_amount_input = null ) {
		if ( ! $order instanceof WC_Order ) {
			return new WP_Error( 'laundry_invalid_order', __( 'Invalid laundry order.', 'laundry-service-plugin' ) );
		}

		$items            = self::sanitize_items( $items );
		$final_amount     = null !== $final_amount_input ? max( 0, (float) wc_format_decimal( $final_amount_input ) ) : self::calculate_final_amount( $items );
		$remaining_amount = max( 0, $final_amount - self::DEPOSIT_AMOUNT );

		$order->update_meta_data( self::META_ITEMS, $items );
		$order->update_meta_data( self::META_FINAL_AMOUNT, wc_format_decimal( $final_amount ) );
		$order->update_meta_data( self::META_REMAINING_AMOUNT, wc_format_decimal( $remaining_amount ) );

		Laundry_Payment_Request::ensure_payment_token( $order );

		$order->update_status(
			Laundry_Order_Statuses::get_status_slug( Laundry_Order_Statuses::STATUS_WAITING_FINAL_PAYMENT ),
			__( 'Final laundry price saved. Waiting for final payment.', 'laundry-service-plugin' )
		);
		$order->save();

		do_action(
			Laundry_Emails::FINAL_PAYMENT_REQUEST_ACTION,
			$order,
			$final_amount,
			$remaining_amount,
			Laundry_Payment_Request::get_payment_url( $order )
		);

		return array(
			'items'            => $items,
			'final_amount'     => $final_amount,
			'remaining_amount' => $remaining_amount,
		);
	}

	/**
	 * Sanitizes laundry items from a raw array payload.
	 *
	 * @param array $raw_items Raw laundry item rows.
	 * @return array<int,array<string,string>>
	 */
	public static function sanitize_items( $raw_items ) {
		if ( ! is_array( $raw_items ) ) {
			return array();
		}

		$items = array();

		foreach ( $raw_items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$name       = isset( $item['name'] ) ? sanitize_text_field( wp_unslash( $item['name'] ) ) : '';
			$quantity   = isset( $item['quantity'] ) ? max( 0, (float) wc_format_decimal( wp_unslash( $item['quantity'] ) ) ) : 0;
			$unit_price = isset( $item['unit_price'] ) ? max( 0, (float) wc_format_decimal( wp_unslash( $item['unit_price'] ) ) ) : 0;

			if ( '' === $name && 0.0 === $quantity && 0.0 === $unit_price ) {
				continue;
			}

			$items[] = array(
				'name'       => $name,
				'quantity'   => wc_format_decimal( $quantity ),
				'unit_price' => wc_format_decimal( $unit_price ),
				'line_total' => wc_format_decimal( $quantity * $unit_price ),
			);
		}

		return $items;
	}

	/**
	 * Saves sanitized laundry items and calculated order totals.
	 *
	 * @param int $order_id WooCommerce order ID.
	 * @return void
	 */
	private static function save_order_pricing( $order_id ) {
		$order_id = absint( $order_id );

		if ( isset( self::$processed_order_ids[ $order_id ] ) ) {
			return;
		}

		if ( ! isset( $_POST['laundry_save_final_price'] ) ) {
			return;
		}

		if ( ! isset( $_POST[ self::NONCE_NAME ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) ), self::NONCE_ACTION ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_shop_order', $order_id ) && ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		self::$processed_order_ids[ $order_id ] = true;

		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			return;
		}

		self::save_pricing_for_order( $order, self::sanitize_items_from_request() );

		set_transient(
			self::NOTICE_TRANSIENT . get_current_user_id(),
			__( 'Final laundry price saved successfully.', 'laundry-service-plugin' ),
			60
		);
	}

	/**
	 * Renders one editable laundry item row.
	 *
	 * @param int   $index Row index.
	 * @param array $item  Laundry item data.
	 * @return void
	 */
	private static function render_item_row( $index, $item ) {
		$quantity   = wc_format_decimal( $item['quantity'] );
		$unit_price = wc_format_decimal( $item['unit_price'] );
		$line_total = wc_format_decimal( $item['line_total'] );

		echo '<tr class="laundry-pricing-row">';
		echo '<td><input type="text" name="laundry_items[' . esc_attr( $index ) . '][name]" value="' . esc_attr( $item['name'] ) . '" class="widefat laundry-item-name" /></td>';
		echo '<td><input type="number" name="laundry_items[' . esc_attr( $index ) . '][quantity]" value="' . esc_attr( $quantity ) . '" min="0" step="1" class="widefat laundry-item-quantity" /></td>';
		echo '<td><input type="number" name="laundry_items[' . esc_attr( $index ) . '][unit_price]" value="' . esc_attr( $unit_price ) . '" min="0" step="0.01" class="widefat laundry-item-unit-price" /></td>';
		echo '<td><input type="number" name="laundry_items[' . esc_attr( $index ) . '][line_total]" value="' . esc_attr( $line_total ) . '" min="0" step="0.01" class="widefat laundry-item-line-total" readonly /></td>';
		echo '<td><button type="button" class="button laundry-remove-pricing-row">' . esc_html__( 'Remove', 'laundry-service-plugin' ) . '</button></td>';
		echo '</tr>';
	}

	/**
	 * Sanitizes laundry item rows from the request.
	 *
	 * @return array<int,array<string,string>>
	 */
	private static function sanitize_items_from_request() {
		if ( ! isset( $_POST['laundry_items'] ) || ! is_array( $_POST['laundry_items'] ) ) {
			return array();
		}

		return self::sanitize_items( wp_unslash( $_POST['laundry_items'] ) );
	}

	/**
	 * Calculates the final laundry amount from line totals.
	 *
	 * @param array<int,array<string,string>> $items Laundry item rows.
	 * @return float
	 */
	private static function calculate_final_amount( $items ) {
		$total = 0;

		foreach ( $items as $item ) {
			$total += isset( $item['line_total'] ) ? (float) $item['line_total'] : 0;
		}

		return $total;
	}

	/**
	 * Gets a WC_Order from a metabox callback argument.
	 *
	 * @param WP_Post|WC_Order $post_or_order Current order object or post object.
	 * @return WC_Order|false
	 */
	private static function get_order_from_context( $post_or_order ) {
		if ( $post_or_order instanceof WC_Order ) {
			return $post_or_order;
		}

		if ( isset( $post_or_order->ID ) ) {
			return wc_get_order( $post_or_order->ID );
		}

		return false;
	}

	/**
	 * Returns an empty laundry item row.
	 *
	 * @return array<string,string>
	 */
	private static function get_empty_item() {
		return array(
			'name'       => '',
			'quantity'   => '',
			'unit_price' => '',
			'line_total' => '',
		);
	}
}
