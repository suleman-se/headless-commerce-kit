<?php
/**
 * Protects the endpoints that work without a WordPress login.
 *
 * @package Headless_Commerce_Kit
 */

namespace HeadlessCommerceKit;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The storefront key, which only the storefront's server knows, and limits on repeated attempts.
 */
class Guard {

	const KEY_OPTION = 'hck_storefront_key';

	/**
	 * The storefront key: HCK_STOREFRONT_KEY in wp-config.php, else a random one made for this site.
	 *
	 * @return string
	 */
	public static function storefront_key() {
		if ( self::key_is_in_config() ) {
			return (string) HCK_STOREFRONT_KEY;
		}

		$key = get_option( self::KEY_OPTION );
		if ( ! is_string( $key ) || strlen( $key ) < 64 ) {
			$key = bin2hex( random_bytes( 32 ) );
			update_option( self::KEY_OPTION, $key, false );
		}
		return $key;
	}

	/**
	 * Makes a new key. The old one stops working at once.
	 */
	public static function renew_storefront_key() {
		update_option( self::KEY_OPTION, bin2hex( random_bytes( 32 ) ), false );
	}

	/**
	 * Whether wp-config.php sets the key.
	 *
	 * @return bool
	 */
	public static function key_is_in_config() {
		return defined( 'HCK_STOREFRONT_KEY' ) && '' !== (string) HCK_STOREFRONT_KEY;
	}

	/**
	 * Permission check of the plugin's endpoints.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public static function check_storefront( $request ) {
		self::keep_out_of_caches();
		return Settings::is_on( 'require_storefront_key' ) ? self::check_storefront_key( $request ) : true;
	}

	/**
	 * Permission check of the endpoints where the request says which customer it is about. Without the key anybody could
	 * name any customer, so they need it even while it is switched off for the others.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public static function check_storefront_key( $request ) {
		self::keep_out_of_caches();
		if ( self::has_storefront_key( $request ) ) {
			return true;
		}
		return new WP_Error( 'storefront_key_required', __( 'This endpoint only answers the storefront.', 'headless-commerce-kit' ), array( 'status' => 401 ) );
	}

	/**
	 * Tells the host's CDN and cache plugins not to keep this answer. They look at the address only: they would give the
	 * answer to anybody, without the key, and go on giving an old bank account after it was changed.
	 */
	private static function keep_out_of_caches() {
		nocache_headers();
		// Cache plugins look at this instead of the headers.
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
	}

	/**
	 * Whether a request carries the storefront key.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return bool
	 */
	private static function has_storefront_key( $request ) {
		return hash_equals( self::storefront_key(), (string) $request->get_header( 'X-Storefront-Key' ) );
	}

	/**
	 * What a visitor's attempts are counted under. The storefront's server sends every visitor's request, so it says in
	 * X-Visitor-IP whose it is. Only a request with the storefront key is believed.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @param int              $seconds Length of the period to count in. Several visitors can share an address, so a new
	 *                                  period starts at zero, however many attempts there were.
	 * @return string Empty when the storefront does not say who the visitor is.
	 */
	public static function visitor( $request, $seconds ) {
		if ( self::has_storefront_key( $request ) ) {
			$address = (string) $request->get_header( 'X-Visitor-IP' );
		} else {
			$address = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
		}

		$address = filter_var( preg_replace( '/^::ffff:(?=\d+\.)/i', '', trim( $address ) ), FILTER_VALIDATE_IP );
		if ( ! $address ) {
			return '';
		}
		// One IPv6 connection has a whole network of addresses, so its first half counts.
		$network = bin2hex( substr( inet_pton( $address ), 0, 8 ) );
		return $network . '|' . floor( time() / $seconds );
	}

	/**
	 * Whether a visitor did something as often as allowed in an hour. Counts this time too.
	 *
	 * @param string           $action  What is limited.
	 * @param \WP_REST_Request $request Request.
	 * @return bool
	 */
	public static function visitor_is_limited( $action, $request ) {
		$visitor = self::visitor( $request, HOUR_IN_SECONDS );
		if ( self::is_limited( 'visitor_' . $action, $visitor, Settings::number( 'visitor_per_hour' ) ) ) {
			return true;
		}
		self::count( 'visitor_' . $action, $visitor, HOUR_IN_SECONDS );
		return false;
	}

	/**
	 * The answer to a visitor who did something too often.
	 *
	 * @return WP_Error
	 */
	public static function too_many() {
		return new WP_Error( 'too_many_requests', __( 'Too many attempts. Please try again later.', 'headless-commerce-kit' ), array( 'status' => 429 ) );
	}

	/**
	 * What is wrong with a new password.
	 *
	 * @param mixed $password Password.
	 * @return WP_Error|null Null when it is good enough.
	 */
	public static function password_problem( $password ) {
		$shortest = Settings::number( 'min_password' );
		if ( is_string( $password ) && mb_strlen( $password ) >= $shortest ) {
			return null;
		}
		/* translators: %d: number of characters */
		return new WP_Error( 'weak_password', sprintf( __( 'Please choose a password of at least %d characters.', 'headless-commerce-kit' ), $shortest ), array( 'status' => 400 ) );
	}

	/**
	 * Whether something was already done as often as allowed.
	 *
	 * @param string $action  What is limited.
	 * @param string $subject Whose attempts are counted: an account, an email address or a visitor. Empty: nobody's.
	 * @param int    $limit   Attempts allowed.
	 * @return bool
	 */
	public static function is_limited( $action, $subject, $limit ) {
		return '' !== $subject && (int) get_transient( self::counter( $action, $subject ) ) >= $limit;
	}

	/**
	 * Counts an attempt. The count is forgotten once no attempt was made for the given time.
	 *
	 * @param string $action  What is limited.
	 * @param string $subject Whose attempts are counted.
	 * @param int    $seconds How long to remember.
	 */
	public static function count( $action, $subject, $seconds ) {
		if ( '' === $subject ) {
			return;
		}
		$counter = self::counter( $action, $subject );
		set_transient( $counter, (int) get_transient( $counter ) + 1, $seconds );
	}

	/**
	 * Forgets the attempts.
	 *
	 * @param string $action  What is limited.
	 * @param string $subject Whose attempts are counted.
	 */
	public static function forget( $action, $subject ) {
		delete_transient( self::counter( $action, $subject ) );
	}

	/**
	 * Whether the storefront may sign this user in, or reset their password. Staff use the WordPress
	 * login, so that the storefront cannot be used to get at their accounts.
	 *
	 * @param \WP_User $user User.
	 * @return bool
	 */
	public static function may_use_storefront( $user ) {
		// phpcs:ignore WordPress.WP.Capabilities.Unknown -- manage_woocommerce is WooCommerce's.
		$is_staff = user_can( $user, 'edit_posts' ) || user_can( $user, 'manage_woocommerce' ) || user_can( $user, 'list_users' );
		return ! ( $is_staff && Settings::is_on( 'customers_only' ) );
	}

	/**
	 * Name of a counter.
	 *
	 * @param string $action  What is limited.
	 * @param string $subject Whose attempts are counted.
	 * @return string
	 */
	private static function counter( $action, $subject ) {
		return 'hck_' . $action . '_' . md5( strtolower( $subject ) );
	}
}
