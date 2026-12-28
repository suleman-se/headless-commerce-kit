<?php
/**
 * The plugin's settings: defaults, reading, and cleaning what the settings page submits.
 *
 * @package Headless_Commerce_Kit
 */

namespace HeadlessCommerceKit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings, kept in one option.
 */
class Settings {

	const OPTION = 'hck_settings';

	/**
	 * Settings that are on or off, with the value a new install starts with. Endpoints that store
	 * data from visitors, and the backend-only mode, start off.
	 */
	const FLAGS = array(
		// Modules.
		'cors'                   => 1,
		'jwt_login'              => 1,
		'signup'                 => 1,
		'password_reset'         => 1,
		'wishlist'               => 1,
		'newsletter'             => 0,
		'contact'                => 0,
		'category_webhooks'      => 1,
		'product_webhooks'       => 1,
		'shop_details'           => 1,
		'lock'                   => 0,
		// Works only while this site's own address is a local one.
		'dev_mode'               => 0,
		'welcome_email'          => 1,
		// Protection of the endpoints above.
		'require_storefront_key' => 1,
		'customers_only'         => 1,
		// Options of the backend-only mode.
		'redirect_enabled'       => 0,
		'show_api_url'           => 1,
		'show_admin_link'        => 1,
		'disable_xmlrpc'         => 1,
		'remove_wp_version'      => 1,
		'disable_feeds'          => 1,
		'disable_file_editor'    => 1,
		'add_security_headers'   => 1,
		'limit_rest_api'         => 1,
		'remove_head_tags'       => 1,
		'disable_emojis'         => 1,
		'disable_embeds'         => 1,
		'disable_dashicons'      => 1,
		'remove_query_strings'   => 1,
		'limit_post_revisions'   => 0,
		'disable_heartbeat'      => 0,
	);

	/**
	 * Security options. The import from older plugins does not carry an "off" over.
	 */
	const SECURITY = array( 'disable_xmlrpc', 'remove_wp_version', 'disable_feeds', 'disable_file_editor', 'add_security_headers', 'limit_rest_api' );

	/**
	 * Numbers: starting value, lowest, highest.
	 */
	const NUMBERS = array(
		'login_attempts'         => array( 5, 1, 50 ),
		'visitor_login_attempts' => array( 50, 5, 1000 ),
		'login_lock_minutes'     => array( 15, 1, 1440 ),
		'token_days'             => array( 7, 1, 365 ),
		'reset_per_hour'         => array( 3, 1, 20 ),
		'min_password'           => array( 8, 8, 64 ),
		// WooCommerce's API gives a storefront 100 products at a time.
		'wishlist_size'          => array( 100, 1, 100 ),
		'contact_per_hour'       => array( 5, 1, 100 ),
		'visitor_per_hour'       => array( 20, 1, 1000 ),
		'home_products_count'    => array( 4, 1, 24 ),
		'post_revisions_limit'   => array( 5, 1, 50 ),
	);

	/**
	 * The shortest webhook secret an administrator may type. Shorter ones can be guessed.
	 */
	const SHORTEST_SECRET = 16;

	/**
	 * Web addresses. They start empty, like the texts below: an empty text means the plugin's own.
	 */
	const URLS = array( 'frontend_url', 'password_reset_url', 'webhook_url', 'shop_facebook', 'shop_instagram', 'shop_tiktok', 'shop_youtube', 'shop_x' );

	const EMAILS = array( 'contact_email', 'shop_email' );

	/**
	 * Paths of the storefront's pages for one product, category or text page, each with a placeholder.
	 */
	const PATHS = array( 'product_page', 'category_page', 'text_page' );

	/**
	 * Lists of ids, ticked on the settings page: product categories and product attributes.
	 */
	const IDS = array( 'home_categories', 'filters' );

	/**
	 * Pictures of the media library, by id.
	 */
	const IMAGES = array( 'shop_logo', 'shop_share_image' );

	/**
	 * Settings with a few possible values. The first is the starting one.
	 */
	const CHOICES = array(
		'home_products' => array( 'newest', 'featured', 'sale', 'popular', 'none' ),
	);

	/**
	 * The most pictures in the home page's slide show. Hardly anyone looks at more.
	 */
	const MOST_SLIDES = 10;

	/**
	 * Texts of one line.
	 */
	const LINES = array( 'custom_message_title', 'custom_message_heading', 'welcome_subject', 'reset_subject', 'shop_phone', 'bank_coupon', 'home_heading', 'home_subheading', 'home_button', 'home_categories_heading', 'home_products_heading', 'home_seo_title', 'newsletter_heading', 'footer_note' );

	/**
	 * Texts of several lines.
	 */
	const TEXTS = array( 'custom_message_description', 'welcome_message', 'reset_message', 'shop_address', 'shop_hours', 'home_text', 'home_categories_text', 'home_products_text', 'home_seo_text', 'newsletter_text', 'footer_text', 'product_note' );

	/**
	 * Every setting with its starting value.
	 *
	 * @return array
	 */
	public static function defaults() {
		$empty = array_merge( self::URLS, self::EMAILS, self::PATHS, self::LINES, self::TEXTS, array( 'webhook_secret', 'shop_whatsapp', 'home_button_link' ) );
		$lists = array_merge( array( 'allowed_origins', 'home_slides' ), self::IDS );

		return self::FLAGS + array_map( 'current', self::NUMBERS + self::CHOICES ) + array_fill_keys( $empty, '' ) + array_fill_keys( self::IMAGES, 0 ) + array_fill_keys( $lists, array() );
	}

	/**
	 * All settings.
	 *
	 * @return array
	 */
	public static function all() {
		$saved = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
	}

	/**
	 * One setting.
	 *
	 * @param string $key Setting name.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return $all[ $key ] ?? null;
	}

	/**
	 * Whether an on/off setting is on.
	 *
	 * @param string $key Setting name.
	 * @return bool
	 */
	public static function is_on( $key ) {
		return ! empty( self::get( $key ) );
	}

	/**
	 * A number, kept within its limits.
	 *
	 * @param string $key Setting name.
	 * @return int
	 */
	public static function number( $key ) {
		list( , $lowest, $highest ) = self::NUMBERS[ $key ];
		return min( $highest, max( $lowest, (int) self::get( $key ) ) );
	}

	/**
	 * A text, or the plugin's own when the setting is empty.
	 *
	 * @param string $key      Setting name.
	 * @param string $own_text The plugin's text.
	 * @return string
	 */
	public static function text( $key, $own_text ) {
		$text = trim( (string) self::get( $key ) );
		return '' === $text ? $own_text : $text;
	}

	/**
	 * Changes some settings, and leaves the others.
	 *
	 * @param array $changes Settings to change.
	 */
	public static function change( $changes ) {
		update_option( self::OPTION, array_merge( self::all(), $changes ) );
	}

	/**
	 * Whether wp-config.php sets the webhook secret.
	 *
	 * @return bool
	 */
	public static function webhook_secret_is_in_config() {
		return defined( 'HCK_WEBHOOK_SECRET' ) && '' !== (string) HCK_WEBHOOK_SECRET;
	}

	/**
	 * The secret webhooks are signed with: HCK_WEBHOOK_SECRET in wp-config.php, else the setting. There always is one:
	 * a site without gets a random one.
	 *
	 * @return string
	 */
	public static function webhook_secret() {
		if ( self::webhook_secret_is_in_config() ) {
			return (string) HCK_WEBHOOK_SECRET;
		}

		$secret = (string) self::get( 'webhook_secret' );
		if ( '' === $secret ) {
			$secret = bin2hex( random_bytes( 32 ) );
			self::change( array( 'webhook_secret' => $secret ) );
		}
		return $secret;
	}

	/**
	 * Reduces a URL to the form browsers send in the Origin header: scheme, host, unusual port.
	 *
	 * @param string $url URL or origin.
	 * @return string The origin, or an empty string when it is not an http(s) URL.
	 */
	public static function normalize_origin( $url ) {
		$parts  = wp_parse_url( trim( (string) $url ) );
		$scheme = strtolower( $parts['scheme'] ?? '' );

		if ( empty( $parts['host'] ) || ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return '';
		}

		$origin = $scheme . '://' . strtolower( $parts['host'] );
		$usual  = 'https' === $scheme ? 443 : 80;
		if ( ! empty( $parts['port'] ) && $usual !== $parts['port'] ) {
			$origin .= ':' . $parts['port'];
		}
		return $origin;
	}

	/**
	 * Cleans submitted settings. The settings page submits one tab at a time, so a setting that is
	 * not in the input keeps its value.
	 *
	 * @param mixed $input Submitted values.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$clean = self::all();

		foreach ( array_keys( self::FLAGS ) as $key ) {
			if ( array_key_exists( $key, $input ) ) {
				$clean[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
			}
		}
		foreach ( self::NUMBERS as $key => list( , $lowest, $highest ) ) {
			// An emptied field keeps the saved number: as a 0 it would become the lowest one.
			if ( isset( $input[ $key ] ) && '' !== $input[ $key ] ) {
				$clean[ $key ] = min( $highest, max( $lowest, absint( $input[ $key ] ) ) );
			}
		}

		$cleaners = array(
			array( self::URLS, array( __CLASS__, 'sanitize_url' ) ),
			array( self::EMAILS, 'sanitize_email' ),
			array( self::LINES, 'sanitize_text_field' ),
			array( self::TEXTS, array( __CLASS__, 'sanitize_lines' ) ),
			array( array( 'home_button_link' ), array( __CLASS__, 'sanitize_link' ) ),
		);
		foreach ( $cleaners as list( $keys, $cleaner ) ) {
			foreach ( $keys as $key ) {
				if ( isset( $input[ $key ] ) && is_string( $input[ $key ] ) ) {
					$clean[ $key ] = call_user_func( $cleaner, $input[ $key ] );
				}
			}
		}

		if ( isset( $input['allowed_origins'] ) ) {
			$clean['allowed_origins'] = self::sanitize_origins( $input['allowed_origins'] );
		}
		if ( isset( $input['shop_whatsapp'] ) ) {
			$clean['shop_whatsapp'] = self::sanitize_whatsapp( $input['shop_whatsapp'], $clean['shop_whatsapp'] );
		}
		foreach ( self::PATHS as $key ) {
			if ( isset( $input[ $key ] ) ) {
				$clean[ $key ] = self::sanitize_path( $input[ $key ], $clean[ $key ] );
			}
		}
		foreach ( self::IMAGES as $key ) {
			if ( isset( $input[ $key ] ) ) {
				$clean[ $key ] = absint( $input[ $key ] );
			}
		}
		foreach ( self::CHOICES as $key => $choices ) {
			if ( isset( $input[ $key ] ) && in_array( $input[ $key ], $choices, true ) ) {
				$clean[ $key ] = $input[ $key ];
			}
		}
		// The page sends an empty text in front of a list: without it, nobody could empty one.
		foreach ( self::IDS as $key ) {
			if ( isset( $input[ $key ] ) ) {
				$clean[ $key ] = array_values( array_unique( array_filter( array_map( 'absint', (array) $input[ $key ] ) ) ) );
			}
		}
		if ( isset( $input['home_slides'] ) ) {
			$clean['home_slides'] = self::sanitize_slides( $input['home_slides'] );
		}

		// An empty field means "keep the saved one". The storefront compares the secret byte for
		// byte: only control characters are removed.
		$secret = isset( $input['webhook_secret'] ) ? trim( preg_replace( '/[\x00-\x1F\x7F]/', '', $input['webhook_secret'] ) ) : '';
		if ( strlen( $secret ) >= self::SHORTEST_SECRET ) {
			$clean['webhook_secret'] = $secret;
		} elseif ( '' !== $secret ) {
			/* translators: %d: number of characters */
			self::report( 'hck_short_secret', sprintf( __( 'Your webhook secret was not saved: it needs at least %d characters. The one from before still works.', 'headless-commerce-kit' ), self::SHORTEST_SECRET ) );
		}

		return $clean;
	}

	/**
	 * Cleans a web address.
	 *
	 * @param string $url Address.
	 * @return string
	 */
	private static function sanitize_url( $url ) {
		return esc_url_raw( trim( $url ), array( 'http', 'https' ) );
	}

	/**
	 * Cleans a WhatsApp number. Its links need the country code, so a number that starts with a
	 * single 0 would lead nowhere.
	 *
	 * @param string $number Submitted number.
	 * @param string $saved  The saved one, kept when the new one cannot work.
	 * @return string
	 */
	private static function sanitize_whatsapp( $number, $saved ) {
		$number = preg_replace( '/[^0-9+ ()-]/', '', (string) $number );
		$digits = preg_replace( '/^00/', '', preg_replace( '/\D/', '', $number ) );

		if ( '' !== $digits && ( '0' === $digits[0] || strlen( $digits ) < 8 || strlen( $digits ) > 15 ) ) {
			self::report( 'hck_invalid_whatsapp', __( 'The WhatsApp number was not saved. Write it with the country code, such as +92 300 0000000.', 'headless-commerce-kit' ) );
			return $saved;
		}
		return trim( $number );
	}

	/**
	 * Cleans a text of several lines. Browsers send other line ends than WordPress writes, which would look like a change.
	 *
	 * @param mixed $value Text.
	 * @return string
	 */
	private static function sanitize_lines( $value ) {
		return str_replace( "\r\n", "\n", sanitize_textarea_field( $value ) );
	}

	/**
	 * Cleans a link to a page of the storefront, such as /search, or to another website.
	 *
	 * @param string $link Submitted link.
	 * @return string
	 */
	private static function sanitize_link( $link ) {
		$link = trim( $link );
		if ( '' === $link || '/' === $link[0] || preg_match( '#^https?://#i', $link ) ) {
			return esc_url_raw( $link );
		}
		return esc_url_raw( '/' . $link );
	}

	/**
	 * Cleans the slide show. A slide without a picture cannot be shown, so it is not kept.
	 *
	 * @param mixed $slides Submitted slides.
	 * @return array
	 */
	private static function sanitize_slides( $slides ) {
		$clean = array();
		foreach ( array_filter( (array) $slides, 'is_array' ) as $slide ) {
			$slide = array_filter( $slide, 'is_scalar' ) + array_fill_keys( array( 'image', 'title', 'text', 'link' ), '' );
			$image = absint( $slide['image'] );
			if ( $image ) {
				$clean[] = array(
					'image' => $image,
					'title' => sanitize_text_field( $slide['title'] ),
					'text'  => sanitize_text_field( $slide['text'] ),
					'link'  => self::sanitize_link( (string) $slide['link'] ),
				);
			} elseif ( '' !== trim( $slide['title'] . $slide['text'] . $slide['link'] ) ) {
				self::report( 'hck_slide_without_picture', __( 'A slide without a picture was not saved. Choose a picture for it.', 'headless-commerce-kit' ) );
			}
		}
		return array_slice( $clean, 0, self::MOST_SLIDES );
	}

	/**
	 * Cleans the path of the storefront's pages of one kind. Without a placeholder every one would lead to the same page.
	 *
	 * @param string $path  Submitted path.
	 * @param string $saved The saved one, kept when the new one cannot work.
	 * @return string
	 */
	private static function sanitize_path( $path, $saved ) {
		$path = preg_replace( '/\s/', '', sanitize_text_field( $path ) );

		if ( '' !== $path && ( '/' !== $path[0] || ! preg_match( '/\{(id|slug)\}/', $path ) ) ) {
			/* translators: %s: the path that was not saved */
			self::report( 'hck_invalid_path', sprintf( __( 'This address was not saved: %s. Start it with a slash and put {id} or {slug} in it, such as /product/{id}.', 'headless-commerce-kit' ), $path ) );
			return $saved;
		}
		return $path;
	}

	/**
	 * Tells the administrator about something that was not saved.
	 *
	 * @param string $code    Name of the problem.
	 * @param string $message What to say.
	 */
	private static function report( $code, $message ) {
		if ( function_exists( 'add_settings_error' ) ) {
			add_settings_error( self::OPTION, $code, $message );
		}
	}

	/**
	 * Cleans the allowed origins, and tells the administrator about lines it had to drop.
	 *
	 * @param string|array $origins One origin per line, or a list.
	 * @return array
	 */
	private static function sanitize_origins( $origins ) {
		$lines   = is_array( $origins ) ? $origins : preg_split( '/[\s,]+/', (string) $origins );
		$clean   = array();
		$dropped = array();

		foreach ( array_filter( array_map( 'trim', $lines ) ) as $line ) {
			$origin = self::normalize_origin( $line );
			if ( $origin ) {
				$clean[] = $origin;
			} else {
				$dropped[] = $line;
			}
		}

		if ( $dropped ) {
			self::report(
				'hck_invalid_origins',
				sprintf(
					/* translators: %s: the lines that were ignored */
					__( 'These allowed origins were ignored because they do not start with http:// or https://: %s', 'headless-commerce-kit' ),
					implode( ', ', $dropped )
				)
			);
		}

		return array_values( array_unique( $clean ) );
	}
}
