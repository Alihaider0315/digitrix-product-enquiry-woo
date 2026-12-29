<?php
/**
 * Plugin Name:       Product Enquiry for WooCommerce — Digitrix
 * Plugin URI:        https://digitrix.net
 * Description:       Add an "Ask About This Product" enquiry button and form to WooCommerce products, with an optional WhatsApp enquiry button using free wa.me links. Enquiries are emailed to you; nothing is stored in the database.
 * Version:           1.0.0
 * Author:            Digitrix
 * Author URI:        https://digitrix.net
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       digitrix-product-enquiry-woo
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * WC requires at least: 7.0
 * WC tested up to:   9.0
 *
 * @package DigitrixProductEnquiryWoo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DPEW_VERSION', '1.0.0' );
define( 'DPEW_PLUGIN_FILE', __FILE__ );
define( 'DPEW_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'DPEW_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Load the plugin text domain for translations.
 *
 * @return void
 */
function dpew_load_textdomain() {
	load_plugin_textdomain( 'digitrix-product-enquiry-woo', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'plugins_loaded', 'dpew_load_textdomain', 1 );

/**
 * Check whether WooCommerce is active.
 *
 * @return bool
 */
function dpew_is_woocommerce_active() {
	return class_exists( 'WooCommerce' );
}

/**
 * Show an admin notice when WooCommerce is missing. Never fatal.
 *
 * @return void
 */
function dpew_woocommerce_missing_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	?>
	<div class="notice notice-warning">
		<p>
			<?php
			echo esc_html__( 'Product Enquiry for WooCommerce — Digitrix requires WooCommerce to be installed and active. The enquiry features are disabled until WooCommerce is active.', 'digitrix-product-enquiry-woo' );
			?>
		</p>
	</div>
	<?php
}

/**
 * Bootstrap the plugin once all plugins are loaded.
 *
 * @return void
 */
function dpew_bootstrap() {
	if ( ! dpew_is_woocommerce_active() ) {
		add_action( 'admin_notices', 'dpew_woocommerce_missing_notice' );
		return;
	}

	require_once DPEW_PLUGIN_DIR . 'includes/class-dpew-settings.php';
	require_once DPEW_PLUGIN_DIR . 'includes/class-dpew-frontend.php';
	require_once DPEW_PLUGIN_DIR . 'includes/class-dpew-ajax.php';

	DPEW_Settings::instance();
	DPEW_Frontend::instance();
	DPEW_Ajax::instance();
}
add_action( 'plugins_loaded', 'dpew_bootstrap', 20 );

/**
 * Declare compatibility with WooCommerce High-Performance Order Storage.
 *
 * @return void
 */
function dpew_declare_hpos_compatibility() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
}
add_action( 'before_woocommerce_init', 'dpew_declare_hpos_compatibility' );

/**
 * Activation hook: set sensible default options.
 *
 * @return void
 */
function dpew_activate() {
	if ( ! class_exists( 'DPEW_Settings' ) ) {
		require_once DPEW_PLUGIN_DIR . 'includes/class-dpew-settings.php';
	}
	if ( false === get_option( 'dpew_settings', false ) ) {
		add_option( 'dpew_settings', DPEW_Settings::defaults() );
	}
}
register_activation_hook( __FILE__, 'dpew_activate' );
