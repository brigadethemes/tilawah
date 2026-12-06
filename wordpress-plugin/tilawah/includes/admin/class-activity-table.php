<?php
/**
 * Activity list: filter by event, user, surah and dates; sortable and paged.
 *
 * @package Tilawah
 */

namespace Tilawah\Admin;

use Tilawah\Activity;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Activity table.
 */
class Activity_Table extends \WP_List_Table {

	/**
	 * Users already loaded.
	 *
	 * @var array
	 */
	private $users = array();

	/**
	 * Hide the user column (user details page).
	 *
	 * @var bool
	 */
	private $single_user;

	/**
	 * Constructor.
	 *
	 * @param bool $single_user Showing one user's activity.
	 */
	public function __construct( $single_user = false ) {
		$this->single_user = $single_user;
		parent::__construct(
			array(
				'singular' => 'tilawah_event',
				'plural'   => 'tilawah_events',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Validated filters.
	 *
	 * @return array
	 */
	public static function filters() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$f = array(
			'user_id' => isset( $_REQUEST['user_id'] ) ? absint( $_REQUEST['user_id'] ) : ( isset( $_REQUEST['user'] ) ? absint( $_REQUEST['user'] ) : 0 ),
			'event'   => isset( $_REQUEST['event'] ) ? sanitize_key( $_REQUEST['event'] ) : '',
			'surah'   => isset( $_REQUEST['surah'] ) ? absint( $_REQUEST['surah'] ) : 0,
			'from'    => isset( $_REQUEST['from'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['from'] ) ) : '',
			'to'      => isset( $_REQUEST['to'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['to'] ) ) : '',
			'search'  => isset( $_REQUEST['s'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ), 0, 100 ) : '',
		);
		// phpcs:enable
		if ( ! array_key_exists( $f['event'], Activity::events() ) ) {
			$f['event'] = '';
		}
		$f['surah'] = $f['surah'] >= 1 && $f['surah'] <= 114 ? $f['surah'] : 0;
		$f['from']  = Activity::is_date( $f['from'] ) ? $f['from'] : '';
		$f['to']    = Activity::is_date( $f['to'] ) ? $f['to'] : '';
		return $f;
	}

	/**
	 * Columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		$cols = array(
			'created_at' => __( 'Time', 'tilawah' ),
			'user'       => __( 'User', 'tilawah' ),
			'event'      => __( 'Event', 'tilawah' ),
			'surah'      => __( 'Surah', 'tilawah' ),
			'details'    => __( 'Details', 'tilawah' ),
		);
		if ( $this->single_user ) {
			unset( $cols['user'] );
		}
		return $cols;
	}

	/**
	 * Sortable columns.
	 *
	 * @return array
	 */
	protected function get_sortable_columns() {
		return array(
			'created_at' => array( 'created_at', true ),
			'event'      => array( 'event', false ),
			'surah'      => array( 'surah', false ),
		);
	}

	/**
	 * Load rows.
	 */
	public function prepare_items() {
		$per_page = $this->get_items_per_page( 'tilawah_per_page', 20 );
		$f        = self::filters();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$res = Activity::query(
			array_merge(
				$f,
				array(
					'per_page' => $per_page,
					'page'     => $this->get_pagenum(),
					'orderby'  => isset( $_REQUEST['orderby'] ) ? sanitize_key( $_REQUEST['orderby'] ) : 'created_at',
					'order'    => isset( $_REQUEST['order'] ) ? sanitize_key( $_REQUEST['order'] ) : 'desc',
				)
			)
		);
		// phpcs:enable
		$this->items = $res['rows'];
		$ids         = array_filter( array_unique( array_map( 'intval', wp_list_pluck( $this->items, 'user_id' ) ) ) );
		if ( $ids ) {
			foreach ( get_users( array( 'include' => $ids, 'fields' => array( 'ID', 'display_name' ) ) ) as $u ) {
				$this->users[ (int) $u->ID ] = $u->display_name;
			}
		}
		$this->set_pagination_args(
			array(
				'total_items' => $res['total'],
				'per_page'    => $per_page,
			)
		);
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns(), 'event' );
	}

	/**
	 * Filters.
	 *
	 * @param string $which top|bottom.
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}
		$f = self::filters();
		echo '<div class="alignleft actions tw-filters">';
		echo '<label class="screen-reader-text" for="tw-event">' . esc_html__( 'Event', 'tilawah' ) . '</label><select name="event" id="tw-event"><option value="">' . esc_html__( 'All events', 'tilawah' ) . '</option>';
		foreach ( Activity::events() as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $f['event'], $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		echo '<label class="screen-reader-text" for="tw-surah">' . esc_html__( 'Surah', 'tilawah' ) . '</label><select name="surah" id="tw-surah"><option value="">' . esc_html__( 'All surahs', 'tilawah' ) . '</option>';
		for ( $i = 1; $i <= 114; $i++ ) {
			echo '<option value="' . (int) $i . '"' . selected( $f['surah'], $i, false ) . '>' . esc_html( Activity::surah_name( $i ) ) . '</option>';
		}
		echo '</select>';
		echo '<label for="tw-from">' . esc_html__( 'From', 'tilawah' ) . '</label> <input type="date" id="tw-from" name="from" value="' . esc_attr( $f['from'] ) . '"> ';
		echo '<label for="tw-to">' . esc_html__( 'to', 'tilawah' ) . '</label> <input type="date" id="tw-to" name="to" value="' . esc_attr( $f['to'] ) . '">';
		submit_button( __( 'Filter', 'tilawah' ), '', 'filter_action', false );
		echo '</div>';
	}

	/**
	 * Time column.
	 *
	 * @param array $row Row.
	 * @return string
	 */
	protected function column_created_at( $row ) {
		$ts = strtotime( $row['created_at'] . ' UTC' );
		return '<time datetime="' . esc_attr( gmdate( 'c', $ts ) ) . '" title="' . esc_attr( Admin::local( $row['created_at'] ) ) . '">' . esc_html( wp_date( 'M j, H:i', $ts ) ) . '</time>';
	}

	/**
	 * Other columns.
	 *
	 * @param array  $row    Row.
	 * @param string $column Column.
	 * @return string
	 */
	protected function column_default( $row, $column ) {
		switch ( $column ) {
			case 'user':
				$id = (int) $row['user_id'];
				if ( ! $id ) {
					return '<span class="tw-sub">' . esc_html__( 'Unknown', 'tilawah' ) . '</span>';
				}
				if ( ! isset( $this->users[ $id ] ) ) {
					/* translators: %d: user ID. */
					return '<span class="tw-sub">' . esc_html( sprintf( __( 'Deleted user #%d', 'tilawah' ), $id ) ) . '</span>';
				}
				return '<a href="' . esc_url( Admin::url( 'tilawah-users', array( 'user' => $id ) ) ) . '">' . esc_html( $this->users[ $id ] ) . '</a>';
			case 'event':
				$labels = Activity::events();
				$cls    = in_array( $row['event'], array( 'login_failed', 'blocked', 'suspended' ), true ) ? 'tw-warn' : ( 'listen' === $row['event'] ? 'tw-listen' : '' );
				return '<span class="tw-event ' . esc_attr( $cls ) . '">' . esc_html( $labels[ $row['event'] ] ?? $row['event'] ) . '</span>';
			case 'surah':
				return $row['surah'] ? esc_html( Activity::surah_name( $row['surah'] ) ) : '—';
			case 'details':
				$bits = array();
				if ( $row['reciter'] ) {
					$bits[] = esc_html( $row['reciter'] );
				}
				$meta = $row['meta'] ? json_decode( $row['meta'], true ) : array();
				if ( isset( $meta['ayah'] ) ) {
					/* translators: %d: ayah number. */
					$bits[] = esc_html( sprintf( __( 'up to ayah %d', 'tilawah' ), $meta['ayah'] ) );
				}
				return $bits ? implode( ' · ', $bits ) : '';
		}
		return '';
	}

	/**
	 * Empty state.
	 */
	public function no_items() {
		esc_html_e( 'No activity recorded for these filters yet.', 'tilawah' );
	}
}
