<?php
/**
 * Newsletter signups: POST /wp-json/wp/v2/subscribe, also served at /wp-json/wc/v3/subscribe.
 *
 * @package Headless_Commerce_Kit
 */

namespace HeadlessCommerceKit;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps a list of subscribers, and welcomes new ones.
 */
class Newsletter {

	/**
	 * The list's option. It has Headless WP API Pro's name, so its subscribers carry over.
	 */
	const OPTION = 'headless_wp_api_pro_subscribers';

	/**
	 * Hooks the module.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
		Subscribers_Page::init();
	}

	/**
	 * Registers the route in both places storefronts call it.
	 */
	public static function register_routes() {
		foreach ( array( 'wp/v2', 'wc/v3' ) as $namespace ) {
			register_rest_route(
				$namespace,
				'/subscribe',
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'subscribe' ),
					'permission_callback' => array( Guard::class, 'check_storefront' ),
				)
			);
		}
	}

	/**
	 * Subscribes an email address. A repeated signup succeeds too, without a second welcome email.
	 *
	 * @param \WP_REST_Request $request Request with `email`.
	 * @return \WP_REST_Response|WP_Error
	 */
	public static function subscribe( $request ) {
		$email = $request->get_param( 'email' );
		$email = is_string( $email ) ? sanitize_email( $email ) : '';

		if ( ! is_email( $email ) ) {
			return new WP_Error( 'invalid_email', __( 'Please provide a valid email address.', 'headless-commerce-kit' ), array( 'status' => 400 ) );
		}

		if ( Guard::visitor_is_limited( 'newsletter', $request ) ) {
			return Guard::too_many();
		}

		if ( self::store( $email ) ) {
			if ( Settings::is_on( 'welcome_email' ) ) {
				$texts  = self::email_texts();
				$values = array(
					'{email}' => $email,
					'{site}'  => Shop::name(),
				);
				wp_mail( $email, strtr( $texts['subject'], $values ), strtr( $texts['message'], $values ) );
			}

			/**
			 * Fires for a new subscriber, to pass them on to a mailing service.
			 *
			 * @param string $email Email address.
			 */
			do_action( 'hck_newsletter_subscribed', $email );
		}

		return rest_ensure_response(
			array(
				'success' => true,
				'message' => __( 'Thank you for subscribing to our newsletter!', 'headless-commerce-kit' ),
			)
		);
	}

	/**
	 * The welcome email's subject and text: the settings, else the plugin's own.
	 *
	 * @return array
	 */
	public static function email_texts() {
		return array(
			'subject' => Settings::text( 'welcome_subject', __( 'Welcome to our newsletter!', 'headless-commerce-kit' ) ),
			'message' => Settings::text( 'welcome_message', __( 'Thank you for subscribing to our newsletter, {email}!', 'headless-commerce-kit' ) ),
		);
	}

	/**
	 * The addresses on the list, oldest first.
	 *
	 * @return array
	 */
	public static function subscribers() {
		return array_values( array_filter( (array) get_option( self::OPTION, array() ), 'is_string' ) );
	}

	/**
	 * Takes an address off the list.
	 *
	 * @param string $email Email address.
	 */
	public static function remove( $email ) {
		update_option( self::OPTION, array_values( array_diff( self::subscribers(), array( $email ) ) ), false );
	}

	/**
	 * Adds an address to the list.
	 *
	 * @param string $email Email address.
	 * @return bool Whether it was new.
	 */
	public static function store( $email ) {
		$subscribers = self::subscribers();
		if ( in_array( strtolower( $email ), array_map( 'strtolower', $subscribers ), true ) ) {
			return false;
		}

		$subscribers[] = $email;
		return update_option( self::OPTION, $subscribers, false );
	}
}
