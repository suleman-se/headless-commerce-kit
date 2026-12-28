<?php
/**
 * What the shop writes and chooses itself, for GET /wp-json/hck/v1/shop: name, logo, menus, home page and texts.
 *
 * @package Headless_Commerce_Kit
 */

namespace HeadlessCommerceKit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Comes from WordPress itself where it has a place for it: name, tagline, icon, menus and pages. The rest are settings
 * of this plugin. Pages are read with WordPress's own API, /wp/v2/pages.
 */
class Content {

	const MENUS = array(
		'header' => 'hck-header',
		'footer' => 'hck-footer',
	);

	/**
	 * Hooks the module.
	 */
	public static function init() {
		add_action( 'after_setup_theme', array( __CLASS__, 'add_menu_places' ) );
		add_action( 'init', array( __CLASS__, 'add_page_summary' ) );

		// Menus and the home page have the names, addresses and order of categories.
		foreach ( array( 'wp_update_nav_menu', 'wp_update_nav_menu_item', 'wp_delete_nav_menu', 'switch_theme', 'edited_product_cat', 'delete_product_cat', 'woocommerce_attribute_updated', 'woocommerce_attribute_deleted' ) as $hook ) {
			add_action( $hook, array( Shop::class, 'changed' ), 10, 0 );
		}
		foreach ( array( 'edit_attachment', 'delete_attachment' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'picture_changed' ) );
		}
		foreach ( array( 'created_term', 'edited_term', 'delete_term', 'woocommerce_after_set_term_order' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'term_changed' ), 10, 3 );
		}
		add_action( 'transition_post_status', array( __CLASS__, 'status_changed' ), 10, 3 );
		add_action( 'post_updated', array( __CLASS__, 'post_changed' ), 10, 3 );
		add_action( 'deleted_post', array( __CLASS__, 'post_deleted' ), 10, 2 );
	}

	/**
	 * Adds two places under Appearance > Menus. That screen is there with every theme once a plugin adds a place.
	 */
	public static function add_menu_places() {
		register_nav_menus(
			array(
				self::MENUS['header'] => __( 'Storefront: top of every page', 'headless-commerce-kit' ),
				self::MENUS['footer'] => __( 'Storefront: bottom of every page', 'headless-commerce-kit' ),
			)
		);
	}

	/**
	 * Gives pages the "Excerpt" field that posts have. Storefronts can use it as the text for search engines.
	 */
	public static function add_page_summary() {
		add_post_type_support( 'page', 'excerpt' );
	}

	/**
	 * Tells the storefront when a page appears, changes or disappears.
	 *
	 * @param string   $after  Status now.
	 * @param string   $before Status before.
	 * @param \WP_Post $post   The post.
	 */
	public static function status_changed( $after, $before, $post ) {
		if ( ! in_array( 'publish', array( $after, $before ), true ) ) {
			return;
		}
		// The trash gives a page another slug. post_changed() tells about the one it had.
		if ( 'page' === $post->post_type && 'trash' !== $after ) {
			self::send_page( $post );
		}
		if ( $after !== $before ) {
			self::menu_changed( $post->ID );
		}
	}

	/**
	 * Tells the storefront about the old address of a page that has a new one, and about a new name in the menus.
	 *
	 * @param int      $id     Id.
	 * @param \WP_Post $after  The post now.
	 * @param \WP_Post $before The post before.
	 */
	public static function post_changed( $id, $after, $before ) {
		$moved = $after->post_name !== $before->post_name;
		if ( $moved && 'page' === $before->post_type && 'publish' === $before->post_status ) {
			self::send_page( $before );
		}
		if ( $moved || $after->post_title !== $before->post_title ) {
			self::menu_changed( $id );
		}
	}

	/**
	 * Tells the storefront to read the shop's details again, when a page or product is in a menu or is one of WooCommerce's pages.
	 *
	 * @param int $id Its id.
	 */
	private static function menu_changed( $id ) {
		if ( in_array( (int) $id, self::shop_pages(), true ) || wp_get_associated_nav_menu_items( $id ) ) {
			Shop::changed();
		}
	}

	/**
	 * Tells the storefront when one of the shop's own pictures changes, such as the description of its logo.
	 *
	 * @param int $id The picture.
	 */
	public static function picture_changed( $id ) {
		$pictures   = wp_list_pluck( Settings::get( 'home_slides' ), 'image' );
		$pictures[] = Settings::get( 'shop_logo' );
		$pictures[] = Settings::get( 'shop_share_image' );
		$pictures[] = get_theme_mod( 'custom_logo' );
		foreach ( array( 'site_logo', 'site_icon', 'woocommerce_placeholder_image' ) as $option ) {
			$pictures[] = get_option( $option );
		}
		if ( in_array( (int) $id, array_map( 'intval', $pictures ), true ) ) {
			Shop::changed();
		}
	}

	/**
	 * Tells the storefront when a choice of an attribute changes, such as the name of a colour, or the order of the choices or
	 * the categories.
	 *
	 * @param int|\WP_Term $term     The term.
	 * @param int          $ignored  Its other id, or its place.
	 * @param string       $taxonomy Its taxonomy.
	 */
	public static function term_changed( $term, $ignored, $taxonomy ) {
		if ( 'product_cat' === $taxonomy && doing_action( 'woocommerce_after_set_term_order' ) ) {
			Shop::changed();
		} elseif ( function_exists( 'taxonomy_is_product_attribute' ) && taxonomy_is_product_attribute( $taxonomy ) ) {
			Webhook::send_later(
				'product_attribute.updated',
				array(
					'id'   => wc_attribute_taxonomy_id_by_name( $taxonomy ),
					'slug' => preg_replace( '/^pa_/', '', $taxonomy ),
				)
			);
		}
	}

	/**
	 * Tells the storefront when a page is deleted without going to the trash first, or an entry is taken off a menu.
	 *
	 * @param int      $id   Id.
	 * @param \WP_Post $post The post as it was.
	 */
	public static function post_deleted( $id, $post ) {
		if ( 'page' === $post->post_type && 'publish' === $post->post_status ) {
			self::send_page( $post );
		} elseif ( 'nav_menu_item' === $post->post_type ) {
			Shop::changed();
		}
	}

	/**
	 * Sends the webhook about a page.
	 *
	 * @param \WP_Post $post The page.
	 */
	private static function send_page( $post ) {
		Webhook::send_later(
			'page.updated',
			array(
				'id'   => $post->ID,
				'slug' => $post->post_name,
			)
		);
	}

	/**
	 * Everything. What is not filled in is an empty text or list, or null.
	 *
	 * @return array
	 */
	public static function all() {
		$logo = 0;
		foreach ( array( Settings::get( 'shop_logo' ), get_option( 'site_logo' ), get_theme_mod( 'custom_logo' ) ) as $id ) {
			$logo = $logo ? $logo : (int) $id;
		}

		return array(
			'tagline'     => self::plain( get_option( 'blogdescription' ) ),
			'logo'        => self::image( $logo ),
			'icon'        => (string) get_site_icon_url( 192 ),
			'share_image' => self::image( Settings::get( 'shop_share_image' ) ),
			'menus'       => array_map( array( __CLASS__, 'menu' ), self::MENUS ),
			'shop_pages'  => array_values( array_filter( array_map( array( __CLASS__, 'slug' ), self::shop_pages() ) ) ),
			'home'        => self::home(),
			'filters'     => array_values( array_intersect_key( wp_list_pluck( self::attributes(), 'attribute_name', 'attribute_id' ), array_flip( Settings::get( 'filters' ) ) ) ),
			'texts'       => array(
				'footer'             => Settings::get( 'footer_text' ),
				'footer_note'        => Settings::get( 'footer_note' ),
				'newsletter_heading' => Settings::get( 'newsletter_heading' ),
				'newsletter_text'    => Settings::get( 'newsletter_text' ),
				'product_note'       => Settings::get( 'product_note' ),
			),
		);
	}

	/**
	 * The home page.
	 *
	 * @return array
	 */
	private static function home() {
		$slides = array();
		foreach ( Settings::get( 'home_slides' ) as $slide ) {
			$image = self::image( $slide['image'] );
			if ( $image ) {
				$slides[] = array( 'image' => $image ) + $slide;
			}
		}

		return array(
			'heading'    => Settings::get( 'home_heading' ),
			'subheading' => Settings::get( 'home_subheading' ),
			'text'       => Settings::get( 'home_text' ),
			'button'     => array(
				'label' => Settings::get( 'home_button' ),
				'link'  => Settings::get( 'home_button_link' ),
			),
			'slides'     => $slides,
			'categories' => array(
				'heading' => Settings::get( 'home_categories_heading' ),
				'text'    => Settings::get( 'home_categories_text' ),
				'slugs'   => wp_list_pluck( self::categories( Settings::get( 'home_categories' ) ), 'slug' ),
			),
			'products'   => array(
				'heading' => Settings::get( 'home_products_heading' ),
				'text'    => Settings::get( 'home_products_text' ),
				'show'    => Settings::get( 'home_products' ),
				'count'   => Settings::number( 'home_products_count' ),
			),
			'seo'        => array(
				'title' => Settings::get( 'home_seo_title' ),
				'text'  => Settings::get( 'home_seo_text' ),
			),
		);
	}

	/**
	 * Product categories, in the order the shop gave them in WooCommerce.
	 *
	 * @param array|null $ids Only these. Null for all.
	 * @return \WP_Term[]
	 */
	public static function categories( $ids = null ) {
		if ( ! taxonomy_exists( 'product_cat' ) || array() === $ids ) {
			return array();
		}
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'include'    => (array) $ids,
				'hide_empty' => false,
			)
		);
		return is_array( $terms ) ? $terms : array();
	}

	/**
	 * The attributes under Products > Attributes, such as colour and size.
	 *
	 * @return object[]
	 */
	public static function attributes() {
		return function_exists( 'wc_get_attribute_taxonomies' ) ? wc_get_attribute_taxonomies() : array();
	}

	/**
	 * A picture of the media library. The address is that of the largest size WordPress keeps.
	 *
	 * @param int $id Attachment.
	 * @return array|null Null when there is none.
	 */
	private static function image( $id ) {
		$image = $id ? wp_get_attachment_image_src( (int) $id, 'full' ) : false;
		return $image ? array(
			'url'    => $image[0],
			'width'  => $image[1],
			'height' => $image[2],
			'alt'    => self::plain( get_post_meta( (int) $id, '_wp_attachment_image_alt', true ) ),
		) : null;
	}

	/**
	 * A menu.
	 *
	 * @param string $place Where it is shown.
	 * @return array Empty when no menu is chosen for that place.
	 */
	private static function menu( $place ) {
		$menus = get_nav_menu_locations();
		$items = empty( $menus[ $place ] ) ? false : wp_get_nav_menu_items( $menus[ $place ] );
		return $items ? self::links( $items, 0 ) : array();
	}

	/**
	 * A menu's links on one level, each with those below it.
	 *
	 * @param \WP_Post[] $items All of the menu's items.
	 * @param int        $above Item the links are below. 0 for the top.
	 * @return array
	 */
	private static function links( $items, $above ) {
		$links = array();
		foreach ( $items as $item ) {
			$target = (int) $item->menu_item_parent === $above ? self::target( $item ) : null;
			if ( $target ) {
				$links[] = array( 'label' => self::plain( $item->title ) ) + $target + array(
					'new_tab' => '_blank' === $item->target,
					'items'   => self::links( $items, (int) $item->ID ),
				);
			}
		}
		return $links;
	}

	/**
	 * What a menu item leads to. A storefront has its own addresses for pages, products and categories, so it gets the kind and
	 * the slug. `url` is for everything else; without a host when it is on this site.
	 *
	 * @param \WP_Post $item Menu item.
	 * @return array|null Null for a page or product that visitors cannot see.
	 */
	private static function target( $item ) {
		$type = 'link';
		$slug = '';

		if ( 'post_type' === $item->type ) {
			$post = get_post( (int) $item->object_id );
			if ( ! $post || 'publish' !== $post->post_status ) {
				return null;
			}
			if ( in_array( $post->post_type, array( 'page', 'product' ), true ) ) {
				$shop_page = array_search( $post->ID, self::shop_pages(), true );
				$type      = $shop_page ? $shop_page : $post->post_type;
				$slug      = $post->post_name;
			}
		} elseif ( 'taxonomy' === $item->type && 'product_cat' === $item->object ) {
			$term = get_term( (int) $item->object_id, 'product_cat' );
			if ( ! $term instanceof \WP_Term ) {
				return null;
			}
			$type = 'category';
			$slug = $term->slug;
		} elseif ( 'post_type_archive' === $item->type && 'product' === $item->object ) {
			$type = 'shop';
		}

		$url  = (string) $item->url;
		$home = untrailingslashit( home_url() );
		if ( $url === $home || 0 === strpos( $url, $home . '/' ) ) {
			$url = '/' . ltrim( substr( $url, strlen( $home ) ), '/' );
		}
		return array(
			'type' => $type,
			'slug' => $slug,
			'url'  => 'link' === $type ? $url : '',
		);
	}

	/**
	 * WooCommerce's own pages. A storefront has other ones for them.
	 *
	 * @return array Id of each, by name.
	 */
	public static function shop_pages() {
		if ( ! function_exists( 'wc_get_page_id' ) ) {
			return array();
		}
		return array(
			'shop'     => (int) wc_get_page_id( 'shop' ),
			'cart'     => (int) wc_get_page_id( 'cart' ),
			'checkout' => (int) wc_get_page_id( 'checkout' ),
			'account'  => (int) wc_get_page_id( 'myaccount' ),
		);
	}

	/**
	 * A page's slug.
	 *
	 * @param int $id Page. -1 when WooCommerce has none.
	 * @return string
	 */
	private static function slug( $id ) {
		return $id > 0 ? (string) get_post_field( 'post_name', $id ) : '';
	}

	/**
	 * A text without tags, and with signs such as "&" as they are.
	 *
	 * @param string $text Text from WordPress.
	 * @return string
	 */
	public static function plain( $text ) {
		return trim( html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	}
}
