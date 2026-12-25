<?php
/**
 * The buttons on the settings page: new keys, the storefront's settings file, and a webhook test.
 *
 * @package Headless_Commerce_Kit
 */

namespace HeadlessCommerceKit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Connects a storefront to this site.
 */
class Connection {

	const FIELD = 'hck_action';

	/**
	 * The settings file made in this request. It holds a WooCommerce secret, so it is shown once
	 * and never stored.
	 *
	 * @var string
	 */
	private static $file = '';

	/**
	 * Does what a button asks for. Runs before the settings page is shown.
	 */
	public static function handle() {
		// WordPress reports a save only when something changed. Save also has to switch webhooks on
		// again that WooCommerce switched off.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- brings webhooks in step with saved settings, nothing else.
		if ( isset( $_GET['settings-updated'] ) ) {
			Product_Webhooks::sync();
		}

		if ( ! isset( $_POST[ self::FIELD ] ) ) {
			return;
		}
		check_admin_referer( self::FIELD );
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		switch ( sanitize_key( $_POST[ self::FIELD ] ) ) {
			case 'new_storefront_key':
				Guard::renew_storefront_key();
				self::say( __( 'New storefront key made. Copy it to your storefront now: the old one no longer works.', 'headless-commerce-kit' ) );
				break;
			case 'new_webhook_secret':
				Settings::change( array( 'webhook_secret' => bin2hex( random_bytes( 32 ) ) ) );
				self::say( __( 'New webhook secret made. Copy it to your storefront now: it refuses updates signed with the new secret until then.', 'headless-commerce-kit' ) );
				break;
			case 'new_signing_key':
				Jwt_Login::renew_secret();
				self::say( __( 'New signing key made. Login tokens from before no longer work.', 'headless-commerce-kit' ) );
				break;
			case 'make_file':
				self::make_file();
				break;
			case 'test_webhook':
				self::test_webhook();
				break;
		}
	}

	/**
	 * Shows a message at the top of the page.
	 *
	 * @param string $message Message.
	 * @param string $type    success or error.
	 */
	private static function say( $message, $type = 'success' ) {
		add_settings_error( Settings::OPTION, 'hck_action_done', $message, $type );
	}

	/**
	 * The settings file made in this request.
	 *
	 * @return string Empty when none was asked for.
	 */
	public static function file() {
		return self::$file;
	}

	/**
	 * Makes the settings file, with a new WooCommerce API key.
	 */
	private static function make_file() {
		$key = self::create_api_key();
		if ( ! $key ) {
			self::say( __( 'The file could not be made: WooCommerce is not active, or its API key could not be saved.', 'headless-commerce-kit' ), 'error' );
			return;
		}

		$lines = array_merge(
			self::addresses(),
			$key,
			array(
				'JWT_SECRET_KEY' => bin2hex( random_bytes( 32 ) ),
				'STOREFRONT_KEY' => Guard::storefront_key(),
				'WEBHOOK_SECRET' => Settings::webhook_secret(),
			)
		);
		foreach ( $lines as $name => $value ) {
			self::$file .= $name . '=' . self::quote( $value ) . "\n";
		}
		self::say( __( 'Your storefront\'s settings file is ready below. Copy it now: it is shown only once.', 'headless-commerce-kit' ) );
	}

	/**
	 * Puts a value in quotes when a settings file would misread it without. Only a webhook secret
	 * somebody typed can need it.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	private static function quote( $value ) {
		if ( ! preg_match( '/[\s#"\'$\\\\`]/', $value ) ) {
			return $value;
		}
		$value = str_replace( '$', '\\$', $value );
		return false === strpos( $value, "'" ) ? "'" . $value . "'" : '"' . $value . '"';
	}

	/**
	 * The addresses a storefront calls, by the name of the storefront's variable.
	 *
	 * @return array
	 */
	public static function addresses() {
		return array(
			'NEXT_PUBLIC_BASE_URL'     => untrailingslashit( Settings::get( 'frontend_url' ) ),
			'NEXT_PUBLIC_BASE_API_URL' => untrailingslashit( rest_url() ),
			'NEXT_PUBLIC_WC_API_URL'   => rest_url( 'wc/v3' ),
			'NEXT_PUBLIC_WP_API_URL'   => rest_url( 'wp/v2' ),
			'NEXT_PUBLIC_WS_API_URL'   => rest_url( 'wc/store/v1' ),
		);
	}

	/**
	 * Adds a WooCommerce API key, the way WooCommerce > Settings > Advanced > REST API does.
	 *
	 * @return array|null Both halves, by the name of the storefront's variable.
	 */
	private static function create_api_key() {
		if ( ! function_exists( 'wc_rand_hash' ) ) {
			return null;
		}
		global $wpdb;

		$key    = 'ck_' . wc_rand_hash();
		$secret = 'cs_' . wc_rand_hash();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- WooCommerce has no function for this.
		$saved = $wpdb->insert(
			$wpdb->prefix . 'woocommerce_api_keys',
			array(
				'user_id'         => get_current_user_id(),
				/* translators: %s: date and time */
				'description'     => sprintf( __( 'Storefront (made %s)', 'headless-commerce-kit' ), current_time( 'Y-m-d H:i' ) ),
				'permissions'     => 'read_write',
				'consumer_key'    => wc_api_hash( $key ),
				'consumer_secret' => $secret,
				'truncated_key'   => substr( $key, -7 ),
			),
			array( '%d', '%s', '%s', '%s', '%s', '%s' )
		);

		return $saved ? array(
			'WC_CONSUMER_KEY'    => $key,
			'WC_CONSUMER_SECRET' => $secret,
		) : null;
	}

	/**
	 * Sends a harmless webhook, and says what the storefront answered.
	 */
	private static function test_webhook() {
		$answer = Webhook::send( 'headless_commerce_kit.test', array( 'id' => 0 ), true );

		if ( null === $answer ) {
			self::say( __( 'Fill in and save the webhook URL first.', 'headless-commerce-kit' ), 'error' );
			return;
		}
		if ( is_wp_error( $answer ) ) {
			/* translators: %s: technical reason */
			self::say( sprintf( __( 'The storefront did not answer. Is it running? (%s)', 'headless-commerce-kit' ), $answer->get_error_message() ), 'error' );
			return;
		}

		$code = (int) wp_remote_retrieve_response_code( $answer );
		if ( $code >= 200 && $code < 300 ) {
			self::say( __( 'It works: the storefront accepted the test.', 'headless-commerce-kit' ) );
		} elseif ( 401 === $code || 403 === $code ) {
			self::say( __( 'The storefront answered, but refused the signature. Its webhook secret is not the one on this page.', 'headless-commerce-kit' ), 'error' );
		} else {
			/* translators: %d: HTTP status, such as 404 */
			self::say( sprintf( __( 'Something answered with status %d. Check the webhook URL.', 'headless-commerce-kit' ), $code ), 'error' );
		}
	}
}
