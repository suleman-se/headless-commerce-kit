<?php
/**
 * Lets the TI WooCommerce Wishlist plugin work for storefront customers.
 *
 * @package Headless_Commerce_Kit
 */

namespace HeadlessCommerceKit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The wishlist plugin makes a customer's list on WordPress's own pages, which storefront customers
 * never see. So the list is made when the storefront first asks for it.
 */
class Wishlist {

	/**
	 * Hooks into the wishlist plugin's REST routes. Without that plugin nothing happens.
	 */
	public static function init() {
		add_filter( 'rest_dispatch_request', array( __CLASS__, 'make_list' ), 10, 2 );
	}

	/**
	 * Makes a customer's first list, just before the wishlist plugin looks for it. That plugin has checked by then
	 * whether the caller may see this customer's lists.
	 *
	 * @param mixed            $result  Answer of another plugin, or null.
	 * @param \WP_REST_Request $request Request.
	 * @return mixed The same answer.
	 */
	public static function make_list( $result, $request ) {
		if ( class_exists( '\TInvWL_Wishlist' ) && preg_match( '#/wishlist/get_by_user/(\d+)$#', $request->get_route(), $match ) ) {
			$customer  = (int) $match[1];
			$wishlists = new \TInvWL_Wishlist();
			if ( get_userdata( $customer ) && ! $wishlists->get_by_user( $customer ) ) {
				$wishlists->add( '', 'default', 'share', $customer );
			}
		}
		return $result;
	}
}
