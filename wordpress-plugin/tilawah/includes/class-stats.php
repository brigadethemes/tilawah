<?php
/**
 * Aggregated statistics for the dashboard (cached).
 *
 * @package Tilawah
 */

namespace Tilawah;

defined( 'ABSPATH' ) || exit;

/**
 * Statistics.
 */
class Stats {

	const CACHE_GROUP_OPTION = 'tilawah_stats_gen';

	/**
	 * Cache generation number (bumped to invalidate every cached stat).
	 *
	 * @return int
	 */
	private static function gen() {
		return (int) get_option( self::CACHE_GROUP_OPTION, 1 );
	}

	/**
	 * Invalidate all cached stats.
	 */
	public static function flush() {
		update_option( self::CACHE_GROUP_OPTION, self::gen() + 1, false );
	}

	/**
	 * Cached wrapper.
	 *
	 * @param string   $key Key.
	 * @param callable $fn  Producer.
	 * @param int      $ttl Seconds.
	 * @return mixed
	 */
	private static function cached( $key, $fn, $ttl = 600 ) {
		$k   = 'tilawah_s' . self::gen() . '_' . md5( $key );
		$val = get_transient( $k );
		if ( false === $val ) {
			$val = $fn();
			set_transient( $k, $val, $ttl );
		}
		return $val;
	}

	/**
	 * SQL to limit user meta queries to members of the current site (multisite).
	 *
	 * @param string $alias Alias of the table with a user_id column.
	 * @return string
	 */
	private static function site_scope( $alias ) {
		global $wpdb;
		if ( ! is_multisite() ) {
			return '';
		}
		$key = $wpdb->get_blog_prefix() . 'capabilities';
		return $wpdb->prepare( " AND EXISTS (SELECT 1 FROM {$wpdb->usermeta} cap WHERE cap.user_id = {$alias}.user_id AND cap.meta_key = %s)", $key ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Count users whose numeric meta is at or above a value (or simply exists).
	 *
	 * @param string   $key Meta key.
	 * @param int|null $min Minimum or null for "exists".
	 * @param int|null $max Maximum (exclusive) or null.
	 * @return int
	 */
	private static function count_meta( $key, $min = null, $max = null ) {
		global $wpdb;
		$sql  = "SELECT COUNT(*) FROM {$wpdb->usermeta} m WHERE m.meta_key = %s";
		$args = array( $key );
		if ( null !== $min ) {
			$sql   .= ' AND CAST(m.meta_value AS UNSIGNED) >= %d';
			$args[] = $min;
		}
		if ( null !== $max ) {
			$sql   .= ' AND CAST(m.meta_value AS UNSIGNED) < %d';
			$args[] = $max;
		}
		return (int) $wpdb->get_var( $wpdb->prepare( $sql, $args ) . self::site_scope( 'm' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Summary numbers for the overview cards.
	 *
	 * @return array
	 */
	public static function overview() {
		return self::cached(
			'overview',
			static function () {
				global $wpdb;
				$now      = time();
				$inactive = (int) Settings::get( 'inactive_days' );
				$cut      = $now - $inactive * DAY_IN_SECONDS;
				$counts   = count_users();
				$a        = Installer::table( Installer::TABLE_ACTIVITY );
				$l        = Installer::table( Installer::TABLE_LISTENING );
				$d30      = gmdate( 'Y-m-d H:i:s', $now - 30 * DAY_IN_SECONDS );
				$d60      = gmdate( 'Y-m-d H:i:s', $now - 60 * DAY_IN_SECONDS );
				$day30    = wp_date( 'Y-m-d', $now - 30 * DAY_IN_SECONDS );
				$day60    = wp_date( 'Y-m-d', $now - 60 * DAY_IN_SECONDS );

				$app_users = self::count_meta( User_Data::META_FIRST );
				$active    = self::count_meta( User_Data::META_SEEN, $cut );
				$seen_any  = self::count_meta( User_Data::META_SEEN );
				$suspended = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->usermeta} m WHERE m.meta_key = %s AND m.meta_value = %s", User_Data::META_STATUS, User_Data::STATUS_SUSPENDED ) . self::site_scope( 'm' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

				$new_users = static function ( $from, $to ) use ( $wpdb ) {
					$sql = $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->users} u WHERE u.user_registered >= %s AND u.user_registered < %s", $from, $to );
					if ( is_multisite() ) {
						$sql .= $wpdb->prepare( " AND EXISTS (SELECT 1 FROM {$wpdb->usermeta} cap WHERE cap.user_id = u.ID AND cap.meta_key = %s)", $wpdb->get_blog_prefix() . 'capabilities' );
					}
					return (int) $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				};
				$now_s = gmdate( 'Y-m-d H:i:s', $now + 60 );

				// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$secs30     = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(seconds),0) FROM {$l} WHERE day >= %s", $day30 ) );
				$secs_prev  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(seconds),0) FROM {$l} WHERE day >= %s AND day < %s", $day60, $day30 ) );
				$plays30    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$a} WHERE event = 'listen' AND created_at >= %s", $d30 ) );
				$plays_prev = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$a} WHERE event = 'listen' AND created_at >= %s AND created_at < %s", $d60, $d30 ) );
				$logins30   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$a} WHERE event = 'login' AND created_at >= %s", $d30 ) );
				$failed7    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$a} WHERE event = 'login_failed' AND created_at >= %s", gmdate( 'Y-m-d H:i:s', $now - 7 * DAY_IN_SECONDS ) ) );
				$listeners  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT user_id) FROM {$l} WHERE day >= %s AND seconds > 0", $day30 ) );
				// phpcs:enable

				return array(
					'site_users'     => (int) $counts['total_users'],
					'app_users'      => $app_users,
					'active'         => $active,
					'inactive'       => max( 0, $seen_any - $active ),
					'never'          => max( 0, (int) $counts['total_users'] - $seen_any ),
					'suspended'      => $suspended,
					'new30'          => $new_users( $d30, $now_s ),
					'new_prev'       => $new_users( $d60, $d30 ),
					'minutes30'      => (int) round( $secs30 / 60 ),
					'minutes_prev'   => (int) round( $secs_prev / 60 ),
					'plays30'        => $plays30,
					'plays_prev'     => $plays_prev,
					'logins30'       => $logins30,
					'failed7'        => $failed7,
					'listeners30'    => $listeners,
					'inactive_days'  => $inactive,
					'generated'      => $now,
				);
			},
			300
		);
	}

	/**
	 * Daily series for a date range (site timezone days).
	 *
	 * @param string $from Y-m-d.
	 * @param string $to   Y-m-d.
	 * @return array{labels:array,active:array,new:array,minutes:array,plays:array}
	 */
	public static function series( $from, $to ) {
		return self::cached(
			"series:$from:$to",
			static function () use ( $from, $to ) {
				global $wpdb;
				$a      = Installer::table( Installer::TABLE_ACTIVITY );
				$l      = Installer::table( Installer::TABLE_LISTENING );
				$tz     = wp_timezone();
				$start  = new \DateTimeImmutable( $from . ' 00:00:00', $tz );
				$end    = new \DateTimeImmutable( $to . ' 23:59:59', $tz );
				$utc_a  = $start->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
				$utc_b  = $end->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
				$labels = array();
				for ( $d = $start; $d <= $end; $d = $d->modify( '+1 day' ) ) {
					$labels[] = $d->format( 'Y-m-d' );
				}
				$zero = array_fill_keys( $labels, 0 );

				// Group by local day in SQL. The site's current UTC offset is used for
				// the whole range (exact for fixed offsets, within an hour around DST changes).
				$off = $tz->getOffset( $end );
				// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$rows = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT DATE(DATE_ADD(created_at, INTERVAL %d SECOND)) AS d, COUNT(DISTINCT user_id) AS u, SUM(CASE WHEN event = 'listen' THEN 1 ELSE 0 END) AS p FROM {$a} WHERE created_at BETWEEN %s AND %s AND event IN ('listen','open','login','first_sync') AND user_id > 0 GROUP BY d",
						$off,
						$utc_a,
						$utc_b
					),
					ARRAY_A
				);
				$act   = $zero;
				$plays = $zero;
				foreach ( (array) $rows as $r ) {
					if ( isset( $zero[ $r['d'] ] ) ) {
						$act[ $r['d'] ]   = (int) $r['u'];
						$plays[ $r['d'] ] = (int) $r['p'];
					}
				}

				$minutes = $zero;
				$lrows   = $wpdb->get_results( $wpdb->prepare( "SELECT day, SUM(seconds) AS s, COUNT(*) AS u FROM {$l} WHERE day BETWEEN %s AND %s GROUP BY day", $from, $to ), ARRAY_A );
				foreach ( (array) $lrows as $r ) {
					if ( isset( $minutes[ $r['day'] ] ) ) {
						$minutes[ $r['day'] ] = (int) round( $r['s'] / 60 );
						// Anyone who listened that day was active, even without a recorded event.
						$act[ $r['day'] ] = max( $act[ $r['day'] ], (int) $r['u'] );
					}
				}

				$new   = $zero;
				$urows = $wpdb->get_results( $wpdb->prepare( "SELECT DATE(DATE_ADD(user_registered, INTERVAL %d SECOND)) AS d, COUNT(*) AS n FROM {$wpdb->users} WHERE user_registered BETWEEN %s AND %s GROUP BY d", $off, $utc_a, $utc_b ), ARRAY_A );
				// phpcs:enable
				foreach ( (array) $urows as $r ) {
					if ( isset( $new[ $r['d'] ] ) ) {
						$new[ $r['d'] ] = (int) $r['n'];
					}
				}

				return array(
					'labels'  => $labels,
					'active'  => array_values( $act ),
					'new'     => array_values( $new ),
					'minutes' => array_values( $minutes ),
					'plays'   => array_values( $plays ),
				);
			}
		);
	}

	/**
	 * Top surahs, top reciters and hour-of-day distribution for a range.
	 *
	 * @param string $from Y-m-d.
	 * @param string $to   Y-m-d.
	 * @return array
	 */
	public static function breakdowns( $from, $to ) {
		return self::cached(
			"breakdowns:$from:$to",
			static function () use ( $from, $to ) {
				global $wpdb;
				$a     = Installer::table( Installer::TABLE_ACTIVITY );
				$tz    = wp_timezone();
				$utc_a = ( new \DateTimeImmutable( $from . ' 00:00:00', $tz ) )->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
				$utc_b = ( new \DateTimeImmutable( $to . ' 23:59:59', $tz ) )->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
				// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$surahs   = $wpdb->get_results( $wpdb->prepare( "SELECT surah, COUNT(*) AS n, COUNT(DISTINCT user_id) AS users FROM {$a} WHERE event = 'listen' AND created_at BETWEEN %s AND %s GROUP BY surah ORDER BY n DESC LIMIT 10", $utc_a, $utc_b ), ARRAY_A );
				$reciters = $wpdb->get_results( $wpdb->prepare( "SELECT reciter, COUNT(*) AS n FROM {$a} WHERE event = 'listen' AND reciter <> '' AND created_at BETWEEN %s AND %s GROUP BY reciter ORDER BY n DESC LIMIT 8", $utc_a, $utc_b ), ARRAY_A );
				$events   = $wpdb->get_results( $wpdb->prepare( "SELECT event, COUNT(*) AS n FROM {$a} WHERE created_at BETWEEN %s AND %s GROUP BY event ORDER BY n DESC", $utc_a, $utc_b ), ARRAY_A );
				// phpcs:enable

				// Hour of day (site time) from listen events.
				$hours = array_fill( 0, 24, 0 );
				$hrows = $wpdb->get_results( $wpdb->prepare( "SELECT HOUR(DATE_ADD(created_at, INTERVAL %d SECOND)) AS h, COUNT(*) AS n FROM {$a} WHERE event = 'listen' AND created_at BETWEEN %s AND %s GROUP BY h", $tz->getOffset( new \DateTimeImmutable( 'now', $tz ) ), $utc_a, $utc_b ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				foreach ( (array) $hrows as $r ) {
					$hours[ (int) $r['h'] % 24 ] = (int) $r['n'];
				}

				return array(
					'surahs'   => (array) $surahs,
					'reciters' => (array) $reciters,
					'events'   => (array) $events,
					'hours'    => $hours,
				);
			}
		);
	}

	/**
	 * Preferences snapshot across all users (language, translation, method,
	 * alarms, goals). Built in batches by the daily job, readable any time.
	 *
	 * @param bool $rebuild Build now.
	 * @return array
	 */
	public static function snapshot( $rebuild = false ) {
		$snap = get_option( 'tilawah_snapshot' );
		if ( ! $rebuild && is_array( $snap ) ) {
			return $snap;
		}
		global $wpdb;
		$out  = array(
			'users'    => 0,
			'lang'     => array(),
			'trans'    => array(),
			'method'   => array(),
			'reciter'  => array(),
			'alarms'   => array_fill_keys( User_Data::PRAYERS, 0 ),
			'goal_avg' => 0,
			'fav_avg'  => 0,
			'built'    => time(),
		);
		$goal = 0;
		$favs = 0;
		$last = 0;
		do {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT umeta_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key = %s AND umeta_id > %d ORDER BY umeta_id LIMIT 500", User_Data::META_DATA, $last ), ARRAY_A );
			foreach ( (array) $rows as $r ) {
				$last = (int) $r['umeta_id'];
				$d    = json_decode( $r['meta_value'], true );
				if ( ! is_array( $d ) ) {
					continue;
				}
				++$out['users'];
				foreach ( array( 'lang', 'trans', 'method', 'reciter' ) as $k ) {
					if ( isset( $d[ $k ] ) && is_scalar( $d[ $k ] ) ) {
						$v                 = (string) $d[ $k ];
						$out[ $k ][ $v ]   = isset( $out[ $k ][ $v ] ) ? $out[ $k ][ $v ] + 1 : 1;
					}
				}
				if ( isset( $d['alarms'] ) && is_array( $d['alarms'] ) ) {
					foreach ( User_Data::PRAYERS as $p ) {
						if ( ! empty( $d['alarms'][ $p ] ) ) {
							++$out['alarms'][ $p ];
						}
					}
				}
				$goal += isset( $d['goal'] ) ? (int) $d['goal'] : 0;
				$favs += isset( $d['fav'] ) && is_array( $d['fav'] ) ? count( $d['fav'] ) : 0;
			}
		} while ( $rows && count( $rows ) === 500 );
		if ( $out['users'] ) {
			$out['goal_avg'] = round( $goal / $out['users'], 1 );
			$out['fav_avg']  = round( $favs / $out['users'], 1 );
		}
		foreach ( array( 'lang', 'trans', 'method', 'reciter' ) as $k ) {
			arsort( $out[ $k ] );
			$out[ $k ] = array_slice( $out[ $k ], 0, 8, true );
		}
		update_option( 'tilawah_snapshot', $out, false );
		return $out;
	}

	/**
	 * Percent change helper.
	 *
	 * @param int $now  Current.
	 * @param int $prev Previous.
	 * @return int|null
	 */
	public static function delta( $now, $prev ) {
		if ( ! $prev ) {
			return $now ? null : 0;
		}
		return (int) round( ( $now - $prev ) / $prev * 100 );
	}
}
