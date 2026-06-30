<?php
/**
 * REST API module.
 *
 * This class exposes authenticated REST endpoints for customer, admin, and
 * driver laundry workflows backed by WooCommerce orders and order meta.
 *
 * @package LaundryServicePlugin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Laundry_REST_API {

	/**
	 * REST namespace.
	 *
	 * @var string
	 */
	const ROUTE_NAMESPACE = 'laundry/v1';

	/**
	 * Registers the REST hook.
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Registers all plugin routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		$settings = $this->get_api_settings();

		register_rest_route(
			$this->get_route_namespace(),
			'/',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_namespace_index' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			$this->get_route_namespace(),
			'/me',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_me' ),
				'permission_callback' => array( $this, 'permissions_logged_in' ),
			)
		);

		if ( ! empty( $settings['enable_customer_routes'] ) ) {
			register_rest_route(
				$this->get_route_namespace(),
				'/customer/orders',
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_customer_orders' ),
					'permission_callback' => array( $this, 'permissions_customer' ),
				)
			);

			register_rest_route(
				$this->get_route_namespace(),
				'/customer/orders/(?P<id>\d+)',
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_customer_order' ),
					'permission_callback' => array( $this, 'permissions_customer' ),
				)
			);

			register_rest_route(
				$this->get_route_namespace(),
				'/customer/orders/(?P<id>\d+)/pay-on-delivery',
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'set_customer_pay_on_delivery' ),
					'permission_callback' => array( $this, 'permissions_customer' ),
				)
			);
		}

		if ( ! empty( $settings['enable_admin_routes'] ) ) {
			register_rest_route(
				$this->get_route_namespace(),
				'/admin/dashboard',
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_admin_dashboard' ),
					'permission_callback' => array( $this, 'permissions_admin' ),
				)
			);

			register_rest_route(
				$this->get_route_namespace(),
				'/admin/orders',
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_admin_orders' ),
					'permission_callback' => array( $this, 'permissions_admin' ),
				)
			);

			register_rest_route(
				$this->get_route_namespace(),
				'/admin/orders/(?P<id>\d+)',
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_admin_order' ),
					'permission_callback' => array( $this, 'permissions_admin' ),
				)
			);

			register_rest_route(
				$this->get_route_namespace(),
				'/admin/orders/(?P<id>\d+)/pricing',
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'save_admin_order_pricing' ),
					'permission_callback' => array( $this, 'permissions_admin' ),
				)
			);

			register_rest_route(
				$this->get_route_namespace(),
				'/admin/orders/(?P<id>\d+)/status',
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'update_admin_order_status' ),
					'permission_callback' => array( $this, 'permissions_admin' ),
				)
			);
		}

		if ( ! empty( $settings['enable_driver_routes'] ) ) {
			register_rest_route(
				$this->get_route_namespace(),
				'/driver/jobs',
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_driver_jobs' ),
					'permission_callback' => array( $this, 'permissions_driver' ),
				)
			);

			register_rest_route(
				$this->get_route_namespace(),
				'/driver/jobs/(?P<id>\d+)/status',
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'update_driver_job_status' ),
					'permission_callback' => array( $this, 'permissions_driver' ),
				)
			);
		}
	}

	/**
	 * Returns a public index of available laundry API routes.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return WP_REST_Response
	 */
	public function get_namespace_index( $request ) {
		unset( $request );

		$namespace = $this->get_route_namespace();
		$base_url  = rest_url( trim( $namespace, '/' ) . '/' );
		$settings  = $this->get_api_settings();
		$routes    = array(
			'me' => $base_url . 'me',
		);

		if ( ! empty( $settings['enable_customer_routes'] ) ) {
			$routes['customer_orders'] = $base_url . 'customer/orders';
		}

		if ( ! empty( $settings['enable_admin_routes'] ) ) {
			$routes['admin_dashboard'] = $base_url . 'admin/dashboard';
			$routes['admin_orders']    = $base_url . 'admin/orders';
		}

		if ( ! empty( $settings['enable_driver_routes'] ) ) {
			$routes['driver_jobs'] = $base_url . 'driver/jobs';
		}

		return $this->response(
			array(
				'namespace' => $namespace,
				'routes'    => $routes,
			)
		);
	}

	/**
	 * Returns current logged-in user data.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return WP_REST_Response
	 */
	public function get_me( $request ) {
		unset( $request );

		$user = wp_get_current_user();

		return $this->response(
			array(
				'id'           => (int) $user->ID,
				'name'         => $this->clean_text( $user->display_name ),
				'email'        => sanitize_email( $user->user_email ),
				'roles'        => array_map( 'sanitize_key', (array) $user->roles ),
				'is_admin'     => current_user_can( 'manage_woocommerce' ),
				'is_driver'    => $this->current_user_is_driver(),
			)
		);
	}

	/**
	 * Returns current customer's laundry orders.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return WP_REST_Response
	 */
	public function get_customer_orders( $request ) {
		unset( $request );

		$orders = wc_get_orders(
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

		$data = array();

		foreach ( $orders as $order ) {
			$data[] = $this->prepare_customer_order_summary( $order );
		}

		return $this->response( $data );
	}

	/**
	 * Returns a single customer order.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_customer_order( $request ) {
		$order = $this->get_customer_order_or_error( $request['id'] );

		if ( is_wp_error( $order ) ) {
			return $order;
		}

		return $this->response( $this->prepare_customer_order_detail( $order ) );
	}

	/**
	 * Sets customer payment choice to pay on delivery.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function set_customer_pay_on_delivery( $request ) {
		$order = $this->get_customer_order_or_error( $request['id'] );

		if ( is_wp_error( $order ) ) {
			return $order;
		}

		$remaining_amount = (float) $order->get_meta( Laundry_Admin_Pricing::META_REMAINING_AMOUNT );

		if ( $remaining_amount <= 0 ) {
			return new WP_Error(
				'laundry_no_remaining_amount',
				__( 'This order has no remaining balance.', 'laundry-service-plugin' ),
				array( 'status' => 400 )
			);
		}

		if ( 'yes' === $order->get_meta( Laundry_Payment_Request::META_REMAINING_PAID ) ) {
			return new WP_Error(
				'laundry_remaining_paid',
				__( 'The remaining balance is already paid.', 'laundry-service-plugin' ),
				array( 'status' => 400 )
			);
		}

		Laundry_Payment_Request::mark_pay_on_delivery_choice( $order );

		return $this->response(
			array(
				'success' => true,
				'order'   => $this->prepare_customer_order_detail( $order ),
			)
		);
	}

	/**
	 * Returns admin dashboard counters.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return WP_REST_Response
	 */
	public function get_admin_dashboard( $request ) {
		unset( $request );

		$today = current_time( 'Y-m-d' );

		$today_pickups = wc_get_orders(
			array(
				'limit'      => -1,
				'return'     => 'ids',
				'meta_query' => array(
					array(
						'key'   => Laundry_Checkout_Fields::META_PICKUP_DATE,
						'value' => $today,
					),
				),
			)
		);

		$today_deliveries = wc_get_orders(
			array(
				'limit'   => -1,
				'return'  => 'ids',
				'status'  => array(
					Laundry_Order_Statuses::get_status_slug( Laundry_Order_Statuses::STATUS_READY_DELIVERY ),
					Laundry_Order_Statuses::get_status_slug( Laundry_Order_Statuses::STATUS_OUT_FOR_DELIVERY ),
				),
			)
		);

		$pending_pricing = wc_get_orders(
			array(
				'limit'   => -1,
				'return'  => 'ids',
				'status'  => array(
					Laundry_Order_Statuses::get_status_slug( Laundry_Order_Statuses::STATUS_COLLECTED ),
					Laundry_Order_Statuses::get_status_slug( Laundry_Order_Statuses::STATUS_AT_LAUNDRY ),
				),
			)
		);

		$pending_final_payments = wc_get_orders(
			array(
				'limit'   => -1,
				'return'  => 'ids',
				'status'  => array(
					Laundry_Order_Statuses::get_status_slug( Laundry_Order_Statuses::STATUS_WAITING_FINAL_PAYMENT ),
				),
			)
		);

		return $this->response(
			array(
				'today_pickups'          => count( $today_pickups ),
				'today_deliveries'       => count( $today_deliveries ),
				'pending_pricing'        => count( $pending_pricing ),
				'pending_final_payments' => count( $pending_final_payments ),
			)
		);
	}

	/**
	 * Returns the laundry orders list for admin.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return WP_REST_Response
	 */
	public function get_admin_orders( $request ) {
		$page     = max( 1, absint( $request->get_param( 'page' ) ) );
		$per_page = max( 1, min( 100, absint( $request->get_param( 'per_page' ) ) ?: 20 ) );
		$status   = $this->normalize_status_slug( $request->get_param( 'status' ) );

		$args = array(
			'limit'      => $per_page,
			'page'       => $page,
			'paginate'   => true,
			'orderby'    => 'date',
			'order'      => 'DESC',
			'meta_query' => array(
				array(
					'key'     => Laundry_Checkout_Fields::META_PICKUP_DATE,
					'compare' => 'EXISTS',
				),
			),
		);

		if ( '' !== $status ) {
			$args['status'] = array( $status );
		}

		$results = wc_get_orders( $args );
		$orders   = is_object( $results ) && isset( $results->orders ) ? $results->orders : array();
		$data     = array();

		foreach ( $orders as $order ) {
			$data[] = $this->prepare_admin_order_summary( $order );
		}

		return $this->response(
			array(
				'orders'      => $data,
				'page'        => $page,
				'per_page'    => $per_page,
				'total'       => is_object( $results ) && isset( $results->total ) ? (int) $results->total : count( $data ),
				'total_pages' => is_object( $results ) && isset( $results->max_num_pages ) ? (int) $results->max_num_pages : 1,
			)
		);
	}

	/**
	 * Returns full order details for admin.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_admin_order( $request ) {
		$order = $this->get_laundry_order_or_error( $request['id'] );

		if ( is_wp_error( $order ) ) {
			return $order;
		}

		return $this->response( $this->prepare_admin_order_detail( $order ) );
	}

	/**
	 * Saves pricing data for an order.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function save_admin_order_pricing( $request ) {
		$order = $this->get_laundry_order_or_error( $request['id'] );

		if ( is_wp_error( $order ) ) {
			return $order;
		}

		$laundry_items = Laundry_Admin_Pricing::sanitize_items( $request->get_param( 'laundry_items' ) );
		$final_amount  = max( 0, (float) wc_format_decimal( $request->get_param( 'final_amount' ) ) );

		$result = Laundry_Admin_Pricing::save_pricing_for_order( $order, $laundry_items, $final_amount );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return $this->response(
			array(
				'success' => true,
				'order'   => $this->prepare_admin_order_detail( $order ),
			)
		);
	}

	/**
	 * Updates an order status from the admin API.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_admin_order_status( $request ) {
		$order = $this->get_laundry_order_or_error( $request['id'] );

		if ( is_wp_error( $order ) ) {
			return $order;
		}

		$status = $this->normalize_status_slug( $request->get_param( 'status' ) );

		if ( ! $this->is_valid_order_status( $status ) ) {
			return new WP_Error(
				'laundry_invalid_status',
				__( 'Invalid laundry order status.', 'laundry-service-plugin' ),
				array( 'status' => 400 )
			);
		}

		$order->update_status(
			$status,
			__( 'Order status updated from the Laundry REST API.', 'laundry-service-plugin' )
		);

		return $this->response(
			array(
				'success' => true,
				'status'  => sanitize_key( $order->get_status() ),
			)
		);
	}

	/**
	 * Returns today's pickup and delivery jobs for drivers.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return WP_REST_Response
	 */
	public function get_driver_jobs( $request ) {
		unset( $request );

		$today = current_time( 'Y-m-d' );

		$pickups = wc_get_orders(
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

		$deliveries = wc_get_orders(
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

		$pickup_data   = array();
		$delivery_data = array();

		foreach ( $pickups as $order ) {
			$pickup_data[] = $this->prepare_driver_job( $order );
		}

		foreach ( $deliveries as $order ) {
			$delivery_data[] = $this->prepare_driver_job( $order );
		}

		return $this->response(
			array(
				'pickups'    => $pickup_data,
				'deliveries' => $delivery_data,
			)
		);
	}

	/**
	 * Updates a driver job status.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_driver_job_status( $request ) {
		$order = $this->get_laundry_order_or_error( $request['id'] );

		if ( is_wp_error( $order ) ) {
			return $order;
		}

		$status = $this->normalize_status_slug( $request->get_param( 'status' ) );

		if ( ! in_array( $status, $this->get_allowed_driver_statuses(), true ) ) {
			return new WP_Error(
				'laundry_invalid_driver_status',
				__( 'Invalid driver status update.', 'laundry-service-plugin' ),
				array( 'status' => 400 )
			);
		}

		$order->update_status(
			$status,
			__( 'Order status updated from the driver REST API.', 'laundry-service-plugin' )
		);

		return $this->response(
			array(
				'success' => true,
				'status'  => sanitize_key( $order->get_status() ),
			)
		);
	}

	/**
	 * Permission check for any logged-in user.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return true|WP_Error
	 */
	public function permissions_logged_in( $request ) {
		return $this->authenticate_request( $request );
	}

	/**
	 * Permission check for customers.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return true|WP_Error
	 */
	public function permissions_customer( $request ) {
		return $this->authenticate_request( $request );
	}

	/**
	 * Permission check for administrators.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return true|WP_Error
	 */
	public function permissions_admin( $request ) {
		$auth = $this->authenticate_request( $request );

		if ( is_wp_error( $auth ) ) {
			return $auth;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return new WP_Error(
				'laundry_admin_forbidden',
				__( 'You do not have permission to access admin laundry data.', 'laundry-service-plugin' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Permission check for drivers.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return true|WP_Error
	 */
	public function permissions_driver( $request ) {
		$auth = $this->authenticate_request( $request );

		if ( is_wp_error( $auth ) ) {
			return $auth;
		}

		if ( current_user_can( 'manage_woocommerce' ) || $this->current_user_is_driver() ) {
			return true;
		}

		return new WP_Error(
			'laundry_driver_forbidden',
			__( 'You do not have permission to access driver jobs.', 'laundry-service-plugin' ),
			array( 'status' => 403 )
		);
	}

	/**
	 * Verifies authentication and REST nonce for write requests.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return true|WP_Error
	 */
	private function authenticate_request( $request ) {
		if ( ! is_user_logged_in() ) {
			return new WP_Error(
				'laundry_not_logged_in',
				__( 'You must be logged in to access this endpoint.', 'laundry-service-plugin' ),
				array( 'status' => 401 )
			);
		}

		$method            = strtoupper( (string) $request->get_method() );
		$is_write_request  = in_array( $method, array( 'POST', 'PUT', 'PATCH', 'DELETE' ), true );
		$authorization     = (string) $request->get_header( 'Authorization' );
		$nonce             = (string) $request->get_header( 'X-WP-Nonce' );

		if ( '' === $nonce ) {
			$nonce = sanitize_text_field( (string) $request->get_param( '_wpnonce' ) );
		}

		if ( $this->should_require_write_nonce() && $is_write_request && '' === $authorization && ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			return new WP_Error(
				'laundry_invalid_nonce',
				__( 'REST nonce verification failed.', 'laundry-service-plugin' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Gets a laundry order if it belongs to the current customer.
	 *
	 * @param mixed $order_id Order ID.
	 * @return WC_Order|WP_Error
	 */
	private function get_customer_order_or_error( $order_id ) {
		$order = $this->get_laundry_order_or_error( $order_id );

		if ( is_wp_error( $order ) ) {
			return $order;
		}

		if ( (int) $order->get_customer_id() !== get_current_user_id() ) {
			return new WP_Error(
				'laundry_order_forbidden',
				__( 'You cannot access this order.', 'laundry-service-plugin' ),
				array( 'status' => 403 )
			);
		}

		return $order;
	}

	/**
	 * Gets a valid laundry order or returns an error.
	 *
	 * @param mixed $order_id Order ID.
	 * @return WC_Order|WP_Error
	 */
	private function get_laundry_order_or_error( $order_id ) {
		$order = wc_get_order( absint( $order_id ) );

		if ( ! $order ) {
			return new WP_Error(
				'laundry_order_not_found',
				__( 'Laundry order not found.', 'laundry-service-plugin' ),
				array( 'status' => 404 )
			);
		}

		if ( '' === (string) $order->get_meta( Laundry_Checkout_Fields::META_PICKUP_DATE ) ) {
			return new WP_Error(
				'laundry_invalid_order_type',
				__( 'This WooCommerce order is not a laundry order.', 'laundry-service-plugin' ),
				array( 'status' => 400 )
			);
		}

		return $order;
	}

	/**
	 * Returns whether the current user is a driver.
	 *
	 * @return bool
	 */
	private function current_user_is_driver() {
		$user = wp_get_current_user();

		return current_user_can( 'laundry_driver' ) || in_array( 'laundry_driver', (array) $user->roles, true );
	}

	/**
	 * Builds a REST response object.
	 *
	 * @param mixed $data   Response payload.
	 * @param int   $status HTTP status.
	 * @return WP_REST_Response
	 */
	private function response( $data, $status = 200 ) {
		return new WP_REST_Response( $data, $status );
	}

	/**
	 * Returns the configured route namespace.
	 *
	 * @return string
	 */
	private function get_route_namespace() {
		$settings = $this->get_api_settings();

		return ! empty( $settings['namespace'] ) ? trim( $settings['namespace'], '/' ) : self::ROUTE_NAMESPACE;
	}

	/**
	 * Returns whether write requests require a REST nonce.
	 *
	 * @return bool
	 */
	private function should_require_write_nonce() {
		$settings = $this->get_api_settings();

		return ! empty( $settings['require_write_nonce'] );
	}

	/**
	 * Returns saved API settings merged with defaults.
	 *
	 * @return array<string,mixed>
	 */
	private function get_api_settings() {
		if ( class_exists( 'Laundry_Setup_Admin' ) && method_exists( 'Laundry_Setup_Admin', 'get_api_settings' ) ) {
			return Laundry_Setup_Admin::get_api_settings();
		}

		return array(
			'namespace'              => self::ROUTE_NAMESPACE,
			'enable_customer_routes' => true,
			'enable_admin_routes'    => true,
			'enable_driver_routes'   => true,
			'require_write_nonce'    => true,
		);
	}

	/**
	 * Prepares customer order summary data.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return array<string,mixed>
	 */
	private function prepare_customer_order_summary( $order ) {
		return array(
			'id'               => (int) $order->get_id(),
			'number'           => $this->clean_text( $order->get_order_number() ),
			'status'           => sanitize_key( $order->get_status() ),
			'status_label'     => $this->get_order_status_label( $order ),
			'pickup_date'      => $this->clean_text( $order->get_meta( Laundry_Checkout_Fields::META_PICKUP_DATE ) ),
			'pickup_time_slot' => $this->clean_text( $order->get_meta( Laundry_Checkout_Fields::META_PICKUP_TIME_SLOT ) ),
			'deposit_amount'   => $this->get_deposit_amount( $order ),
			'final_amount'     => (float) $order->get_meta( Laundry_Admin_Pricing::META_FINAL_AMOUNT ),
			'remaining_amount' => (float) $order->get_meta( Laundry_Admin_Pricing::META_REMAINING_AMOUNT ),
		);
	}

	/**
	 * Prepares customer order detail data.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return array<string,mixed>
	 */
	private function prepare_customer_order_detail( $order ) {
		$data                   = $this->prepare_customer_order_summary( $order );
		$data['pickup_address'] = $this->clean_text( $order->get_meta( Laundry_Checkout_Fields::META_PICKUP_ADDRESS ) );
		$data['postal_code']    = $this->clean_text( $order->get_meta( Laundry_Checkout_Fields::META_POSTAL_CODE ) );
		$data['city']           = $this->clean_text( $order->get_meta( Laundry_Checkout_Fields::META_CITY ) );
		$data['customer_note']  = $this->clean_text( $order->get_meta( Laundry_Checkout_Fields::META_CUSTOMER_NOTE ) );
		$data['payment_choice'] = sanitize_key( (string) $order->get_meta( Laundry_Payment_Request::META_PAYMENT_CHOICE ) );
		$data['laundry_items']  = $this->prepare_laundry_items( $order->get_meta( Laundry_Admin_Pricing::META_ITEMS ) );

		return $data;
	}

	/**
	 * Prepares admin order summary data.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return array<string,mixed>
	 */
	private function prepare_admin_order_summary( $order ) {
		return array(
			'id'               => (int) $order->get_id(),
			'number'           => $this->clean_text( $order->get_order_number() ),
			'customer_name'    => $this->get_customer_name( $order ),
			'customer_email'   => sanitize_email( $order->get_billing_email() ),
			'status'           => sanitize_key( $order->get_status() ),
			'status_label'     => $this->get_order_status_label( $order ),
			'pickup_date'      => $this->clean_text( $order->get_meta( Laundry_Checkout_Fields::META_PICKUP_DATE ) ),
			'pickup_time_slot' => $this->clean_text( $order->get_meta( Laundry_Checkout_Fields::META_PICKUP_TIME_SLOT ) ),
			'final_amount'     => (float) $order->get_meta( Laundry_Admin_Pricing::META_FINAL_AMOUNT ),
			'remaining_amount' => (float) $order->get_meta( Laundry_Admin_Pricing::META_REMAINING_AMOUNT ),
		);
	}

	/**
	 * Prepares full admin order detail data.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return array<string,mixed>
	 */
	private function prepare_admin_order_detail( $order ) {
		$data                   = $this->prepare_admin_order_summary( $order );
		$data['pickup_address'] = $this->clean_text( $order->get_meta( Laundry_Checkout_Fields::META_PICKUP_ADDRESS ) );
		$data['postal_code']    = $this->clean_text( $order->get_meta( Laundry_Checkout_Fields::META_POSTAL_CODE ) );
		$data['city']           = $this->clean_text( $order->get_meta( Laundry_Checkout_Fields::META_CITY ) );
		$data['customer_note']  = $this->clean_text( $order->get_meta( Laundry_Checkout_Fields::META_CUSTOMER_NOTE ) );
		$data['phone']          = $this->clean_text( $order->get_billing_phone() );
		$data['deposit_amount'] = $this->get_deposit_amount( $order );
		$data['laundry_items']  = $this->prepare_laundry_items( $order->get_meta( Laundry_Admin_Pricing::META_ITEMS ) );

		return $data;
	}

	/**
	 * Prepares driver job data.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return array<string,mixed>
	 */
	private function prepare_driver_job( $order ) {
		return array(
			'id'               => (int) $order->get_id(),
			'number'           => $this->clean_text( $order->get_order_number() ),
			'customer_name'    => $this->get_customer_name( $order ),
			'phone'            => $this->clean_text( $order->get_billing_phone() ),
			'address'          => $this->get_driver_address( $order ),
			'pickup_date'      => $this->clean_text( $order->get_meta( Laundry_Checkout_Fields::META_PICKUP_DATE ) ),
			'pickup_time_slot' => $this->clean_text( $order->get_meta( Laundry_Checkout_Fields::META_PICKUP_TIME_SLOT ) ),
			'status'           => sanitize_key( $order->get_status() ),
			'status_label'     => $this->get_order_status_label( $order ),
		);
	}

	/**
	 * Prepares stored laundry items for JSON output.
	 *
	 * @param mixed $items Raw items value.
	 * @return array<int,array<string,mixed>>
	 */
	private function prepare_laundry_items( $items ) {
		$data = array();

		if ( ! is_array( $items ) ) {
			return $data;
		}

		foreach ( $items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$data[] = array(
				'name'       => $this->clean_text( isset( $item['name'] ) ? $item['name'] : '' ),
				'quantity'   => isset( $item['quantity'] ) ? (float) $item['quantity'] : 0,
				'unit_price' => isset( $item['unit_price'] ) ? (float) $item['unit_price'] : 0,
				'line_total' => isset( $item['line_total'] ) ? (float) $item['line_total'] : 0,
			);
		}

		return $data;
	}

	/**
	 * Returns allowed driver statuses.
	 *
	 * @return array<int,string>
	 */
	private function get_allowed_driver_statuses() {
		return array(
			Laundry_Order_Statuses::get_status_slug( Laundry_Order_Statuses::STATUS_COLLECTED ),
			Laundry_Order_Statuses::get_status_slug( Laundry_Order_Statuses::STATUS_OUT_FOR_DELIVERY ),
			Laundry_Order_Statuses::get_status_slug( Laundry_Order_Statuses::STATUS_DELIVERED ),
		);
	}

	/**
	 * Returns a driver-facing address string.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return string
	 */
	private function get_driver_address( $order ) {
		$address = trim(
			implode(
				', ',
				array_filter(
					array(
						$this->clean_text( $order->get_meta( Laundry_Checkout_Fields::META_PICKUP_ADDRESS ) ),
						$this->clean_text( $order->get_meta( Laundry_Checkout_Fields::META_POSTAL_CODE ) ),
						$this->clean_text( $order->get_meta( Laundry_Checkout_Fields::META_CITY ) ),
					)
				)
			)
		);

		if ( '' !== $address ) {
			return $address;
		}

		return $this->clean_text( wp_strip_all_tags( $order->get_formatted_billing_address() ) );
	}

	/**
	 * Returns a readable status label.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return string
	 */
	private function get_order_status_label( $order ) {
		$status = 'wc-' . $order->get_status();
		$labels = array_merge( wc_get_order_statuses(), Laundry_Order_Statuses::get_status_labels() );

		if ( isset( $labels[ $status ] ) ) {
			return $this->clean_text( $labels[ $status ] );
		}

		return $this->clean_text( wc_get_order_status_name( $order->get_status() ) );
	}

	/**
	 * Returns the order deposit amount.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return float
	 */
	private function get_deposit_amount( $order ) {
		$deposit_amount = (float) $order->get_meta( Laundry_Checkout_Fields::META_DEPOSIT_AMOUNT );

		return $deposit_amount > 0 ? $deposit_amount : (float) Laundry_Checkout_Fields::DEPOSIT_AMOUNT;
	}

	/**
	 * Returns a safe customer name.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return string
	 */
	private function get_customer_name( $order ) {
		$name = trim( wp_strip_all_tags( $order->get_formatted_billing_full_name() ) );

		if ( '' !== $name ) {
			return $this->clean_text( $name );
		}

		return $this->clean_text( __( 'Customer', 'laundry-service-plugin' ) );
	}

	/**
	 * Returns whether a status is valid.
	 *
	 * @param string $status Status slug.
	 * @return bool
	 */
	private function is_valid_order_status( $status ) {
		return isset( wc_get_order_statuses()[ 'wc-' . $status ] ) || isset( Laundry_Order_Statuses::get_status_labels()[ 'wc-' . $status ] );
	}

	/**
	 * Normalizes a status slug.
	 *
	 * @param mixed $status Raw status value.
	 * @return string
	 */
	private function normalize_status_slug( $status ) {
		$status = sanitize_key( (string) $status );

		return 0 === strpos( $status, 'wc-' ) ? substr( $status, 3 ) : $status;
	}

	/**
	 * Sanitizes plain text output values.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	private function clean_text( $value ) {
		return wc_clean( wp_strip_all_tags( (string) $value ) );
	}
}
