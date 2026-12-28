<?php
/**
 * What the storefront shows about the shop: GET /wp-json/hck/v1/shop.
 *
 * @package Headless_Commerce_Kit
 */

namespace HeadlessCommerceKit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Contact details and social links from the settings, and from WooCommerce the ways to pay that are switched on, the bank
 * accounts customers can transfer to, what delivery costs, and how to write prices and addresses. Also which features are
 * on, and what Content adds.
 */
class Shop {

	const NETWORKS = array( 'facebook', 'instagram', 'tiktok', 'youtube', 'x' );

	const ACCOUNT_FIELDS = array( 'account_name', 'account_number', 'bank_name', 'sort_code', 'iban', 'bic' );

	/**
	 * Settings of WordPress and WooCommerce that are in the answer.
	 */
	const OPTIONS = array(
		'blogname',
		'blogdescription',
		'site_icon',
		'site_logo',
		'woocommerce_currency',
		'woocommerce_currency_pos',
		'woocommerce_price_thousand_sep',
		'woocommerce_price_decimal_sep',
		'woocommerce_price_num_decimals',
		'woocommerce_default_country',
		'woocommerce_placeholder_image',
		'woocommerce_shop_page_id',
		'woocommerce_cart_page_id',
		'woocommerce_checkout_page_id',
		'woocommerce_myaccount_page_id',
	);

	/**
	 * Hooks the module.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
		// WooCommerce renews this whenever a delivery zone, method or price changes.
		add_action( 'set_transient_shipping-transient-version', array( __CLASS__, 'changed' ), 10, 0 );
		// A theme's settings hold the menus' places and its logo.
		foreach ( array_merge( self::OPTIONS, array( Settings::OPTION, 'theme_mods_' . get_option( 'stylesheet' ) ) ) as $option ) {
			add_action( 'update_option_' . $option, array( __CLASS__, 'changed' ), 10, 0 );
			add_action( 'add_option_' . $option, array( __CLASS__, 'changed' ), 10, 0 );
		}
		Content::init();
	}

	/**
	 * Sends the webhook that makes the storefront read the shop's details again. Once, however much was changed.
	 */
	public static function changed() {
		Webhook::send_later( 'shop.updated', array( 'id' => 0 ) );
	}

	/**
	 * Registers the route.
	 */
	public static function register_routes() {
		register_rest_route(
			'hck/v1',
			'/shop',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'details' ),
				'permission_callback' => array( Guard::class, 'check_storefront' ),
			)
		);
	}

	/**
	 * The shop's name.
	 *
	 * @return string
	 */
	public static function name() {
		return wp_specialchars_decode( (string) get_option( 'blogname' ), ENT_QUOTES );
	}

	/**
	 * Answers with the details. What is not filled in is an empty text or list.
	 *
	 * @return \WP_REST_Response
	 */
	public static function details() {
		$social = array();
		foreach ( self::NETWORKS as $network ) {
			if ( Settings::get( 'shop_' . $network ) ) {
				$social[] = array(
					'network' => $network,
					'url'     => Settings::get( 'shop_' . $network ),
				);
			}
		}
		if ( Settings::get( 'shop_whatsapp' ) ) {
			$social[] = array(
				'network' => 'whatsapp',
				'url'     => 'https://wa.me/' . preg_replace( '/^00/', '', preg_replace( '/\D/', '', Settings::get( 'shop_whatsapp' ) ) ),
			);
		}

		$details = array(
			'name'            => self::name(),
			'phone'           => Settings::get( 'shop_phone' ),
			'email'           => Settings::get( 'shop_email' ),
			'address'         => Settings::get( 'shop_address' ),
			'hours'           => Settings::get( 'shop_hours' ),
			'social'          => $social,
			'payment_methods' => self::payment_methods(),
			'bank_coupon'     => Settings::get( 'bank_coupon' ),
			'delivery'        => self::delivery(),
			'currency'        => self::currency(),
			'country'         => self::country(),
			'placeholder'     => function_exists( 'wc_placeholder_img_src' ) ? wc_placeholder_img_src( 'woocommerce_single' ) : '',
			'wishlist'        => Settings::is_on( 'wishlist' ),
			'newsletter'      => Settings::is_on( 'newsletter' ),
			'contact'         => Settings::is_on( 'contact' ),
			'signup'          => Settings::is_on( 'signup' ),
		);

		return rest_ensure_response( $details + Content::all() );
	}

	/**
	 * How to write a price, from WooCommerce > Settings > General.
	 *
	 * @return array|null Null without WooCommerce.
	 */
	public static function currency() {
		if ( ! function_exists( 'get_woocommerce_currency' ) ) {
			return null;
		}
		return array(
			'code'               => get_woocommerce_currency(),
			'position'           => (string) get_option( 'woocommerce_currency_pos', 'left' ),
			'thousand_separator' => wc_get_price_thousand_separator(),
			'decimal_separator'  => wc_get_price_decimal_separator(),
			'decimals'           => wc_get_price_decimals(),
		);
	}

	/**
	 * The shop's own country with its regions, for address forms. WooCommerce's codes, so delivery and tax by region work with them.
	 *
	 * @return array|null Null without WooCommerce.
	 */
	public static function country() {
		if ( ! function_exists( 'WC' ) ) {
			return null;
		}
		$code   = WC()->countries->get_base_country();
		$states = array();
		foreach ( (array) WC()->countries->get_states( $code ) as $state => $name ) {
			if ( is_string( $name ) ) {
				$states[] = array(
					'code' => (string) $state,
					'name' => Content::plain( $name ),
				);
			}
		}
		return array(
			'code'   => $code,
			'name'   => Content::plain( WC()->countries->countries[ $code ] ?? $code ),
			'states' => $states,
		);
	}

	/**
	 * What delivery inside the shop's own country costs, from WooCommerce > Settings > Shipping: the first flat rate,
	 * and the order value from which it is free.
	 *
	 * @return array|null Null when WooCommerce has no fixed price for it.
	 */
	public static function delivery() {
		if ( ! function_exists( 'WC' ) || ! wc_shipping_enabled() ) {
			return null;
		}

		$zone      = \WC_Shipping_Zones::get_zone_matching_package(
			array(
				'destination' => array(
					'country'  => WC()->countries->get_base_country(),
					'state'    => WC()->countries->get_base_state(),
					'postcode' => WC()->countries->get_base_postcode(),
				),
			)
		);
		$price     = null;
		$free_from = null;
		foreach ( $zone->get_shipping_methods( true ) as $method ) {
			if ( 'flat_rate' === $method->id && null === $price ) {
				// A flat rate can also be a sum, such as "10 * [qty]". That is no fixed price.
				$cost  = str_replace( ',', '.', trim( (string) $method->cost ) );
				$price = is_numeric( $cost ) ? (float) $cost : null;
			}
			if ( 'free_shipping' === $method->id && in_array( $method->requires, array( '', 'min_amount', 'either' ), true ) ) {
				$minimum   = '' === $method->requires ? 0.0 : (float) $method->min_amount;
				$free_from = null === $free_from ? $minimum : min( $free_from, $minimum );
			}
		}

		if ( 0.0 === $free_from ) {
			$price = 0.0;
		}
		return null === $price ? null : array(
			'price'     => $price,
			'free_from' => $free_from,
		);
	}

	/**
	 * The ways to pay that are switched on, in WooCommerce's order. WooCommerce itself shows the description at checkout,
	 * and the instructions once the order is placed.
	 *
	 * @return array
	 */
	public static function payment_methods() {
		if ( ! function_exists( 'WC' ) ) {
			return array();
		}

		$methods = array();
		foreach ( WC()->payment_gateways()->payment_gateways() as $gateway ) {
			if ( 'yes' === $gateway->enabled ) {
				$methods[] = array(
					'id'           => $gateway->id,
					'title'        => wp_strip_all_tags( $gateway->get_title() ),
					'description'  => self::as_html( $gateway->get_description() ),
					'instructions' => self::as_html( $gateway->get_option( 'instructions' ) ),
					'accounts'     => 'bacs' === $gateway->id ? self::bank_accounts() : array(),
				);
			}
		}
		return $methods;
	}

	/**
	 * A text as WooCommerce's own checkout shows it: with its line breaks and links, but without scripts.
	 *
	 * @param string $text Text from a payment method's settings.
	 * @return string
	 */
	private static function as_html( $text ) {
		return trim( wp_kses_post( wpautop( wptexturize( wp_kses_post( (string) $text ) ) ) ) );
	}

	/**
	 * The bank accounts entered under WooCommerce > Settings > Payments > Direct bank transfer. A field that is not filled
	 * in is an empty text.
	 *
	 * @return array
	 */
	public static function bank_accounts() {
		$accounts = array();
		foreach ( (array) get_option( 'woocommerce_bacs_accounts', array() ) as $saved ) {
			$account = array();
			foreach ( self::ACCOUNT_FIELDS as $field ) {
				$account[ $field ] = is_array( $saved ) ? trim( wp_strip_all_tags( (string) ( $saved[ $field ] ?? '' ) ) ) : '';
			}
			if ( '' !== implode( '', $account ) ) {
				$accounts[] = $account;
			}
		}
		return $accounts;
	}
}
