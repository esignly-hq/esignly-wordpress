=== eSignly eSignatures & Agreement Forms ===
Contributors: cisin
Tags: esignature, electronic signature, contract, nda, woocommerce
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Send legally binding eSignly electronic signature templates directly from WordPress forms and WooCommerce orders.

== Description ==
Connect your WordPress site to [eSignly](https://www.esignly.com/) to collect legally binding electronic signatures (ESIGN, UETA, eIDAS, GDPR) across 11 languages including Arabic and Hebrew RTL.

* Shortcode `[esignly_sign_form template="YOUR_KEY" title="Mutual NDA"]`
* Auto-load saved reusable templates in WP Admin with copy-paste shortcodes
* Optional WooCommerce completed-order automatic contract send
* Zero document storage on your WordPress server—agreements execute on eSignly's encrypted signing infrastructure

== External Services ==
This plugin connects to the eSignly electronic signature API (`https://acc.esignly.com/api/v1/`) to retrieve the site administrator's reusable templates and to send signing requests when a visitor submits the `[esignly_sign_form]` shortcode or when a WooCommerce order reaches Completed status (if configured).

Data transmitted on request: the site administrator's configured eSignly API key, selected template key, and the signer's name and email address submitted via the form or WooCommerce order.

* Service provider: eSignly (Cyber Infrastructure LLC) — https://www.esignly.com/
* Terms of Service: https://www.esignly.com/terms-and-conditions.html
* Privacy Policy: https://www.esignly.com/privacy-policy.html

== Installation ==
1. Upload the plugin ZIP in Plugins → Add New → Upload Plugin.
2. Activate and configure your API key under Settings → eSignly.
3. Place `[esignly_sign_form template="YOUR_TEMPLATE_KEY"]` on any page.

== Changelog ==
= 1.1.0 =
* Added live API template loader and ready-to-paste shortcode generator in Settings → eSignly.
* Added WooCommerce template selector dropdown and clear 402 credit-limit error messaging.
* Hardened front-end nonce verification and WordPress.org Plugin Check compliance.
