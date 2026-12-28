<?php
/**
 * Plugin Name: Headless Commerce Kit
 * Description: Runs WordPress and WooCommerce as the backend of a headless storefront (Next.js, React, Vue): one page to connect it, sign-up, login, password reset, wishlist, newsletter, contact form, shop details, menus and home page, product and category webhooks, and a backend-only mode.
 * Version: 1.5.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * WC requires at least: 7.4
 * WC tested up to: 11.4
 * Author: M. Suleman
 * Author URI: https://www.linkedin.com/in/m-suleman-khan/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: headless-commerce-kit
 *
 * @package Headless_Commerce_Kit
 */

namespace HeadlessCommerceKit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'HCK_VERSION', '1.5.0' );
define( 'HCK_FILE', __FILE__ );

require_once __DIR__ . '/includes/class-settings.php';
require_once __DIR__ . '/includes/class-guard.php';
require_once __DIR__ . '/includes/class-legacy.php';
require_once __DIR__ . '/includes/class-dev-mode.php';
require_once __DIR__ . '/includes/class-webhook.php';
require_once __DIR__ . '/includes/class-cors.php';
require_once __DIR__ . '/includes/class-jwt-login.php';
require_once __DIR__ . '/includes/class-signup.php';
require_once __DIR__ . '/includes/class-password-reset.php';
require_once __DIR__ . '/includes/class-wishlist.php';
require_once __DIR__ . '/includes/class-newsletter.php';
require_once __DIR__ . '/includes/class-subscribers-page.php';
require_once __DIR__ . '/includes/class-contact.php';
require_once __DIR__ . '/includes/class-content.php';
require_once __DIR__ . '/includes/class-shop.php';
require_once __DIR__ . '/includes/class-category-webhooks.php';
require_once __DIR__ . '/includes/class-product-webhooks.php';
require_once __DIR__ . '/includes/class-lock.php';
require_once __DIR__ . '/includes/class-performance.php';
require_once __DIR__ . '/includes/class-connection.php';
require_once __DIR__ . '/includes/class-admin-page.php';

/**
 * Starts every module that is switched on. A module stands aside while the older plugin it
 * replaces is still active, so both can be installed during a migration.
 */
function boot() {
	$modules = array(
		'cors'              => Cors::class,
		'jwt_login'         => Jwt_Login::class,
		'signup'            => Signup::class,
		'password_reset'    => Password_Reset::class,
		'wishlist'          => Wishlist::class,
		'newsletter'        => Newsletter::class,
		'contact'           => Contact::class,
		'shop_details'      => Shop::class,
		'category_webhooks' => Category_Webhooks::class,
		'lock'              => Lock::class,
	);

	foreach ( $modules as $module => $class ) {
		if ( Settings::is_on( $module ) && ! Legacy::handles( $module ) ) {
			$class::init();
		}
	}

	Dev_Mode::init();
	Product_Webhooks::init();

	if ( is_admin() ) {
		Admin_Page::init();
		Legacy::init();
	}
}
add_action( 'plugins_loaded', __NAMESPACE__ . '\boot' );

/**
 * First activation: creates the settings (importing those of the older plugins) and the keys.
 */
function activate() {
	if ( false === get_option( Settings::OPTION ) ) {
		add_option( Settings::OPTION, Legacy::import() );
	}
	Jwt_Login::secret();
	Guard::storefront_key();
	Settings::webhook_secret();
}
register_activation_hook( __FILE__, __NAMESPACE__ . '\activate' );

/**
 * Declares support for WooCommerce's order tables and block checkout.
 */
function declare_woocommerce_compatibility() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', HCK_FILE, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', HCK_FILE, true );
	}
}
add_action( 'before_woocommerce_init', __NAMESPACE__ . '\declare_woocommerce_compatibility' );
