<?php
/**
 * Backend-only mode: closes WordPress's own public pages, and hardens what stays open.
 *
 * @package Headless_Commerce_Kit
 */

namespace HeadlessCommerceKit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Closes the public pages. The REST API, admin, login, cron and AJAX keep working.
 */
class Lock {

	/**
	 * Hooks the module.
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'close_public_pages' ), 1 );
		add_filter( 'login_errors', array( __CLASS__, 'login_error' ) );

		if ( Settings::is_on( 'disable_xmlrpc' ) ) {
			add_filter( 'xmlrpc_enabled', '__return_false' );
			add_filter( 'xmlrpc_methods', array( __CLASS__, 'remove_pingbacks' ) );
			add_filter( 'wp_headers', array( __CLASS__, 'remove_pingback_header' ) );
		}
		if ( Settings::is_on( 'remove_wp_version' ) ) {
			add_filter( 'the_generator', '__return_empty_string' );
		}
		if ( Settings::is_on( 'limit_rest_api' ) ) {
			add_filter( 'rest_endpoints', array( __CLASS__, 'hide_user_endpoints' ) );
		}
		if ( Settings::is_on( 'disable_file_editor' ) && ! defined( 'DISALLOW_FILE_EDIT' ) ) {
			define( 'DISALLOW_FILE_EDIT', true );
		}
		if ( Settings::is_on( 'add_security_headers' ) ) {
			add_action( 'send_headers', array( __CLASS__, 'send_security_headers' ), 999 );
		}
		if ( Settings::is_on( 'disable_feeds' ) ) {
			foreach ( array( 'do_feed', 'do_feed_rdf', 'do_feed_rss', 'do_feed_rss2', 'do_feed_atom', 'do_feed_rss2_comments', 'do_feed_atom_comments' ) as $feed ) {
				add_action( $feed, array( __CLASS__, 'refuse_feed' ), 1 );
			}
		}

		Performance::init();
	}

	/**
	 * Sends visitors of a public page to the storefront, or shows them a 404 page.
	 */
	public static function close_public_pages() {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only compared with fixed paths.
		$path = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';

		$open = apply_filters_deprecated( 'headless_lock_whitelist_paths', array( array( '/graphql', '/wp-webhooks/' ) ), 'Headless Commerce Kit 1.0.0', 'hck_open_paths' );

		/**
		 * Filters the paths that stay public in backend-only mode, such as a payment return page.
		 *
		 * @param array $open Starts of paths, each with its leading slash.
		 */
		foreach ( (array) apply_filters( 'hck_open_paths', $open ) as $start ) {
			if ( 0 === strpos( $path, $start ) ) {
				return;
			}
		}

		$frontend = Settings::get( 'frontend_url' );
		if ( Settings::is_on( 'redirect_enabled' ) && $frontend && Settings::normalize_origin( $frontend ) !== Settings::normalize_origin( home_url() ) ) {
			// Not wp_safe_redirect(): it refuses other hosts, and would send visitors to wp-admin.
			// phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- the administrator sets this URL.
			wp_redirect( self::storefront_page( $frontend, $path ), 301 );
			exit;
		}

		self::show_closed_page();
		exit;
	}

	/**
	 * Where a visitor goes: the product, category or page they asked for, when the settings say where the storefront shows it,
	 * or the storefront's own start page.
	 *
	 * @param string $frontend Address of the storefront.
	 * @param string $path     Requested path, with its query.
	 * @return string
	 */
	private static function storefront_page( $frontend, $path ) {
		$shown = get_queried_object();
		$page  = '';
		if ( is_singular( 'product' ) && 'publish' === get_post_status( $shown ) ) {
			$page = Settings::get( 'product_page' );
		} elseif ( is_page() && 'publish' === get_post_status( $shown ) && ! in_array( $shown->ID, Content::shop_pages(), true ) ) {
			$page = Settings::get( 'text_page' );
		} elseif ( is_tax( 'product_cat' ) ) {
			$page = Settings::get( 'category_page' );
		}
		if ( ! $page ) {
			return $frontend;
		}

		$url = untrailingslashit( $frontend ) . strtr(
			$page,
			array(
				'{id}'   => get_queried_object_id(),
				'{slug}' => $shown->post_name ?? $shown->slug,
			)
		);

		// Advertisements and newsletters add to a link where the visitor came from, and WooCommerce the chosen size.
		$query = (string) wp_parse_url( $path, PHP_URL_QUERY );
		return '' === $query ? $url : $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . $query;
	}

	/**
	 * The 404 page, or its JSON form for API clients.
	 */
	private static function show_closed_page() {
		status_header( 404 );
		nocache_headers();

		if ( wp_is_json_request() ) {
			header( 'Content-Type: application/json; charset=UTF-8' );
			echo wp_json_encode(
				array(
					'error'   => 'Not Found',
					'message' => __( 'This WordPress installation is running in headless mode. Please use the REST API at /wp-json/', 'headless-commerce-kit' ),
					'code'    => 'headless_mode_active',
				)
			);
			return;
		}

		$defaults    = self::page_texts();
		$title       = Settings::get( 'custom_message_title' );
		$heading     = Settings::get( 'custom_message_heading' );
		$description = Settings::get( 'custom_message_description' );
		?>
		<!DOCTYPE html>
		<html <?php language_attributes(); ?>>
		<head>
			<meta charset="UTF-8">
			<meta name="viewport" content="width=device-width, initial-scale=1.0">
			<meta name="robots" content="noindex,nofollow">
			<title><?php echo esc_html( $title ? $title : $defaults['title'] ); ?></title>
			<style>
				body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
						display: flex; align-items: center; justify-content: center; min-height: 100vh;
						margin: 0; background: #f5f5f5; color: #333; }
				.container { text-align: center; max-width: 600px; padding: 2rem; }
				h1 { font-size: 4rem; margin: 0 0 1rem; color: #0073aa; }
				p { font-size: 1.2rem; color: #666; margin: 0.5rem 0; }
				.code { background: #fff; padding: 1rem; border-radius: 4px; margin: 1rem 0; font-family: monospace; word-break: break-all; }
				a { color: #0073aa; }
			</style>
		</head>
		<body>
			<div class="container">
				<h1>404</h1>
				<p><strong><?php echo esc_html( $heading ? $heading : $defaults['heading'] ); ?></strong></p>
				<p><?php echo esc_html( $description ? $description : $defaults['description'] ); ?></p>
				<?php if ( Settings::is_on( 'show_api_url' ) ) : ?>
					<div class="code"><?php echo esc_url( rest_url() ); ?></div>
				<?php endif; ?>
				<?php if ( Settings::is_on( 'show_admin_link' ) ) : ?>
					<p><small><a href="<?php echo esc_url( admin_url() ); ?>"><?php esc_html_e( 'WP Admin', 'headless-commerce-kit' ); ?></a></small></p>
				<?php endif; ?>
			</div>
		</body>
		</html>
		<?php
	}

	/**
	 * The 404 page's texts when the settings leave them empty.
	 *
	 * @return array
	 */
	public static function page_texts() {
		return array(
			'title'       => __( '404 - Headless Mode', 'headless-commerce-kit' ),
			'heading'     => __( 'This WordPress site is running in Headless Mode', 'headless-commerce-kit' ),
			'description' => __( 'The public frontend is disabled. Content is available via:', 'headless-commerce-kit' ),
		);
	}

	/**
	 * One message for every failed login, so it does not reveal which usernames exist.
	 *
	 * @return string
	 */
	public static function login_error() {
		return __( 'Invalid credentials. Please try again.', 'headless-commerce-kit' );
	}

	/**
	 * Removes pingbacks, which stay on when XML-RPC logins are off and are used to attack other sites.
	 * Other methods stay, because Jetpack signs its own.
	 *
	 * @param array $methods XML-RPC methods.
	 * @return array
	 */
	public static function remove_pingbacks( $methods ) {
		unset( $methods['pingback.ping'], $methods['pingback.extensions.getPingbacks'] );
		return $methods;
	}

	/**
	 * Stops advertising pingbacks.
	 *
	 * @param array $headers Response headers.
	 * @return array
	 */
	public static function remove_pingback_header( $headers ) {
		unset( $headers['X-Pingback'] );
		return $headers;
	}

	/**
	 * Hides the list of users from visitors. Signed-in editors still need it.
	 *
	 * @param array $endpoints REST endpoints.
	 * @return array
	 */
	public static function hide_user_endpoints( $endpoints ) {
		if ( ! is_user_logged_in() ) {
			unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		}
		return $endpoints;
	}

	/**
	 * Sends the security headers.
	 */
	public static function send_security_headers() {
		if ( headers_sent() ) {
			return;
		}
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		header( 'Permissions-Policy: geolocation=(), microphone=(), camera=()' );
	}

	/**
	 * Refuses a feed.
	 */
	public static function refuse_feed() {
		wp_die( esc_html__( 'Feeds are disabled in headless mode.', 'headless-commerce-kit' ), '', array( 'response' => 403 ) );
	}
}
