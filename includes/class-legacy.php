<?php
/**
 * The move from the plugins this one replaces: Headless WP API Pro, Headless Lock Pro and contact-form.
 *
 * @package Headless_Commerce_Kit
 */

namespace HeadlessCommerceKit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Finds the older plugins, imports their settings, and says when they can be switched off.
 */
class Legacy {

	/**
	 * Names of the replaced plugins, as their headers give them.
	 */
	const PLUGIN_NAMES = array(
		'Headless WP API Pro',
		'WooCommerce CORS & Reset Password API',
		'Headless Lock Pro',
		'contact-form',
	);

	/**
	 * Hooks the admin notice.
	 */
	public static function init() {
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
	}

	/**
	 * Whether an older plugin that is still active already does a module's work.
	 *
	 * @param string $module Module name.
	 * @return bool
	 */
	public static function handles( $module ) {
		switch ( $module ) {
			case 'cors':
			case 'jwt_login':
			case 'password_reset':
			case 'newsletter':
				return defined( 'WC_HEADLESS_API_VERSION' );
			case 'lock':
				return defined( 'HEADLESS_LOCK_VERSION' );
			default:
				return false;
		}
	}

	/**
	 * Lists the replaced plugins that are still active, where an administrator would act on it.
	 */
	public static function notice() {
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->id, array( 'plugins', Admin_Page::SCREEN ), true ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$active = array();
		foreach ( get_plugins() as $file => $plugin ) {
			if ( in_array( html_entity_decode( $plugin['Name'], ENT_QUOTES ), self::PLUGIN_NAMES, true ) && is_plugin_active( $file ) ) {
				$active[] = html_entity_decode( $plugin['Name'], ENT_QUOTES );
			}
		}
		if ( ! $active ) {
			return;
		}

		printf(
			'<div class="notice notice-warning"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: %s: plugin names */
					__( 'Headless Commerce Kit replaces these active plugins: %s. Check its settings, then deactivate them. Until then they keep doing their part.', 'headless-commerce-kit' ),
					implode( ', ', $active )
				)
			)
		);
	}

	/**
	 * First settings of this plugin, filled from the older plugins where they left any.
	 *
	 * @return array
	 */
	public static function import() {
		$settings = Settings::defaults();
		$lock     = get_option( 'headless_lock_settings' );

		if ( is_array( $lock ) ) {
			foreach ( $lock as $key => $value ) {
				if ( isset( Settings::FLAGS[ $key ] ) ) {
					$settings[ $key ] = empty( $value ) && ! in_array( $key, Settings::SECURITY, true ) ? 0 : 1;
				} elseif ( isset( $settings[ $key ] ) ) {
					$settings[ $key ] = $value;
				}
			}
			$settings['frontend_url'] = $lock['redirect_url'] ?? '';
		}
		if ( self::handles( 'lock' ) ) {
			$settings['lock'] = 1;
		}

		if ( class_exists( '\Headless_WP_CORS_Handler' ) ) {
			$settings['allowed_origins'] = \Headless_WP_CORS_Handler::get_allowed_origins();
		}
		if ( self::handles( 'newsletter' ) ) {
			$settings['newsletter'] = 1;
		}
		self::import_subscribers();

		if ( Contact::table_exists() ) {
			$settings['contact'] = 1;
		}

		return Settings::sanitize( $settings );
	}

	/**
	 * Adds subscribers that one variant of Headless WP API Pro kept as posts to the list. The posts stay.
	 */
	private static function import_subscribers() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- runs once, for a post type nothing registers any more.
		$emails = $wpdb->get_col(
			"SELECT DISTINCT m.meta_value FROM {$wpdb->postmeta} m
			INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id
			WHERE p.post_type = 'hwp_newsletter_sub' AND p.post_status = 'publish' AND m.meta_key = '_subscriber_email'"
		);

		foreach ( array_filter( $emails, 'is_email' ) as $email ) {
			Newsletter::store( $email );
		}
	}
}
