<?php
/**
 * Sets up WooCommerce's own product webhooks from this plugin's settings.
 *
 * @package Headless_Commerce_Kit
 */

namespace HeadlessCommerceKit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps three webhooks in WooCommerce in step with the webhook URL and secret.
 */
class Product_Webhooks {

	/**
	 * Ids of the webhooks, by topic.
	 */
	const OPTION = 'hck_product_webhooks';

	const TOPICS = array( 'product.created', 'product.updated', 'product.deleted' );

	/**
	 * Runs when a product appears in the shop or leaves it, because its status changed.
	 */
	const STATUS_HOOK = 'hck_product_status_changed';

	/**
	 * Hooks the module.
	 */
	public static function init() {
		add_action( 'add_option_' . Settings::OPTION, array( __CLASS__, 'sync' ), 10, 0 );
		add_action( 'update_option_' . Settings::OPTION, array( __CLASS__, 'sync' ), 10, 0 );
		add_filter( 'woocommerce_webhook_topic_hooks', array( __CLASS__, 'add_status_hook' ) );
		add_action( 'transition_post_status', array( __CLASS__, 'status_changed' ), 10, 3 );
	}

	/**
	 * Makes WooCommerce send `product.updated` for a new status too. By itself it only does so when a product is saved, and
	 * WordPress publishes a scheduled one without saving it.
	 *
	 * @param array $hooks Hooks by topic.
	 * @return array
	 */
	public static function add_status_hook( $hooks ) {
		$hooks['product.updated'][] = self::STATUS_HOOK;
		return $hooks;
	}

	/**
	 * Runs the hook. For new products and the trash WooCommerce has topics of its own.
	 *
	 * @param string   $after  Status now.
	 * @param string   $before Status before.
	 * @param \WP_Post $post   The post.
	 */
	public static function status_changed( $after, $before, $post ) {
		if ( 'product' !== $post->post_type || $after === $before || ! in_array( 'publish', array( $after, $before ), true ) ) {
			return;
		}
		if ( ! array_intersect( array( 'new', 'auto-draft', 'trash' ), array( $after, $before ) ) ) {
			do_action( self::STATUS_HOOK, $post->ID ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Starts with "hck_".
		}
	}

	/**
	 * Creates or updates the webhooks, or pauses them when they are switched off.
	 */
	public static function sync() {
		if ( ! function_exists( 'wc_get_webhook' ) ) {
			return;
		}

		$wanted = Settings::is_on( 'product_webhooks' ) && Webhook::is_configured();
		$ids    = (array) get_option( self::OPTION, array() );

		foreach ( self::TOPICS as $topic ) {
			$webhook = empty( $ids[ $topic ] ) ? null : wc_get_webhook( $ids[ $topic ] );

			if ( ! $wanted ) {
				if ( $webhook && 'active' === $webhook->get_status() ) {
					$webhook->set_status( 'paused' );
					$webhook->save();
				}
				continue;
			}

			$webhook = $webhook ?? self::find( $topic );
			if ( ! $webhook ) {
				$webhook = new \WC_Webhook();
				/* translators: %s: topic, such as product.updated */
				$webhook->set_name( sprintf( __( 'Storefront: %s', 'headless-commerce-kit' ), $topic ) );
				$webhook->set_topic( $topic );
			}
			if ( ! $webhook->get_user_id() ) {
				// The payload is what this user may read.
				$webhook->set_user_id( self::administrator() );
			}
			$webhook->set_api_version( 'wp_api_v3' );
			$webhook->set_delivery_url( Settings::get( 'webhook_url' ) );
			$webhook->set_secret( Settings::webhook_secret() );
			$webhook->set_status( 'active' );
			if ( $webhook->get_changes() ) {
				$webhook->set_failure_count( 0 );
				$webhook->save();
			}
			$ids[ $topic ] = $webhook->get_id();
		}

		update_option( self::OPTION, $ids, false );
	}

	/**
	 * How many of the webhooks are switched on in WooCommerce.
	 *
	 * @return int
	 */
	public static function active() {
		$active = 0;
		foreach ( (array) get_option( self::OPTION, array() ) as $id ) {
			$webhook = function_exists( 'wc_get_webhook' ) ? wc_get_webhook( $id ) : null;
			$active += $webhook && 'active' === $webhook->get_status() ? 1 : 0;
		}
		return $active;
	}

	/**
	 * A webhook somebody already made by hand for the same topic and address.
	 *
	 * @param string $topic Topic.
	 * @return \WC_Webhook|null
	 */
	private static function find( $topic ) {
		foreach ( \WC_Data_Store::load( 'webhook' )->search_webhooks( array( 'limit' => -1 ) ) as $id ) {
			$webhook = wc_get_webhook( $id );
			if ( $webhook && $topic === $webhook->get_topic() && untrailingslashit( Settings::get( 'webhook_url' ) ) === untrailingslashit( $webhook->get_delivery_url() ) ) {
				return $webhook;
			}
		}
		return null;
	}

	/**
	 * The administrator who is saving, or any other when nobody is signed in (WP-CLI).
	 *
	 * @return int
	 */
	private static function administrator() {
		if ( get_current_user_id() ) {
			return get_current_user_id();
		}
		$ids = get_users(
			array(
				'role'   => 'administrator',
				'number' => 1,
				'fields' => 'ID',
			)
		);
		return (int) ( $ids[0] ?? 0 );
	}
}
