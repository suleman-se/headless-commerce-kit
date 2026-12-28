<?php
/**
 * Settings > Headless Commerce Kit.
 *
 * @package Headless_Commerce_Kit
 */

namespace HeadlessCommerceKit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The settings page.
 */
class Admin_Page {

	const SLUG   = 'headless-commerce-kit';
	const SCREEN = 'settings_page_headless-commerce-kit';

	/**
	 * Whether a section's table is open.
	 *
	 * @var bool
	 */
	private static $in_table = false;

	/**
	 * Hooks the page.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'load-' . self::SCREEN, array( Connection::class, 'handle' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'add_script' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( HCK_FILE ), array( __CLASS__, 'add_link' ) );
	}

	/**
	 * Adds the page to the Settings menu.
	 */
	public static function add_page() {
		$title = __( 'Headless Commerce Kit', 'headless-commerce-kit' );
		add_options_page( $title, $title, 'manage_options', self::SLUG, array( __CLASS__, 'render' ) );
	}

	/**
	 * Loads the script of the buttons, and WordPress's window for choosing pictures.
	 *
	 * @param string $screen Screen being shown.
	 */
	public static function add_script( $screen ) {
		if ( self::SCREEN === $screen ) {
			wp_enqueue_media();
			wp_enqueue_script( 'hck-admin', plugins_url( 'assets/admin.js', HCK_FILE ), array(), HCK_VERSION, true );
		}
	}

	/**
	 * Registers the option.
	 */
	public static function register() {
		register_setting( self::SLUG, Settings::OPTION, array( 'sanitize_callback' => array( Settings::class, 'sanitize' ) ) );
	}

	/**
	 * Adds a Settings link to the plugins list.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function add_link( $links ) {
		$url = admin_url( 'options-general.php?page=' . self::SLUG );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'headless-commerce-kit' ) . '</a>' );
		return $links;
	}

	/**
	 * The tabs: method that shows one, and its name.
	 *
	 * @return array
	 */
	private static function tabs() {
		return array(
			'connect'    => __( 'Connect', 'headless-commerce-kit' ),
			'features'   => __( 'Features', 'headless-commerce-kit' ),
			'shop'       => __( 'Shop details', 'headless-commerce-kit' ),
			'home'       => __( 'Home page', 'headless-commerce-kit' ),
			'texts'      => __( 'Texts and menus', 'headless-commerce-kit' ),
			'emails'     => __( 'Emails', 'headless-commerce-kit' ),
			'protection' => __( 'Protection', 'headless-commerce-kit' ),
			'backend'    => __( 'Backend-only mode', 'headless-commerce-kit' ),
		);
	}

	/**
	 * Address of a tab.
	 *
	 * @param string $tab Tab.
	 * @return string
	 */
	private static function tab_url( $tab ) {
		return admin_url( 'options-general.php?page=' . self::SLUG . '&tab=' . $tab );
	}

	/**
	 * Shows the page.
	 */
	public static function render() {
		$tabs = self::tabs();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the tab to show.
		$tab = sanitize_key( $_GET['tab'] ?? '' );
		$tab = isset( $tabs[ $tab ] ) ? $tab : 'connect';
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<?php self::render_status(); ?>
			<nav class="nav-tab-wrapper">
				<?php foreach ( $tabs as $name => $label ) : ?>
					<a href="<?php echo esc_url( self::tab_url( $name ) ); ?>" class="nav-tab<?php echo $name === $tab ? ' nav-tab-active' : ''; ?>"<?php echo $name === $tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<form method="post" action="<?php echo esc_url( self::tab_url( 'connect' ) ); ?>" id="hck-actions">
				<?php wp_nonce_field( Connection::FIELD ); ?>
			</form>
			<form method="post" action="options.php">
				<?php
				settings_fields( self::SLUG );
				call_user_func( array( __CLASS__, 'tab_' . $tab ) );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Connect: addresses, keys and webhooks.
	 */
	private static function tab_connect() {
		self::heading( __( '1. Your storefront', 'headless-commerce-kit' ) );
		self::text( 'frontend_url', __( 'Frontend URL', 'headless-commerce-kit' ), 'https://shop.example', __( 'The address customers visit. It may call this site from the browser.', 'headless-commerce-kit' ), 'url' );
		self::textarea( 'allowed_origins', __( 'Other allowed addresses', 'headless-commerce-kit' ), "https://www.shop.example\nhttps://staging.shop.example", __( 'One per line, such as the www address and any staging address.', 'headless-commerce-kit' ), 3 );
		self::checkbox(
			'dev_mode',
			__( 'Development mode', 'headless-commerce-kit' ),
			__( 'Let everything work over http, for a storefront such as http://localhost:3000', 'headless-commerce-kit' ),
			Dev_Mode::site_is_local()
				? __( 'For work on your own computer. It switches itself off when this site moves to a public address.', 'headless-commerce-kit' )
				: __( 'This site has a public address, so this has no effect here.', 'headless-commerce-kit' )
		);

		self::heading( __( '2. Updates to the storefront', 'headless-commerce-kit' ), __( 'Webhooks tell the storefront what changed, so it shows new prices and products at once.', 'headless-commerce-kit' ) );
		self::text( 'webhook_url', __( 'Webhook URL', 'headless-commerce-kit' ), 'https://shop.example/api/webhooks/revalidate', __( 'The page of your storefront that receives them. Leave it empty if your storefront has none.', 'headless-commerce-kit' ), 'url' );
		self::checkbox( 'product_webhooks', __( 'Send', 'headless-commerce-kit' ), __( 'Product changes', 'headless-commerce-kit' ), __( 'Sets up three webhooks in WooCommerce, and keeps their address and secret right.', 'headless-commerce-kit' ) );
		self::checkbox( 'category_webhooks', '', __( 'Category changes', 'headless-commerce-kit' ), __( 'WooCommerce cannot do this by itself.', 'headless-commerce-kit' ) );
		self::row( __( 'Test', 'headless-commerce-kit' ), self::button( 'test_webhook', __( 'Send a test', 'headless-commerce-kit' ) ), __( 'Save your changes first.', 'headless-commerce-kit' ) );

		self::heading( __( '3. Keys', 'headless-commerce-kit' ), __( 'For your storefront\'s server. Never use them in code that runs in the browser.', 'headless-commerce-kit' ) );
		self::settings_file();
		self::key_row(
			__( 'Storefront key', 'headless-commerce-kit' ),
			Guard::key_is_in_config() ? 'HCK_STOREFRONT_KEY' : '',
			Guard::storefront_key(),
			'new_storefront_key',
			__( 'Your storefront cannot sign customers in until it has the new key. Make a new one?', 'headless-commerce-kit' ),
			__( 'Goes in the X-Storefront-Key header of every request to this plugin.', 'headless-commerce-kit' )
		);
		self::key_row(
			__( 'Webhook secret', 'headless-commerce-kit' ),
			Settings::webhook_secret_is_in_config() ? 'HCK_WEBHOOK_SECRET' : '',
			Settings::webhook_secret(),
			'new_webhook_secret',
			__( 'Your storefront refuses updates until it has the new secret. Make a new one?', 'headless-commerce-kit' ),
			__( 'Proves to your storefront that an update comes from this site. Both sides need the same one.', 'headless-commerce-kit' )
		);
		self::end();

		echo '<details><summary>' . esc_html__( 'Advanced: most shops never need this', 'headless-commerce-kit' ) . '</summary>';
		self::start();
		if ( ! Settings::webhook_secret_is_in_config() ) {
			self::row(
				__( 'Use my own webhook secret', 'headless-commerce-kit' ),
				'<input type="password" id="hck-webhook_secret" class="regular-text" name="' . esc_attr( self::name( 'webhook_secret' ) ) . '" value="" autocomplete="new-password">',
				__( 'Most shops leave this empty. If your storefront already has a webhook secret, paste it here so both sides use the same one.', 'headless-commerce-kit' ),
				'hck-webhook_secret'
			);
		}
		self::key_row(
			__( 'Login signing key', 'headless-commerce-kit' ),
			Jwt_Login::secret_is_in_config() ? 'JWT_AUTH_SECRET_KEY' : '',
			'',
			'new_signing_key',
			__( 'Login tokens from before stop working. Make a new one?', 'headless-commerce-kit' ),
			__( 'WordPress makes and uses this key by itself. Make a new one only if you think someone has seen it.', 'headless-commerce-kit' )
		);
		self::end();
		echo '</details>';
	}

	/**
	 * Features: what is on.
	 */
	private static function tab_features() {
		self::heading( __( 'Features', 'headless-commerce-kit' ), __( 'Switch off what your storefront does not use.', 'headless-commerce-kit' ) );
		self::checkbox( 'cors', __( 'Browser access (CORS)', 'headless-commerce-kit' ), __( 'Let the storefront\'s pages call this site, for the cart and checkout', 'headless-commerce-kit' ) );
		self::checkbox( 'jwt_login', __( 'Login', 'headless-commerce-kit' ), __( 'Customers can sign in on the storefront', 'headless-commerce-kit' ), 'POST /wp-json/jwt-auth/v1/token' );
		self::checkbox( 'signup', __( 'Sign-up', 'headless-commerce-kit' ), __( 'Visitors can make a customer account on the storefront', 'headless-commerce-kit' ), 'POST /wp-json/hck/v1/register' );
		self::checkbox( 'password_reset', __( 'Password reset', 'headless-commerce-kit' ), __( 'Customers can ask for a link to choose a new password', 'headless-commerce-kit' ), 'POST /wp-json/wp/v2/users/forgot-password, /wp-json/wp/v2/users/reset-password' );
		self::text( 'password_reset_url', __( 'Password reset page', 'headless-commerce-kit' ), 'https://shop.example/reset-password', __( 'Where the emailed link goes. Empty: /reset-password on the frontend URL, or the WordPress page when that is empty too.', 'headless-commerce-kit' ), 'url' );
		self::checkbox( 'wishlist', __( 'Wishlist', 'headless-commerce-kit' ), __( 'Signed-in customers can save products for later', 'headless-commerce-kit' ), 'GET /wp-json/hck/v1/wishlist/{customer}, POST and DELETE /wp-json/hck/v1/wishlist/{customer}/{product}' );
		self::number( 'wishlist_size', __( 'Products on one wishlist', 'headless-commerce-kit' ), __( 'The most a customer can save. A new product is refused, with the reason, until they remove one.', 'headless-commerce-kit' ) );
		self::checkbox( 'newsletter', __( 'Newsletter', 'headless-commerce-kit' ), __( 'Visitors can subscribe. The list is under Tools > Newsletter subscribers', 'headless-commerce-kit' ), 'POST /wp-json/wp/v2/subscribe, /wp-json/wc/v3/subscribe' );
		self::checkbox( 'contact', __( 'Contact form', 'headless-commerce-kit' ), __( 'Visitors can send a message. They are under Tools > Contact messages', 'headless-commerce-kit' ), 'POST /wp-json/wc/v3/contact' );
		self::text( 'contact_email', __( 'Send contact messages to', 'headless-commerce-kit' ), get_option( 'admin_email' ), '', 'email' );
		self::checkbox( 'shop_details', __( 'Shop details', 'headless-commerce-kit' ), __( 'The storefront can read the next three tabs: contact details, ways to pay, delivery, home page, texts and menus', 'headless-commerce-kit' ), 'GET /wp-json/hck/v1/shop' );
		self::end();
	}

	/**
	 * Shop details: what the storefront shows about the shop.
	 */
	private static function tab_shop() {
		self::heading( __( 'Name and pictures', 'headless-commerce-kit' ) );
		self::elsewhere( __( 'Name, tagline and icon', 'headless-commerce-kit' ), Shop::name(), 'options-general.php', __( 'Change it in WordPress', 'headless-commerce-kit' ) );
		self::image( 'shop_logo', __( 'Logo', 'headless-commerce-kit' ), __( 'Empty: your storefront can show the logo of your WordPress theme, or the name.', 'headless-commerce-kit' ) );
		self::image( 'shop_share_image', __( 'Picture for shared links', 'headless-commerce-kit' ), __( 'Shown when someone shares your shop, such as on WhatsApp or Facebook. Best is 1200 by 630 pixels.', 'headless-commerce-kit' ) );

		self::heading( __( 'Contact details', 'headless-commerce-kit' ), __( 'Your storefront can show these. Leave empty what you do not want to show.', 'headless-commerce-kit' ) );
		self::text( 'shop_phone', __( 'Phone', 'headless-commerce-kit' ), '+92 300 0000000' );
		self::text( 'shop_email', __( 'Email', 'headless-commerce-kit' ), 'info@shop.example', '', 'email' );
		self::textarea( 'shop_address', __( 'Address', 'headless-commerce-kit' ), '', '', 3 );
		self::textarea( 'shop_hours', __( 'Opening hours', 'headless-commerce-kit' ), '', '', 3 );

		self::heading( __( 'Social links', 'headless-commerce-kit' ) );
		self::text( 'shop_whatsapp', 'WhatsApp', '+92 300 0000000', __( 'Your number with the country code.', 'headless-commerce-kit' ) );
		self::text( 'shop_facebook', 'Facebook', 'https://www.facebook.com/your-page', '', 'url' );
		self::text( 'shop_instagram', 'Instagram', 'https://www.instagram.com/your-name', '', 'url' );
		self::text( 'shop_tiktok', 'TikTok', 'https://www.tiktok.com/@your-name', '', 'url' );
		self::text( 'shop_youtube', 'YouTube', 'https://www.youtube.com/@your-channel', '', 'url' );
		self::text( 'shop_x', 'X', 'https://x.com/your-name', '', 'url' );

		self::heading( __( 'How customers can pay', 'headless-commerce-kit' ), __( 'This comes from WooCommerce, so you change it there: title, description, instructions and bank accounts. What you leave empty is not shown to customers.', 'headless-commerce-kit' ) );
		self::payment_methods();
		self::text( 'bank_coupon', __( 'Coupon for bank transfer', 'headless-commerce-kit' ), '', __( 'The code of a WooCommerce coupon. Your storefront adds it by itself when a customer pays by bank transfer. Empty: no discount.', 'headless-commerce-kit' ) );

		self::heading( __( 'What delivery costs', 'headless-commerce-kit' ), __( 'This comes from WooCommerce too.', 'headless-commerce-kit' ) );
		self::delivery();

		self::heading( __( 'Country and prices', 'headless-commerce-kit' ), __( 'This comes from WooCommerce too. Customers choose one of your country\'s regions, and prices look as you set them there.', 'headless-commerce-kit' ) );
		$country = Shop::country();
		$example = function_exists( 'wc_price' ) ? self::plain_price( 1234.5 ) : '';
		self::elsewhere( __( 'Now', 'headless-commerce-kit' ), $country ? $country['name'] . ', ' . $example : __( 'WooCommerce is not active.', 'headless-commerce-kit' ), 'admin.php?page=wc-settings', __( 'Change it in WooCommerce', 'headless-commerce-kit' ) );
		self::end();
	}

	/**
	 * Home page: what your storefront shows there.
	 */
	private static function tab_home() {
		self::heading( __( 'Top of the page', 'headless-commerce-kit' ), __( 'Leave empty what you do not want to show.', 'headless-commerce-kit' ) );
		self::text( 'home_heading', __( 'Heading', 'headless-commerce-kit' ), '' );
		self::text( 'home_subheading', __( 'Second line', 'headless-commerce-kit' ), '' );
		self::textarea( 'home_text', __( 'Text', 'headless-commerce-kit' ), '', '', 3 );
		self::text( 'home_button', __( 'Text on the button', 'headless-commerce-kit' ), __( 'Shop now', 'headless-commerce-kit' ) );
		self::text( 'home_button_link', __( 'The button opens', 'headless-commerce-kit' ), '/search', __( 'A page of your storefront, starting with a slash, or a full address.', 'headless-commerce-kit' ) );
		self::slides();

		self::heading( __( 'Categories', 'headless-commerce-kit' ), __( 'Tick the ones to show. Their names, texts, pictures and order come from Products > Categories.', 'headless-commerce-kit' ) );
		self::text( 'home_categories_heading', __( 'Heading', 'headless-commerce-kit' ), '' );
		self::textarea( 'home_categories_text', __( 'Text', 'headless-commerce-kit' ), '', '', 2 );
		self::categories();

		self::heading( __( 'Products', 'headless-commerce-kit' ) );
		self::text( 'home_products_heading', __( 'Heading', 'headless-commerce-kit' ), '' );
		self::textarea( 'home_products_text', __( 'Text', 'headless-commerce-kit' ), '', '', 2 );
		self::choice(
			'home_products',
			__( 'Show', 'headless-commerce-kit' ),
			array(
				'newest'   => __( 'The newest products', 'headless-commerce-kit' ),
				'featured' => __( 'Featured products: those with a star in the products list', 'headless-commerce-kit' ),
				'sale'     => __( 'Products on sale', 'headless-commerce-kit' ),
				'popular'  => __( 'The most sold products', 'headless-commerce-kit' ),
				'none'     => __( 'No products', 'headless-commerce-kit' ),
			)
		);
		self::number( 'home_products_count', __( 'How many', 'headless-commerce-kit' ) );

		self::heading( __( 'In search engines', 'headless-commerce-kit' ), __( 'How Google shows your home page. Empty: the name of your shop and its tagline.', 'headless-commerce-kit' ) );
		self::text( 'home_seo_title', __( 'Title', 'headless-commerce-kit' ), '', __( 'Up to about 60 characters.', 'headless-commerce-kit' ) );
		self::textarea( 'home_seo_text', __( 'Text', 'headless-commerce-kit' ), '', __( 'Up to about 160 characters.', 'headless-commerce-kit' ), 2 );
		self::end();
	}

	/**
	 * Texts and menus: what is on every page.
	 */
	private static function tab_texts() {
		self::heading( __( 'Menus and pages', 'headless-commerce-kit' ), __( 'WordPress has its own places for these.', 'headless-commerce-kit' ) );
		self::elsewhere( __( 'Menus', 'headless-commerce-kit' ), __( 'Make a menu, then tick where your storefront shows it: at the top or at the bottom of every page. For a page that only your storefront has, use a custom link such as /track-order.', 'headless-commerce-kit' ), 'nav-menus.php', __( 'Open the menus', 'headless-commerce-kit' ) );
		self::elsewhere( __( 'Pages', 'headless-commerce-kit' ), __( 'Such as "About us" or your terms. The "Excerpt" of a page is its text in search engines.', 'headless-commerce-kit' ), 'edit.php?post_type=page', __( 'Open the pages', 'headless-commerce-kit' ) );

		self::heading( __( 'Bottom of every page', 'headless-commerce-kit' ), __( 'Leave empty what you do not want to show.', 'headless-commerce-kit' ) );
		self::textarea( 'footer_text', __( 'About your shop', 'headless-commerce-kit' ), '', '', 4 );
		self::text( 'footer_note', __( 'Last line', 'headless-commerce-kit' ), '{year} {site}. ' . __( 'All rights reserved.', 'headless-commerce-kit' ), __( 'You can use {year} and {site}.', 'headless-commerce-kit' ) );

		self::heading( __( 'Newsletter', 'headless-commerce-kit' ), __( 'Beside the field for the email address, while the newsletter is switched on under Features.', 'headless-commerce-kit' ) );
		self::text( 'newsletter_heading', __( 'Heading', 'headless-commerce-kit' ), '' );
		self::textarea( 'newsletter_text', __( 'Text', 'headless-commerce-kit' ), '', '', 2 );

		self::heading( __( 'Filters', 'headless-commerce-kit' ), __( 'Tick the product attributes by which customers can filter, such as colour and size. Leave out those that only you should see.', 'headless-commerce-kit' ) );
		self::ticks( 'filters', wp_list_pluck( Content::attributes(), 'attribute_label', 'attribute_id' ), 'edit.php?post_type=product&page=product_attributes' );

		self::heading( __( 'Every product', 'headless-commerce-kit' ) );
		self::textarea( 'product_note', __( 'Note', 'headless-commerce-kit' ), '', __( 'Such as that colours can look different on a screen.', 'headless-commerce-kit' ), 3 );
		self::end();
	}

	/**
	 * Emails: their texts.
	 */
	private static function tab_emails() {
		$welcome = Newsletter::email_texts();
		$reset   = Password_Reset::email_texts();

		self::heading( __( 'Welcome to the newsletter', 'headless-commerce-kit' ), __( 'Empty fields use the text shown in grey.', 'headless-commerce-kit' ) );
		self::checkbox( 'welcome_email', __( 'Send', 'headless-commerce-kit' ), __( 'Welcome new subscribers', 'headless-commerce-kit' ) );
		self::text( 'welcome_subject', __( 'Subject', 'headless-commerce-kit' ), $welcome['subject'] );
		self::textarea( 'welcome_message', __( 'Message', 'headless-commerce-kit' ), $welcome['message'], __( 'You can use {email} and {site}.', 'headless-commerce-kit' ) );

		self::heading( __( 'Password reset', 'headless-commerce-kit' ) );
		self::text( 'reset_subject', __( 'Subject', 'headless-commerce-kit' ), $reset['subject'] );
		self::textarea( 'reset_message', __( 'Message', 'headless-commerce-kit' ), $reset['message'], __( 'You can use {name}, {site} and {link}. Without {link}, the link is added at the end.', 'headless-commerce-kit' ), 9 );
		self::end();
	}

	/**
	 * Protection: who may use the endpoints, and how often.
	 */
	private static function tab_protection() {
		self::heading( __( 'Who may ask', 'headless-commerce-kit' ) );
		self::checkbox( 'require_storefront_key', __( 'Storefront key', 'headless-commerce-kit' ), __( 'Answer only requests that carry the storefront key', 'headless-commerce-kit' ), __( 'Without it, anyone on the internet can use login, sign-up, password reset, newsletter and contact form directly.', 'headless-commerce-kit' ) );
		self::checkbox( 'customers_only', __( 'Customers only', 'headless-commerce-kit' ), __( 'Refuse staff accounts, such as administrators. They use the WordPress login', 'headless-commerce-kit' ) );

		self::heading( __( 'How often', 'headless-commerce-kit' ) );
		self::number( 'login_attempts', __( 'Wrong passwords allowed', 'headless-commerce-kit' ), __( 'For one account, before its storefront login is locked.', 'headless-commerce-kit' ) );
		self::number( 'login_lock_minutes', __( 'Locked for', 'headless-commerce-kit' ), __( 'Minutes.', 'headless-commerce-kit' ) );
		self::number( 'reset_per_hour', __( 'Password reset emails', 'headless-commerce-kit' ), __( 'To one address, per hour.', 'headless-commerce-kit' ) );
		self::number( 'contact_per_hour', __( 'Contact messages', 'headless-commerce-kit' ), __( 'From one address, per hour.', 'headless-commerce-kit' ) );

		self::heading( __( 'How often for one visitor', 'headless-commerce-kit' ), __( 'Stops one person who tries many accounts or addresses. People on the same network can count as one visitor, so do not set these too low. Your storefront has to send each visitor\'s IP address in the X-Visitor-IP header.', 'headless-commerce-kit' ) );
		self::number( 'visitor_login_attempts', __( 'Wrong passwords allowed', 'headless-commerce-kit' ), __( 'For all accounts together, before this visitor has to wait as long as a locked account.', 'headless-commerce-kit' ) );
		self::number( 'visitor_per_hour', __( 'Other requests allowed', 'headless-commerce-kit' ), __( 'New accounts, password reset emails, newsletter sign-ups and contact messages: this many of each, per hour.', 'headless-commerce-kit' ) );

		self::heading( __( 'Passwords and login', 'headless-commerce-kit' ) );
		self::number( 'min_password', __( 'Shortest new password', 'headless-commerce-kit' ), __( 'Characters, for new accounts and password resets.', 'headless-commerce-kit' ) );
		self::number( 'token_days', __( 'Login token valid for', 'headless-commerce-kit' ), __( 'Days.', 'headless-commerce-kit' ) );
		self::end();
	}

	/**
	 * Backend-only mode.
	 */
	private static function tab_backend() {
		$texts = Lock::page_texts();

		self::heading( __( 'Backend-only mode', 'headless-commerce-kit' ), __( 'Closes the public pages of this WordPress site. The other options on this page apply only while it is on.', 'headless-commerce-kit' ) );
		self::checkbox( 'lock', __( 'Backend-only mode', 'headless-commerce-kit' ), __( 'Close the public pages', 'headless-commerce-kit' ) );
		self::checkbox( 'redirect_enabled', __( 'Redirect', 'headless-commerce-kit' ), __( 'Send visitors to the frontend URL instead of showing a 404 page', 'headless-commerce-kit' ) );
		self::text( 'product_page', __( 'Product page', 'headless-commerce-kit' ), '/product/{id}', __( 'Where your storefront shows one product, with {id} for its number or {slug} for its name in links. The redirect then opens that product. Empty: it opens the frontend URL.', 'headless-commerce-kit' ) );
		self::text( 'category_page', __( 'Category page', 'headless-commerce-kit' ), '/category/{slug}', __( 'The same for a product category.', 'headless-commerce-kit' ) );
		self::text( 'text_page', __( 'Text page', 'headless-commerce-kit' ), '/{slug}', __( 'The same for a page written in WordPress. With it, "View page" opens the page in your storefront.', 'headless-commerce-kit' ) );
		self::text( 'custom_message_title', __( '404 page title', 'headless-commerce-kit' ), $texts['title'] );
		self::text( 'custom_message_heading', __( '404 page heading', 'headless-commerce-kit' ), $texts['heading'] );
		self::textarea( 'custom_message_description', __( '404 page text', 'headless-commerce-kit' ), $texts['description'] );
		self::checkbox( 'show_api_url', __( 'Show on the 404 page', 'headless-commerce-kit' ), __( 'REST API address', 'headless-commerce-kit' ) );
		self::checkbox( 'show_admin_link', '', __( 'Link to WP Admin', 'headless-commerce-kit' ) );

		self::heading( __( 'Security', 'headless-commerce-kit' ) );
		self::checkbox( 'disable_xmlrpc', '', __( 'Disable XML-RPC', 'headless-commerce-kit' ) );
		self::checkbox( 'remove_wp_version', '', __( 'Hide the WordPress version', 'headless-commerce-kit' ) );
		self::checkbox( 'disable_feeds', '', __( 'Disable RSS feeds', 'headless-commerce-kit' ) );
		self::checkbox( 'disable_file_editor', '', __( 'Disable the theme and plugin file editor', 'headless-commerce-kit' ) );
		self::checkbox( 'add_security_headers', '', __( 'Send security headers', 'headless-commerce-kit' ) );
		self::checkbox( 'limit_rest_api', '', __( 'Hide the REST list of users from visitors', 'headless-commerce-kit' ) );

		self::heading( __( 'Performance', 'headless-commerce-kit' ) );
		self::checkbox( 'remove_head_tags', '', __( 'Remove unnecessary head tags', 'headless-commerce-kit' ) );
		self::checkbox( 'disable_emojis', '', __( 'Disable emoji scripts', 'headless-commerce-kit' ) );
		self::checkbox( 'disable_embeds', '', __( 'Disable embeds', 'headless-commerce-kit' ) );
		self::checkbox( 'disable_dashicons', '', __( 'Remove Dashicons from public pages', 'headless-commerce-kit' ) );
		self::checkbox( 'remove_query_strings', '', __( 'Remove versions from script and style URLs', 'headless-commerce-kit' ) );
		self::checkbox( 'disable_heartbeat', '', __( 'Disable the heartbeat outside the post editor', 'headless-commerce-kit' ) );
		self::checkbox( 'limit_post_revisions', '', __( 'Limit post revisions to the number below', 'headless-commerce-kit' ) );
		self::number( 'post_revisions_limit', __( 'Revisions to keep', 'headless-commerce-kit' ) );
		self::end();
	}

	/**
	 * Says what is not ready yet.
	 */
	private static function render_status() {
		$todo = array();

		if ( ! Settings::get( 'frontend_url' ) ) {
			$todo[] = __( 'Set the frontend URL: the storefront cannot call this site from the browser until then.', 'headless-commerce-kit' );
		} elseif ( 'https' !== wp_parse_url( Settings::get( 'frontend_url' ), PHP_URL_SCHEME ) && ! in_array( Settings::normalize_origin( Settings::get( 'frontend_url' ) ), Cors::allowed_origins(), true ) ) {
			$todo[] = __( 'The frontend URL starts with http://, which is ignored. Use https://, or switch on development mode if this site runs on your own computer.', 'headless-commerce-kit' );
		}
		if ( ! get_option( 'permalink_structure' ) ) {
			$todo[] = __( 'Settings > Permalinks is set to "Plain", which breaks the addresses the storefront calls. Choose another one.', 'headless-commerce-kit' );
		}
		if ( ! class_exists( 'WooCommerce' ) ) {
			$todo[] = __( 'WooCommerce is not active: cart, checkout and webhooks need it.', 'headless-commerce-kit' );
		} else {
			if ( ( Settings::is_on( 'category_webhooks' ) || Settings::is_on( 'product_webhooks' ) ) && ! Webhook::is_configured() ) {
				$todo[] = __( 'Webhooks send nothing until the webhook URL is set.', 'headless-commerce-kit' );
			} elseif ( Settings::is_on( 'product_webhooks' ) && Product_Webhooks::active() < count( Product_Webhooks::TOPICS ) ) {
				$todo[] = __( 'Product webhooks are not all active in WooCommerce. It switches one off after repeated failures. Send a test, then press Save to switch them on again.', 'headless-commerce-kit' );
			}
			if ( Settings::is_on( 'shop_details' ) && ! Shop::payment_methods() ) {
				$todo[] = __( 'No way to pay is switched on in WooCommerce > Settings > Payments.', 'headless-commerce-kit' );
			}
		}
		if ( ! Settings::is_on( 'require_storefront_key' ) ) {
			$todo[] = __( 'The storefront key is switched off under Protection, so anyone can use login, sign-up, password reset, newsletter and contact form directly.', 'headless-commerce-kit' );
		}

		if ( ! $todo ) {
			return;
		}
		echo '<div class="notice notice-info inline"><ul>';
		foreach ( $todo as $line ) {
			echo '<li>' . esc_html( $line ) . '</li>';
		}
		echo '</ul></div>';
	}

	/**
	 * The storefront's settings file: a button that makes it, or the file just made.
	 */
	private static function settings_file() {
		$label = __( 'Settings file (.env)', 'headless-commerce-kit' );
		$file  = Connection::file();

		if ( $file ) {
			self::row(
				$label,
				'<textarea id="hck-file" class="large-text code" rows="12" readonly spellcheck="false">' . esc_textarea( $file ) . '</textarea>' . self::copy_button( 'hck-file' ),
				__( 'Copy it now: the WooCommerce key in it is not shown again. The names are those of the Next.js storefront this plugin was made with. If yours reads other names, keep the values and change the names.', 'headless-commerce-kit' )
			);
			return;
		}
		self::row(
			$label,
			self::button( 'make_file', __( 'Make the file', 'headless-commerce-kit' ) ),
			__( 'Everything your storefront needs in one text to copy: the addresses, the keys below, and a new WooCommerce API key. Older API keys keep working until you revoke them in WooCommerce > Settings > Advanced > REST API.', 'headless-commerce-kit' )
		);
	}

	/**
	 * The ways to pay that are switched on, and whether bank transfer has an account.
	 */
	private static function payment_methods() {
		$methods = Shop::payment_methods();
		$list    = '';
		foreach ( $methods as $method ) {
			$list .= '<li>' . esc_html( $method['title'] );
			if ( 'bacs' === $method['id'] ) {
				foreach ( $method['accounts'] as $account ) {
					$list .= '<br><code>' . esc_html( implode( ', ', array_filter( $account ) ) ) . '</code>';
				}
				if ( ! array_filter( array_merge( array_column( $method['accounts'], 'account_number' ), array_column( $method['accounts'], 'iban' ) ) ) ) {
					$list .= '<br><strong>' . esc_html__( 'No account number or IBAN yet. Add it there, or customers do not know where to pay.', 'headless-commerce-kit' ) . '</strong>';
				}
			}
			$list .= '</li>';
		}

		$link = class_exists( 'WooCommerce' ) ? '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout' ) ) . '">' . esc_html__( 'Change it in WooCommerce', 'headless-commerce-kit' ) . '</a>' : '';
		self::row(
			__( 'Switched on', 'headless-commerce-kit' ),
			( $list ? '<ul style="margin-top:0">' . $list . '</ul>' : '<p>' . esc_html__( 'Nothing yet.', 'headless-commerce-kit' ) . '</p>' ) . $link
		);
	}

	/**
	 * What delivery costs, or that WooCommerce has no fixed price for it.
	 */
	private static function delivery() {
		if ( ! function_exists( 'wc_price' ) ) {
			self::row( __( 'Price', 'headless-commerce-kit' ), '<p>' . esc_html__( 'WooCommerce is not active.', 'headless-commerce-kit' ) . '</p>' );
			return;
		}

		$delivery = Shop::delivery();
		if ( ! $delivery ) {
			$text = __( 'WooCommerce has no fixed price for your country, so your storefront uses its own. To set it here: add your country as a zone, then a "Flat rate" with a price. For free delivery, add "Free shipping" with a minimum order amount.', 'headless-commerce-kit' );
		} elseif ( ! $delivery['price'] ) {
			$text = __( 'Free', 'headless-commerce-kit' );
		} else {
			$text = self::plain_price( $delivery['price'] );
			if ( null !== $delivery['free_from'] ) {
				/* translators: 1: price of delivery, 2: order value */
				$text = sprintf( __( '%1$s, and free from an order of %2$s', 'headless-commerce-kit' ), $text, self::plain_price( $delivery['free_from'] ) );
			}
		}
		self::row(
			__( 'Price', 'headless-commerce-kit' ),
			'<p style="margin-top:0">' . esc_html( $text ) . '</p><p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=shipping' ) ) . '">' . esc_html__( 'Change it in WooCommerce', 'headless-commerce-kit' ) . '</a></p>'
		);
	}

	/**
	 * Something that is set on another screen: what it is now, and a button to that screen.
	 *
	 * @param string $label  Row heading.
	 * @param string $text   What to say.
	 * @param string $screen Address of the screen, below wp-admin.
	 * @param string $button Text on the button.
	 */
	private static function elsewhere( $label, $text, $screen, $button ) {
		self::row( $label, '<p style="margin-top:0">' . esc_html( $text ) . '</p><p><a class="button" href="' . esc_url( admin_url( $screen ) ) . '">' . esc_html( $button ) . '</a></p>' );
	}

	/**
	 * A picture's row.
	 *
	 * @param string $key   Setting.
	 * @param string $label Row heading.
	 * @param string $help  Help text.
	 */
	private static function image( $key, $label, $help = '' ) {
		self::row( $label, self::image_field( self::name( $key ), Settings::get( $key ) ), $help );
	}

	/**
	 * The field that holds a picture. Its buttons open WordPress's media library.
	 *
	 * @param string $name Name of the form field.
	 * @param int    $id   The picture now.
	 * @return string
	 */
	private static function image_field( $name, $id ) {
		$url = $id ? wp_get_attachment_image_url( $id, 'medium' ) : '';
		return sprintf(
			'<div data-hck-image><input type="hidden" name="%s" value="%s"><img src="%s" alt="" style="display:block;max-width:240px;max-height:160px;margin-bottom:8px;background:#fff;border:1px solid #dcdcde"%s> <button type="button" class="button" style="vertical-align:middle" data-hck-choose="%s">%s</button> <button type="button" class="button-link button-link-delete" style="vertical-align:middle" data-hck-clear%s>%s</button></div>',
			esc_attr( $name ),
			esc_attr( $url ? $id : '' ),
			esc_url( $url ),
			$url ? '' : ' hidden',
			esc_attr__( 'Use this picture', 'headless-commerce-kit' ),
			esc_html__( 'Choose a picture', 'headless-commerce-kit' ),
			$url ? '' : ' hidden',
			esc_html__( 'Remove the picture', 'headless-commerce-kit' )
		);
	}

	/**
	 * The home page's slide show: a list the administrator can add to, sort and shorten.
	 */
	private static function slides() {
		$list = '';
		foreach ( Settings::get( 'home_slides' ) as $number => $slide ) {
			$list .= self::slide( $number, $slide );
		}
		$empty = array_fill_keys( array( 'image', 'title', 'text', 'link' ), '' );

		self::row(
			__( 'Pictures', 'headless-commerce-kit' ),
			'<input type="hidden" name="' . esc_attr( self::name( 'home_slides' ) ) . '" value=""><div data-hck-list data-hck-most="' . esc_attr( Settings::MOST_SLIDES ) . '">' . $list . '</div><template id="hck-slide">' . self::slide( '__number__', $empty ) . '</template><button type="button" class="button" data-hck-add="hck-slide"' . disabled( count( Settings::get( 'home_slides' ) ) >= Settings::MOST_SLIDES, true, false ) . '>' . esc_html__( 'Add a picture', 'headless-commerce-kit' ) . '</button>',
			/* translators: %d: number of pictures */
			sprintf( __( 'With more than one, customers can go through them. Up to %d.', 'headless-commerce-kit' ), Settings::MOST_SLIDES )
		);
	}

	/**
	 * One slide.
	 *
	 * @param int|string $number Its place in the form.
	 * @param array      $slide  Picture, title, text and link.
	 * @return string
	 */
	private static function slide( $number, $slide ) {
		$name   = self::name( 'home_slides' ) . '[' . $number . ']';
		$fields = '';
		foreach (
			array(
				'title' => array( __( 'Title on the picture', 'headless-commerce-kit' ), '' ),
				'text'  => array( __( 'Text below the title', 'headless-commerce-kit' ), '' ),
				'link'  => array( __( 'Opens', 'headless-commerce-kit' ), '/search' ),
			) as $field => list( $label, $placeholder )
		) {
			$fields .= sprintf(
				'<p><label>%s<br><input type="text" class="regular-text" name="%s" value="%s" placeholder="%s"></label></p>',
				esc_html( $label ),
				esc_attr( $name . '[' . $field . ']' ),
				esc_attr( $slide[ $field ] ),
				esc_attr( $placeholder )
			);
		}
		return '<div class="card" style="margin:0 0 12px" data-hck-item>' . self::image_field( $name . '[image]', $slide['image'] ) . $fields
			. '<p><button type="button" class="button" style="vertical-align:middle" data-hck-up>' . esc_html__( 'Move up', 'headless-commerce-kit' ) . '</button> <button type="button" class="button-link button-link-delete" style="vertical-align:middle" data-hck-remove>' . esc_html__( 'Remove this slide', 'headless-commerce-kit' ) . '</button></p></div>';
	}

	/**
	 * A box for each product category.
	 */
	private static function categories() {
		$names = array();
		foreach ( Content::categories() as $category ) {
			$names[ $category->term_id ] = Content::plain( $category->name ) . ( get_term_meta( $category->term_id, 'thumbnail_id', true ) ? '' : ' ' . __( '(no picture yet)', 'headless-commerce-kit' ) );
		}
		self::ticks( 'home_categories', $names, 'edit-tags.php?taxonomy=product_cat&post_type=product' );
	}

	/**
	 * A row with boxes to tick, for things that are made in WooCommerce.
	 *
	 * @param string $key   Setting.
	 * @param array  $names Name of each id.
	 * @param string $page  Where they are made, below /wp-admin/.
	 */
	private static function ticks( $key, $names, $page ) {
		$name  = self::name( $key );
		$boxes = '';
		foreach ( $names as $id => $label ) {
			$boxes .= sprintf(
				'<label style="display:block;margin-bottom:6px"><input type="checkbox" name="%s[]" value="%d"%s> %s</label>',
				esc_attr( $name ),
				$id,
				checked( in_array( $id, Settings::get( $key ), true ), true, false ),
				esc_html( $label )
			);
		}
		$link = taxonomy_exists( 'product_cat' ) ? '<p><a class="button" href="' . esc_url( admin_url( $page ) ) . '">' . esc_html__( 'Change them in WooCommerce', 'headless-commerce-kit' ) . '</a></p>' : '';
		self::row( __( 'Show', 'headless-commerce-kit' ), '<input type="hidden" name="' . esc_attr( $name ) . '" value="">' . $boxes . $link );
	}

	/**
	 * A row with one of a few choices.
	 *
	 * @param string $key     Setting.
	 * @param string $label   Row heading.
	 * @param array  $choices Text of each value.
	 */
	private static function choice( $key, $label, $choices ) {
		$options = '';
		foreach ( $choices as $value => $text ) {
			$options .= '<option value="' . esc_attr( $value ) . '"' . selected( Settings::get( $key ), $value, false ) . '>' . esc_html( $text ) . '</option>';
		}
		self::row( $label, '<select id="' . esc_attr( 'hck-' . $key ) . '" name="' . esc_attr( self::name( $key ) ) . '">' . $options . '</select>', '', 'hck-' . $key );
	}

	/**
	 * A price as text.
	 *
	 * @param float $price Price.
	 * @return string
	 */
	private static function plain_price( $price ) {
		return html_entity_decode( wp_strip_all_tags( wc_price( $price ) ), ENT_QUOTES );
	}

	/**
	 * Starts a section. The table of the one before ends here.
	 *
	 * @param string $title Title.
	 * @param string $text  Text below it.
	 */
	private static function heading( $title, $text = '' ) {
		if ( self::$in_table ) {
			self::end();
		}
		echo '<h2>' . esc_html( $title ) . '</h2>';
		if ( $text ) {
			echo '<p>' . esc_html( $text ) . '</p>';
		}
		self::start();
	}

	/**
	 * Starts a section's table.
	 */
	private static function start() {
		echo '<table class="form-table" role="presentation">';
		self::$in_table = true;
	}

	/**
	 * Ends the last section.
	 */
	private static function end() {
		echo '</table>';
		self::$in_table = false;
	}

	/**
	 * A row.
	 *
	 * @param string $label Row heading.
	 * @param string $html  Its content, escaped already.
	 * @param string $help  Help text.
	 * @param string $id    The field the heading belongs to.
	 */
	private static function row( $label, $html, $help = '', $id = '' ) {
		$label = esc_html( $label );
		if ( $id ) {
			$label = '<label for="' . esc_attr( $id ) . '">' . $label . '</label>';
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it was put together.
		echo '<tr><th scope="row">' . $label . '</th><td>' . $html;
		if ( $help ) {
			echo '<p class="description">' . esc_html( $help ) . '</p>';
		}
		echo '</td></tr>';
	}

	/**
	 * A button that does something at once. It belongs to a form of its own, so it does not save the settings.
	 *
	 * @param string $action  What it does.
	 * @param string $label   Its text.
	 * @param string $confirm Question to ask first.
	 * @return string
	 */
	private static function button( $action, $label, $confirm = '' ) {
		return sprintf(
			'<button type="submit" form="hck-actions" class="button" name="%s" value="%s"%s>%s</button>',
			esc_attr( Connection::FIELD ),
			esc_attr( $action ),
			$confirm ? ' data-hck-confirm="' . esc_attr( $confirm ) . '"' : '',
			esc_html( $label )
		);
	}

	/**
	 * A button that copies an element's text.
	 *
	 * @param string $id Id of the element.
	 * @return string
	 */
	private static function copy_button( $id ) {
		return sprintf(
			'<button type="button" class="button" data-hck-copy="%s" data-hck-copied="%s">%s</button>',
			esc_attr( $id ),
			esc_attr__( 'Copied', 'headless-commerce-kit' ),
			esc_html__( 'Copy', 'headless-commerce-kit' )
		);
	}

	/**
	 * A key's row: show, copy, and make a new one.
	 *
	 * @param string $label    Row heading.
	 * @param string $constant Constant that sets it in wp-config.php, if one does.
	 * @param string $key      The key. Empty when nobody needs to see it.
	 * @param string $action   The button's action.
	 * @param string $confirm  The button's question.
	 * @param string $help     Help text.
	 */
	private static function key_row( $label, $constant, $key, $action, $confirm, $help ) {
		if ( $constant ) {
			/* translators: %s: constant's name */
			self::row( $label, esc_html( sprintf( __( 'Set in wp-config.php (%s).', 'headless-commerce-kit' ), $constant ) ), $help );
			return;
		}

		$html = '';
		if ( $key ) {
			$id   = 'hck-value-' . $action;
			$html = '<details style="margin-bottom:8px"><summary>' . esc_html__( 'Show', 'headless-commerce-kit' ) . '</summary><code id="' . esc_attr( $id ) . '">' . esc_html( $key ) . '</code></details>' . self::copy_button( $id ) . ' ';
		}
		self::row( $label, $html . self::button( $action, __( 'Make a new one', 'headless-commerce-kit' ), $confirm ), $help );
	}

	/**
	 * Name of a setting's form field.
	 *
	 * @param string $key Setting.
	 * @return string
	 */
	private static function name( $key ) {
		return Settings::OPTION . '[' . $key . ']';
	}

	/**
	 * A checkbox row. The hidden field says "off": browsers leave an empty checkbox out.
	 *
	 * @param string $key   Setting.
	 * @param string $label Row heading.
	 * @param string $text  Text beside the box.
	 * @param string $help  Help text.
	 */
	private static function checkbox( $key, $label, $text, $help = '' ) {
		$name = esc_attr( self::name( $key ) );
		self::row(
			$label,
			'<input type="hidden" name="' . $name . '" value="0"><label><input type="checkbox" name="' . $name . '" value="1"' . checked( Settings::is_on( $key ), true, false ) . '> ' . esc_html( $text ) . '</label>',
			$help
		);
	}

	/**
	 * A one-line field row.
	 *
	 * @param string $key         Setting.
	 * @param string $label       Row heading.
	 * @param string $placeholder Placeholder.
	 * @param string $help        Help text.
	 * @param string $type        Input type.
	 */
	private static function text( $key, $label, $placeholder, $help = '', $type = 'text' ) {
		self::row(
			$label,
			sprintf(
				'<input type="%s" id="%s" class="regular-text" name="%s" value="%s" placeholder="%s">',
				esc_attr( $type ),
				esc_attr( 'hck-' . $key ),
				esc_attr( self::name( $key ) ),
				esc_attr( Settings::get( $key ) ),
				esc_attr( $placeholder )
			),
			$help,
			'hck-' . $key
		);
	}

	/**
	 * A number's row.
	 *
	 * @param string $key   Setting.
	 * @param string $label Row heading.
	 * @param string $help  Help text.
	 */
	private static function number( $key, $label, $help = '' ) {
		list( , $lowest, $highest ) = Settings::NUMBERS[ $key ];
		self::row(
			$label,
			sprintf(
				'<input type="number" id="%s" class="small-text" name="%s" value="%d" min="%d" max="%d">',
				esc_attr( 'hck-' . $key ),
				esc_attr( self::name( $key ) ),
				Settings::number( $key ),
				$lowest,
				$highest
			),
			$help,
			'hck-' . $key
		);
	}

	/**
	 * A several-line field row. A list shows one item per line.
	 *
	 * @param string $key         Setting.
	 * @param string $label       Row heading.
	 * @param string $placeholder Placeholder.
	 * @param string $help        Help text.
	 * @param int    $rows        Height.
	 */
	private static function textarea( $key, $label, $placeholder, $help = '', $rows = 6 ) {
		self::row(
			$label,
			sprintf(
				'<textarea id="%s" class="large-text" rows="%d" name="%s" placeholder="%s">%s</textarea>',
				esc_attr( 'hck-' . $key ),
				$rows,
				esc_attr( self::name( $key ) ),
				esc_attr( $placeholder ),
				esc_textarea( implode( "\n", (array) Settings::get( $key ) ) )
			),
			$help,
			'hck-' . $key
		);
	}
}
