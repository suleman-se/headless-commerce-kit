<?php
/**
 * Password reset for the storefront: POST /wp-json/wp/v2/users/forgot-password and /reset-password.
 *
 * @package Headless_Commerce_Kit
 */

namespace HeadlessCommerceKit;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Emails a reset link, and sets the new password.
 */
class Password_Reset {

	/**
	 * Hooks the module.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Registers the routes.
	 */
	public static function register_routes() {
		$routes = array(
			'/users/forgot-password' => 'forgot_password',
			'/users/reset-password'  => 'reset_password',
		);
		foreach ( $routes as $route => $callback ) {
			register_rest_route(
				'wp/v2',
				$route,
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, $callback ),
					'permission_callback' => array( Guard::class, 'check_storefront' ),
				)
			);
		}
	}

	/**
	 * The storefront page the emailed link opens: the setting, else /reset-password on the frontend.
	 *
	 * @return string Empty when no frontend is set.
	 */
	private static function page_url() {
		$url = Settings::get( 'password_reset_url' );
		if ( ! $url && Settings::get( 'frontend_url' ) ) {
			$url = untrailingslashit( Settings::get( 'frontend_url' ) ) . '/reset-password';
		}

		$url = apply_filters_deprecated( 'wc_headless_password_reset_url', array( $url ), 'Headless Commerce Kit 1.0.0', 'hck_password_reset_url' );

		/**
		 * Filters the storefront page that password reset emails link to. It gets `key` and `login`
		 * in its query string.
		 *
		 * @param string $url Page URL. Empty means WordPress's own reset page.
		 */
		return (string) apply_filters( 'hck_password_reset_url', $url );
	}

	/**
	 * Emails a reset link. The answer is the same whether or not the address has an account, so it
	 * cannot be used to find out who is a customer.
	 *
	 * @param \WP_REST_Request $request Request with `email`.
	 * @return \WP_REST_Response|WP_Error
	 */
	public static function forgot_password( $request ) {
		$email = $request->get_param( 'email' );
		$email = is_string( $email ) ? sanitize_email( $email ) : '';

		if ( ! is_email( $email ) ) {
			return new WP_Error( 'invalid_email', __( 'Please provide a valid email address.', 'headless-commerce-kit' ), array( 'status' => 400 ) );
		}

		if ( Guard::visitor_is_limited( 'reset', $request ) ) {
			return Guard::too_many();
		}

		$user = get_user_by( 'email', $email );
		if ( $user && Guard::may_use_storefront( $user ) && ! Guard::is_limited( 'reset', $email, Settings::number( 'reset_per_hour' ) ) ) {
			Guard::count( 'reset', $email, HOUR_IN_SECONDS );
			self::send_link( $user );
		}

		return rest_ensure_response(
			array(
				'success' => true,
				'message' => __( 'If an account uses this email address, a password reset link is on its way.', 'headless-commerce-kit' ),
			)
		);
	}

	/**
	 * Emails a user their reset link. A failure is logged, not answered, for the reason above.
	 *
	 * @param \WP_User $user User.
	 */
	private static function send_link( $user ) {
		$key = get_password_reset_key( $user );
		if ( is_wp_error( $key ) ) {
			return;
		}

		$query = array(
			'key'   => $key,
			'login' => rawurlencode( $user->user_login ),
		);
		$page  = self::page_url();
		$link  = $page ? add_query_arg( $query, $page ) : add_query_arg( $query, network_site_url( 'wp-login.php?action=rp', 'login' ) );

		$texts   = self::email_texts();
		$message = nl2br( esc_html( $texts['message'] ) );
		if ( false === strpos( $message, '{link}' ) ) {
			$message .= '<br><br>{link}';
		}
		$message = strtr(
			$message,
			array(
				'{name}' => esc_html( $user->display_name ),
				'{site}' => esc_html( Shop::name() ),
				'{link}' => sprintf( '<a href="%s">%s</a>', esc_url( $link ), esc_html__( 'Reset Password', 'headless-commerce-kit' ) ),
			)
		);
		$subject = strtr( $texts['subject'], array( '{site}' => Shop::name() ) );

		if ( ! wp_mail( $user->user_email, $subject, '<html><body>' . $message . '</body></html>', array( 'Content-Type: text/html; charset=UTF-8' ) ) ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- the only trace of a broken mail setup.
			error_log( 'Headless Commerce Kit: a password reset email could not be sent. Check the site\'s mail settings.' );
		}
	}

	/**
	 * The email's subject and text: the settings, else the plugin's own.
	 *
	 * @return array
	 */
	public static function email_texts() {
		return array(
			'subject' => Settings::text( 'reset_subject', __( 'Password Reset Request', 'headless-commerce-kit' ) ),
			'message' => Settings::text( 'reset_message', __( "Hi {name},\n\nUse this link to choose a new password:\n\n{link}\n\nIf you didn't request this, please ignore this email.", 'headless-commerce-kit' ) ),
		);
	}

	/**
	 * Sets a new password.
	 *
	 * @param \WP_REST_Request $request Request with `key` and `login` from the link, and `password`.
	 * @return \WP_REST_Response|WP_Error
	 */
	public static function reset_password( $request ) {
		$key      = $request->get_param( 'key' );
		$login    = $request->get_param( 'login' );
		$password = $request->get_param( 'password' );

		foreach ( array( $key, $login, $password ) as $value ) {
			if ( ! is_string( $value ) || '' === $value ) {
				return new WP_Error( 'missing_parameters', __( 'Required parameters are missing.', 'headless-commerce-kit' ), array( 'status' => 400 ) );
			}
		}

		$problem = Guard::password_problem( $password );
		if ( $problem ) {
			return $problem;
		}

		$user = check_password_reset_key( $key, $login );
		if ( is_wp_error( $user ) || ! Guard::may_use_storefront( $user ) ) {
			return new WP_Error( 'invalid_key', __( 'Invalid or expired reset key.', 'headless-commerce-kit' ), array( 'status' => 400 ) );
		}

		reset_password( $user, $password );

		return rest_ensure_response(
			array(
				'success' => true,
				'message' => __( 'Password has been successfully reset.', 'headless-commerce-kit' ),
			)
		);
	}
}
