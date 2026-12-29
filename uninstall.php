<?php
/**
 * Uninstall cleanup for Product Enquiry for WooCommerce — Digitrix.
 *
 * Removes the plugin settings option. The plugin stores nothing else:
 * enquiries are emailed to the store and are never saved in the
 * database, and no tables or scheduled events are created.
 *
 * @package DigitrixProductEnquiryWoo
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'dpew_settings' );
