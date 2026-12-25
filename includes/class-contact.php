<?php
/**
 * The storefront's contact form: POST /wp-json/wc/v3/contact.
 *
 * @package Headless_Commerce_Kit
 */

namespace HeadlessCommerceKit;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores contact messages, emails them to the shop, and lists them under Tools.
 */
class Contact {

	const TABLE_VERSION        = '1';
	const TABLE_VERSION_OPTION = 'hck_contact_table_version';
	const PER_PAGE             = 20;

	/**
	 * Hooks the module.
	 */
	public static function init() {
		if ( self::TABLE_VERSION !== get_option( self::TABLE_VERSION_OPTION ) ) {
			self::create_table();
		}
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
		add_action( 'admin_menu', array( __CLASS__, 'add_messages_page' ) );
	}

	/**
	 * The table's name. The contact-form plugin made the same one, so its messages carry over.
	 *
	 * @return string
	 */
	private static function table() {
		global $wpdb;
		return $wpdb->prefix . 'contact_form';
	}

	/**
	 * Whether the table exists.
	 *
	 * @return bool
	 */
	public static function table_exists() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return self::table() === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( self::table() ) ) );
	}

	/**
	 * Creates the table, unless the contact-form plugin already did.
	 */
	private static function create_table() {
		global $wpdb;

		if ( ! self::table_exists() ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
			dbDelta(
				'CREATE TABLE ' . self::table() . " (
				id int NOT NULL AUTO_INCREMENT,
				name varchar(255) NOT NULL,
				phone varchar(50),
				email varchar(255) NOT NULL,
				comment text NOT NULL,
				created_at datetime DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id)
				) {$wpdb->get_charset_collate()};"
			);
		}

		if ( self::table_exists() ) {
			update_option( self::TABLE_VERSION_OPTION, self::TABLE_VERSION );
		}
	}

	/**
	 * Registers the route.
	 */
	public static function register_routes() {
		register_rest_route(
			'wc/v3',
			'/contact',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'receive' ),
				'permission_callback' => array( Guard::class, 'check_storefront' ),
			)
		);
	}

	/**
	 * Receives a message.
	 *
	 * @param \WP_REST_Request $request Request with `name`, `email`, `comment` and optionally `phone`.
	 * @return \WP_REST_Response|WP_Error
	 */
	public static function receive( $request ) {
		global $wpdb;

		$message = array();
		foreach ( array( 'name', 'phone', 'email', 'comment' ) as $field ) {
			$value             = $request->get_param( $field );
			$value             = is_scalar( $value ) ? (string) $value : '';
			$message[ $field ] = 'comment' === $field ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
		}

		if ( '' === $message['name'] || '' === $message['comment'] || ! is_email( $message['email'] ) ) {
			return new WP_Error( 'invalid_message', __( 'Please fill in your name, a valid email address and a message.', 'headless-commerce-kit' ), array( 'status' => 400 ) );
		}
		if ( mb_strlen( $message['name'] ) > 255 || mb_strlen( $message['phone'] ) > 50 || mb_strlen( $message['email'] ) > 255 || mb_strlen( $message['comment'] ) > 5000 ) {
			return new WP_Error( 'message_too_long', __( 'Your message is too long.', 'headless-commerce-kit' ), array( 'status' => 400 ) );
		}

		/**
		 * Filters whether a message is accepted, for a captcha or spam check.
		 *
		 * @param true|WP_Error    $accepted Return a WP_Error to refuse the message.
		 * @param array            $message  The cleaned message.
		 * @param \WP_REST_Request $request  The request.
		 */
		$accepted = apply_filters( 'hck_contact_accept', true, $message, $request );
		if ( is_wp_error( $accepted ) ) {
			return $accepted;
		}

		if ( Guard::is_limited( 'contact', $message['email'], Settings::number( 'contact_per_hour' ) ) || Guard::visitor_is_limited( 'contact', $request ) ) {
			return new WP_Error( 'too_many_messages', __( 'You have sent several messages already. Please try again later.', 'headless-commerce-kit' ), array( 'status' => 429 ) );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the plugin's own table.
		if ( ! $wpdb->insert( self::table(), $message + array( 'created_at' => current_time( 'mysql' ) ) ) ) {
			return new WP_Error( 'message_not_saved', __( 'Your message could not be saved. Please try again.', 'headless-commerce-kit' ), array( 'status' => 500 ) );
		}
		Guard::count( 'contact', $message['email'], HOUR_IN_SECONDS );

		self::notify( $message );

		return rest_ensure_response(
			array(
				'success' => true,
				'message' => __( 'Message sent successfully!', 'headless-commerce-kit' ),
			)
		);
	}

	/**
	 * Emails a message to the shop. The message is saved by then, so a failed email loses nothing.
	 *
	 * @param array $message The cleaned message.
	 */
	private static function notify( $message ) {
		$to = Settings::get( 'contact_email' );
		$to = $to ? $to : get_option( 'admin_email' );

		wp_mail(
			$to,
			/* translators: %s: sender's name */
			sprintf( __( 'New contact message from %s', 'headless-commerce-kit' ), $message['name'] ),
			sprintf(
				/* translators: 1: name, 2: email address, 3: phone number, 4: message */
				__( "Name: %1\$s\nEmail: %2\$s\nPhone: %3\$s\n\n%4\$s", 'headless-commerce-kit' ),
				$message['name'],
				$message['email'],
				$message['phone'],
				$message['comment']
			),
			array( 'Reply-To: ' . $message['email'] )
		);
	}

	/**
	 * Adds Tools > Contact messages.
	 */
	public static function add_messages_page() {
		$title = __( 'Contact messages', 'headless-commerce-kit' );
		add_management_page( $title, $title, 'manage_options', 'hck-contact-messages', array( __CLASS__, 'render_messages_page' ) );
	}

	/**
	 * Lists the messages, newest first.
	 */
	public static function render_messages_page() {
		global $wpdb;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the page to show.
		$page = max( 1, absint( $_GET['paged'] ?? 1 ) );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table.
		$table = self::table();
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} ORDER BY id DESC LIMIT %d OFFSET %d", self::PER_PAGE, ( $page - 1 ) * self::PER_PAGE ) );
		// phpcs:enable
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<table class="widefat striped">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Received', 'headless-commerce-kit' ); ?></th>
						<th scope="col"><?php esc_html_e( 'From', 'headless-commerce-kit' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Phone', 'headless-commerce-kit' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Message', 'headless-commerce-kit' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php if ( ! $rows ) : ?>
					<tr><td colspan="4"><?php esc_html_e( 'No messages yet.', 'headless-commerce-kit' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $row->created_at ) ); ?></td>
						<td><?php echo esc_html( $row->name ); ?><br><a href="<?php echo esc_url( 'mailto:' . $row->email ); ?>"><?php echo esc_html( $row->email ); ?></a></td>
						<td><?php echo esc_html( $row->phone ); ?></td>
						<td><?php echo nl2br( esc_html( $row->comment ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<div class="tablenav"><div class="tablenav-pages">
				<?php
				echo wp_kses_post(
					(string) paginate_links(
						array(
							'base'    => add_query_arg( 'paged', '%#%' ),
							'format'  => '',
							'current' => $page,
							'total'   => max( 1, (int) ceil( $total / self::PER_PAGE ) ),
						)
					)
				);
				?>
			</div></div>
		</div>
		<?php
	}
}
