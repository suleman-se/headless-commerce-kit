<?php
/**
 * Tells the storefront when a product category changes, so its cached pages refresh.
 * WooCommerce has webhooks for products, but none for categories.
 *
 * @package Headless_Commerce_Kit
 */

namespace HeadlessCommerceKit;

use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sends category changes in the shape of a WooCommerce webhook.
 */
class Category_Webhooks {

	/**
	 * Slugs of categories being edited, by term id, read before the edit is saved.
	 *
	 * @var array<int, string>
	 */
	private static $old_slugs = array();

	/**
	 * Hooks the module.
	 */
	public static function init() {
		add_action( 'edit_terms', array( __CLASS__, 'remember_old_slug' ), 10, 2 );
		add_action( 'created_product_cat', array( __CLASS__, 'created' ) );
		add_action( 'edited_product_cat', array( __CLASS__, 'edited' ) );
		add_action( 'delete_product_cat', array( __CLASS__, 'deleted' ), 10, 3 );
		foreach ( array( 'added_term_meta', 'updated_term_meta', 'deleted_term_meta' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'picture_changed' ), 10, 3 );
		}
	}

	/**
	 * Remembers a category's slug before an edit, so a renamed slug's old page is refreshed too.
	 *
	 * @param int    $term_id  Term being edited.
	 * @param string $taxonomy Its taxonomy.
	 */
	public static function remember_old_slug( $term_id, $taxonomy ) {
		$term = 'product_cat' === $taxonomy ? get_term( $term_id, 'product_cat' ) : null;
		if ( $term instanceof WP_Term ) {
			self::$old_slugs[ $term->term_id ] = $term->slug;
		}
	}

	/**
	 * Sends `created` for a new category.
	 *
	 * @param int $term_id New term.
	 */
	public static function created( $term_id ) {
		$term = get_term( $term_id, 'product_cat' );
		if ( $term instanceof WP_Term ) {
			self::send( 'created', $term );
		}
	}

	/**
	 * Sends `updated` for an edited category, and `deleted` for its old slug when that changed.
	 *
	 * @param int $term_id Edited term.
	 */
	public static function edited( $term_id ) {
		$term = get_term( $term_id, 'product_cat' );
		if ( ! $term instanceof WP_Term ) {
			return;
		}

		self::send( 'updated', $term );

		$old_slug = self::$old_slugs[ $term->term_id ] ?? '';
		unset( self::$old_slugs[ $term->term_id ] );
		if ( $old_slug && $old_slug !== $term->slug ) {
			$old       = clone $term;
			$old->slug = $old_slug;
			self::send( 'deleted', $old );
		}
	}

	/**
	 * Sends `updated` when only a category's picture changed, such as by an app.
	 *
	 * @param int|int[] $meta_id Id of the field.
	 * @param int       $term_id Its term.
	 * @param string    $key     Its name.
	 */
	public static function picture_changed( $meta_id, $term_id, $key ) {
		// While a category is being saved, edited() sends the message: here it still has its old name.
		if ( 'thumbnail_id' !== $key || isset( self::$old_slugs[ $term_id ] ) ) {
			return;
		}
		$term = get_term( $term_id, 'product_cat' );
		if ( $term instanceof WP_Term ) {
			self::send( 'updated', $term );
		}
	}

	/**
	 * Sends `deleted`. The term is gone by now, so it reads the copy WordPress passes.
	 *
	 * @param int     $term_id      Deleted term.
	 * @param int     $tt_id        Its term-taxonomy id.
	 * @param WP_Term $deleted_term Copy of the term as it was.
	 */
	public static function deleted( $term_id, $tt_id, $deleted_term ) {
		if ( $deleted_term instanceof WP_Term ) {
			self::send( 'deleted', $deleted_term );
		}
	}

	/**
	 * Tells the storefront about a change, when everything about it is saved.
	 *
	 * @param string  $action created, updated or deleted.
	 * @param WP_Term $term   The category.
	 */
	private static function send( $action, $term ) {
		Webhook::send_later(
			'product_category.' . $action,
			array(
				'id'          => $term->term_id,
				'name'        => $term->name,
				'slug'        => $term->slug,
				'parent'      => $term->parent,
				'description' => $term->description,
				'count'       => $term->count,
			)
		);
	}
}
