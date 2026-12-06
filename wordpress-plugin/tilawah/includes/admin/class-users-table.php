<?php
/**
 * Users list: search, filters, sorting, pagination and bulk actions.
 *
 * @package Tilawah
 */

namespace Tilawah\Admin;

use Tilawah\Installer;
use Tilawah\Settings;
use Tilawah\User_Data;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Users table.
 */
class Users_Table extends \WP_List_Table {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'tilawah_user',
				'plural'   => 'tilawah_users',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Current filters from the request (read-only, validated).
	 *
	 * @return array
	 */
	public static function filters() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$status = isset( $_REQUEST['status'] ) ? sanitize_key( $_REQUEST['status'] ) : '';
		$role   = isset( $_REQUEST['role'] ) ? sanitize_key( $_REQUEST['role'] ) : '';
		$from   = isset( $_REQUEST['reg_from'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['reg_from'] ) ) : '';
		$to     = isset( $_REQUEST['reg_to'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['reg_to'] ) ) : '';
		$s      = isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '';
		// phpcs:enable
		return array(
			'status'   => array_key_exists( $status, User_Data::status_labels() ) ? $status : '',
			'role'     => ( $role && wp_roles()->is_role( $role ) ) ? $role : '',
			'reg_from' => \Tilawah\Activity::is_date( $from ) ? $from : '',
			'reg_to'   => \Tilawah\Activity::is_date( $to ) ? $to : '',
			's'        => mb_substr( $s, 0, 100 ),
		);
	}

	/**
	 * WP_User_Query arguments for the filters (shared with CSV export).
	 *
	 * @param array $f       Filters.
	 * @param array $extra   Extra args (orderby, order, number, paged).
	 * @return array
	 */
	public static function query_args( array $f, array $extra = array() ) {
		$cut  = time() - (int) Settings::get( 'inactive_days' ) * DAY_IN_SECONDS;
		$args = array(
			'count_total' => true,
			'fields'      => 'all',
		);
		if ( $f['s'] ) {
			$args['search']         = '*' . $f['s'] . '*';
			$args['search_columns'] = array( 'user_login', 'user_email', 'display_name', 'user_nicename' );
		}
		if ( $f['role'] ) {
			$args['role'] = $f['role'];
		}
		$date = array();
		if ( $f['reg_from'] ) {
			$date['after'] = $f['reg_from'] . ' 00:00:00';
		}
		if ( $f['reg_to'] ) {
			$date['before'] = $f['reg_to'] . ' 23:59:59';
		}
		if ( $date ) {
			$date['inclusive']  = true;
			$args['date_query'] = array( $date );
		}
		$not_suspended = array(
			'key'     => User_Data::META_STATUS,
			'compare' => 'NOT EXISTS',
		);
		switch ( $f['status'] ) {
			case 'suspended':
				$args['meta_query'] = array( array( 'key' => User_Data::META_STATUS, 'value' => User_Data::STATUS_SUSPENDED ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				break;
			case 'active':
				$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'relation' => 'AND',
					array( 'key' => User_Data::META_SEEN, 'value' => $cut, 'compare' => '>=', 'type' => 'NUMERIC' ),
					$not_suspended,
				);
				break;
			case 'inactive':
				$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'relation' => 'AND',
					array( 'key' => User_Data::META_SEEN, 'value' => $cut, 'compare' => '<', 'type' => 'NUMERIC' ),
					$not_suspended,
				);
				break;
			case 'never':
				$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'relation' => 'AND',
					array( 'key' => User_Data::META_SEEN, 'compare' => 'NOT EXISTS' ),
					$not_suspended,
				);
				break;
		}

		$orderby = $extra['orderby'] ?? 'registered';
		$order   = ( isset( $extra['order'] ) && 'asc' === strtolower( $extra['order'] ) ) ? 'ASC' : 'DESC';
		$metas   = array(
			'last_seen' => User_Data::META_SEEN,
			'listening' => User_Data::META_SECONDS,
			'logins'    => User_Data::META_LOGINS,
		);
		if ( isset( $metas[ $orderby ] ) ) {
			// Sort by a meta value while keeping users who don't have it (they sort last).
			$mq   = isset( $args['meta_query'] ) ? $args['meta_query'] : array();
			$mq[] = array(
				'relation' => 'OR',
				'tw_sort'  => array( 'key' => $metas[ $orderby ], 'type' => 'NUMERIC' ),
				array( 'key' => $metas[ $orderby ], 'compare' => 'NOT EXISTS' ),
			);
			$args['meta_query'] = $mq; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			$args['orderby']    = array( 'tw_sort' => $order, 'ID' => $order );
		} else {
			$map             = array(
				'name'       => 'display_name',
				'email'      => 'user_email',
				'registered' => 'registered',
			);
			$args['orderby'] = $map[ $orderby ] ?? 'registered';
			$args['order']   = $order;
		}
		if ( isset( $extra['number'] ) ) {
			$args['number'] = (int) $extra['number'];
			$args['paged']  = max( 1, (int) ( $extra['paged'] ?? 1 ) );
		}
		if ( isset( $extra['fields'] ) ) {
			$args['fields'] = $extra['fields'];
		}
		return $args;
	}

	/**
	 * Columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'cb'         => '<input type="checkbox" />',
			'name'       => __( 'User', 'tilawah' ),
			'status'     => __( 'Status', 'tilawah' ),
			'role'       => __( 'Role', 'tilawah' ),
			'registered' => __( 'Registered', 'tilawah' ),
			'last_seen'  => __( 'Last seen', 'tilawah' ),
			'location'   => __( 'Location', 'tilawah' ),
			'listening'  => __( 'Listening', 'tilawah' ),
			'logins'     => __( 'Logins', 'tilawah' ),
		);
	}

	/**
	 * Sortable columns.
	 *
	 * @return array
	 */
	protected function get_sortable_columns() {
		return array(
			'name'       => array( 'name', false ),
			'registered' => array( 'registered', true ),
			'last_seen'  => array( 'last_seen', true ),
			'listening'  => array( 'listening', true ),
			'logins'     => array( 'logins', true ),
		);
	}

	/**
	 * Bulk actions (only for managers).
	 *
	 * @return array
	 */
	protected function get_bulk_actions() {
		if ( ! current_user_can( Installer::CAP_MANAGE ) ) {
			return array();
		}
		return array(
			'suspend'    => __( 'Suspend', 'tilawah' ),
			'reactivate' => __( 'Reactivate', 'tilawah' ),
			'reset'      => __( 'Delete app data', 'tilawah' ),
			'export'     => __( 'Export to CSV', 'tilawah' ),
		);
	}

	/**
	 * Handle bulk actions (runs on load-, before output).
	 */
	public function process_bulk_action() {
		$action = $this->current_action();
		if ( ! $action || ! in_array( $action, array( 'suspend', 'reactivate', 'reset', 'export' ), true ) ) {
			return;
		}
		check_admin_referer( 'bulk-' . $this->_args['plural'] );
		if ( ! current_user_can( Installer::CAP_MANAGE ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'tilawah' ), 403 );
		}
		$ids = isset( $_REQUEST['users'] ) ? array_map( 'absint', (array) wp_unslash( $_REQUEST['users'] ) ) : array();
		$ids = array_filter( $ids );
		if ( ! $ids ) {
			Admin::notice( __( 'Select at least one user first.', 'tilawah' ), 'warning' );
		} elseif ( 'export' === $action ) {
			( new Export() )->users( array( 'include' => $ids ) );
			exit;
		} else {
			$res = Admin::apply_user_action( $ids, $action );
			$msg = Admin::action_message( $action, $res['done'] );
			if ( $res['skipped'] ) {
				/* translators: %d: number skipped. */
				$msg .= ' ' . sprintf( _n( '%d skipped (administrators, your own account, or no change needed).', '%d skipped (administrators, your own account, or no change needed).', $res['skipped'], 'tilawah' ), $res['skipped'] );
			}
			Admin::notice( $msg, $res['done'] ? 'success' : 'warning' );
		}
		wp_safe_redirect( remove_query_arg( array( 'action', 'action2', 'users', '_wpnonce', '_wp_http_referer' ), wp_get_referer() ? wp_get_referer() : Admin::url( 'tilawah-users' ) ) );
		exit;
	}

	/**
	 * Load rows.
	 */
	public function prepare_items() {
		$per_page = $this->get_items_per_page( 'tilawah_per_page', 20 );
		$f        = self::filters();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$orderby = isset( $_REQUEST['orderby'] ) ? sanitize_key( $_REQUEST['orderby'] ) : 'registered';
		$order   = isset( $_REQUEST['order'] ) ? sanitize_key( $_REQUEST['order'] ) : 'desc';
		// phpcs:enable
		$q = new \WP_User_Query(
			self::query_args(
				$f,
				array(
					'orderby' => $orderby,
					'order'   => $order,
					'number'  => $per_page,
					'paged'   => $this->get_pagenum(),
				)
			)
		);
		$this->items = $q->get_results();
		if ( $this->items ) {
			cache_users( wp_list_pluck( $this->items, 'ID' ) );
		}
		$this->set_pagination_args(
			array(
				'total_items' => (int) $q->get_total(),
				'per_page'    => $per_page,
			)
		);
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns(), 'name' );
	}

	/**
	 * Status links above the table.
	 *
	 * @return array
	 */
	protected function get_views() {
		$o       = \Tilawah\Stats::overview();
		$f       = self::filters();
		$counts  = array(
			''          => $o['site_users'],
			'active'    => $o['active'],
			'inactive'  => $o['inactive'],
			'never'     => $o['never'],
			'suspended' => $o['suspended'],
		);
		$labels  = array( '' => __( 'All', 'tilawah' ) ) + User_Data::status_labels();
		$views   = array();
		foreach ( $counts as $key => $n ) {
			$url           = Admin::url( 'tilawah-users', $key ? array( 'status' => $key ) : array() );
			$views[ $key ? $key : 'all' ] = sprintf(
				'<a href="%s"%s>%s <span class="count">(%s)</span></a>',
				esc_url( $url ),
				$f['status'] === $key ? ' class="current" aria-current="page"' : '',
				esc_html( $labels[ $key ] ),
				esc_html( number_format_i18n( $n ) )
			);
		}
		return $views;
	}

	/**
	 * Role and registration date filters.
	 *
	 * @param string $which top|bottom.
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}
		$f = self::filters();
		echo '<div class="alignleft actions tw-filters">';
		echo '<label class="screen-reader-text" for="tw-role">' . esc_html__( 'Filter by role', 'tilawah' ) . '</label>';
		echo '<select name="role" id="tw-role"><option value="">' . esc_html__( 'All roles', 'tilawah' ) . '</option>';
		foreach ( wp_roles()->get_names() as $key => $name ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $f['role'], $key, false ) . '>' . esc_html( translate_user_role( $name ) ) . '</option>';
		}
		echo '</select>';
		echo '<label for="tw-reg-from">' . esc_html__( 'Registered', 'tilawah' ) . '</label> <input type="date" id="tw-reg-from" name="reg_from" value="' . esc_attr( $f['reg_from'] ) . '">';
		echo ' <label for="tw-reg-to" class="screen-reader-text">' . esc_html__( 'to', 'tilawah' ) . '</label>– <input type="date" id="tw-reg-to" name="reg_to" value="' . esc_attr( $f['reg_to'] ) . '">';
		submit_button( __( 'Filter', 'tilawah' ), '', 'filter_action', false );
		if ( $f['role'] || $f['reg_from'] || $f['reg_to'] || $f['s'] || $f['status'] ) {
			echo ' <a class="button-link" href="' . esc_url( Admin::url( 'tilawah-users' ) ) . '">' . esc_html__( 'Clear filters', 'tilawah' ) . '</a>';
		}
		echo '</div>';
	}

	/**
	 * Checkbox.
	 *
	 * @param \WP_User $user User.
	 * @return string
	 */
	protected function column_cb( $user ) {
		/* translators: %s: user name. */
		return '<label class="screen-reader-text" for="tw-u-' . (int) $user->ID . '">' . esc_html( sprintf( __( 'Select %s', 'tilawah' ), $user->display_name ) ) . '</label><input type="checkbox" id="tw-u-' . (int) $user->ID . '" name="users[]" value="' . (int) $user->ID . '">';
	}

	/**
	 * Name column.
	 *
	 * @param \WP_User $user User.
	 * @return string
	 */
	protected function column_name( $user ) {
		$url     = Admin::url( 'tilawah-users', array( 'user' => $user->ID ) );
		$out     = '<div class="tw-user">' . get_avatar( $user->ID, 32, '', '', array( 'class' => 'tw-avatar' ) ) . '<div><a class="row-title" href="' . esc_url( $url ) . '">' . esc_html( $user->display_name ) . '</a><br><span class="tw-sub">' . esc_html( $user->user_email ) . '</span></div></div>';
		$actions = array( 'view' => '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Details', 'tilawah' ) . '</a>' );
		if ( current_user_can( 'edit_user', $user->ID ) ) {
			$actions['edit'] = '<a href="' . esc_url( get_edit_user_link( $user->ID ) ) . '">' . esc_html__( 'Edit profile', 'tilawah' ) . '</a>';
		}
		$actions['activity'] = '<a href="' . esc_url( Admin::url( 'tilawah-activity', array( 'user_id' => $user->ID ) ) ) . '">' . esc_html__( 'Activity', 'tilawah' ) . '</a>';
		return $out . $this->row_actions( $actions );
	}

	/**
	 * Default column.
	 *
	 * @param \WP_User $user   User.
	 * @param string   $column Column.
	 * @return string
	 */
	protected function column_default( $user, $column ) {
		switch ( $column ) {
			case 'status':
				return Admin::badge( User_Data::status_of( $user->ID ) );
			case 'role':
				$names = wp_roles()->get_names();
				return esc_html(
					implode(
						', ',
						array_map(
							static function ( $r ) use ( $names ) {
								return isset( $names[ $r ] ) ? translate_user_role( $names[ $r ] ) : $r;
							},
							$user->roles
						)
					)
				);
			case 'registered':
				$ts = strtotime( $user->user_registered . ' UTC' );
				return '<span title="' . esc_attr( wp_date( 'Y-m-d H:i', $ts ) ) . '">' . esc_html( wp_date( get_option( 'date_format' ), $ts ) ) . '</span>';
			case 'last_seen':
				$seen = (int) get_user_meta( $user->ID, User_Data::META_SEEN, true );
				return $seen ? '<span title="' . esc_attr( wp_date( 'Y-m-d H:i', $seen ) ) . '">' . esc_html( Admin::ago( $seen ) ) . '</span>' : '—';
			case 'location':
				$cc  = (string) get_user_meta( $user->ID, 'tilawah_country', true );
				$loc = (string) get_user_meta( $user->ID, 'tilawah_location', true );
				$ip  = (string) get_user_meta( $user->ID, 'tilawah_last_ip', true );
				return $cc || $ip ? esc_html( trim( \Tilawah\Visitors::flag( $cc ) . ' ' . $loc ) ) . ( $ip ? '<br><code class="tw-sub">' . esc_html( $ip ) . '</code>' : '' ) : '—';
			case 'listening':
				return esc_html( Admin::minutes( (int) get_user_meta( $user->ID, User_Data::META_SECONDS, true ) ) );
			case 'logins':
				return esc_html( number_format_i18n( (int) get_user_meta( $user->ID, User_Data::META_LOGINS, true ) ) );
		}
		return '';
	}

	/**
	 * Empty state.
	 */
	public function no_items() {
		esc_html_e( 'No users match these filters.', 'tilawah' );
	}
}
