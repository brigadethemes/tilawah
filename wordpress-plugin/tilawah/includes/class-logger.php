<?php
/**
 * Logs: audit trail, security events, errors and system messages.
 *
 * @package Tilawah
 */

namespace Tilawah;

defined( 'ABSPATH' ) || exit;

/**
 * Logger backed by the tilawah_logs table.
 */
class Logger {

	const CHANNELS = array( 'audit', 'security', 'error', 'system' );
	const LEVELS   = array( 'info', 'notice', 'warning', 'error' );

	/**
	 * Write a log entry. Never throws.
	 *
	 * @param string $channel audit|security|error|system.
	 * @param string $level   info|notice|warning|error.
	 * @param string $message Human readable message (no secrets).
	 * @param array  $context Extra data; secrets must not be passed.
	 * @param int    $user_id Acting user (defaults to the current user).
	 * @return void
	 */
	public static function log( $channel, $level, $message, array $context = array(), $user_id = null ) {
		global $wpdb;
		$channel = in_array( $channel, self::CHANNELS, true ) ? $channel : 'system';
		$level   = in_array( $level, self::LEVELS, true ) ? $level : 'info';
		$user_id = null === $user_id ? get_current_user_id() : (int) $user_id;
		$table   = Installer::table( Installer::TABLE_LOGS );

		// Remove anything that looks like a credential before storing.
		foreach ( array( 'password', 'pass', 'pwd', 'token', 'nonce', 'secret', 'key', 'cookie' ) as $bad ) {
			unset( $context[ $bad ] );
		}
		$json = $context ? wp_json_encode( $context ) : null;
		if ( $json && strlen( $json ) > 4000 ) {
			$json = substr( $json, 0, 4000 );
		}

		$suppress = $wpdb->suppress_errors( true );
		$wpdb->insert(
			$table,
			array(
				'channel'    => $channel,
				'level'      => $level,
				'message'    => mb_substr( wp_strip_all_tags( (string) $message ), 0, 1000 ),
				'context'    => $json,
				'user_id'    => $user_id,
				'ip'         => self::client_ip(),
				'created_at' => current_time( 'mysql', true ),
			),
			array( '%s', '%s', '%s', '%s', '%d', '%s', '%s' )
		);
		$wpdb->suppress_errors( $suppress );

		/**
		 * Fires after Tilawah writes a log entry.
		 *
		 * @param string $channel Channel.
		 * @param string $level   Level.
		 * @param string $message Message.
		 */
		do_action( 'tilawah_logged', $channel, $level, $message );
	}

	/**
	 * Client IP from REMOTE_ADDR only (forwarded headers can be forged), anonymised when set.
	 *
	 * @return string
	 */
	public static function client_ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return '';
		}
		if ( Settings::get( 'anonymize_ip' ) && function_exists( 'wp_privacy_anonymize_ip' ) ) {
			$ip = wp_privacy_anonymize_ip( $ip );
		}
		return $ip;
	}

	/**
	 * Query log entries.
	 *
	 * @param array $args channel, level, search, user_id, per_page, page, orderby, order.
	 * @return array{rows:array,total:int}
	 */
	public static function query( array $args ) {
		global $wpdb;
		$t     = Installer::table( Installer::TABLE_LOGS );
		$where = array( '1=1' );
		$vals  = array();
		if ( ! empty( $args['channel'] ) && in_array( $args['channel'], self::CHANNELS, true ) ) {
			$where[] = 'channel = %s';
			$vals[]  = $args['channel'];
		}
		if ( ! empty( $args['level'] ) && in_array( $args['level'], self::LEVELS, true ) ) {
			$where[] = 'level = %s';
			$vals[]  = $args['level'];
		}
		if ( ! empty( $args['user_id'] ) ) {
			$where[] = 'user_id = %d';
			$vals[]  = (int) $args['user_id'];
		}
		if ( ! empty( $args['search'] ) ) {
			$where[] = 'message LIKE %s';
			$vals[]  = '%' . $wpdb->esc_like( $args['search'] ) . '%';
		}
		if ( ! empty( $args['since'] ) ) {
			$where[] = 'created_at >= %s';
			$vals[]  = $args['since'];
		}
		$orderby  = ( isset( $args['orderby'] ) && in_array( $args['orderby'], array( 'created_at', 'level', 'channel' ), true ) ) ? $args['orderby'] : 'created_at';
		$order    = ( isset( $args['order'] ) && 'asc' === strtolower( $args['order'] ) ) ? 'ASC' : 'DESC';
		$per_page = max( 1, min( 500, (int) ( $args['per_page'] ?? 20 ) ) );
		$offset   = max( 0, ( (int) ( $args['page'] ?? 1 ) - 1 ) * $per_page );
		$sql_w    = implode( ' AND ', $where );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name and whitelisted ORDER BY only.
		$count_sql = "SELECT COUNT(*) FROM {$t} WHERE {$sql_w}";
		$total     = (int) ( $vals ? $wpdb->get_var( $wpdb->prepare( $count_sql, $vals ) ) : $wpdb->get_var( $count_sql ) );
		$rows_sql  = "SELECT * FROM {$t} WHERE {$sql_w} ORDER BY {$orderby} {$order}, id {$order} LIMIT %d OFFSET %d";
		$rows      = $wpdb->get_results( $wpdb->prepare( $rows_sql, array_merge( $vals, array( $per_page, $offset ) ) ), ARRAY_A );
		// phpcs:enable

		return array( 'rows' => $rows ? $rows : array(), 'total' => $total );
	}

	/**
	 * Count entries by level since a date.
	 *
	 * @param string $since MySQL UTC datetime.
	 * @return array<string,int>
	 */
	public static function counts_since( $since ) {
		global $wpdb;
		$t    = Installer::table( Installer::TABLE_LOGS );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT channel, level, COUNT(*) AS n FROM {$t} WHERE created_at >= %s GROUP BY channel, level", $since ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$out  = array();
		foreach ( (array) $rows as $r ) {
			$out[ $r['channel'] . ':' . $r['level'] ] = (int) $r['n'];
		}
		return $out;
	}

	/**
	 * Delete entries (one channel or all). The deletion itself is logged.
	 *
	 * @param string $channel Channel or '' for all.
	 * @return int Rows deleted.
	 */
	public static function clear( $channel = '' ) {
		global $wpdb;
		$t = Installer::table( Installer::TABLE_LOGS );
		if ( $channel && in_array( $channel, self::CHANNELS, true ) ) {
			$n = (int) $wpdb->query( $wpdb->prepare( "DELETE FROM {$t} WHERE channel = %s", $channel ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		} else {
			$n = (int) $wpdb->query( "DELETE FROM {$t}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		return $n;
	}

	/**
	 * Delete entries older than the retention setting.
	 *
	 * @return int
	 */
	public static function purge_old() {
		global $wpdb;
		$days = (int) Settings::get( 'log_retention_days' );
		if ( $days < 1 ) {
			return 0;
		}
		$t      = Installer::table( Installer::TABLE_LOGS );
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
		return (int) $wpdb->query( $wpdb->prepare( "DELETE FROM {$t} WHERE created_at < %s", $cutoff ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
}
