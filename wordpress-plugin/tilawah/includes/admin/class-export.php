<?php
/**
 * CSV and JSON exports, streamed in batches so large sites don't run out of memory.
 * Cells that start with = + - @ are prefixed so spreadsheets don't run them as formulas.
 *
 * @package Tilawah
 */

namespace Tilawah\Admin;

use Tilawah\Activity;
use Tilawah\Installer;
use Tilawah\Logger;
use Tilawah\Stats;
use Tilawah\User_Data;

defined( 'ABSPATH' ) || exit;

/**
 * Exporter.
 */
class Export {

	const BATCH = 1000;

	/**
	 * Output handle.
	 *
	 * @var resource
	 */
	private $out;

	/**
	 * Dispatch from the export form.
	 *
	 * @param array $req Unslashed request.
	 */
	public function run( array $req ) {
		$type = isset( $req['type'] ) ? sanitize_key( $req['type'] ) : '';
		switch ( $type ) {
			case 'users':
				$f = array(
					'status'   => isset( $req['status'] ) ? sanitize_key( $req['status'] ) : '',
					'role'     => isset( $req['role'] ) ? sanitize_key( $req['role'] ) : '',
					'reg_from' => isset( $req['reg_from'] ) ? sanitize_text_field( $req['reg_from'] ) : '',
					'reg_to'   => isset( $req['reg_to'] ) ? sanitize_text_field( $req['reg_to'] ) : '',
					's'        => isset( $req['s'] ) ? sanitize_text_field( $req['s'] ) : '',
				);
				$this->users( $f );
				break;
			case 'activity':
				$this->activity(
					array(
						'user_id' => isset( $req['user_id'] ) ? absint( $req['user_id'] ) : 0,
						'event'   => isset( $req['event'] ) ? sanitize_key( $req['event'] ) : '',
						'surah'   => isset( $req['surah'] ) ? absint( $req['surah'] ) : 0,
						'from'    => isset( $req['from'] ) && Activity::is_date( $req['from'] ) ? $req['from'] : '',
						'to'      => isset( $req['to'] ) && Activity::is_date( $req['to'] ) ? $req['to'] : '',
						'search'  => isset( $req['s'] ) ? sanitize_text_field( $req['s'] ) : '',
					)
				);
				break;
			case 'analytics':
				$from = isset( $req['from'] ) && Activity::is_date( $req['from'] ) ? $req['from'] : wp_date( 'Y-m-d', time() - 29 * DAY_IN_SECONDS );
				$to   = isset( $req['to'] ) && Activity::is_date( $req['to'] ) ? $req['to'] : wp_date( 'Y-m-d' );
				$this->analytics( $from, $to );
				break;
			case 'visits':
				$this->visits(
					array(
						'country' => isset( $req['country'] ) && preg_match( '/^[A-Za-z]{2}$/', $req['country'] ) ? strtoupper( $req['country'] ) : '',
						'source'  => isset( $req['source'] ) ? substr( sanitize_text_field( $req['source'] ), 0, 40 ) : '',
						'device'  => isset( $req['device'] ) && in_array( $req['device'], array( 'mobile', 'tablet', 'desktop' ), true ) ? $req['device'] : '',
						'who'     => isset( $req['who'] ) && in_array( $req['who'], array( 'signed', 'guest' ), true ) ? $req['who'] : '',
						'search'  => isset( $req['search'] ) ? sanitize_text_field( $req['search'] ) : '',
						'user_id' => isset( $req['user_id'] ) ? absint( $req['user_id'] ) : 0,
					)
				);
				break;
			case 'logs':
				$this->logs( isset( $req['channel'] ) ? sanitize_key( $req['channel'] ) : '' );
				break;
			case 'user':
				$this->user_json( isset( $req['user_id'] ) ? absint( $req['user_id'] ) : 0 );
				break;
			default:
				wp_die( esc_html__( 'Unknown export.', 'tilawah' ), 400 );
		}
	}

	/**
	 * Start a CSV download.
	 *
	 * @param string $name    File name stem.
	 * @param array  $headers Header row.
	 */
	private function start( $name, array $headers ) {
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 300 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- long exports.
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="tilawah-' . sanitize_file_name( $name ) . '-' . gmdate( 'Y-m-d' ) . '.csv"' );
		header( 'X-Content-Type-Options: nosniff' );
		$this->out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fwrite( $this->out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- UTF-8 BOM for Excel.
		$this->row( $headers );
	}

	/**
	 * Write one row safely.
	 *
	 * @param array $cells Cells.
	 */
	private function row( array $cells ) {
		$cells = array_map(
			static function ( $c ) {
				$c = is_scalar( $c ) || null === $c ? (string) $c : wp_json_encode( $c );
				return ( '' !== $c && in_array( $c[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) && ! is_numeric( $c ) ) ? "'" . $c : $c;
			},
			$cells
		);
		fputcsv( $this->out, $cells, ',', '"', '\\' );
	}

	/**
	 * Users export.
	 *
	 * @param array $f Filters, or ['include' => ids].
	 */
	public function users( array $f ) {
		$include = isset( $f['include'] ) ? array_map( 'absint', (array) $f['include'] ) : array();
		$f       = array_merge(
			array(
				'status'   => '',
				'role'     => '',
				'reg_from' => '',
				'reg_to'   => '',
				's'        => '',
			),
			$f
		);
		Logger::log( 'audit', 'notice', $include ? sprintf( 'Exported %d selected users to CSV.', count( $include ) ) : 'Exported users to CSV.', array_filter( array_intersect_key( $f, array_flip( array( 'status', 'role', 'reg_from', 'reg_to' ) ) ) ) );

		$this->start(
			'users',
			array( 'ID', 'Username', 'Name', 'Email', 'Roles', 'Registered (UTC)', 'Status', 'Last seen (UTC)', 'First synced (UTC)', 'Last login (UTC)', 'Logins', 'Syncs', 'Listening minutes', 'Language', 'Reciter', 'Daily goal (min)', 'Favourites', 'Prayer location', 'History entries' )
		);
		$page = 1;
		do {
			if ( $include ) {
				$args = array(
					'include' => $include,
					'number'  => self::BATCH,
					'paged'   => $page,
					'orderby' => 'ID',
				);
			} else {
				$args = Users_Table::query_args(
					$f,
					array(
						'orderby' => 'registered',
						'order'   => 'asc',
						'number'  => self::BATCH,
						'paged'   => $page,
					)
				);
			}
			$args['count_total'] = false;
			$users               = get_users( $args );
			cache_users( wp_list_pluck( $users, 'ID' ) );
			foreach ( $users as $u ) {
				$d    = User_Data::get( $u->ID );
				$ts   = static function ( $key ) use ( $u ) {
					$v = (int) get_user_meta( $u->ID, $key, true );
					return $v ? gmdate( 'Y-m-d H:i:s', $v ) : '';
				};
				$this->row(
					array(
						$u->ID,
						$u->user_login,
						$u->display_name,
						$u->user_email,
						implode( '|', $u->roles ),
						$u->user_registered,
						User_Data::status_of( $u->ID ),
						$ts( User_Data::META_SEEN ),
						$ts( User_Data::META_FIRST ),
						$ts( User_Data::META_LOGIN ),
						(int) get_user_meta( $u->ID, User_Data::META_LOGINS, true ),
						(int) get_user_meta( $u->ID, User_Data::META_SYNCS, true ),
						round( (int) get_user_meta( $u->ID, User_Data::META_SECONDS, true ) / 60 ),
						$d['lang'] ?? '',
						$d['reciter'] ?? '',
						$d['goal'] ?? '',
						isset( $d['fav'] ) ? count( $d['fav'] ) : 0,
						isset( $d['loc']['name'] ) ? $d['loc']['name'] : '',
						isset( $d['history'] ) ? count( $d['history'] ) : 0,
					)
				);
			}
			++$page;
			if ( function_exists( 'wp_cache_flush_runtime' ) ) {
				wp_cache_flush_runtime();
			}
		} while ( count( $users ) === self::BATCH );
		fclose( $this->out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}

	/**
	 * Activity export.
	 *
	 * @param array $f Filters.
	 */
	private function activity( array $f ) {
		Logger::log( 'audit', 'notice', 'Exported activity to CSV.', array_filter( $f ) );
		$this->start( 'activity', array( 'ID', 'Time (UTC)', 'User ID', 'User', 'Event', 'Surah', 'Reciter', 'Details' ) );
		$labels = Activity::events();
		$names  = array();
		$page   = 1;
		do {
			$res = Activity::query(
				array_merge(
					$f,
					array(
						'per_page' => self::BATCH,
						'page'     => $page,
						'order'    => 'asc',
					)
				)
			);
			$need = array_diff( array_unique( array_map( 'intval', wp_list_pluck( $res['rows'], 'user_id' ) ) ), array_keys( $names ), array( 0 ) );
			if ( $need ) {
				foreach ( get_users( array( 'include' => $need, 'fields' => array( 'ID', 'display_name' ) ) ) as $u ) {
					$names[ (int) $u->ID ] = $u->display_name;
				}
			}
			foreach ( $res['rows'] as $r ) {
				$this->row(
					array(
						$r['id'],
						$r['created_at'],
						$r['user_id'],
						$names[ (int) $r['user_id'] ] ?? '',
						$labels[ $r['event'] ] ?? $r['event'],
						$r['surah'] ? Activity::surah_name( $r['surah'] ) : '',
						$r['reciter'],
						$r['meta'],
					)
				);
			}
			++$page;
		} while ( count( $res['rows'] ) === self::BATCH );
		fclose( $this->out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}

	/**
	 * Daily analytics export.
	 *
	 * @param string $from Y-m-d.
	 * @param string $to   Y-m-d.
	 */
	private function analytics( $from, $to ) {
		Logger::log( 'audit', 'info', sprintf( 'Exported analytics %s to %s.', $from, $to ) );
		$s = Stats::series( $from, $to );
		$this->start( 'analytics-' . $from . '-to-' . $to, array( 'Date', 'Active users', 'New accounts', 'Listening minutes', 'Surahs played' ) );
		foreach ( $s['labels'] as $i => $day ) {
			$this->row( array( $day, $s['active'][ $i ], $s['new'][ $i ], $s['minutes'][ $i ], $s['plays'][ $i ] ) );
		}
		fclose( $this->out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}

	/**
	 * Visits export.
	 *
	 * @param array $f Filters.
	 */
	private function visits( array $f ) {
		Logger::log( 'audit', 'notice', 'Exported visits to CSV.', array_filter( $f ) );
		$this->start( 'visits', array( 'ID', 'Started (UTC)', 'Last activity (UTC)', 'User ID', 'Visitor', 'New visitor', 'IP', 'Country', 'Region', 'City', 'Device', 'Browser', 'OS', 'Language', 'Time zone', 'Screen', 'Source', 'Referrer', 'Landing page', 'UTM source', 'UTM medium', 'UTM campaign', 'Sections opened', 'Seconds' ) );
		$page = 1;
		do {
			$res = \Tilawah\Visitors::visits( array_merge( $f, array( 'per_page' => self::BATCH, 'page' => $page, 'order' => 'asc' ) ) );
			foreach ( $res['rows'] as $r ) {
				$this->row( array( $r['id'], $r['started_at'], $r['last_at'], $r['user_id'], $r['visitor'], $r['is_new'], $r['ip'], $r['country_name'] ? $r['country_name'] : $r['country'], $r['region'], $r['city'], $r['device'], $r['browser'], $r['os'], $r['lang'], $r['tz'], $r['screen'], $r['source'], $r['referrer'], $r['landing'], $r['utm_source'], $r['utm_medium'], $r['utm_campaign'], $r['pages'], $r['seconds'] ) );
			}
			++$page;
		} while ( count( $res['rows'] ) === self::BATCH );
		fclose( $this->out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}

	/**
	 * Logs export.
	 *
	 * @param string $channel Channel.
	 */
	private function logs( $channel ) {
		Logger::log( 'audit', 'info', 'Exported logs to CSV.', array( 'channel' => $channel ) );
		$this->start( 'logs', array( 'ID', 'Time (UTC)', 'Type', 'Level', 'Message', 'Details', 'User ID', 'IP' ) );
		$page = 1;
		do {
			$res = Logger::query(
				array(
					'channel'  => $channel,
					'per_page' => 500,
					'page'     => $page,
					'order'    => 'asc',
				)
			);
			foreach ( $res['rows'] as $r ) {
				$this->row( array( $r['id'], $r['created_at'], $r['channel'], $r['level'], $r['message'], $r['context'], $r['user_id'], $r['ip'] ) );
			}
			++$page;
		} while ( count( $res['rows'] ) === 500 );
		fclose( $this->out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}

	/**
	 * One user's complete data as JSON.
	 *
	 * @param int $user_id User.
	 */
	private function user_json( $user_id ) {
		$u = get_userdata( $user_id );
		if ( ! $u ) {
			wp_die( esc_html__( 'User not found.', 'tilawah' ), 404 );
		}
		Logger::log( 'audit', 'notice', sprintf( 'Exported the data of user %d.', $user_id ) );
		$activity = Activity::query(
			array(
				'user_id'  => $user_id,
				'per_page' => 5000,
				'order'    => 'asc',
			)
		);
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="tilawah-user-' . (int) $user_id . '-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode(
			array(
				'user'     => array(
					'id'         => $u->ID,
					'login'      => $u->user_login,
					'name'       => $u->display_name,
					'email'      => $u->user_email,
					'registered' => $u->user_registered,
					'status'     => User_Data::status_of( $u->ID ),
				),
				'app_data' => User_Data::get( $user_id ),
				'activity' => $activity['rows'],
			),
			JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
		);
	}

	/**
	 * Export form (hidden fields for the current filters).
	 *
	 * @param string $type   Export type.
	 * @param array  $fields Fields.
	 * @param string $label  Button label.
	 */
	public static function button( $type, array $fields, $label ) {
		if ( ! current_user_can( Installer::CAP_MANAGE ) ) {
			return;
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="tw-inline-form">';
		wp_nonce_field( 'tilawah_export' );
		echo '<input type="hidden" name="action" value="tilawah_export"><input type="hidden" name="type" value="' . esc_attr( $type ) . '">';
		foreach ( $fields as $k => $v ) {
			if ( '' !== $v && null !== $v && 0 !== $v ) {
				echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">';
			}
		}
		echo '<button class="button" type="submit"><span class="dashicons dashicons-download" aria-hidden="true"></span> ' . esc_html( $label ) . '</button></form>';
	}
}
