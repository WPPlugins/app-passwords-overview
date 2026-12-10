<?php
/**
 * Admin screen and data access for App Passwords Overview.
 *
 * @package AppPasswordsOverview
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main plugin class.
 */
class App_Passwords_Overview {

	/**
	 * Admin page slug.
	 */
	const PAGE_SLUG = 'app-passwords-overview';

	/**
	 * Nonce action shared by row and bulk revoke actions.
	 * Matches the action WP_List_Table uses for its bulk nonce.
	 */
	const NONCE_ACTION = 'bulk-app_passwords';

	/**
	 * Hook suffix of the admin page.
	 *
	 * @var string
	 */
	private static $hook_suffix = '';

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_page' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( APP_PASSWORDS_OVERVIEW_DIR . 'app-passwords-overview.php' ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Number of days without use after which a password counts as stale.
	 *
	 * @return int
	 */
	public static function stale_days() {
		/**
		 * Filters the number of days without use after which an application password is flagged as stale.
		 *
		 * @param int $days Number of days. Default 90.
		 */
		$days = (int) apply_filters( 'app_passwords_overview_stale_days', 90 );

		return max( 1, $days );
	}

	/**
	 * Adds the Users > Application Passwords screen.
	 */
	public static function register_page() {
		self::$hook_suffix = add_users_page(
			__( 'Application Passwords Overview', 'app-passwords-overview' ),
			__( 'Application Passwords', 'app-passwords-overview' ),
			'list_users',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);

		if ( self::$hook_suffix ) {
			add_action( 'load-' . self::$hook_suffix, array( __CLASS__, 'handle_actions' ) );
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		}
	}

	/**
	 * Loads the confirmation script on the plugin screen only.
	 *
	 * @param string $hook_suffix Current admin page.
	 */
	public static function enqueue_assets( $hook_suffix ) {
		if ( self::$hook_suffix !== $hook_suffix ) {
			return;
		}

		wp_enqueue_script(
			'app-passwords-overview-admin',
			plugins_url( 'assets/js/admin.js', APP_PASSWORDS_OVERVIEW_DIR . 'app-passwords-overview.php' ),
			array(),
			APP_PASSWORDS_OVERVIEW_VERSION,
			array( 'in_footer' => true )
		);

		wp_localize_script(
			'app-passwords-overview-admin',
			'appPasswordsOverview',
			array(
				'confirmOne'  => __( 'Revoke this application password? Any app using it will stop working.', 'app-passwords-overview' ),
				'confirmBulk' => __( 'Revoke the selected application passwords? Any apps using them will stop working.', 'app-passwords-overview' ),
			)
		);
	}

	/**
	 * Adds a "View passwords" link on the Plugins screen.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		if ( current_user_can( 'list_users' ) ) {
			$links[] = sprintf(
				'<a href="%s">%s</a>',
				esc_url( self::page_url() ),
				esc_html__( 'View passwords', 'app-passwords-overview' )
			);
		}

		return $links;
	}

	/**
	 * URL of the admin page.
	 *
	 * @param array $args Extra query args.
	 * @return string
	 */
	public static function page_url( $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::PAGE_SLUG ), $args ), admin_url( 'users.php' ) );
	}

	/**
	 * Collects every application password the current user is allowed to see.
	 *
	 * @return array[] List of password rows.
	 */
	public static function get_items() {
		if ( ! class_exists( 'WP_Application_Passwords' ) ) {
			return array();
		}

		// Only users that have at least one application password stored.
		$user_ids = get_users(
			array(
				'meta_key' => WP_Application_Passwords::USERMETA_KEY_APPLICATION_PASSWORDS, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Admin-only screen; avoids loading every user.
				'fields'   => 'ID',
				'number'   => -1,
			)
		);

		$items     = array();
		$threshold = time() - ( self::stale_days() * DAY_IN_SECONDS );

		foreach ( $user_ids as $user_id ) {
			$user_id = (int) $user_id;

			if ( ! current_user_can( 'list_app_passwords', $user_id ) ) {
				continue;
			}

			$user = get_userdata( $user_id );

			if ( ! $user ) {
				continue;
			}

			foreach ( WP_Application_Passwords::get_user_application_passwords( $user_id ) as $password ) {
				$last_used = empty( $password['last_used'] ) ? 0 : (int) $password['last_used'];
				$created   = empty( $password['created'] ) ? 0 : (int) $password['created'];

				if ( ! $last_used ) {
					$status = 'never';
				} elseif ( $last_used < $threshold ) {
					$status = 'stale';
				} else {
					$status = 'active';
				}

				$items[] = array(
					'key'          => $user_id . ':' . $password['uuid'],
					'user_id'      => $user_id,
					'user_login'   => $user->user_login,
					'display_name' => $user->display_name,
					'uuid'         => $password['uuid'],
					'name'         => isset( $password['name'] ) ? $password['name'] : '',
					'created'      => $created,
					'last_used'    => $last_used,
					'last_ip'      => isset( $password['last_ip'] ) ? (string) $password['last_ip'] : '',
					'status'       => $status,
					'needs_review' => 'stale' === $status || ( 'never' === $status && $created && $created < $threshold ),
				);
			}
		}

		return $items;
	}

	/**
	 * Handles row and bulk revoke actions before any output.
	 */
	public static function handle_actions() {
		if ( ! current_user_can( 'list_users' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'app-passwords-overview' ), 403 );
		}

		$action = '';

		foreach ( array( 'action', 'action2' ) as $field ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is verified below before anything changes.
			if ( isset( $_REQUEST[ $field ] ) && 'revoke' === sanitize_key( wp_unslash( $_REQUEST[ $field ] ) ) ) {
				$action = 'revoke';
				break;
			}
		}

		if ( 'revoke' !== $action ) {
			return;
		}

		check_admin_referer( self::NONCE_ACTION );

		$keys = isset( $_REQUEST['app_password'] ) ? (array) wp_unslash( $_REQUEST['app_password'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each key is parsed and validated below.

		$revoked = 0;
		$failed  = 0;

		foreach ( $keys as $key ) {
			$parts = explode( ':', (string) $key, 2 );

			if ( 2 !== count( $parts ) ) {
				++$failed;
				continue;
			}

			$user_id = absint( $parts[0] );
			$uuid    = wp_is_uuid( $parts[1], 4 ) ? $parts[1] : '';

			if ( ! $user_id || ! $uuid ) {
				++$failed;
				continue;
			}

			if ( ! current_user_can( 'delete_app_password', $user_id, $uuid ) ) {
				++$failed;
				continue;
			}

			$result = WP_Application_Passwords::delete_application_password( $user_id, $uuid );

			if ( true === $result ) {
				++$revoked;
			} else {
				++$failed;
			}
		}

		wp_safe_redirect(
			self::page_url(
				array(
					'revoked' => $revoked,
					'failed'  => $failed,
				)
			)
		);
		exit;
	}

	/**
	 * Renders the admin page.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'list_users' ) ) {
			return;
		}

		require_once APP_PASSWORDS_OVERVIEW_DIR . 'includes/class-app-passwords-overview-list-table.php';

		$table = new App_Passwords_Overview_List_Table( self::get_items() );
		$table->prepare_items();

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only notice counts set by our own redirect.
		$revoked = isset( $_GET['revoked'] ) ? absint( $_GET['revoked'] ) : 0;
		$failed  = isset( $_GET['failed'] ) ? absint( $_GET['failed'] ) : 0;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Application Passwords', 'app-passwords-overview' ); ?></h1>

			<?php if ( ! wp_is_application_passwords_available() ) : ?>
				<div class="notice notice-warning inline">
					<p><?php esc_html_e( 'Application passwords are currently disabled on this site, so none of the passwords below can be used to sign in. They are still listed so you can clean them up.', 'app-passwords-overview' ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( $revoked ) : ?>
				<div class="notice notice-success is-dismissible">
					<p>
						<?php
						printf(
							/* translators: %d: Number of application passwords revoked. */
							esc_html( _n( '%d application password revoked.', '%d application passwords revoked.', $revoked, 'app-passwords-overview' ) ),
							(int) $revoked
						);
						?>
					</p>
				</div>
			<?php endif; ?>

			<?php if ( $failed ) : ?>
				<div class="notice notice-error is-dismissible">
					<p>
						<?php
						printf(
							/* translators: %d: Number of application passwords that could not be revoked. */
							esc_html( _n( '%d application password could not be revoked.', '%d application passwords could not be revoked.', $failed, 'app-passwords-overview' ) ),
							(int) $failed
						);
						?>
					</p>
				</div>
			<?php endif; ?>

			<p>
				<?php
				printf(
					/* translators: %d: Number of days. */
					esc_html__( 'Every application password on this site that you are allowed to manage. Passwords not used in the last %d days are marked as stale.', 'app-passwords-overview' ),
					(int) self::stale_days()
				);
				?>
			</p>

			<?php $table->views(); ?>

			<form method="get">
				<input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE_SLUG ); ?>" />
				<?php $table->display(); ?>
			</form>
		</div>
		<?php
	}
}
