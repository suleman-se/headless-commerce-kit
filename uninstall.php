<?php
/**
 * Removes the plugin's settings. Contact messages, newsletter subscribers, wishlists, and the API keys
 * and webhooks in WooCommerce are the site's own data, so they stay.
 *
 * @package Headless_Commerce_Kit
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'hck_settings' );
delete_option( 'hck_jwt_secret' );
delete_option( 'hck_storefront_key' );
delete_option( 'hck_contact_table_version' );
delete_option( 'hck_product_webhooks' );
