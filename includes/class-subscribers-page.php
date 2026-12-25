<?php
/**
 * Tools > Newsletter subscribers.
 *
 * @package Headless_Commerce_Kit
 */

namespace HeadlessCommerceKit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists the subscribers, exports them, and takes one off the list.
 */
class Subscribers_Page {

	const SLUG     = 'hck-subscribers';
	const PER_PAGE = 50;

	/**
	 * Hooks the page.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
		add_action( 'admin_post_hck_export_subscribers', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_hck_remove_subscriber', array( __CLASS__, 'remove' ) );
	}

	/**
	 * Adds the page to the Tools menu.
	 */
	public static function add_page() {
		$title = __( 'Newsletter subscribers', 'headless-commerce-kit' );
		add_management_page( $title, $title, 'manage_options', self::SLUG, array( __CLASS__, 'render' ) );
	}

	/**
	 * Stops a request that an administrator did not send from the page.
	 *
	 * @param string $action The action's name.
	 */
	private static function check( $action ) {
		check_admin_referer( $action );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'headless-commerce-kit' ), '', array( 'response' => 403 ) );
		}
	}

	/**
	 * Downloads the list as a CSV file, one address per line.
	 */
	public static function export() {
		self::check( 'hck_export_subscribers' );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="newsletter-subscribers-' . gmdate( 'Y-m-d' ) . '.csv"' );
		echo "email\n";
		foreach ( Newsletter::subscribers() as $email ) {
			// A spreadsheet would run a cell that starts with one of these as a formula.
			$cell = preg_match( '/^[=+@-]/', $email ) ? "'" . $email : $email;
			// phpcs:ignore WordPress.Security.EscapeOutput -- a CSV file, not HTML.
			echo '"' . str_replace( '"', '""', $cell ) . "\"\n";
		}
		exit;
	}

	/**
	 * Takes an address off the list.
	 */
	public static function remove() {
		self::check( 'hck_remove_subscriber' );
		Newsletter::remove( sanitize_text_field( wp_unslash( $_POST['email'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification -- checked above.
		wp_safe_redirect( admin_url( 'tools.php?page=' . self::SLUG ) );
		exit;
	}

	/**
	 * Shows the page, newest first.
	 */
	public static function render() {
		$emails = array_reverse( Newsletter::subscribers() );
		$pages  = max( 1, (int) ceil( count( $emails ) / self::PER_PAGE ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the page to show.
		$page = min( $pages, max( 1, absint( $_GET['paged'] ?? 1 ) ) );
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<p>
				<?php
				/* translators: %s: number of subscribers */
				echo esc_html( sprintf( _n( '%s subscriber', '%s subscribers', count( $emails ), 'headless-commerce-kit' ), number_format_i18n( count( $emails ) ) ) );
				?>
			</p>
			<?php if ( $emails ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="hck_export_subscribers">
					<?php wp_nonce_field( 'hck_export_subscribers' ); ?>
					<?php submit_button( __( 'Download as CSV', 'headless-commerce-kit' ), 'secondary', 'export', false ); ?>
				</form>
				<br>
			<?php endif; ?>
			<table class="widefat striped">
				<thead><tr><th scope="col"><?php esc_html_e( 'Email', 'headless-commerce-kit' ); ?></th><th scope="col"></th></tr></thead>
				<tbody>
				<?php if ( ! $emails ) : ?>
					<tr><td colspan="2"><?php esc_html_e( 'No subscribers yet.', 'headless-commerce-kit' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( array_slice( $emails, ( $page - 1 ) * self::PER_PAGE, self::PER_PAGE ) as $email ) : ?>
					<tr>
						<td><?php echo esc_html( $email ); ?></td>
						<td>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="hck_remove_subscriber">
								<input type="hidden" name="email" value="<?php echo esc_attr( $email ); ?>">
								<?php wp_nonce_field( 'hck_remove_subscriber', '_wpnonce', true ); ?>
								<button type="submit" class="button-link button-link-delete"><?php esc_html_e( 'Remove', 'headless-commerce-kit' ); ?></button>
							</form>
						</td>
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
							'total'   => $pages,
						)
					)
				);
				?>
			</div></div>
		</div>
		<?php
	}
}
