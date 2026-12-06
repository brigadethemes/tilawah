<?php
/**
 * Activity events and daily listening totals.
 *
 * @package Tilawah
 */

namespace Tilawah;

defined( 'ABSPATH' ) || exit;

/**
 * Activity store.
 */
class Activity {

	/**
	 * Event types and their labels.
	 *
	 * @return array
	 */
	public static function events() {
		return array(
			'listen'       => __( 'Listened to a surah', 'tilawah' ),
			'open'         => __( 'Opened the app', 'tilawah' ),
			'first_sync'   => __( 'Started syncing', 'tilawah' ),
			'register'     => __( 'Registered', 'tilawah' ),
			'login'        => __( 'Logged in', 'tilawah' ),
			'logout'       => __( 'Logged out', 'tilawah' ),
			'login_failed' => __( 'Failed login', 'tilawah' ),
			'suspended'    => __( 'Account suspended', 'tilawah' ),
			'reactivated'  => __( 'Account reactivated', 'tilawah' ),
			'data_reset'   => __( 'App data reset', 'tilawah' ),
			'blocked'      => __( 'Blocked (suspended)', 'tilawah' ),
		);
	}

	/**
	 * Record an event.
	 *
	 * @param int    $user_id User.
	 * @param string $event   Event key.
	 * @param int    $surah   Surah number or 0.
	 * @param string $reciter Reciter id.
	 * @param array  $meta    Small extra data (no secrets).
	 * @param int    $time    Unix time (defaults to now).
	 * @return bool
	 */
	public static function record( $user_id, $event, $surah = 0, $reciter = '', array $meta = array(), $time = 0 ) {
		global $wpdb;
		if ( ! array_key_exists( $event, self::events() ) ) {
			return false;
		}
		$time = $time ? min( (int) $time, time() ) : time();
		$ok   = $wpdb->insert(
			Installer::table( Installer::TABLE_ACTIVITY ),
			array(
				'user_id'    => (int) $user_id,
				'event'      => $event,
				'surah'      => max( 0, min( 114, (int) $surah ) ),
				'reciter'    => substr( sanitize_text_field( $reciter ), 0, 64 ),
				'meta'       => $meta ? wp_json_encode( $meta ) : null,
				'created_at' => gmdate( 'Y-m-d H:i:s', $time ),
			),
			array( '%d', '%s', '%d', '%s', '%s', '%s' )
		);
		return (bool) $ok;
	}

	/**
	 * Store daily listening seconds (only days that grew).
	 *
	 * @param int   $user_id User.
	 * @param array $stats   Merged stats day => seconds.
	 * @param array $old     Previous stats.
	 */
	public static function store_listening( $user_id, array $stats, array $old ) {
		global $wpdb;
		$t = Installer::table( Installer::TABLE_LISTENING );
		foreach ( $stats as $day => $secs ) {
			$secs = (int) $secs;
			if ( isset( $old[ $day ] ) && (int) $old[ $day ] >= $secs ) {
				continue;
			}
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT seconds FROM {$t} WHERE user_id = %d AND day = %s", $user_id, $day ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( null === $exists ) {
				$wpdb->insert( $t, array( 'user_id' => (int) $user_id, 'day' => $day, 'seconds' => $secs ), array( '%d', '%s', '%d' ) );
			} elseif ( (int) $exists < $secs ) {
				$wpdb->update( $t, array( 'seconds' => $secs ), array( 'user_id' => (int) $user_id, 'day' => $day ), array( '%d' ), array( '%d', '%s' ) );
			}
		}
	}

	/**
	 * Delete everything recorded for a user.
	 *
	 * @param int $user_id User.
	 */
	public static function delete_for_user( $user_id ) {
		global $wpdb;
		$wpdb->delete( Installer::table( Installer::TABLE_ACTIVITY ), array( 'user_id' => (int) $user_id ), array( '%d' ) );
		$wpdb->delete( Installer::table( Installer::TABLE_LISTENING ), array( 'user_id' => (int) $user_id ), array( '%d' ) );
	}

	/**
	 * Query events.
	 *
	 * @param array $args user_id, event, search (user login/email/name), from, to (Y-m-d), surah, per_page, page, orderby, order.
	 * @return array{rows:array,total:int}
	 */
	public static function query( array $args ) {
		global $wpdb;
		$t     = Installer::table( Installer::TABLE_ACTIVITY );
		$where = array( '1=1' );
		$vals  = array();
		if ( ! empty( $args['user_id'] ) ) {
			$where[] = 'a.user_id = %d';
			$vals[]  = (int) $args['user_id'];
		}
		if ( ! empty( $args['event'] ) && array_key_exists( $args['event'], self::events() ) ) {
			$where[] = 'a.event = %s';
			$vals[]  = $args['event'];
		}
		if ( ! empty( $args['surah'] ) ) {
			$where[] = 'a.surah = %d';
			$vals[]  = (int) $args['surah'];
		}
		if ( ! empty( $args['from'] ) && self::is_date( $args['from'] ) ) {
			$where[] = 'a.created_at >= %s';
			$vals[]  = $args['from'] . ' 00:00:00';
		}
		if ( ! empty( $args['to'] ) && self::is_date( $args['to'] ) ) {
			$where[] = 'a.created_at <= %s';
			$vals[]  = $args['to'] . ' 23:59:59';
		}
		if ( ! empty( $args['search'] ) ) {
			$ids = get_users(
				array(
					'search'         => '*' . $args['search'] . '*',
					'search_columns' => array( 'user_login', 'user_email', 'display_name' ),
					'fields'         => 'ID',
					'number'         => 500,
				)
			);
			if ( ! $ids ) {
				return array( 'rows' => array(), 'total' => 0 );
			}
			$where[] = 'a.user_id IN (' . implode( ',', array_map( 'absint', $ids ) ) . ')';
		}
		$orderby  = ( isset( $args['orderby'] ) && in_array( $args['orderby'], array( 'created_at', 'event', 'surah' ), true ) ) ? $args['orderby'] : 'created_at';
		$order    = ( isset( $args['order'] ) && 'asc' === strtolower( $args['order'] ) ) ? 'ASC' : 'DESC';
		$per_page = max( 1, min( 5000, (int) ( $args['per_page'] ?? 20 ) ) );
		$offset   = max( 0, ( (int) ( $args['page'] ?? 1 ) - 1 ) * $per_page );
		$w        = implode( ' AND ', $where );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name, integer IN list and whitelisted ORDER BY only.
		$count_sql = "SELECT COUNT(*) FROM {$t} a WHERE {$w}";
		$total     = (int) ( $vals ? $wpdb->get_var( $wpdb->prepare( $count_sql, $vals ) ) : $wpdb->get_var( $count_sql ) );
		$rows      = $wpdb->get_results(
			$wpdb->prepare( "SELECT a.* FROM {$t} a WHERE {$w} ORDER BY a.{$orderby} {$order}, a.id {$order} LIMIT %d OFFSET %d", array_merge( $vals, array( $per_page, $offset ) ) ),
			ARRAY_A
		);
		// phpcs:enable
		return array( 'rows' => $rows ? $rows : array(), 'total' => $total );
	}

	/**
	 * Daily listening seconds for a user in a range.
	 *
	 * @param int    $user_id User.
	 * @param string $from    Y-m-d.
	 * @param string $to      Y-m-d.
	 * @return array day => seconds
	 */
	public static function user_listening( $user_id, $from, $to ) {
		global $wpdb;
		$t    = Installer::table( Installer::TABLE_LISTENING );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT day, seconds FROM {$t} WHERE user_id = %d AND day BETWEEN %s AND %s", $user_id, $from, $to ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$out  = array();
		foreach ( (array) $rows as $r ) {
			$out[ $r['day'] ] = (int) $r['seconds'];
		}
		return $out;
	}

	/**
	 * Top surahs for a user (or everyone when $user_id is 0) since a date.
	 *
	 * @param int    $user_id User or 0.
	 * @param string $since   MySQL datetime UTC.
	 * @param int    $limit   Rows.
	 * @return array
	 */
	public static function top_surahs( $user_id, $since, $limit = 10 ) {
		global $wpdb;
		$t = Installer::table( Installer::TABLE_ACTIVITY );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( $user_id ) {
			$sql = $wpdb->prepare( "SELECT surah, COUNT(*) AS n FROM {$t} WHERE event = 'listen' AND user_id = %d AND created_at >= %s GROUP BY surah ORDER BY n DESC LIMIT %d", $user_id, $since, $limit );
		} else {
			$sql = $wpdb->prepare( "SELECT surah, COUNT(*) AS n, COUNT(DISTINCT user_id) AS users FROM {$t} WHERE event = 'listen' AND created_at >= %s GROUP BY surah ORDER BY n DESC LIMIT %d", $since, $limit );
		}
		// phpcs:enable
		return (array) $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- prepared above.
	}

	/**
	 * Delete rows older than the retention period.
	 *
	 * @return int Rows removed.
	 */
	public static function purge_old() {
		global $wpdb;
		$days = (int) Settings::get( 'retention_days' );
		if ( $days < 1 ) {
			return 0;
		}
		$cut = time() - $days * DAY_IN_SECONDS;
		$a   = Installer::table( Installer::TABLE_ACTIVITY );
		$l   = Installer::table( Installer::TABLE_LISTENING );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$n  = (int) $wpdb->query( $wpdb->prepare( "DELETE FROM {$a} WHERE created_at < %s", gmdate( 'Y-m-d H:i:s', $cut ) ) );
		$n += (int) $wpdb->query( $wpdb->prepare( "DELETE FROM {$l} WHERE day < %s", gmdate( 'Y-m-d', $cut ) ) );
		// phpcs:enable
		return $n;
	}

	/**
	 * Y-m-d check.
	 *
	 * @param string $d Date.
	 * @return bool
	 */
	public static function is_date( $d ) {
		return is_string( $d ) && (bool) preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) && checkdate( (int) substr( $d, 5, 2 ), (int) substr( $d, 8, 2 ), (int) substr( $d, 0, 4 ) );
	}

	/**
	 * Surah names (English transliteration), 1-indexed.
	 *
	 * @param int $n Surah number.
	 * @return string
	 */
	public static function surah_name( $n ) {
		static $names = null;
		if ( null === $names ) {
			$names = explode( '|', 'Al-Fatihah|Al-Baqarah|Ali \'Imran|An-Nisa|Al-Ma\'idah|Al-An\'am|Al-A\'raf|Al-Anfal|At-Tawbah|Yunus|Hud|Yusuf|Ar-Ra\'d|Ibrahim|Al-Hijr|An-Nahl|Al-Isra|Al-Kahf|Maryam|Taha|Al-Anbya|Al-Hajj|Al-Mu\'minun|An-Nur|Al-Furqan|Ash-Shu\'ara|An-Naml|Al-Qasas|Al-\'Ankabut|Ar-Rum|Luqman|As-Sajdah|Al-Ahzab|Saba|Fatir|Ya-Sin|As-Saffat|Sad|Az-Zumar|Ghafir|Fussilat|Ash-Shuraa|Az-Zukhruf|Ad-Dukhan|Al-Jathiyah|Al-Ahqaf|Muhammad|Al-Fath|Al-Hujurat|Qaf|Adh-Dhariyat|At-Tur|An-Najm|Al-Qamar|Ar-Rahman|Al-Waqi\'ah|Al-Hadid|Al-Mujadila|Al-Hashr|Al-Mumtahanah|As-Saf|Al-Jumu\'ah|Al-Munafiqun|At-Taghabun|At-Talaq|At-Tahrim|Al-Mulk|Al-Qalam|Al-Haqqah|Al-Ma\'arij|Nuh|Al-Jinn|Al-Muzzammil|Al-Muddaththir|Al-Qiyamah|Al-Insan|Al-Mursalat|An-Naba|An-Nazi\'at|\'Abasa|At-Takwir|Al-Infitar|Al-Mutaffifin|Al-Inshiqaq|Al-Buruj|At-Tariq|Al-A\'la|Al-Ghashiyah|Al-Fajr|Al-Balad|Ash-Shams|Al-Layl|Ad-Duhaa|Ash-Sharh|At-Tin|Al-\'Alaq|Al-Qadr|Al-Bayyinah|Az-Zalzalah|Al-\'Adiyat|Al-Qari\'ah|At-Takathur|Al-\'Asr|Al-Humazah|Al-Fil|Quraysh|Al-Ma\'un|Al-Kawthar|Al-Kafirun|An-Nasr|Al-Masad|Al-Ikhlas|Al-Falaq|An-Nas' );
		}
		$n = (int) $n;
		return ( $n >= 1 && $n <= 114 ) ? $n . '. ' . $names[ $n - 1 ] : '—';
	}
}
