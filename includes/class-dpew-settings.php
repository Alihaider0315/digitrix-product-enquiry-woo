<?php
/**
 * Settings for Product Enquiry for WooCommerce — Digitrix.
 *
 * @package DigitrixProductEnquiryWoo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles the WooCommerce submenu settings page and stored options.
 */
class DPEW_Settings {

	/**
	 * Singleton instance.
	 *
	 * @var DPEW_Settings|null
	 */
	private static $instance = null;

	/**
	 * Option key.
	 *
	 * @var string
	 */
	const OPTION_KEY = 'dpew_settings';

	/**
	 * Get the singleton instance.
	 *
	 * @return DPEW_Settings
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
		add_action( 'admin_menu', array( $this, 'register_menu' ), 99 );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Default settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		return array(
			'enabled'            => 1,
			'button_text'        => __( 'Ask About This Product', 'digitrix-product-enquiry-woo' ),
			'show_single'        => 1,
			'show_loop'          => 0,
			'show_out_of_stock'  => 1,
			'hide_add_to_cart'   => 0,
			'recipient_email'    => '',
			'whatsapp_enabled'   => 0,
			'whatsapp_number'    => '',
			'whatsapp_text'      => __( 'Ask on WhatsApp', 'digitrix-product-enquiry-woo' ),
			'message_template'   => __( 'Hello, I am interested in {product} ({price}) on {site_name}. Product link: {url}', 'digitrix-product-enquiry-woo' ),
		);
	}

	/**
	 * Get all settings merged with defaults.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_settings() {
		$saved = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		return array_merge( self::defaults(), $saved );
	}

	/**
	 * Get a single setting value.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback value.
	 * @return mixed
	 */
	public static function get( $key, $default = '' ) {
		$settings = self::get_settings();
		return isset( $settings[ $key ] ) ? $settings[ $key ] : $default;
	}

	/**
	 * Recipient for enquiry emails: setting, falling back to admin email.
	 *
	 * @return string
	 */
	public static function recipient_email() {
		$email = sanitize_email( (string) self::get( 'recipient_email', '' ) );
		if ( '' === $email || ! is_email( $email ) ) {
			$email = sanitize_email( (string) get_option( 'admin_email', '' ) );
		}
		return $email;
	}

	/**
	 * Fill message template placeholders for a product.
	 *
	 * @param WC_Product $product Product object.
	 * @return string
	 */
	public static function build_message( $product ) {
		$template = (string) self::get( 'message_template', '' );
		if ( '' === trim( $template ) ) {
			$template = self::defaults()['message_template'];
		}

		$price = '';
		if ( $product && method_exists( $product, 'get_price' ) && '' !== (string) $product->get_price() ) {
			$price = html_entity_decode( wp_strip_all_tags( wc_price( $product->get_price() ) ), ENT_QUOTES, 'UTF-8' );
		}

		$replacements = array(
			'{product}'   => $product ? $product->get_name() : '',
			'{price}'     => $price,
			'{url}'       => $product ? get_permalink( $product->get_id() ) : '',
			'{site_name}' => get_bloginfo( 'name' ),
		);

		return trim( str_replace( array_keys( $replacements ), array_values( $replacements ), $template ) );
	}

	/**
	 * Register the submenu under WooCommerce.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Product Enquiry', 'digitrix-product-enquiry-woo' ),
			__( 'Product Enquiry', 'digitrix-product-enquiry-woo' ),
			'manage_woocommerce',
			'dpew-settings',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Load the small admin stylesheet on this plugin's settings page only.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_admin_assets( $hook_suffix ) {
		if ( 'woocommerce_page_dpew-settings' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'dpew-admin',
			DPEW_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			DPEW_VERSION
		);
	}

	/**
	 * Register settings, sections and fields.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'dpew_settings_group',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => array(),
			)
		);

		add_settings_section( 'dpew_button_section', __( 'Enquiry button', 'digitrix-product-enquiry-woo' ), array( $this, 'render_button_section_intro' ), 'dpew-settings' );
		add_settings_field( 'enabled', __( 'Enable product enquiry', 'digitrix-product-enquiry-woo' ), array( $this, 'field_enabled' ), 'dpew-settings', 'dpew_button_section' );
		add_settings_field( 'button_text', __( 'Button text', 'digitrix-product-enquiry-woo' ), array( $this, 'field_button_text' ), 'dpew-settings', 'dpew_button_section' );
		add_settings_field( 'show_single', __( 'Show on single product page', 'digitrix-product-enquiry-woo' ), array( $this, 'field_show_single' ), 'dpew-settings', 'dpew_button_section' );
		add_settings_field( 'show_loop', __( 'Show on shop / archive pages', 'digitrix-product-enquiry-woo' ), array( $this, 'field_show_loop' ), 'dpew-settings', 'dpew_button_section' );
		add_settings_field( 'show_out_of_stock', __( 'Show for out-of-stock products', 'digitrix-product-enquiry-woo' ), array( $this, 'field_show_out_of_stock' ), 'dpew-settings', 'dpew_button_section' );
		add_settings_field( 'hide_add_to_cart', __( 'Hide Add to Cart (catalog mode)', 'digitrix-product-enquiry-woo' ), array( $this, 'field_hide_add_to_cart' ), 'dpew-settings', 'dpew_button_section' );

		add_settings_section( 'dpew_email_section', __( 'Enquiry email', 'digitrix-product-enquiry-woo' ), '__return_false', 'dpew-settings' );
		add_settings_field( 'recipient_email', __( 'Send enquiries to', 'digitrix-product-enquiry-woo' ), array( $this, 'field_recipient_email' ), 'dpew-settings', 'dpew_email_section' );
		add_settings_field( 'message_template', __( 'Message template', 'digitrix-product-enquiry-woo' ), array( $this, 'field_message_template' ), 'dpew-settings', 'dpew_email_section' );

		add_settings_section( 'dpew_whatsapp_section', __( 'WhatsApp enquiry', 'digitrix-product-enquiry-woo' ), array( $this, 'render_whatsapp_section_intro' ), 'dpew-settings' );
		add_settings_field( 'whatsapp_enabled', __( 'Show WhatsApp button', 'digitrix-product-enquiry-woo' ), array( $this, 'field_whatsapp_enabled' ), 'dpew-settings', 'dpew_whatsapp_section' );
		add_settings_field( 'whatsapp_number', __( 'WhatsApp number', 'digitrix-product-enquiry-woo' ), array( $this, 'field_whatsapp_number' ), 'dpew-settings', 'dpew_whatsapp_section' );
		add_settings_field( 'whatsapp_text', __( 'WhatsApp button text', 'digitrix-product-enquiry-woo' ), array( $this, 'field_whatsapp_text' ), 'dpew-settings', 'dpew_whatsapp_section' );
	}

	/**
	 * Explain the enquiry button.
	 *
	 * @return void
	 */
	public function render_button_section_intro() {
		echo '<p>' . esc_html__( 'The button opens a short enquiry form (name, email, optional phone and quantity, and a message prefilled from your template). Submissions are emailed to you and are not stored in the database.', 'digitrix-product-enquiry-woo' ) . '</p>';
	}

	/**
	 * Explain the WhatsApp button honestly.
	 *
	 * @return void
	 */
	public function render_whatsapp_section_intro() {
		echo '<p>' . esc_html__( 'The WhatsApp button opens WhatsApp with the message prefilled using a free wa.me link. The customer presses send themselves — nothing is sent automatically and no paid WhatsApp API is used.', 'digitrix-product-enquiry-woo' ) . '</p>';
	}

	/**
	 * Sanitize submitted settings.
	 *
	 * @param mixed $input Raw input from the settings form.
	 * @return array<string,mixed>
	 */
	public function sanitize_settings( $input ) {
		if ( ! is_array( $input ) ) {
			return self::get_settings();
		}

		$current = self::get_settings();

		foreach ( array( 'enabled', 'show_single', 'show_loop', 'show_out_of_stock', 'hide_add_to_cart', 'whatsapp_enabled' ) as $toggle ) {
			$current[ $toggle ] = ! empty( $input[ $toggle ] ) ? 1 : 0;
		}

		$current['button_text'] = isset( $input['button_text'] ) ? sanitize_text_field( wp_unslash( $input['button_text'] ) ) : '';
		if ( '' === $current['button_text'] ) {
			$current['button_text'] = __( 'Ask About This Product', 'digitrix-product-enquiry-woo' );
		}

		$current['whatsapp_text'] = isset( $input['whatsapp_text'] ) ? sanitize_text_field( wp_unslash( $input['whatsapp_text'] ) ) : '';
		if ( '' === $current['whatsapp_text'] ) {
			$current['whatsapp_text'] = __( 'Ask on WhatsApp', 'digitrix-product-enquiry-woo' );
		}

		$recipient = isset( $input['recipient_email'] ) ? sanitize_email( wp_unslash( $input['recipient_email'] ) ) : '';
		$current['recipient_email'] = ( '' !== $recipient && is_email( $recipient ) ) ? $recipient : '';

		// Store digits only; a country code is required for wa.me links.
		$number = isset( $input['whatsapp_number'] ) ? sanitize_text_field( wp_unslash( $input['whatsapp_number'] ) ) : '';
		$current['whatsapp_number'] = preg_replace( '/\D+/', '', $number );

		$current['message_template'] = isset( $input['message_template'] ) ? sanitize_textarea_field( wp_unslash( $input['message_template'] ) ) : '';

		return $current;
	}

	/**
	 * Render a checkbox field.
	 *
	 * @param string $key   Setting key.
	 * @param string $label Checkbox label.
	 * @return void
	 */
	private function render_checkbox( $key, $label ) {
		printf(
			'<label><input type="checkbox" name="%1$s[%2$s]" value="1" %3$s /> %4$s</label>',
			esc_attr( self::OPTION_KEY ),
			esc_attr( $key ),
			checked( 1, absint( self::get( $key, 0 ) ), false ),
			esc_html( $label )
		);
	}

	/**
	 * Render a text field.
	 *
	 * @param string $key         Setting key.
	 * @param string $description Field description.
	 * @param string $type        Input type.
	 * @return void
	 */
	private function render_text_field( $key, $description, $type = 'text' ) {
		printf(
			'<input type="%1$s" class="regular-text" name="%2$s[%3$s]" value="%4$s" />' .
			'<p class="description">%5$s</p>',
			esc_attr( $type ),
			esc_attr( self::OPTION_KEY ),
			esc_attr( $key ),
			esc_attr( (string) self::get( $key, '' ) ),
			esc_html( $description )
		);
	}

	/** @return void */
	public function field_enabled() {
		$this->render_checkbox( 'enabled', __( 'Show the enquiry button on products', 'digitrix-product-enquiry-woo' ) );
	}

	/** @return void */
	public function field_button_text() {
		$this->render_text_field( 'button_text', __( 'Leave empty to use the default text.', 'digitrix-product-enquiry-woo' ) );
	}

	/** @return void */
	public function field_show_single() {
		$this->render_checkbox( 'show_single', __( 'Show under Add to Cart on the single product page', 'digitrix-product-enquiry-woo' ) );
	}

	/** @return void */
	public function field_show_loop() {
		$this->render_checkbox( 'show_loop', __( 'Show on each product in shop and category/archive listings', 'digitrix-product-enquiry-woo' ) );
	}

	/** @return void */
	public function field_show_out_of_stock() {
		$this->render_checkbox( 'show_out_of_stock', __( 'Keep the enquiry button visible when a product is out of stock (customers can ask when it returns)', 'digitrix-product-enquiry-woo' ) );
	}

	/** @return void */
	public function field_hide_add_to_cart() {
		$this->render_checkbox( 'hide_add_to_cart', __( 'Hide Add to Cart buttons and prices stay visible — enquiry-only catalog mode. Off by default.', 'digitrix-product-enquiry-woo' ) );
	}

	/** @return void */
	public function field_recipient_email() {
		$this->render_text_field(
			'recipient_email',
			sprintf(
				/* translators: %s: site admin email address. */
				__( 'Email address that receives enquiries. Leave empty to use the site admin email (%s).', 'digitrix-product-enquiry-woo' ),
				(string) get_option( 'admin_email', '' )
			),
			'email'
		);
	}

	/** @return void */
	public function field_message_template() {
		printf(
			'<textarea class="large-text" rows="3" name="%1$s[message_template]">%2$s</textarea>' .
			'<p class="description">%3$s</p>',
			esc_attr( self::OPTION_KEY ),
			esc_textarea( (string) self::get( 'message_template', '' ) ),
			esc_html__( 'Prefilled in the enquiry form and the WhatsApp message. Placeholders: {product} {price} {url} {site_name}. Leave empty to use the default template.', 'digitrix-product-enquiry-woo' )
		);
	}

	/** @return void */
	public function field_whatsapp_enabled() {
		$this->render_checkbox( 'whatsapp_enabled', __( 'Show a WhatsApp button next to the enquiry button (needs a number below)', 'digitrix-product-enquiry-woo' ) );
	}

	/** @return void */
	public function field_whatsapp_number() {
		$this->render_text_field( 'whatsapp_number', __( 'Full international format including country code, digits only — for example 923001234567. Spaces and + are removed when saving.', 'digitrix-product-enquiry-woo' ) );
	}

	/** @return void */
	public function field_whatsapp_text() {
		$this->render_text_field( 'whatsapp_text', __( 'Leave empty to use the default text.', 'digitrix-product-enquiry-woo' ) );
	}

	/**
	 * Render the settings page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'digitrix-product-enquiry-woo' ) );
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Product Enquiry — Settings', 'digitrix-product-enquiry-woo' ); ?></h1>
			<form method="post" action="options.php">
				<?php
				settings_fields( 'dpew_settings_group' );
				do_settings_sections( 'dpew-settings' );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}
}
