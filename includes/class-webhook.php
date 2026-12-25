<?php
/**
 * Messages to the storefront.
 *
 * @package Headless_Commerce_Kit
 */

namespace HeadlessCommerceKit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Posts to the webhook URL, signed the way WooCommerce signs its own webhooks.
 */
class Webhook {

	/**
	 * Whether there is somewhere to send to.
	 *
	 * @return bool
	 */
	public static function is_configured() {
		return (bool) Settings::get( 'webhook_url' );
	}

	/**
	 * Sends a message. The signature is an HMAC of the body, so the secret itself is never sent.
	 *
	 * @param string $topic Topic, such as product_category.updated.
	 * @param array  $data  What to tell.
	 * @param bool   $wait  Whether to wait for the answer.
	 * @return array|\WP_Error|null The answer when waited for. Null when the webhook is not set up.
	 */
	public static function send( $topic, $data, $wait = false ) {
		if ( ! self::is_configured() ) {
			return null;
		}

		$body = wp_json_encode( $data );

		return wp_remote_post(
			Settings::get( 'webhook_url' ),
			array(
				'body'     => $body,
				'headers'  => array(
					'Content-Type'           => 'application/json',
					'X-WC-Webhook-Topic'     => $topic,
					// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- WooCommerce's signature format.
					'X-WC-Webhook-Signature' => base64_encode( hash_hmac( 'sha256', $body, Settings::webhook_secret(), true ) ),
				),
				'timeout'  => $wait ? 15 : 5,
				'blocking' => $wait,
			)
		);
	}
}
