<?php
/**
 * AJAX enquiry handler for Product Enquiry — Digitrix.
 *
 * Enquiries are emailed to the store and are NOT stored in the database.
 *
 * @package DigitrixProductEnquiryWoo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validates enquiry submissions and emails them via wp_mail().
 */
class DPEW_Ajax {

	/**
	 * Singleton instance.
	 *
	 * @var DPEW_Ajax|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return DPEW_Ajax
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor: register hooks.
	 */
	private function __construct() {
		add_action( 'wp_ajax_dpew_submit_enquiry', array( $this, 'handle' ) );
		add_action( 'wp_ajax_nopriv_dpew_submit_enquiry', array( $this, 'handle' ) );
	}

	/**
	 * Handle an enquiry submission.
	 *
	 * @return void
	 */
	public function handle() {
		if ( ! DPEW_Settings::get( 'enabled', 0 ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Product enquiries are currently disabled.', 'digitrix-product-enquiry-woo' ) ),
				403
			);
		}

		check_ajax_referer( 'dpew_enquiry', 'nonce' );

		// Honeypot: real visitors never fill this hidden field. Pretend
		// success so bots learn nothing, but send no email.
		$honeypot = isset( $_POST['dpew_website'] ) ? sanitize_text_field( wp_unslash( $_POST['dpew_website'] ) ) : '';
		if ( '' !== $honeypot ) {
			wp_send_json_success(
				array( 'message' => __( 'Thank you — your enquiry has been sent. We will reply to your email.', 'digitrix-product-enquiry-woo' ) )
			);
		}

		$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
		$name       = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$email      = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$phone      = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$quantity   = isset( $_POST['quantity'] ) ? absint( wp_unslash( $_POST['quantity'] ) ) : 0;
		$message    = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';

		$product = $product_id ? wc_get_product( $product_id ) : null;
		if ( ! $product ) {
			wp_send_json_error(
				array( 'message' => __( 'This product could not be found. Please reload the page and try again.', 'digitrix-product-enquiry-woo' ) ),
				400
			);
		}

		if ( '' === $name ) {
			wp_send_json_error(
				array( 'message' => __( 'Please enter your name.', 'digitrix-product-enquiry-woo' ) ),
				400
			);
		}

		if ( '' === $email || ! is_email( $email ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Please enter a valid email address so we can reply.', 'digitrix-product-enquiry-woo' ) ),
				400
			);
		}

		if ( '' === trim( $message ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Please write a short message.', 'digitrix-product-enquiry-woo' ) ),
				400
			);
		}

		$recipient = DPEW_Settings::recipient_email();
		if ( '' === $recipient || ! is_email( $recipient ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Enquiries cannot be sent right now because no recipient email is configured. Please contact the store directly.', 'digitrix-product-enquiry-woo' ) ),
				500
			);
		}

		$subject = sprintf(
			/* translators: 1: product name, 2: site name. */
			__( 'Product enquiry: %1$s (%2$s)', 'digitrix-product-enquiry-woo' ),
			$product->get_name(),
			get_bloginfo( 'name' )
		);

		$lines   = array();
		$lines[] = sprintf(
			/* translators: %s: product name. */
			__( 'Product: %s', 'digitrix-product-enquiry-woo' ),
			$product->get_name()
		);
		$lines[] = sprintf(
			/* translators: %s: product URL. */
			__( 'Product link: %s', 'digitrix-product-enquiry-woo' ),
			get_permalink( $product->get_id() )
		);
		if ( '' !== (string) $product->get_price() ) {
			$lines[] = sprintf(
				/* translators: %s: product price. */
				__( 'Price: %s', 'digitrix-product-enquiry-woo' ),
				html_entity_decode( wp_strip_all_tags( wc_price( $product->get_price() ) ), ENT_QUOTES, 'UTF-8' )
			);
		}
		$lines[] = '';
		$lines[] = sprintf(
			/* translators: %s: customer name. */
			__( 'Name: %s', 'digitrix-product-enquiry-woo' ),
			$name
		);
		$lines[] = sprintf(
			/* translators: %s: customer email. */
			__( 'Email: %s', 'digitrix-product-enquiry-woo' ),
			$email
		);
		if ( '' !== $phone ) {
			$lines[] = sprintf(
				/* translators: %s: customer phone. */
				__( 'Phone: %s', 'digitrix-product-enquiry-woo' ),
				$phone
			);
		}
		if ( $quantity > 0 ) {
			$lines[] = sprintf(
				/* translators: %d: requested quantity. */
				__( 'Quantity: %d', 'digitrix-product-enquiry-woo' ),
				$quantity
			);
		}
		$lines[] = '';
		$lines[] = __( 'Message:', 'digitrix-product-enquiry-woo' );
		$lines[] = $message;

		$headers = array(
			'Content-Type: text/plain; charset=UTF-8',
			'Reply-To: ' . $name . ' <' . $email . '>',
		);

		$sent = wp_mail( $recipient, $subject, implode( "\n", $lines ), $headers );

		if ( ! $sent ) {
			wp_send_json_error(
				array( 'message' => __( 'Your enquiry could not be sent. Please try again, or contact the store directly.', 'digitrix-product-enquiry-woo' ) ),
				500
			);
		}

		wp_send_json_success(
			array( 'message' => __( 'Thank you — your enquiry has been sent. We will reply to your email.', 'digitrix-product-enquiry-woo' ) )
		);
	}
}
