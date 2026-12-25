<?php
/**
 * Lets the storefront's browser code call this site.
 *
 * @package Headless_Commerce_Kit
 */

namespace HeadlessCommerceKit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sends CORS headers to the allowed origins.
 */
class Cors {

	/**
	 * Hooks the module.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'on_init' ), 1 );
		add_filter( 'rest_pre_serve_request', array( __CLASS__, 'on_rest_response' ), 999 );
	}

	/**
	 * Origins that may call this site from a browser: the frontend URL and the extra ones in the settings.
	 * A live site leaves out http ones, localhost included.
	 *
	 * @return array
	 */
	public static function allowed_origins() {
		$origins = (array) Settings::get( 'allowed_origins' );
		array_unshift( $origins, Settings::normalize_origin( Settings::get( 'frontend_url' ) ) );
		$origins = array_values( array_unique( array_filter( $origins ) ) );
		if ( ! Dev_Mode::is_on() && in_array( wp_get_environment_type(), array( 'production', 'staging' ), true ) ) {
			$origins = array_values( array_filter( $origins, array( __CLASS__, 'is_https' ) ) );
		}

		$origins = apply_filters_deprecated( 'wc_headless_allowed_origins', array( $origins ), 'Headless Commerce Kit 1.0.0', 'hck_allowed_origins' );

		/**
		 * Filters the origins that may call this site from a browser.
		 *
		 * @param array $origins Origins such as https://shop.example.
		 */
		return (array) apply_filters( 'hck_allowed_origins', $origins );
	}

	/**
	 * Sends the headers early, so error pages carry them too, and answers preflight requests.
	 */
	public static function on_init() {
		self::send_headers();

		// Only a preflight carries this header. Other OPTIONS requests (the block editor makes them)
		// go on to WordPress. An origin that is not allowed gets an answer without CORS headers.
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( $_SERVER['REQUEST_METHOD'] ) : '';
		if ( 'options' === $method && isset( $_SERVER['HTTP_ACCESS_CONTROL_REQUEST_METHOD'] ) ) {
			status_header( 200 );
			exit;
		}
	}

	/**
	 * Replaces the headers WordPress and WooCommerce set on REST responses. WordPress lets every website in.
	 *
	 * @param bool $served Whether the request was served.
	 * @return bool
	 */
	public static function on_rest_response( $served ) {
		if ( ! headers_sent() ) {
			foreach ( array( 'Origin', 'Credentials', 'Methods', 'Headers' ) as $name ) {
				header_remove( 'Access-Control-Allow-' . $name );
			}
			header_remove( 'Access-Control-Expose-Headers' );
		}
		self::send_headers();
		return $served;
	}

	/**
	 * Whether an origin uses https.
	 *
	 * @param string $origin Origin.
	 * @return bool
	 */
	private static function is_https( $origin ) {
		return 0 === strpos( $origin, 'https://' );
	}

	/**
	 * The request's origin, when it is an allowed one.
	 *
	 * @return string
	 */
	private static function request_origin() {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only used after an exact match with the allowed list.
		$origin = isset( $_SERVER['HTTP_ORIGIN'] ) ? wp_unslash( $_SERVER['HTTP_ORIGIN'] ) : '';
		return $origin && in_array( $origin, self::allowed_origins(), true ) ? $origin : '';
	}

	/**
	 * Sends the CORS headers when the request comes from an allowed origin.
	 */
	private static function send_headers() {
		$origin = self::request_origin();
		if ( ! $origin || headers_sent() ) {
			return;
		}

		header( 'Access-Control-Allow-Origin: ' . $origin );
		header( 'Access-Control-Allow-Credentials: true' );
		header( 'Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS' );
		header( 'Access-Control-Allow-Headers: Authorization, Content-Type, Nonce, X-WC-Store-API-Nonce, Cart-Token, X-WP-Nonce' );
		header( 'Access-Control-Expose-Headers: Nonce, Cart-Token, X-WC-Store-API-Nonce, X-WP-Total, X-WP-TotalPages, Link' );
		header( 'Access-Control-Max-Age: 86400' );
		header( 'Vary: Origin', false );
	}
}
