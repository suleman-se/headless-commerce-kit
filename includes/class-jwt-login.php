<?php
/**
 * Login for the storefront: POST /wp-json/jwt-auth/v1/token.
 *
 * @package Headless_Commerce_Kit
 */

namespace HeadlessCommerceKit;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checks a username and password, and answers with a signed token (JWT, HS256).
 */
class Jwt_Login {

	const SECRET_OPTION = 'hck_jwt_secret';

	/**
	 * Hooks the module.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Registers the route.
	 */
	public static function register_routes() {
		register_rest_route(
			'jwt-auth/v1',
			'/token',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'login' ),
				'permission_callback' => array( Guard::class, 'check_storefront' ),
			)
		);
	}

	/**
	 * The key tokens are signed with: JWT_AUTH_SECRET_KEY in wp-config.php, else a random one made
	 * for this site and kept in the database.
	 *
	 * @return string
	 */
	public static function secret() {
		if ( self::secret_is_in_config() ) {
			return (string) JWT_AUTH_SECRET_KEY;
		}

		$secret = get_option( self::SECRET_OPTION );
		if ( ! is_string( $secret ) || strlen( $secret ) < 64 ) {
			$secret = bin2hex( random_bytes( 32 ) );
			update_option( self::SECRET_OPTION, $secret, false );
		}
		return $secret;
	}

	/**
	 * Makes a new key. Tokens signed with the old one stop working.
	 */
	public static function renew_secret() {
		update_option( self::SECRET_OPTION, bin2hex( random_bytes( 32 ) ), false );
	}

	/**
	 * Whether wp-config.php sets the key.
	 *
	 * @return bool
	 */
	public static function secret_is_in_config() {
		return defined( 'JWT_AUTH_SECRET_KEY' ) && '' !== (string) JWT_AUTH_SECRET_KEY;
	}

	/**
	 * Handles a login.
	 *
	 * @param \WP_REST_Request $request Request with `username` (or email) and `password`.
	 * @return \WP_REST_Response|WP_Error
	 */
	public static function login( $request ) {
		$username = $request->get_param( 'username' );
		$password = $request->get_param( 'password' );

		if ( ! is_string( $username ) || ! is_string( $password ) || '' === trim( $username ) || '' === $password ) {
			return new WP_Error( 'missing_credentials', __( 'Username and password are required.', 'headless-commerce-kit' ), array( 'status' => 400 ) );
		}

		$username = sanitize_text_field( $username );
		$account  = get_user_by( 'login', $username );
		$account  = $account ? $account : get_user_by( 'email', $username );
		$subject  = $account ? 'user-' . $account->ID : $username;
		$minutes  = Settings::number( 'login_lock_minutes' );
		$seconds  = $minutes * MINUTE_IN_SECONDS;
		$visitor  = Guard::visitor( $request, $seconds );
		if ( Guard::is_limited( 'login', $subject, Settings::number( 'login_attempts' ) ) || Guard::is_limited( 'visitor_login', $visitor, Settings::number( 'visitor_login_attempts' ) ) ) {
			/* translators: %d: number of minutes */
			return new WP_Error( 'too_many_attempts', sprintf( _n( 'Too many failed attempts. Please try again in %d minute.', 'Too many failed attempts. Please try again in %d minutes.', $minutes, 'headless-commerce-kit' ), $minutes ), array( 'status' => 429 ) );
		}

		$user = wp_authenticate( $username, $password );
		if ( is_wp_error( $user ) || ! Guard::may_use_storefront( $user ) ) {
			Guard::count( 'login', $subject, $seconds );
			Guard::count( 'visitor_login', $visitor, $seconds );
			return new WP_Error( 'invalid_credentials', __( 'Invalid username or password.', 'headless-commerce-kit' ), array( 'status' => 403 ) );
		}

		// Not the visitor's: somebody with an account could go on guessing by signing in now and then.
		Guard::forget( 'login', $subject );

		return rest_ensure_response(
			array(
				'token'             => self::create_token( $user ),
				'user_email'        => $user->user_email,
				'user_nicename'     => $user->user_nicename,
				'user_display_name' => $user->display_name,
				'user_id'           => $user->ID,
			)
		);
	}

	/**
	 * Makes a token for a user.
	 *
	 * @param \WP_User $user User.
	 * @return string
	 */
	private static function create_token( $user ) {
		$now     = time();
		$header  = array(
			'typ' => 'JWT',
			'alg' => 'HS256',
		);
		$payload = array(
			'iss'  => get_site_url(),
			'iat'  => $now,
			/**
			 * Filters how long a login token is valid, in seconds.
			 *
			 * @param int $seconds The number of days in the settings.
			 */
			'exp'  => $now + (int) apply_filters( 'hck_jwt_lifetime', Settings::number( 'token_days' ) * DAY_IN_SECONDS ),
			'data' => array(
				'user' => array(
					'id'           => $user->ID,
					'email'        => $user->user_email,
					'nicename'     => $user->user_nicename,
					'display_name' => $user->display_name,
				),
			),
		);

		$body = self::encode( wp_json_encode( $header ) ) . '.' . self::encode( wp_json_encode( $payload ) );
		return $body . '.' . self::sign( $body );
	}

	/**
	 * Checks a token this site made, for code that wants to accept it.
	 *
	 * @param string $token Token.
	 * @return array|false Its payload, or false when it is forged, malformed or expired.
	 */
	public static function verify_token( $token ) {
		$parts = explode( '.', (string) $token );
		if ( 3 !== count( $parts ) || ! hash_equals( self::sign( $parts[0] . '.' . $parts[1] ), $parts[2] ) ) {
			return false;
		}

		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- the JWT format.
		$payload = json_decode( (string) base64_decode( strtr( $parts[1], '-_', '+/' ) ), true );
		if ( ! is_array( $payload ) || empty( $payload['exp'] ) || $payload['exp'] < time() ) {
			return false;
		}
		return $payload;
	}

	/**
	 * Signs the first two parts of a token.
	 *
	 * @param string $body Header and payload.
	 * @return string
	 */
	private static function sign( $body ) {
		return self::encode( hash_hmac( 'sha256', $body, self::secret(), true ) );
	}

	/**
	 * Base64 in its URL-safe form, without padding.
	 *
	 * @param string $data Data.
	 * @return string
	 */
	private static function encode( $data ) {
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- the JWT format.
		return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' );
	}
}
