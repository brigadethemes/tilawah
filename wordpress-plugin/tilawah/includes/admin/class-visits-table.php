<?php
/**
 * Visits list: time, who, IP, location, device, source, sections and time spent.
 *
 * @package Tilawah
 */

namespace Tilawah\Admin;

use Tilawah\Visitors;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Visits table.
 */
class Visits_Table extends \WP_List_Table {

	/**
	 * User names.
	 *
	 * @var array
	 */
	private $users = array();

	/**
	 * Single-user mode.
	 *
	 * @var int
	 */
	private $user_id;

	/**
	 * Constructor.
	 *
	 * @param int $user_id Limit to one user.
	 */
	public function __construct( $user_id = 0 ) {
		$this->user_id = (int) $user_id;
		parent::__construct(
			array(
				'singular' => 'tilawah_visit',
				'plural'   => 'tilawah_visits',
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
			'country' => isset( $_REQUEST['country'] ) ? strtoupper( sanitize_key( $_REQUEST['country'] ) ) : '',
			'source'  => isset( $_REQUEST['source'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['source'] ) ) : '',
			'device'  => isset( $_REQUEST['device'] ) ? sanitize_key( $_REQUEST['device'] ) : '',
			'who'     => isset( $_REQUEST['who'] ) ? sanitize_key( $_REQUEST['who'] ) : '',
			'search'  => isset( $_REQUEST['s'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ), 0, 60 ) : '',
		);
		// phpcs:enable
		$f['country'] = preg_match( '/^[A-Z]{2}$/', $f['country'] ) ? $f['country'] : '';
		$f['device']  = in_array( $f['device'], array( 'mobile', 'tablet', 'desktop' ), true ) ? $f['device'] : '';
		$f['who']     = in_array( $f['who'], array( 'signed', 'guest' ), true ) ? $f['who'] : '';
		$f['source']  = mb_substr( $f['source'], 0, 40 );
		return $f;
	}

	/**
	 * Columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		$c = array(
			'started_at' => __( 'Time', 'tilawah' ),
			'who'        => __( 'Visitor', 'tilawah' ),
			'location'   => __( 'Location', 'tilawah' ),
			'ip'         => __( 'IP address', 'tilawah' ),
			'device'     => __( 'Device', 'tilawah' ),
			'source'     => __( 'Came from', 'tilawah' ),
			'pages'      => __( 'Sections', 'tilawah' ),
			'seconds'    => __( 'Time spent', 'tilawah' ),
		);
		if ( $this->user_id ) {
			unset( $c['who'] );
		}
		return $c;
	}

	/**
	 * Sortable.
	 *
	 * @return array
	 */
	protected function get_sortable_columns() {
		return array(
			'started_at' => array( 'started_at', true ),
			'pages'      => array( 'pages', true ),
			'seconds'    => array( 'seconds', true ),
			'location'   => array( 'country', false ),
		);
	}

	/**
	 * Load rows.
	 */
	public function prepare_items() {
		$per_page = $this->get_items_per_page( 'tilawah_per_page', 20 );
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$res = Visitors::visits(
			array_merge(
				self::filters(),
				array(
					'user_id'  => $this->user_id,
					'per_page' => $per_page,
					'page'     => $this->get_pagenum(),
					'orderby'  => isset( $_REQUEST['orderby'] ) ? sanitize_key( $_REQUEST['orderby'] ) : 'started_at',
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
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns(), 'location' );
	}

	/**
	 * Filters.
	 *
	 * @param string $which top|bottom.
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which || $this->user_id ) {
			return;
		}
		$f = self::filters();
		echo '<div class="alignleft actions tw-filters">';
		echo '<label class="screen-reader-text" for="tw-who">' . esc_html__( 'Visitor type', 'tilawah' ) . '</label><select name="who" id="tw-who"><option value="">' . esc_html__( 'Everyone', 'tilawah' ) . '</option><option value="signed"' . selected( $f['who'], 'signed', false ) . '>' . esc_html__( 'Signed-in users', 'tilawah' ) . '</option><option value="guest"' . selected( $f['who'], 'guest', false ) . '>' . esc_html__( 'Guests', 'tilawah' ) . '</option></select>';
		echo '<label class="screen-reader-text" for="tw-device">' . esc_html__( 'Device', 'tilawah' ) . '</label><select name="device" id="tw-device"><option value="">' . esc_html__( 'All devices', 'tilawah' ) . '</option>';
		foreach ( array( 'mobile' => __( 'Mobile', 'tilawah' ), 'tablet' => __( 'Tablet', 'tilawah' ), 'desktop' => __( 'Desktop', 'tilawah' ) ) as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $f['device'], $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select>';
		if ( $f['country'] ) {
			echo '<input type="hidden" name="country" value="' . esc_attr( $f['country'] ) . '">';
		}
		if ( $f['source'] ) {
			echo '<input type="hidden" name="source" value="' . esc_attr( $f['source'] ) . '">';
		}
		submit_button( __( 'Filter', 'tilawah' ), '', 'filter_action', false );
		if ( array_filter( $f ) ) {
			echo ' <a class="button-link" href="' . esc_url( Admin::url( 'tilawah-audience' ) ) . '#tw-visits">' . esc_html__( 'Clear filters', 'tilawah' ) . '</a>';
		}
		echo '</div>';
	}

	/**
	 * Columns.
	 *
	 * @param array  $r      Row.
	 * @param string $column Column.
	 * @return string
	 */
	protected function column_default( $r, $column ) {
		switch ( $column ) {
			case 'started_at':
				$ts = strtotime( $r['started_at'] . ' UTC' );
				return '<time datetime="' . esc_attr( gmdate( 'c', $ts ) ) . '" title="' . esc_attr( Admin::local( $r['started_at'] ) ) . '">' . esc_html( wp_date( 'M j, H:i', $ts ) ) . '</time>' . ( $r['is_new'] ? ' <span class="tw-badge tw-active">' . esc_html__( 'new', 'tilawah' ) . '</span>' : '' );
			case 'who':
				$id = (int) $r['user_id'];
				if ( $id ) {
					return isset( $this->users[ $id ] ) ? '<a href="' . esc_url( Admin::url( 'tilawah-users', array( 'user' => $id ) ) ) . '">' . esc_html( $this->users[ $id ] ) . '</a>' : esc_html( '#' . $id );
				}
				/* translators: %s: short visitor ID. */
				return '<span class="tw-sub" title="' . esc_attr__( 'Guest (not signed in), identified by a random ID in their browser', 'tilawah' ) . '">' . esc_html( sprintf( __( 'Guest %s', 'tilawah' ), substr( $r['visitor'], 0, 6 ) ) ) . '</span>';
			case 'location':
				if ( ! $r['country'] ) {
					return '<span class="tw-sub">' . esc_html( 'pending' === $r['geo_src'] ? __( 'Looking up…', 'tilawah' ) : __( 'Unknown', 'tilawah' ) ) . '</span>';
				}
				$place = trim( $r['city'] . ( $r['city'] && $r['region'] && $r['region'] !== $r['city'] ? ', ' . $r['region'] : '' ) );
				return esc_html( Visitors::flag( $r['country'] ) . ' ' . ( $place ? $place . ', ' : '' ) . ( $r['country_name'] ? $r['country_name'] : $r['country'] ) ) . ( $r['tz'] ? '<br><span class="tw-sub">' . esc_html( $r['tz'] ) . '</span>' : '' );
			case 'ip':
				return $r['ip'] ? '<code>' . esc_html( $r['ip'] ) . '</code>' : '—';
			case 'device':
				return esc_html( ucfirst( $r['device'] ) . ' · ' . $r['browser'] . ' · ' . $r['os'] ) . ( $r['lang'] ? '<br><span class="tw-sub">' . esc_html( $r['lang'] . ( $r['screen'] ? ' · ' . $r['screen'] : '' ) ) . '</span>' : '' );
			case 'source':
				$out = esc_html( $r['source'] );
				if ( $r['ref_host'] && $r['source'] !== $r['ref_host'] ) {
					$out .= '<br><span class="tw-sub" title="' . esc_attr( $r['referrer'] ) . '">' . esc_html( $r['ref_host'] ) . '</span>';
				}
				if ( $r['landing'] ) {
					/* translators: %s: page path. */
					$out .= '<br><span class="tw-sub">' . esc_html( sprintf( __( 'Landed on %s', 'tilawah' ), $r['landing'] ) ) . '</span>';
				}
				return $out;
			case 'pages':
				return esc_html( number_format_i18n( $r['pages'] ) );
			case 'seconds':
				$s = (int) $r['seconds'];
				return esc_html( $s >= 60 ? floor( $s / 60 ) . 'm ' . ( $s % 60 ) . 's' : $s . 's' );
		}
		return '';
	}

	/**
	 * Empty state.
	 */
	public function no_items() {
		esc_html_e( 'No visits match these filters yet.', 'tilawah' );
	}
}
