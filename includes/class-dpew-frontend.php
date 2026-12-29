<?php
/**
 * Front-end buttons and enquiry modal for Product Enquiry — Digitrix.
 *
 * @package DigitrixProductEnquiryWoo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders enquiry/WhatsApp buttons and one shared accessible modal.
 */
class DPEW_Frontend {

	/**
	 * Singleton instance.
	 *
	 * @var DPEW_Frontend|null
	 */
	private static $instance = null;

	/**
	 * Whether assets have been enqueued.
	 *
	 * @var bool
	 */
	private $enqueued = false;

	/**
	 * Whether the modal markup has been printed.
	 *
	 * @var bool
	 */
	private $modal_printed = false;

	/**
	 * Get the singleton instance.
	 *
	 * @return DPEW_Frontend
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
		if ( ! DPEW_Settings::get( 'enabled', 0 ) ) {
			return;
		}

		if ( DPEW_Settings::get( 'show_single', 0 ) ) {
			add_action( 'woocommerce_after_add_to_cart_button', array( $this, 'render_single_buttons' ), 20 );
			// Variable products: also cover the variation form area when the
			// add-to-cart button hook does not fire for out-of-stock items.
			add_action( 'woocommerce_single_product_summary', array( $this, 'render_out_of_stock_single_buttons' ), 35 );
		}

		if ( DPEW_Settings::get( 'show_loop', 0 ) ) {
			add_action( 'woocommerce_after_shop_loop_item', array( $this, 'render_loop_buttons' ), 20 );
		}

		if ( DPEW_Settings::get( 'hide_add_to_cart', 0 ) ) {
			add_filter( 'woocommerce_is_purchasable', '__return_false', 99 );
			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_catalog_mode_style' ) );
		}

		add_action( 'wp_footer', array( $this, 'render_modal' ) );
	}

	/**
	 * Whether buttons should show for this product.
	 *
	 * @param WC_Product|null $product Product object.
	 * @return bool
	 */
	private function should_show( $product ) {
		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			return false;
		}
		if ( ! $product->is_in_stock() && ! DPEW_Settings::get( 'show_out_of_stock', 1 ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Enqueue front-end CSS/JS once, only where buttons render.
	 *
	 * @return void
	 */
	private function enqueue_assets() {
		if ( $this->enqueued ) {
			return;
		}
		$this->enqueued = true;

		wp_enqueue_style(
			'dpew-frontend',
			DPEW_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			DPEW_VERSION
		);

		wp_enqueue_script(
			'dpew-enquiry',
			DPEW_PLUGIN_URL . 'assets/js/enquiry.js',
			array(),
			DPEW_VERSION,
			true
		);

		wp_localize_script(
			'dpew-enquiry',
			'dpewData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'dpew_enquiry' ),
				'i18n'    => array(
					'sending' => __( 'Sending…', 'digitrix-product-enquiry-woo' ),
					'success' => __( 'Thank you — your enquiry has been sent. We will reply to your email.', 'digitrix-product-enquiry-woo' ),
					'error'   => __( 'Something went wrong. Please check the form and try again.', 'digitrix-product-enquiry-woo' ),
				),
			)
		);
	}

	/**
	 * Small inline style hiding add-to-cart buttons in catalog mode.
	 *
	 * The purchasable filter stops cart adds server-side; this only hides
	 * leftover buttons in themes that render them regardless.
	 *
	 * @return void
	 */
	public function enqueue_catalog_mode_style() {
		wp_register_style( 'dpew-catalog-mode', false, array(), DPEW_VERSION );
		wp_enqueue_style( 'dpew-catalog-mode' );
		wp_add_inline_style(
			'dpew-catalog-mode',
			'.single_add_to_cart_button,.add_to_cart_button,.ajax_add_to_cart{display:none !important;}'
		);
	}

	/**
	 * Render buttons on the single product page.
	 *
	 * @return void
	 */
	public function render_single_buttons() {
		global $product;
		$this->render_buttons( $product );
	}

	/**
	 * Out-of-stock single products may not render an add-to-cart button,
	 * so the hook above can be missed. Render here only in that case.
	 *
	 * @return void
	 */
	public function render_out_of_stock_single_buttons() {
		global $product;
		if ( $product && is_a( $product, 'WC_Product' ) && ! $product->is_in_stock() ) {
			$this->render_buttons( $product );
		}
	}

	/**
	 * Render buttons in shop/archive loops.
	 *
	 * @return void
	 */
	public function render_loop_buttons() {
		global $product;
		$this->render_buttons( $product );
	}

	/**
	 * Render the enquiry button (and WhatsApp button when configured).
	 *
	 * @param WC_Product|null $product Product object.
	 * @return void
	 */
	private function render_buttons( $product ) {
		if ( ! $this->should_show( $product ) ) {
			return;
		}

		$this->enqueue_assets();

		$message = DPEW_Settings::build_message( $product );

		printf(
			'<span class="dpew-buttons"><button type="button" class="button dpew-enquiry-button" data-dpew-product-id="%1$d" data-dpew-product-name="%2$s" data-dpew-message="%3$s" aria-haspopup="dialog">%4$s</button>',
			absint( $product->get_id() ),
			esc_attr( $product->get_name() ),
			esc_attr( $message ),
			esc_html( (string) DPEW_Settings::get( 'button_text', '' ) )
		);

		$number = preg_replace( '/\D+/', '', (string) DPEW_Settings::get( 'whatsapp_number', '' ) );
		if ( DPEW_Settings::get( 'whatsapp_enabled', 0 ) && '' !== $number ) {
			printf(
				' <a class="button dpew-whatsapp-button" href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
				esc_url( 'https://wa.me/' . $number . '?text=' . rawurlencode( $message ) ),
				esc_html( (string) DPEW_Settings::get( 'whatsapp_text', '' ) )
			);
		}

		echo '</span>';
	}

	/**
	 * Print one shared modal in the footer when buttons were enqueued.
	 *
	 * @return void
	 */
	public function render_modal() {
		if ( $this->modal_printed || ! $this->enqueued ) {
			return;
		}
		$this->modal_printed = true;
		?>
		<div class="dpew-modal" id="dpew-modal" hidden>
			<div class="dpew-modal-backdrop" data-dpew-close></div>
			<div class="dpew-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="dpew-modal-title">
				<button type="button" class="dpew-modal-close" data-dpew-close aria-label="<?php echo esc_attr__( 'Close enquiry form', 'digitrix-product-enquiry-woo' ); ?>">&times;</button>
				<h2 id="dpew-modal-title"><?php echo esc_html__( 'Product enquiry', 'digitrix-product-enquiry-woo' ); ?></h2>
				<p class="dpew-modal-product" id="dpew-modal-product"></p>
				<form id="dpew-enquiry-form" novalidate>
					<input type="hidden" name="product_id" id="dpew-product-id" value="" />
					<p class="dpew-honeypot" aria-hidden="true">
						<label><?php echo esc_html__( 'Leave this field empty', 'digitrix-product-enquiry-woo' ); ?>
							<input type="text" name="dpew_website" tabindex="-1" autocomplete="off" value="" />
						</label>
					</p>
					<p>
						<label for="dpew-name"><?php echo esc_html__( 'Your name', 'digitrix-product-enquiry-woo' ); ?> <span aria-hidden="true">*</span></label>
						<input type="text" id="dpew-name" name="name" required autocomplete="name" />
					</p>
					<p>
						<label for="dpew-email"><?php echo esc_html__( 'Your email', 'digitrix-product-enquiry-woo' ); ?> <span aria-hidden="true">*</span></label>
						<input type="email" id="dpew-email" name="email" required autocomplete="email" />
					</p>
					<p>
						<label for="dpew-phone"><?php echo esc_html__( 'Phone (optional)', 'digitrix-product-enquiry-woo' ); ?></label>
						<input type="tel" id="dpew-phone" name="phone" autocomplete="tel" />
					</p>
					<p>
						<label for="dpew-quantity"><?php echo esc_html__( 'Quantity (optional)', 'digitrix-product-enquiry-woo' ); ?></label>
						<input type="number" id="dpew-quantity" name="quantity" min="1" step="1" inputmode="numeric" />
					</p>
					<p>
						<label for="dpew-message"><?php echo esc_html__( 'Message', 'digitrix-product-enquiry-woo' ); ?> <span aria-hidden="true">*</span></label>
						<textarea id="dpew-message" name="message" rows="4" required></textarea>
					</p>
					<p class="dpew-form-status" id="dpew-form-status" role="status" aria-live="polite"></p>
					<p>
						<button type="submit" class="button alt dpew-submit" id="dpew-submit"><?php echo esc_html__( 'Send enquiry', 'digitrix-product-enquiry-woo' ); ?></button>
					</p>
				</form>
			</div>
		</div>
		<?php
	}
}
