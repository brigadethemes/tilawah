<?php
/**
 * Logs list.
 *
 * @package Tilawah
 */

namespace Tilawah\Admin;

use Tilawah\Logger;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Logs table.
 */
class Logs_Table extends \WP_List_Table {

	/**
	 * User names.
	 *
	 * @var array
	 */
	private $users = array();

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'tilawah_log',
				'plural'   => 'tilawah_logs',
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
		$channel = isset( $_REQUEST['channel'] ) ? sanitize_key( $_REQUEST['channel'] ) : '';
		$level   = isset( $_REQUEST['level'] ) ? sanitize_key( $_REQUEST['level'] ) : '';
		$search  = isset( $_REQUEST['s'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ), 0, 100 ) : '';
		// phpcs:enable
		return array(
			'channel' => in_array( $channel, Logger::CHANNELS, true ) ? $channel : '',
			'level'   => in_array( $level, Logger::LEVELS, true ) ? $level : '',
			'search'  => $search,
		);
	}

	/**
	 * Channel labels.
	 *
	 * @return array
	 */
	public static function channels() {
		return array(
			'audit'    => __( 'Admin actions', 'tilawah' ),
			'security' => __( 'Security', 'tilawah' ),
			'error'    => __( 'Errors', 'tilawah' ),
			'system'   => __( 'System', 'tilawah' ),
		);
	}

	/**
	 * Columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'created_at' => __( 'Time', 'tilawah' ),
			'level'      => __( 'Level', 'tilawah' ),
			'channel'    => __( 'Type', 'tilawah' ),
			'message'    => __( 'Message', 'tilawah' ),
			'user_id'    => __( 'By', 'tilawah' ),
			'ip'         => __( 'IP', 'tilawah' ),
		);
	}

	/**
	 * Sortable.
	 *
	 * @return array
	 */
	protected function get_sortable_columns() {
		return array(
			'created_at' => array( 'created_at', true ),
			'level'      => array( 'level', false ),
			'channel'    => array( 'channel', false ),
		);
	}

	/**
	 * Load rows.
	 */
	public function prepare_items() {
		$per_page = $this->get_items_per_page( 'tilawah_per_page', 20 );
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$res = Logger::query(
			array_merge(
				self::filters(),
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
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns(), 'message' );
	}

	/**
	 * Channel tabs.
	 *
	 * @return array
	 */
	protected function get_views() {
		$f     = self::filters();
		$views = array(
			'all' => '<a href="' . esc_url( Admin::url( 'tilawah-logs' ) ) . '"' . ( '' === $f['channel'] ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html__( 'All', 'tilawah' ) . '</a>',
		);
		foreach ( self::channels() as $key => $label ) {
			$views[ $key ] = '<a href="' . esc_url( Admin::url( 'tilawah-logs', array( 'channel' => $key ) ) ) . '"' . ( $f['channel'] === $key ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>';
		}
		return $views;
	}

	/**
	 * Level filter.
	 *
	 * @param string $which top|bottom.
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}
		$f = self::filters();
		echo '<div class="alignleft actions"><label class="screen-reader-text" for="tw-level">' . esc_html__( 'Level', 'tilawah' ) . '</label><select name="level" id="tw-level"><option value="">' . esc_html__( 'All levels', 'tilawah' ) . '</option>';
		foreach ( Logger::LEVELS as $l ) {
			echo '<option value="' . esc_attr( $l ) . '"' . selected( $f['level'], $l, false ) . '>' . esc_html( ucfirst( $l ) ) . '</option>';
		}
		echo '</select>';
		submit_button( __( 'Filter', 'tilawah' ), '', 'filter_action', false );
		echo '</div>';
	}

	/**
	 * Columns.
	 *
	 * @param array  $row    Row.
	 * @param string $column Column.
	 * @return string
	 */
	protected function column_default( $row, $column ) {
		switch ( $column ) {
			case 'created_at':
				$ts = strtotime( $row['created_at'] . ' UTC' );
				return '<time datetime="' . esc_attr( gmdate( 'c', $ts ) ) . '" title="' . esc_attr( Admin::local( $row['created_at'] ) ) . '">' . esc_html( wp_date( 'M j, H:i:s', $ts ) ) . '</time>';
			case 'level':
				return '<span class="tw-level tw-level-' . esc_attr( $row['level'] ) . '">' . esc_html( ucfirst( $row['level'] ) ) . '</span>';
			case 'channel':
				$c = self::channels();
				return esc_html( $c[ $row['channel'] ] ?? $row['channel'] );
			case 'message':
				$out = esc_html( $row['message'] );
				if ( $row['context'] ) {
					$out .= '<details class="tw-context"><summary>' . esc_html__( 'Details', 'tilawah' ) . '</summary><pre>' . esc_html( wp_json_encode( json_decode( $row['context'], true ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ) . '</pre></details>';
				}
				return $out;
			case 'user_id':
				$id = (int) $row['user_id'];
				if ( ! $id ) {
					return '<span class="tw-sub">' . esc_html__( 'System', 'tilawah' ) . '</span>';
				}
				return isset( $this->users[ $id ] ) ? '<a href="' . esc_url( Admin::url( 'tilawah-users', array( 'user' => $id ) ) ) . '">' . esc_html( $this->users[ $id ] ) . '</a>' : esc_html( '#' . $id );
			case 'ip':
				return $row['ip'] ? '<code>' . esc_html( $row['ip'] ) . '</code>' : '—';
		}
		return '';
	}

	/**
	 * Empty state.
	 */
	public function no_items() {
		esc_html_e( 'Nothing logged here yet.', 'tilawah' );
	}
}
