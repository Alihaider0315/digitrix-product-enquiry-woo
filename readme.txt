=== Product Enquiry for WooCommerce — Digitrix ===
Contributors: digitrixplugins
Tags: woocommerce, product enquiry, ask a question, whatsapp, catalog mode
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add an "Ask About This Product" enquiry button and form to WooCommerce products, with an optional WhatsApp enquiry button.

== Description ==

Product Enquiry for WooCommerce — Digitrix is a small, focused plugin for stores where customers ask before they buy — wholesale and B2B catalogs, high-value items, made-to-order products, or anything sold by quotation:

* **Enquiry button + form:** an "Ask About This Product" button (your own text) opens a clean, accessible form — name, email, optional phone and quantity, and a message prefilled from your template. It submits without a page reload and shows a clear success or error message.
* **Enquiries by email:** each enquiry is emailed to the address you choose (or your site admin email) with the product name, link and price, and Reply-To set to the customer so you can answer directly. Enquiries are **not stored in the database** in this version.
* **WhatsApp enquiry button:** optionally show an "Ask on WhatsApp" button next to the enquiry button. It opens WhatsApp with the message prefilled using a free wa.me link — the customer presses send themselves. Nothing is sent automatically and no paid WhatsApp API is required.
* **Where it shows:** single product page and/or shop and archive listings. Out-of-stock products keep the button by default, so customers can ask when an item returns (you can turn that off).
* **Catalog mode:** optionally hide Add to Cart buttons so the store works as an enquiry-only catalog. Off by default; prices stay visible.
* **Message template** with placeholders `{product}`, `{price}`, `{url}` and `{site_name}`, used in both the form and the WhatsApp message.
* **Spam basics built in:** nonce verification, a honeypot field, and full server-side validation and sanitization.
* **Lightweight and private:** no tracking, no accounts, no upsell screens. The plugin stores only its settings. See "Privacy and external services" below for how email and the optional WhatsApp link work.
* **Safe by default:** if WooCommerce is inactive, the plugin shows an admin notice instead of causing an error.

Settings live under **WooCommerce → Product Enquiry** and require the `manage_woocommerce` capability.

== Privacy and external services ==

Enquiries are sent by email using your site's own mail setup (wp_mail) to the recipient you choose; they are not stored in the database and are not sent to the plugin author or any third party by this plugin. The optional WhatsApp button is a plain https://wa.me/ link: clicking it opens WhatsApp (a service of Meta) with a prefilled message, and the customer presses send themselves. Nothing is sent automatically. The plugin contains no tracking and stores only its settings.

== Installation ==

1. Upload the `digitrix-product-enquiry-woo` folder to `/wp-content/plugins/`, or install the plugin through the WordPress plugins screen.
2. Activate the plugin through the 'Plugins' screen in WordPress. WooCommerce must be installed and active.
3. Go to **WooCommerce → Product Enquiry**: set the button text, choose where it shows, enter the email address that should receive enquiries, and optionally add your WhatsApp number (full international format with country code).
4. Open a product page, click the enquiry button, and send yourself a test enquiry to confirm the email arrives.

== Frequently Asked Questions ==

= Where do enquiries go? Are they saved in WordPress? =

Enquiries are emailed to the recipient address in settings (your site admin email if you leave it empty), with Reply-To set to the customer. They are not stored in the database in this version, so your inbox is the record — keep the emails you need.

= Does the WhatsApp button send messages automatically? =

No. It is a free wa.me link that opens WhatsApp (app or web) with your template message prefilled for that product. The customer reviews it and presses send. No paid WhatsApp Business API is used or required.

= Does it work with variable products? =

The button appears on variable product pages and the enquiry refers to the parent product (name, link and price). The selected variation is not included in this version, so ask customers to mention the variation in their message if that matters for your store. Test on a staging site with your theme first.

= Can I run an enquiry-only catalog without Add to Cart? =

Yes — enable "Hide Add to Cart (catalog mode)" in settings. Products become non-purchasable and add-to-cart buttons are hidden, while prices and the enquiry/WhatsApp buttons stay visible. It is off by default and only applies while the plugin is enabled.

= What happens if WooCommerce is not active? =

The plugin shows an admin notice and disables its features. It will never cause a fatal error.

= Does the plugin send any data anywhere? =

Only the enquiry email itself, sent through your own site's mail system (`wp_mail`) to the address you configured. There are no external calls, no tracking and no accounts. It stores only its own settings option, which is removed on uninstall.

== Screenshots ==

1. Product Enquiry settings under WooCommerce: button options, recipient email, message template and WhatsApp settings.
2. Single product page with the enquiry and WhatsApp buttons under Add to Cart.
3. The enquiry form open on a product page, message prefilled from the template.

== Changelog ==

= 1.0.0 =
* Initial release: enquiry button and accessible AJAX form (nonce + honeypot, emailed enquiries, nothing stored in the database), optional WhatsApp wa.me enquiry button, single/loop placement, out-of-stock visibility toggle, optional catalog mode hiding Add to Cart, message template placeholders, HPOS compatibility.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
