<?php
/**
 * List table for App Passwords Overview.
 *
 * @package AppPasswordsOverview
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Lists application passwords across all users.
 */
class App_Passwords_Overview_List_Table extends WP_List_Table {

	/**
	 * All rows before filtering.
	 *
	 * @var array[]
	 */
	private $all_items;

	/**
	 * Current status filter.
	 *
	 * @var string
	 */
	private $status;

	/**
	 * Constructor.
	 *
	 * @param array[] $items Rows from App_Passwords_Overview::get_items().
	 */
	public function __construct( $items ) {
		parent::__construct(
			array(
				'singular' => 'app_password',
				'plural'   => 'app_passwords',
				'ajax'     => false,
			)
		);

		$this->all_items = $items;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view filter.
		$status       = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';
		$this->status = in_array( $status, array( 'all', 'review', 'never', 'stale', 'active' ), true ) ? $status : 'all';
	}

	/**
	 * Columns.
	 *
	 * @return string[]
	 */
	public function get_columns() {
		return array(
			'cb'        => '<input type="checkbox" />',
			'name'      => __( 'Name', 'app-passwords-overview' ),
			'user'      => __( 'User', 'app-passwords-overview' ),
			'created'   => __( 'Created', 'app-passwords-overview' ),
			'last_used' => __( 'Last Used', 'app-passwords-overview' ),
			'last_ip'   => __( 'Last IP', 'app-passwords-overview' ),
			'status'    => __( 'Status', 'app-passwords-overview' ),
		);
	}

	/**
	 * Sortable columns.
	 *
	 * @return array
	 */
	protected function get_sortable_columns() {
		return array(
			'name'      => array( 'name', false ),
			'user'      => array( 'user', false ),
			'created'   => array( 'created', true ),
			'last_used' => array( 'last_used', true ),
		);
	}

	/**
	 * Primary column.
	 *
	 * @return string
	 */
	protected function get_default_primary_column_name() {
		return 'name';
	}

	/**
	 * Bulk actions.
	 *
	 * @return string[]
	 */
	protected function get_bulk_actions() {
		return array(
			'revoke' => __( 'Revoke', 'app-passwords-overview' ),
		);
	}

	/**
	 * Status views.
	 *
	 * @return string[]
	 */
	protected function get_views() {
		$counts = array(
			'all'    => count( $this->all_items ),
			'review' => 0,
			'never'  => 0,
			'stale'  => 0,
			'active' => 0,
		);

		foreach ( $this->all_items as $item ) {
			++$counts[ $item['status'] ];

			if ( $item['needs_review'] ) {
				++$counts['review'];
			}
		}

		$labels = array(
			/* translators: %s: Number of passwords. */
			'all'    => _nx_noop( 'All <span class="count">(%s)</span>', 'All <span class="count">(%s)</span>', 'passwords', 'app-passwords-overview' ),
			/* translators: %s: Number of passwords. */
			'review' => _nx_noop( 'Needs review <span class="count">(%s)</span>', 'Needs review <span class="count">(%s)</span>', 'passwords', 'app-passwords-overview' ),
			/* translators: %s: Number of passwords. */
			'never'  => _nx_noop( 'Never used <span class="count">(%s)</span>', 'Never used <span class="count">(%s)</span>', 'passwords', 'app-passwords-overview' ),
			/* translators: %s: Number of passwords. */
			'stale'  => _nx_noop( 'Stale <span class="count">(%s)</span>', 'Stale <span class="count">(%s)</span>', 'passwords', 'app-passwords-overview' ),
			/* translators: %s: Number of passwords. */
			'active' => _nx_noop( 'Active <span class="count">(%s)</span>', 'Active <span class="count">(%s)</span>', 'passwords', 'app-passwords-overview' ),
		);

		$views = array();

		foreach ( $labels as $status => $label ) {
			if ( 'all' !== $status && ! $counts[ $status ] ) {
				continue;
			}

			$views[ $status ] = sprintf(
				'<a href="%1$s"%2$s>%3$s</a>',
				esc_url( App_Passwords_Overview::page_url( 'all' === $status ? array() : array( 'status' => $status ) ) ),
				$status === $this->status ? ' class="current" aria-current="page"' : '',
				sprintf( translate_nooped_plural( $label, $counts[ $status ], 'app-passwords-overview' ), number_format_i18n( $counts[ $status ] ) )
			);
		}

		return $views;
	}

	/**
	 * Filters, sorts and paginates the rows.
	 */
	public function prepare_items() {
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns(), $this->get_default_primary_column_name() );

		$status = $this->status;
		$items  = array_filter(
			$this->all_items,
			static function ( $item ) use ( $status ) {
				if ( 'all' === $status ) {
					return true;
				}

				if ( 'review' === $status ) {
					return $item['needs_review'];
				}

				return $item['status'] === $status;
			}
		);

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only sorting.
		$orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'last_used';
		$order   = isset( $_GET['order'] ) && 'asc' === strtolower( sanitize_key( wp_unslash( $_GET['order'] ) ) ) ? 'asc' : 'desc';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( ! in_array( $orderby, array( 'name', 'user', 'created', 'last_used' ), true ) ) {
			$orderby = 'last_used';
		}

		usort(
			$items,
			static function ( $a, $b ) use ( $orderby, $order ) {
				switch ( $orderby ) {
					case 'name':
						$result = strcasecmp( $a['name'], $b['name'] );
						break;
					case 'user':
						$result = strcasecmp( $a['user_login'], $b['user_login'] );
						break;
					default:
						$result = $a[ $orderby ] <=> $b[ $orderby ];
				}

				return 'asc' === $order ? $result : -$result;
			}
		);

		$per_page = 50;
		$total    = count( $items );

		$this->set_pagination_args(
			array(
				'total_items' => $total,
				'per_page'    => $per_page,
			)
		);

		$this->items = array_slice( $items, ( $this->get_pagenum() - 1 ) * $per_page, $per_page );
	}

	/**
	 * Message when there are no rows.
	 */
	public function no_items() {
		esc_html_e( 'No application passwords found.', 'app-passwords-overview' );
	}

	/**
	 * Keeps the status filter when the bulk action form is submitted.
	 *
	 * @param string $which Top or bottom.
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' === $which && 'all' !== $this->status ) {
			printf( '<input type="hidden" name="status" value="%s" />', esc_attr( $this->status ) );
		}
	}

	/**
	 * Checkbox column.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_cb( $item ) {
		if ( ! current_user_can( 'delete_app_password', $item['user_id'], $item['uuid'] ) ) {
			return '';
		}

		return sprintf(
			'<label class="screen-reader-text" for="app-password-%1$s">%2$s</label><input type="checkbox" id="app-password-%1$s" name="app_password[]" value="%3$s" />',
			esc_attr( $item['uuid'] ),
			/* translators: %s: Application password name. */
			esc_html( sprintf( __( 'Select %s', 'app-passwords-overview' ), $item['name'] ) ),
			esc_attr( $item['key'] )
		);
	}

	/**
	 * Name column with row actions.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_name( $item ) {
		$output = '<strong>' . esc_html( $item['name'] ) . '</strong>';

		$actions = array();

		if ( current_user_can( 'edit_user', $item['user_id'] ) ) {
			$actions['profile'] = sprintf(
				'<a href="%s">%s</a>',
				esc_url( get_edit_user_link( $item['user_id'] ) . '#application-passwords-section' ),
				esc_html__( 'View in profile', 'app-passwords-overview' )
			);
		}

		if ( current_user_can( 'delete_app_password', $item['user_id'], $item['uuid'] ) ) {
			$actions['delete'] = sprintf(
				'<a href="%1$s" class="app-passwords-overview-revoke" aria-label="%2$s">%3$s</a>',
				esc_url(
					App_Passwords_Overview::page_url(
						array(
							'action'       => 'revoke',
							'app_password' => array( $item['key'] ),
							'_wpnonce'     => wp_create_nonce( App_Passwords_Overview::NONCE_ACTION ),
						)
					)
				),
				/* translators: %s: Application password name. */
				esc_attr( sprintf( __( 'Revoke "%s"', 'app-passwords-overview' ), $item['name'] ) ),
				esc_html__( 'Revoke', 'app-passwords-overview' )
			);
		}

		return $output . $this->row_actions( $actions );
	}

	/**
	 * User column.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_user( $item ) {
		$label = esc_html( $item['user_login'] );

		if ( $item['display_name'] && $item['display_name'] !== $item['user_login'] ) {
			$label .= '<br /><span class="description">' . esc_html( $item['display_name'] ) . '</span>';
		}

		if ( current_user_can( 'edit_user', $item['user_id'] ) ) {
			return sprintf( '<a href="%s">%s</a>', esc_url( get_edit_user_link( $item['user_id'] ) ), $label );
		}

		return $label;
	}

	/**
	 * Created column.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_created( $item ) {
		return $this->format_date( $item['created'] );
	}

	/**
	 * Last used column.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_last_used( $item ) {
		if ( ! $item['last_used'] ) {
			return '&mdash;';
		}

		return $this->format_date( $item['last_used'] );
	}

	/**
	 * Last IP column.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_last_ip( $item ) {
		return $item['last_ip'] ? '<code>' . esc_html( $item['last_ip'] ) . '</code>' : '&mdash;';
	}

	/**
	 * Status column.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_status( $item ) {
		switch ( $item['status'] ) {
			case 'never':
				$label = __( 'Never used', 'app-passwords-overview' );
				break;
			case 'stale':
				$label = __( 'Stale', 'app-passwords-overview' );
				break;
			default:
				$label = __( 'Active', 'app-passwords-overview' );
		}

		if ( $item['needs_review'] ) {
			return '<strong>' . esc_html( $label ) . '</strong><br /><span class="description">' . esc_html__( 'Consider revoking', 'app-passwords-overview' ) . '</span>';
		}

		return esc_html( $label );
	}

	/**
	 * Formats a timestamp as a site-local date with a relative hint.
	 *
	 * @param int $timestamp Unix timestamp.
	 * @return string
	 */
	private function format_date( $timestamp ) {
		if ( ! $timestamp ) {
			return '&mdash;';
		}

		return sprintf(
			'<time datetime="%1$s">%2$s</time><br /><span class="description">%3$s</span>',
			esc_attr( gmdate( 'c', $timestamp ) ),
			esc_html( wp_date( get_option( 'date_format' ), $timestamp ) ),
			/* translators: %s: Human-readable time difference, e.g. "3 days". */
			esc_html( sprintf( __( '%s ago', 'app-passwords-overview' ), human_time_diff( $timestamp ) ) )
		);
	}
}
