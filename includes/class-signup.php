<?php
/**
 * New customer accounts for the storefront: POST /wp-json/hck/v1/register.
 *
 * @package Headless_Commerce_Kit
 */

namespace HeadlessCommerceKit;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Makes customer accounts. WooCommerce's own REST route needs an API key that can change every
 * customer, chooses no username, and does not limit how many accounts a visitor makes.
 */
class Signup {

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
			'hck/v1',
			'/register',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'register' ),
				'permission_callback' => array( Guard::class, 'check_storefront' ),
			)
		);
	}

	/**
	 * Makes an account. WooCommerce sends its "New account" email, if that is switched on.
	 *
	 * @param \WP_REST_Request $request Request with `email` and `password`.
	 * @return \WP_REST_Response|WP_Error
	 */
	public static function register( $request ) {
		$email    = $request->get_param( 'email' );
		$email    = is_string( $email ) ? sanitize_email( $email ) : '';
		$password = $request->get_param( 'password' );

		if ( ! function_exists( 'wc_create_new_customer' ) ) {
			return new WP_Error( 'woocommerce_missing', __( 'Accounts cannot be made right now.', 'headless-commerce-kit' ), array( 'status' => 503 ) );
		}
		if ( ! is_email( $email ) ) {
			return new WP_Error( 'invalid_email', __( 'Please provide a valid email address.', 'headless-commerce-kit' ), array( 'status' => 400 ) );
		}
		$problem = Guard::password_problem( $password );
		if ( $problem ) {
			return $problem;
		}
		if ( Guard::visitor_is_limited( 'signup', $request ) ) {
			return Guard::too_many();
		}
		if ( email_exists( $email ) ) {
			return new WP_Error( 'email_exists', __( 'An account with this email address already exists. Please sign in.', 'headless-commerce-kit' ), array( 'status' => 409 ) );
		}

		$id = wc_create_new_customer( $email, wc_create_new_customer_username( $email ), $password );
		if ( is_wp_error( $id ) ) {
			return new WP_Error( 'account_not_made', wp_strip_all_tags( $id->get_error_message() ), array( 'status' => 400 ) );
		}

		$user     = get_userdata( $id );
		$response = rest_ensure_response(
			array(
				'user_id'           => $user->ID,
				'user_email'        => $user->user_email,
				'user_nicename'     => $user->user_nicename,
				'user_display_name' => $user->display_name,
			)
		);
		$response->set_status( 201 );
		return $response;
	}
}
