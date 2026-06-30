<?php
/**
 * Laundry email module.
 *
 * This class will define customer email notifications for pickup details,
 * payment requests, and delivery-related laundry order updates.
 *
 * @package LaundryServicePlugin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Laundry_Emails {

	const FINAL_PAYMENT_REQUEST_ACTION = 'laundry_final_price_saved';

	/**
	 * Registers email hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( self::FINAL_PAYMENT_REQUEST_ACTION, array( __CLASS__, 'send_final_payment_request' ), 10, 4 );
	}

	/**
	 * Sends the final payment request email to the customer.
	 *
	 * @param WC_Order $order            WooCommerce order object.
	 * @param float    $final_amount     Final laundry order amount.
	 * @param float    $remaining_amount Remaining balance after deposit.
	 * @param string   $payment_url      Public final payment URL.
	 * @return bool
	 */
	public static function send_final_payment_request( $order, $final_amount, $remaining_amount, $payment_url ) {
		if ( ! $order instanceof WC_Order ) {
			return false;
		}

		$recipient = $order->get_billing_email();

		if ( ! is_email( $recipient ) ) {
			return false;
		}

		$subject = __( 'Your laundry order final price is ready', 'laundry-service-plugin' );
		$heading = __( 'Your laundry order final price is ready', 'laundry-service-plugin' );
		$message = self::build_final_payment_message( $order, $final_amount, $remaining_amount, $payment_url );

		return self::send_html_email( $recipient, $subject, $heading, $message );
	}

	/**
	 * Builds the final payment request email body.
	 *
	 * @param WC_Order $order            WooCommerce order object.
	 * @param float    $final_amount     Final laundry order amount.
	 * @param float    $remaining_amount Remaining balance after deposit.
	 * @param string   $payment_url      Public final payment URL.
	 * @return string
	 */
	private static function build_final_payment_message( $order, $final_amount, $remaining_amount, $payment_url ) {
		$customer_name = trim( $order->get_formatted_billing_full_name() );

		if ( '' === $customer_name ) {
			$customer_name = __( 'Customer', 'laundry-service-plugin' );
		}

		ob_start();
		?>
		<p>
			<?php
			printf(
				/* translators: %s: customer name. */
				esc_html__( 'Hello %s,', 'laundry-service-plugin' ),
				esc_html( $customer_name )
			);
			?>
		</p>
		<p><?php esc_html_e( 'Your laundry order final price is ready. You can pay the remaining balance online or choose to pay on delivery.', 'laundry-service-plugin' ); ?></p>
		<table cellspacing="0" cellpadding="6" border="1" style="width:100%; border:1px solid #e5e5e5;" bordercolor="#e5e5e5">
			<tbody>
				<tr>
					<th scope="row" style="text-align:left;"><?php esc_html_e( 'Order number', 'laundry-service-plugin' ); ?></th>
					<td><?php echo esc_html( $order->get_order_number() ); ?></td>
				</tr>
				<tr>
					<th scope="row" style="text-align:left;"><?php esc_html_e( 'Final price', 'laundry-service-plugin' ); ?></th>
					<td><?php echo wp_kses_post( wc_price( $final_amount ) ); ?></td>
				</tr>
				<tr>
					<th scope="row" style="text-align:left;"><?php esc_html_e( 'Deposit paid', 'laundry-service-plugin' ); ?></th>
					<td><?php echo wp_kses_post( wc_price( Laundry_Payment_Request::DEPOSIT_AMOUNT ) ); ?></td>
				</tr>
				<tr>
					<th scope="row" style="text-align:left;"><?php esc_html_e( 'Remaining balance', 'laundry-service-plugin' ); ?></th>
					<td><?php echo wp_kses_post( wc_price( $remaining_amount ) ); ?></td>
				</tr>
			</tbody>
		</table>
		<p>
			<a href="<?php echo esc_url( $payment_url ); ?>" class="button" style="display:inline-block; padding:10px 16px; background:#2271b1; color:#ffffff; text-decoration:none;">
				<?php esc_html_e( 'Open payment options', 'laundry-service-plugin' ); ?>
			</a>
		</p>
		<p><?php esc_html_e( 'On the payment page, choose Pay Online to pay now or Pay on Delivery to pay when your laundry is delivered.', 'laundry-service-plugin' ); ?></p>
		<p>
			<?php esc_html_e( 'Payment link:', 'laundry-service-plugin' ); ?>
			<br />
			<a href="<?php echo esc_url( $payment_url ); ?>"><?php echo esc_html( $payment_url ); ?></a>
		</p>
		<?php

		return ob_get_clean();
	}

	/**
	 * Sends an HTML email using WooCommerce email styling when available.
	 *
	 * @param string $recipient Recipient email address.
	 * @param string $subject   Email subject.
	 * @param string $heading   WooCommerce email heading.
	 * @param string $message   HTML email message body.
	 * @return bool
	 */
	private static function send_html_email( $recipient, $subject, $heading, $message ) {
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );

		if ( function_exists( 'WC' ) && WC()->mailer() ) {
			$mailer  = WC()->mailer();
			$message = $mailer->wrap_message( $heading, $message );

			if ( method_exists( $mailer, 'style_inline' ) ) {
				$message = $mailer->style_inline( $message );
			}
		}

		return wp_mail( $recipient, $subject, $message, $headers );
	}
}
