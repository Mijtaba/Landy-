=== Laundry Service Plugin ===
Contributors: laundryserviceplugin
Tags: woocommerce, laundry, dry cleaning, pickup, delivery, orders
Requires at least: 6.8
Tested up to: 6.8
Requires PHP: 8.2
Stable tag: 1.0.0
Requires Plugins: woocommerce
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WooCommerce pickup and delivery workflow for laundry and dry-cleaning businesses with deposit checkout, final pricing, payment requests, and driver dashboard.

== Description ==

Laundry Service Plugin adds a complete WooCommerce workflow for laundry and dry-cleaning pickup and delivery businesses.

Features include:

* Fixed deposit checkout flow.
* Required pickup address, postal code, city, pickup date, and pickup time slot fields.
* Custom laundry order statuses.
* Admin final pricing metabox with item rows and remaining balance calculation.
* Secure final payment request page via shortcode.
* Customer final payment email using WooCommerce email styling when available.
* My Account laundry order dashboard.
* Admin driver dashboard for pickup and delivery status updates.
* Custom laundry_driver role.

== Requirements ==

* WordPress 6.8 or newer.
* PHP 8.2 or newer.
* WooCommerce 8.0 or newer.

== Installation ==

1. Upload the plugin ZIP through Plugins > Add New > Upload Plugin.
2. Activate the plugin.
3. Make sure WooCommerce is active.
4. Create a WordPress page with the slug `final-payment`.
5. Add the shortcode `[laundry_final_payment]` to that page.
6. Visit Settings > Permalinks and click Save Changes if the My Account endpoint does not appear immediately.

== Shortcodes ==

`[laundry_final_payment]`

Displays the secure final payment request page for a laundry order.

== Roles ==

The plugin creates a `laundry_driver` role with access to the Laundry Driver Dashboard.

== Privacy ==

The plugin stores pickup details, laundry pricing details, payment choices, and payment request metadata as WooCommerce order meta.

== Uninstall ==

Uninstall removes plugin-specific roles and capabilities. WooCommerce order metadata is intentionally preserved for accounting and legal recordkeeping.

== Changelog ==

= 1.0.0 =
* Initial production release.
