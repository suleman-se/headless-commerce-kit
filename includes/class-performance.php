<?php
/**
 * Switches off WordPress features a headless site does not use. Part of the backend-only mode.
 *
 * @package Headless_Commerce_Kit
 */

namespace HeadlessCommerceKit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each option in the settings switches off one feature.
 */
class Performance {

	/**
	 * Hooks what the settings ask for.
	 */
	public static function init() {
		if ( Settings::is_on( 'remove_head_tags' ) ) {
			add_action( 'init', array( __CLASS__, 'remove_head_tags' ) );
		}
		if ( Settings::is_on( 'disable_emojis' ) ) {
			add_action( 'init', array( __CLASS__, 'disable_emojis' ) );
		}
		if ( Settings::is_on( 'disable_embeds' ) ) {
			add_action( 'init', array( __CLASS__, 'disable_embeds' ), 9999 );
		}
		if ( Settings::is_on( 'disable_dashicons' ) ) {
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'disable_dashicons' ) );
		}
		if ( Settings::is_on( 'remove_query_strings' ) ) {
			add_filter( 'script_loader_src', array( __CLASS__, 'remove_version' ), 15 );
			add_filter( 'style_loader_src', array( __CLASS__, 'remove_version' ), 15 );
		}
		if ( Settings::is_on( 'limit_post_revisions' ) ) {
			add_filter( 'wp_revisions_to_keep', array( __CLASS__, 'limit_revisions' ) );
		}
		if ( Settings::is_on( 'disable_heartbeat' ) ) {
			add_action( 'init', array( __CLASS__, 'disable_heartbeat' ), 1 );
		}
	}

	/**
	 * Removes tags from the page head that only a public WordPress site needs.
	 */
	public static function remove_head_tags() {
		remove_action( 'wp_head', 'rest_output_link_wp_head', 10 );
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links', 10 );
		remove_action( 'wp_head', 'adjacent_posts_rel_link_wp_head', 10 );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		remove_action( 'wp_head', 'wp_generator' );
		remove_action( 'wp_head', 'wp_resource_hints', 2 );
	}

	/**
	 * Removes the emoji scripts and styles.
	 */
	public static function disable_emojis() {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
		add_filter( 'emoji_svg_url', '__return_false' );
		add_filter( 'tiny_mce_plugins', array( __CLASS__, 'remove_tinymce_emoji' ) );
	}

	/**
	 * Removes the emoji plugin from the classic editor.
	 *
	 * @param array $plugins TinyMCE plugins.
	 * @return array
	 */
	public static function remove_tinymce_emoji( $plugins ) {
		return array_diff( (array) $plugins, array( 'wpemoji' ) );
	}

	/**
	 * Stops this site from offering its posts as embeds, and from discovering others'.
	 */
	public static function disable_embeds() {
		remove_action( 'rest_api_init', 'wp_oembed_register_route' );
		add_filter( 'embed_oembed_discover', '__return_false' );
		remove_filter( 'oembed_dataparse', 'wp_filter_oembed_result', 10 );
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
		remove_action( 'wp_head', 'wp_oembed_add_host_js' );
	}

	/**
	 * Removes the icon font from public pages for visitors who are not signed in.
	 */
	public static function disable_dashicons() {
		if ( ! is_user_logged_in() ) {
			wp_deregister_style( 'dashicons' );
		}
	}

	/**
	 * Removes the version from a script or style URL.
	 *
	 * @param string $src URL.
	 * @return string
	 */
	public static function remove_version( $src ) {
		return $src ? remove_query_arg( 'ver', $src ) : $src;
	}

	/**
	 * Limits revisions, unless wp-config.php or another plugin already does.
	 *
	 * @param int $keep Revisions to keep, -1 for all.
	 * @return int
	 */
	public static function limit_revisions( $keep ) {
		return -1 === (int) $keep ? (int) Settings::get( 'post_revisions_limit' ) : $keep;
	}

	/**
	 * Stops the heartbeat, except in the post editor, where it guards against two people editing at once.
	 */
	public static function disable_heartbeat() {
		if ( ! in_array( $GLOBALS['pagenow'] ?? '', array( 'post.php', 'post-new.php' ), true ) ) {
			wp_deregister_script( 'heartbeat' );
		}
	}
}
