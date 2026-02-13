<?php
/**
 * Plugin Name: Add Email WP Activity Log
 * Description: Adds an Email column to the WP Activity Log audit log table
 * Version: 1.0.0
 * Author: Closemarketing
 * Author URI: https://close.marketing
 * Text Domain: add-email-wp-activity-log
 * Requires Plugins: wp-security-audit-log
 *
 * @package WordPress
 * @author Closemarketing
 * @copyright 2026 Closemarketing
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds an Email column after the User column in WP Activity Log.
 *
 * WSAL bypasses the standard WordPress manage_columns filter by setting
 * _column_headers directly in prepare_items(). Therefore this plugin
 * uses JavaScript to inject the column into the rendered table and
 * collects emails server-side via the wsal_auditlog_row_user_data filter.
 */
class AEWPAL_Email_Column {

	/**
	 * Emails indexed by event ID.
	 *
	 * @var array
	 */
	private $emails = array();

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter( 'wsal_auditlog_row_user_data', array( $this, 'collect_user_email' ), 10, 2 );
		add_action( 'admin_footer', array( $this, 'render_email_column' ) );
	}

	/**
	 * Check if current screen is the audit log page.
	 *
	 * @return bool
	 */
	private function is_audit_log_page() {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return false;
		}

		return in_array(
			$screen->id,
			array( 'toplevel_page_wsal-auditlog', 'toplevel_page_wsal-auditlog-network' ),
			true
		);
	}

	/**
	 * Collect user email during user column rendering.
	 *
	 * Extracts the username from the data-user attribute in the user column
	 * HTML and stores the corresponding email address indexed by event ID.
	 *
	 * @param string $row_user_data User column HTML output.
	 * @param int    $event_id      Event database ID.
	 * @return string Unmodified user column HTML.
	 */
	public function collect_user_email( $row_user_data, $event_id ) {
		if ( preg_match( '/data-user="([^"]+)"/', $row_user_data, $matches ) ) {
			$user = get_user_by( 'login', $matches[1] );
			if ( $user instanceof \WP_User ) {
				$this->emails[ $event_id ] = $user->user_email;
			}
		}

		return $row_user_data;
	}

	/**
	 * Render the Email column via inline JavaScript.
	 *
	 * Injects a th in thead/tfoot and a td in each body row,
	 * positioned right after the User column.
	 *
	 * @return void
	 */
	public function render_email_column() {
		if ( ! $this->is_audit_log_page() ) {
			return;
		}

		$email_label = esc_js( __( 'Email', 'add-email-wp-activity-log' ) );
		?>
		<script>
		(function() {
			var emails = <?php echo wp_json_encode( $this->emails ); ?>;
			var label  = '<?php echo $email_label; // phpcs:ignore ?>';

			// Insert Email header after User in thead and tfoot.
			document.querySelectorAll( '.wp-list-table thead tr, .wp-list-table tfoot tr' ).forEach( function( tr ) {
				var userTh = tr.querySelector( 'th#user, th.column-user' );
				if ( ! userTh ) {
					return;
				}

				var emailTh       = document.createElement( 'th' );
				emailTh.className = 'manage-column column-user_email';
				emailTh.scope     = 'col';
				emailTh.textContent = label;
				userTh.parentNode.insertBefore( emailTh, userTh.nextSibling );
			});

			// Insert Email cell after User in each body row.
			document.querySelectorAll( '#the-list tr' ).forEach( function( row ) {
				var userTd = row.querySelector( 'td.column-user' );
				if ( ! userTd ) {
					return;
				}

				var emailTd       = document.createElement( 'td' );
				emailTd.className = 'column-user_email';

				var checkbox = row.querySelector( 'input[type="checkbox"]' );
				if ( checkbox && emails[ checkbox.value ] ) {
					emailTd.textContent = emails[ checkbox.value ];
				}

				userTd.parentNode.insertBefore( emailTd, userTd.nextSibling );
			});
		})();
		</script>
		<?php
	}
}

new AEWPAL_Email_Column();
