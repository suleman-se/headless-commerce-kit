<?php
/**
 * Development mode: lets a site on your own computer work over http.
 *
 * @package Headless_Commerce_Kit
 */

namespace HeadlessCommerceKit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loosens three rules that make sense only for a live site. It has no effect unless this site's own
 * address is a local one, so a database copied to a live site does not open anything there.
 */
class Dev_Mode {

	/**
	 * What $_SERVER['HTTPS'] was before pretending.
	 *
	 * @var string|null
	 */
	private static $https = null;

	/**
	 * Hooks the mode.
	 */
	public static function init() {
		if ( ! self::is_on() ) {
			return;
		}
		// WooCommerce checks API keys at priority 15, and takes them over https only.
		add_filter( 'determine_current_user', array( __CLASS__, 'pretend_https' ), 14 );
		add_filter( 'determine_current_user', array( __CLASS__, 'stop_pretending' ), 16 );
		// WordPress does not let WooCommerce's webhooks go to a port such as 3000.
		add_filter( 'http_allowed_safe_ports', array( __CLASS__, 'allow_webhook_port' ), 10, 2 );
		add_filter( 'http_request_host_is_external', array( __CLASS__, 'allow_webhook_host' ), 10, 2 );
	}

	/**
	 * Whether the mode is switched on, and this is a local site.
	 *
	 * @return bool
	 */
	public static function is_on() {
		return Settings::is_on( 'dev_mode' ) && self::site_is_local();
	}

	/**
	 * Whether this site's own address can only be reached from this computer or its network.
	 *
	 * @return bool
	 */
	public static function site_is_local() {
		$host = strtolower( trim( (string) wp_parse_url( get_option( 'home' ), PHP_URL_HOST ), '[]' ) );
		if ( '' === $host ) {
			return false;
		}
		if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
			return ! filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
		}
		// A name without a dot is localhost, or that of a container.
		return false === strpos( $host, '.' ) || 1 === preg_match( '/\.(localhost|local|test)$/', $host );
	}

	/**
	 * Makes WooCommerce check an API key as it would over https, its permissions included.
	 *
	 * @param int|false $user_id User found so far.
	 * @return int|false
	 */
	public static function pretend_https( $user_id ) {
		if ( ! is_ssl() ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- put back as it was, never used.
			self::$https      = $_SERVER['HTTPS'] ?? '';
			$_SERVER['HTTPS'] = 'on';
		}
		return $user_id;
	}

	/**
	 * Puts things back once the key was checked.
	 *
	 * @param int|false $user_id User found so far.
	 * @return int|false
	 */
	public static function stop_pretending( $user_id ) {
		if ( null !== self::$https ) {
			$_SERVER['HTTPS'] = self::$https;
			self::$https      = null;
		}
		return $user_id;
	}

	/**
	 * Adds the webhook URL's port to those WordPress may call.
	 *
	 * @param array  $ports Allowed ports.
	 * @param string $host  Host being called.
	 * @return array
	 */
	public static function allow_webhook_port( $ports, $host ) {
		$port = wp_parse_url( Settings::get( 'webhook_url' ), PHP_URL_PORT );
		if ( $port && self::is_webhook_host( $host ) ) {
			$ports[] = $port;
		}
		return $ports;
	}

	/**
	 * Lets WordPress call the webhook URL's host, though it is a local one.
	 *
	 * @param bool   $allowed Whether it may be called.
	 * @param string $host    Host being called.
	 * @return bool
	 */
	public static function allow_webhook_host( $allowed, $host ) {
		return $allowed || self::is_webhook_host( $host );
	}

	/**
	 * Whether a host is the webhook URL's.
	 *
	 * @param string $host Host.
	 * @return bool
	 */
	private static function is_webhook_host( $host ) {
		return strtolower( (string) $host ) === strtolower( (string) wp_parse_url( Settings::get( 'webhook_url' ), PHP_URL_HOST ) );
	}
}
