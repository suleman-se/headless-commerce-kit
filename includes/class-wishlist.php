<?php
/**
 * The products a customer wants to remember: /wp-json/hck/v1/wishlist/{customer}.
 *
 * @package Headless_Commerce_Kit
 */

namespace HeadlessCommerceKit;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps each customer's wishlist with their account, so it is the same on every device, and gone when the account is.
 *
 * Every product is a row of its own in the user meta. In one row together, two products added at the same moment would
 * each save the list without the other.
 */
class Wishlist {

	const META = 'hck_wishlist';

	/**
	 * Hooks the module.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Registers the routes. Each answers with the whole list.
	 */
	public static function register_routes() {
		register_rest_route(
			'hck/v1',
			'/wishlist/(?P<customer>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'show' ),
				'permission_callback' => array( __CLASS__, 'check' ),
			)
		);
		register_rest_route(
			'hck/v1',
			'/wishlist/(?P<customer>\d+)/(?P<product>\d+)',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'add' ),
					'permission_callback' => array( __CLASS__, 'check' ),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'remove' ),
					'permission_callback' => array( __CLASS__, 'check' ),
				),
			)
		);
	}

	/**
	 * Permission check: the storefront asks, about a customer who exists.
	 *
	 * @param \WP_REST_Request $request Request with `customer`.
	 * @return true|WP_Error
	 */
	public static function check( $request ) {
		$allowed = Guard::check_storefront_key( $request );
		if ( true === $allowed && ! get_userdata( (int) $request['customer'] ) ) {
			return new WP_Error( 'customer_not_found', __( 'There is no such customer.', 'headless-commerce-kit' ), array( 'status' => 404 ) );
		}
		return $allowed;
	}

	/**
	 * Answers with a customer's list.
	 *
	 * @param \WP_REST_Request $request Request with `customer`.
	 * @return \WP_REST_Response
	 */
	public static function show( $request ) {
		$list = array();
		foreach ( self::products( (int) $request['customer'] ) as $product => $added ) {
			$list[] = array(
				'product_id' => $product,
				'date_added' => gmdate( 'Y-m-d\TH:i:s\Z', $added ),
			);
		}
		return rest_ensure_response( $list );
	}

	/**
	 * Adds a product. One that is on the list already stays where it is.
	 *
	 * @param \WP_REST_Request $request Request with `customer` and `product`.
	 * @return \WP_REST_Response|WP_Error
	 */
	public static function add( $request ) {
		$customer = (int) $request['customer'];
		$product  = (int) $request['product'];
		$products = self::products( $customer );
		if ( ! isset( $products[ $product ] ) ) {
			if ( ! self::in_shop( array( $product ) ) ) {
				return new WP_Error( 'product_not_found', __( 'This product is not in the shop any more.', 'headless-commerce-kit' ), array( 'status' => 404 ) );
			}
			$most = Settings::number( 'wishlist_size' );
			if ( count( $products ) >= $most ) {
				/* translators: %d: number of products */
				return new WP_Error( 'wishlist_full', sprintf( _n( 'Your wishlist is full: it can hold %d product. Remove it first.', 'Your wishlist is full: it can hold %d products. Remove one first.', $most, 'headless-commerce-kit' ), $most ), array( 'status' => 409 ) );
			}
			add_user_meta(
				$customer,
				self::key(),
				array(
					'product' => $product,
					'added'   => time(),
				)
			);
		}
		return self::show( $request );
	}

	/**
	 * Removes a product. One that is not on the list is no mistake: the customer has what they wanted.
	 *
	 * @param \WP_REST_Request $request Request with `customer` and `product`.
	 * @return \WP_REST_Response
	 */
	public static function remove( $request ) {
		$customer = (int) $request['customer'];
		foreach ( get_user_meta( $customer, self::key(), false ) as $saved ) {
			if ( is_array( $saved ) && (int) $request['product'] === $saved['product'] ) {
				delete_user_meta( $customer, self::key(), $saved );
			}
		}
		return self::show( $request );
	}

	/**
	 * A customer's products, the newest first. One that is not in the shop at the moment is left out, and is back on the
	 * list when the shop publishes it again.
	 *
	 * @param int $customer Customer.
	 * @return array When each was added, by product id.
	 */
	private static function products( $customer ) {
		$products = array();
		foreach ( get_user_meta( $customer, self::key(), false ) as $saved ) {
			if ( is_array( $saved ) && isset( $saved['product'], $saved['added'] ) ) {
				$products += array( (int) $saved['product'] => (int) $saved['added'] );
			}
		}
		return array_reverse( array_intersect_key( $products, array_flip( self::in_shop( array_keys( $products ) ) ) ), true );
	}

	/**
	 * Which of these are products that customers can see.
	 *
	 * @param int[] $ids Ids.
	 * @return int[]
	 */
	private static function in_shop( $ids ) {
		return $ids ? get_posts(
			array(
				'post_type'   => 'product',
				'post_status' => 'publish',
				'include'     => $ids,
				'fields'      => 'ids',
			)
		) : array();
	}

	/**
	 * Name of the user meta. In a network of sites a user has one account for all, but each shop has its own products.
	 *
	 * @return string
	 */
	private static function key() {
		global $wpdb;
		return $wpdb->get_blog_prefix() . self::META;
	}
}
