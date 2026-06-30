<?php
/**
 * Checkout pickup fields module.
 *
 * This class will handle the customer pickup address, pickup date, and fixed
 * pickup time-slot fields during WooCommerce checkout.
 *
 * @package LaundryServicePlugin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Laundry_Checkout_Fields {

	const META_PICKUP_ADDRESS   = '_laundry_pickup_address';
	const META_POSTAL_CODE      = '_laundry_postal_code';
	const META_CITY             = '_laundry_city';
	const META_PICKUP_DATE      = '_laundry_pickup_date';
	const META_PICKUP_TIME_SLOT = '_laundry_pickup_time_slot';
	const META_CUSTOMER_NOTE    = '_laundry_customer_note';
	const META_DEPOSIT_AMOUNT   = '_laundry_deposit_amount';
	const DEPOSIT_AMOUNT        = 49;

	/**
	 * Registers checkout field hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'woocommerce_after_order_notes', array( __CLASS__, 'render_fields' ) );
		add_action( 'woocommerce_checkout_process', array( __CLASS__, 'validate_fields' ) );
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'save_fields' ), 10, 2 );
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( __CLASS__, 'display_admin_order_fields' ) );
	}

	/**
	 * Renders pickup fields on the WooCommerce checkout screen.
	 *
	 * @param WC_Checkout $checkout WooCommerce checkout object.
	 * @return void
	 */
	public static function render_fields( $checkout ) {
		echo '<div id="laundry-pickup-fields">';
		echo '<h3>' . esc_html__( 'Laundry Pickup Details', 'laundry-service-plugin' ) . '</h3>';

		woocommerce_form_field(
			'laundry_pickup_address',
			array(
				'type'        => 'text',
				'class'       => array( 'form-row-wide' ),
				'label'       => __( 'Pickup address', 'laundry-service-plugin' ),
				'placeholder' => __( 'Street and house number', 'laundry-service-plugin' ),
				'required'    => true,
			),
			$checkout->get_value( 'laundry_pickup_address' )
		);

		woocommerce_form_field(
			'laundry_postal_code',
			array(
				'type'     => 'text',
				'class'    => array( 'form-row-first' ),
				'label'    => __( 'Postal code', 'laundry-service-plugin' ),
				'required' => true,
			),
			$checkout->get_value( 'laundry_postal_code' )
		);

		woocommerce_form_field(
			'laundry_city',
			array(
				'type'     => 'text',
				'class'    => array( 'form-row-last' ),
				'label'    => __( 'City', 'laundry-service-plugin' ),
				'required' => true,
			),
			$checkout->get_value( 'laundry_city' )
		);

		woocommerce_form_field(
			'laundry_pickup_date',
			array(
				'type'     => 'date',
				'class'    => array( 'form-row-first' ),
				'label'    => __( 'Pickup date', 'laundry-service-plugin' ),
				'required' => true,
			),
			$checkout->get_value( 'laundry_pickup_date' )
		);

		woocommerce_form_field(
			'laundry_pickup_time_slot',
			array(
				'type'     => 'select',
				'class'    => array( 'form-row-last' ),
				'label'    => __( 'Pickup time slot', 'laundry-service-plugin' ),
				'required' => true,
				'options'  => self::get_time_slot_options(),
			),
			$checkout->get_value( 'laundry_pickup_time_slot' )
		);

		woocommerce_form_field(
			'laundry_customer_note',
			array(
				'type'        => 'textarea',
				'class'       => array( 'form-row-wide' ),
				'label'       => __( 'Customer note', 'laundry-service-plugin' ),
				'placeholder' => __( 'Optional pickup instructions', 'laundry-service-plugin' ),
				'required'    => false,
			),
			$checkout->get_value( 'laundry_customer_note' )
		);

		echo '</div>';
	}

	/**
	 * Validates required checkout fields and the fixed pickup time slot.
	 *
	 * @return void
	 */
	public static function validate_fields() {
		$required_fields = array(
			'laundry_pickup_address'   => __( 'Please enter a pickup address.', 'laundry-service-plugin' ),
			'laundry_postal_code'      => __( 'Please enter a postal code.', 'laundry-service-plugin' ),
			'laundry_city'             => __( 'Please enter a city.', 'laundry-service-plugin' ),
			'laundry_pickup_date'      => __( 'Please select a pickup date.', 'laundry-service-plugin' ),
			'laundry_pickup_time_slot' => __( 'Please select a pickup time slot.', 'laundry-service-plugin' ),
		);

		foreach ( $required_fields as $field_key => $message ) {
			if ( '' === self::get_posted_value( $field_key ) ) {
				wc_add_notice( esc_html( $message ), 'error' );
			}
		}

		$selected_time_slot = self::get_posted_value( 'laundry_pickup_time_slot' );

		if ( '' !== $selected_time_slot && ! array_key_exists( $selected_time_slot, self::get_time_slots() ) ) {
			wc_add_notice( esc_html__( 'Please select a valid pickup time slot.', 'laundry-service-plugin' ), 'error' );
		}
	}

	/**
	 * Saves pickup field values to WooCommerce order meta.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @param array    $data  Checkout posted data.
	 * @return void
	 */
	public static function save_fields( $order, $data ) {
		unset( $data );

		$order->update_meta_data( self::META_PICKUP_ADDRESS, self::get_posted_value( 'laundry_pickup_address' ) );
		$order->update_meta_data( self::META_POSTAL_CODE, self::get_posted_value( 'laundry_postal_code' ) );
		$order->update_meta_data( self::META_CITY, self::get_posted_value( 'laundry_city' ) );
		$order->update_meta_data( self::META_PICKUP_DATE, self::get_posted_value( 'laundry_pickup_date' ) );
		$order->update_meta_data( self::META_PICKUP_TIME_SLOT, self::get_posted_value( 'laundry_pickup_time_slot' ) );
		$order->update_meta_data( self::META_CUSTOMER_NOTE, self::get_posted_value( 'laundry_customer_note', true ) );
		$order->update_meta_data( self::META_DEPOSIT_AMOUNT, self::DEPOSIT_AMOUNT );
	}

	/**
	 * Shows saved pickup details in the WooCommerce admin order screen.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return void
	 */
	public static function display_admin_order_fields( $order ) {
		$fields = array(
			__( 'Pickup address', 'laundry-service-plugin' )   => $order->get_meta( self::META_PICKUP_ADDRESS ),
			__( 'Postal code', 'laundry-service-plugin' )      => $order->get_meta( self::META_POSTAL_CODE ),
			__( 'City', 'laundry-service-plugin' )             => $order->get_meta( self::META_CITY ),
			__( 'Pickup date', 'laundry-service-plugin' )      => $order->get_meta( self::META_PICKUP_DATE ),
			__( 'Pickup time slot', 'laundry-service-plugin' ) => $order->get_meta( self::META_PICKUP_TIME_SLOT ),
			__( 'Customer note', 'laundry-service-plugin' )    => $order->get_meta( self::META_CUSTOMER_NOTE ),
			__( 'Deposit amount', 'laundry-service-plugin' )   => $order->get_meta( self::META_DEPOSIT_AMOUNT ),
		);

		echo '<div class="laundry-admin-pickup-details">';
		echo '<h3>' . esc_html__( 'Laundry Pickup Details', 'laundry-service-plugin' ) . '</h3>';

		foreach ( $fields as $label => $value ) {
			if ( '' === (string) $value ) {
				continue;
			}

			echo '<p><strong>' . esc_html( $label ) . ':</strong> ' . esc_html( $value ) . '</p>';
		}

		echo '</div>';
	}

	/**
	 * Returns selectable checkout time-slot options.
	 *
	 * @return array<string,string>
	 */
	private static function get_time_slot_options() {
		return array_merge(
			array( '' => __( 'Select a pickup time slot', 'laundry-service-plugin' ) ),
			self::get_time_slots()
		);
	}

	/**
	 * Returns the allowed fixed pickup time slots.
	 *
	 * @return array<string,string>
	 */
	private static function get_time_slots() {
		return array(
			'08:00 - 10:00' => __( '08:00 - 10:00', 'laundry-service-plugin' ),
			'10:00 - 12:00' => __( '10:00 - 12:00', 'laundry-service-plugin' ),
			'12:00 - 14:00' => __( '12:00 - 14:00', 'laundry-service-plugin' ),
			'14:00 - 16:00' => __( '14:00 - 16:00', 'laundry-service-plugin' ),
			'16:00 - 18:00' => __( '16:00 - 18:00', 'laundry-service-plugin' ),
		);
	}

	/**
	 * Reads and sanitizes a checkout POST value.
	 *
	 * @param string $key         Posted field key.
	 * @param bool   $is_textarea Whether the value should allow textarea line breaks.
	 * @return string
	 */
	private static function get_posted_value( $key, $is_textarea = false ) {
		if ( ! isset( $_POST[ $key ] ) ) {
			return '';
		}

		$value = wp_unslash( $_POST[ $key ] );

		if ( $is_textarea ) {
			return sanitize_textarea_field( $value );
		}

		return sanitize_text_field( $value );
	}
}
