<?php
/**
 * Per-user app data: settings, favourites, history and listening stats,
 * stored in user meta and validated against a strict schema.
 *
 * @package Tilawah
 */

namespace Tilawah;

defined( 'ABSPATH' ) || exit;

/**
 * User data store.
 */
class User_Data {

	const META_DATA     = 'tilawah_data';
	const META_STATUS   = 'tilawah_status';
	const META_SEEN     = 'tilawah_last_seen';
	const META_FIRST    = 'tilawah_first_seen';
	const META_SYNCS    = 'tilawah_sync_count';
	const META_SECONDS  = 'tilawah_total_seconds';
	const META_LOGIN    = 'tilawah_last_login';
	const META_LOGINS   = 'tilawah_login_count';
	const META_UPDATED  = 'tilawah_updated';

	const STATUS_ACTIVE    = 'active';
	const STATUS_SUSPENDED = 'suspended';

	/**
	 * Keys the app syncs (must match SYNC_KEYS in app.js).
	 */
	const KEYS = array( 'lang', 'reciter', 'fav', 'goal', 'vol', 'bgVol', 'loc', 'method', 'school', 'alarms', 'urEd', 'enEd', 'trans', 'history', 'stats', 'tasbih', 'last', 'learn' );

	const PRAYERS = array( 'Fajr', 'Dhuhr', 'Asr', 'Maghrib', 'Isha' );

	/**
	 * Stored state for a user.
	 *
	 * @param int $user_id User.
	 * @return array
	 */
	public static function get( $user_id ) {
		$raw = get_user_meta( $user_id, self::META_DATA, true );
		if ( ! is_string( $raw ) || '' === $raw ) {
			return array();
		}
		$data = json_decode( $raw, true );
		return is_array( $data ) ? $data : array();
	}

	/**
	 * Is the account suspended from syncing?
	 *
	 * @param int $user_id User.
	 * @return bool
	 */
	public static function is_suspended( $user_id ) {
		return self::STATUS_SUSPENDED === get_user_meta( $user_id, self::META_STATUS, true );
	}

	/**
	 * Set account status.
	 *
	 * @param int    $user_id User.
	 * @param string $status  active|suspended.
	 * @return bool Changed.
	 */
	public static function set_status( $user_id, $status ) {
		$status = self::STATUS_SUSPENDED === $status ? self::STATUS_SUSPENDED : self::STATUS_ACTIVE;
		$old    = self::is_suspended( $user_id ) ? self::STATUS_SUSPENDED : self::STATUS_ACTIVE;
		if ( $old === $status ) {
			return false;
		}
		if ( self::STATUS_SUSPENDED === $status ) {
			update_user_meta( $user_id, self::META_STATUS, $status );
			// End the user's sessions so the suspension takes effect now.
			if ( class_exists( 'WP_Session_Tokens' ) ) {
				\WP_Session_Tokens::get_instance( $user_id )->destroy_all();
			}
		} else {
			delete_user_meta( $user_id, self::META_STATUS );
		}
		return true;
	}

	/**
	 * Merge an incoming payload from the app with what is stored, save it and
	 * record new listening activity. Returns the merged state.
	 *
	 * @param int   $user_id User.
	 * @param array $incoming Raw payload.
	 * @return array|\WP_Error
	 */
	public static function save( $user_id, array $incoming ) {
		$old   = self::get( $user_id );
		$clean = self::sanitize( $incoming );
		$limit = (int) Settings::get( 'history_limit' );

		$merged = $old;
		foreach ( $clean as $key => $value ) {
			if ( 'history' === $key ) {
				$merged['history'] = self::merge_history( isset( $old['history'] ) ? $old['history'] : array(), $value, $limit );
			} elseif ( 'stats' === $key ) {
				$merged['stats'] = self::merge_stats( isset( $old['stats'] ) ? $old['stats'] : array(), $value );
			} elseif ( 'fav' === $key ) {
				$merged['fav'] = $value; // The app always sends the full set.
			} else {
				$merged[ $key ] = $value;
			}
		}

		$json = wp_json_encode( $merged );
		$max  = (int) Settings::get( 'max_data_kb' ) * 1024;
		if ( strlen( $json ) > $max ) {
			// Trim the oldest history first, then give up.
			while ( strlen( $json ) > $max && ! empty( $merged['history'] ) ) {
				$merged['history'] = array_slice( $merged['history'], 0, (int) floor( count( $merged['history'] ) * 0.75 ) );
				$json              = wp_json_encode( $merged );
			}
			if ( strlen( $json ) > $max ) {
				return new \WP_Error( 'tilawah_too_large', __( 'Your saved data is larger than this site allows.', 'tilawah' ), array( 'status' => 413 ) );
			}
		}

		// Record what is new since the last sync.
		$new_listens = self::new_history_entries( isset( $old['history'] ) ? $old['history'] : array(), isset( $merged['history'] ) ? $merged['history'] : array() );
		foreach ( $new_listens as $h ) {
			Activity::record( $user_id, 'listen', (int) $h['s'], isset( $h['r'] ) ? $h['r'] : '', array( 'ayah' => (int) $h['a'] + 1 ), (int) floor( $h['at'] / 1000 ) );
		}
		if ( isset( $clean['stats'] ) ) {
			Activity::store_listening( $user_id, $merged['stats'], isset( $old['stats'] ) ? $old['stats'] : array() );
		}

		update_user_meta( $user_id, self::META_DATA, wp_slash( $json ) );
		$now = time();
		update_user_meta( $user_id, self::META_SEEN, $now );
		update_user_meta( $user_id, self::META_UPDATED, $now );
		if ( ! get_user_meta( $user_id, self::META_FIRST, true ) ) {
			update_user_meta( $user_id, self::META_FIRST, $now );
			Activity::record( $user_id, 'first_sync' );
		}
		update_user_meta( $user_id, self::META_SYNCS, (int) get_user_meta( $user_id, self::META_SYNCS, true ) + 1 );
		update_user_meta( $user_id, self::META_SECONDS, isset( $merged['stats'] ) ? (int) array_sum( $merged['stats'] ) : 0 );

		return $merged;
	}

	/**
	 * Note a visit without data changes (app opened while signed in).
	 *
	 * @param int $user_id User.
	 */
	public static function touch( $user_id ) {
		$last = (int) get_user_meta( $user_id, self::META_SEEN, true );
		if ( time() - $last > 5 * MINUTE_IN_SECONDS ) {
			update_user_meta( $user_id, self::META_SEEN, time() );
			if ( time() - $last > 30 * MINUTE_IN_SECONDS ) {
				Activity::record( $user_id, 'open' );
			}
		}
	}

	/**
	 * Remove all of the plugin's data for a user (meta and rows).
	 *
	 * @param int  $user_id     User.
	 * @param bool $keep_status Keep a suspension in place.
	 */
	public static function erase( $user_id, $keep_status = true ) {
		foreach ( array( self::META_DATA, self::META_SEEN, self::META_FIRST, self::META_SYNCS, self::META_SECONDS, self::META_LOGIN, self::META_LOGINS, self::META_UPDATED ) as $key ) {
			delete_user_meta( $user_id, $key );
		}
		if ( ! $keep_status ) {
			delete_user_meta( $user_id, self::META_STATUS );
		}
		Activity::delete_for_user( $user_id );
	}

	/**
	 * Validate a payload against the schema. Unknown keys and bad values are dropped.
	 *
	 * @param array $in Raw.
	 * @return array
	 */
	public static function sanitize( array $in ) {
		$out = array();
		foreach ( self::KEYS as $key ) {
			if ( ! array_key_exists( $key, $in ) ) {
				continue;
			}
			$v = $in[ $key ];
			switch ( $key ) {
				case 'lang':
					if ( in_array( $v, array( 'en', 'ur' ), true ) ) {
						$out[ $key ] = $v;
					}
					break;
				case 'reciter':
					if ( is_string( $v ) && preg_match( '/^[a-z]{2}\.[a-z0-9]{2,40}$/', $v ) ) {
						$out[ $key ] = $v;
					}
					break;
				case 'urEd':
				case 'enEd':
					if ( is_string( $v ) && preg_match( '/^[a-z]{2}\.[a-z0-9]{2,40}$/', $v ) ) {
						$out[ $key ] = $v;
					}
					break;
				case 'trans':
					if ( in_array( $v, array( 'both', 'ur', 'en', 'none' ), true ) ) {
						$out[ $key ] = $v;
					}
					break;
				case 'fav':
					if ( is_array( $v ) ) {
						$fav = array();
						foreach ( array_slice( $v, 0, 500 ) as $f ) {
							if ( is_int( $f ) || ( is_string( $f ) && preg_match( '/^[A-Za-z0-9._:\-]{1,64}$/', $f ) ) ) {
								$fav[] = $f;
							}
						}
						$out[ $key ] = array_values( array_unique( $fav, SORT_REGULAR ) );
					}
					break;
				case 'goal':
					if ( is_numeric( $v ) ) {
						$out[ $key ] = max( 1, min( 600, (int) $v ) );
					}
					break;
				case 'vol':
				case 'bgVol':
					if ( is_numeric( $v ) ) {
						$out[ $key ] = max( 0, min( 100, (int) $v ) );
					}
					break;
				case 'method':
					if ( is_numeric( $v ) && (int) $v >= 0 && (int) $v <= 99 ) {
						$out[ $key ] = (int) $v;
					}
					break;
				case 'school':
					if ( in_array( (int) $v, array( 0, 1 ), true ) && is_numeric( $v ) ) {
						$out[ $key ] = (int) $v;
					}
					break;
				case 'loc':
					if ( is_array( $v ) && isset( $v['lat'], $v['lng'] ) && is_numeric( $v['lat'] ) && is_numeric( $v['lng'] ) ) {
						$out[ $key ] = array(
							'name' => isset( $v['name'] ) ? mb_substr( sanitize_text_field( (string) $v['name'] ), 0, 60 ) : '',
							'lat'  => max( -90, min( 90, round( (float) $v['lat'], 4 ) ) ),
							'lng'  => max( -180, min( 180, round( (float) $v['lng'], 4 ) ) ),
						);
					}
					break;
				case 'alarms':
					if ( is_array( $v ) ) {
						$al = array();
						foreach ( self::PRAYERS as $p ) {
							$al[ $p ] = isset( $v[ $p ] ) ? max( 0, min( 2, (int) $v[ $p ] ) ) : 0;
						}
						$out[ $key ] = $al;
					}
					break;
				case 'history':
					if ( is_array( $v ) ) {
						$out[ $key ] = self::clean_history( $v );
					}
					break;
				case 'stats':
					if ( is_array( $v ) ) {
						$stats = array();
						foreach ( $v as $day => $secs ) {
							if ( is_string( $day ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $day ) && is_numeric( $secs ) ) {
								$stats[ $day ] = max( 0, min( 86400, (int) round( $secs ) ) );
							}
						}
						krsort( $stats );
						$out[ $key ] = array_slice( $stats, 0, 800, true );
					}
					break;
				case 'tasbih':
					if ( is_array( $v ) ) {
						$out[ $key ] = array(
							'd'      => isset( $v['d'] ) ? max( 0, min( 99, (int) $v['d'] ) ) : 0,
							'c'      => isset( $v['c'] ) ? max( 0, min( 1000000, (int) $v['c'] ) ) : 0,
							'target' => isset( $v['target'] ) ? max( 1, min( 100000, (int) $v['target'] ) ) : 33,
							'day'    => ( isset( $v['day'] ) && is_string( $v['day'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v['day'] ) ) ? $v['day'] : '',
							'total'  => isset( $v['total'] ) ? max( 0, min( 100000000, (int) $v['total'] ) ) : 0,
						);
					}
					break;
				case 'learn':
					if ( is_array( $v ) ) {
						$out[ $key ] = self::clean_learn( $v );
					}
					break;
				case 'last':
					if ( null === $v ) {
						$out[ $key ] = null;
					} elseif ( is_array( $v ) && isset( $v['s'] ) && (int) $v['s'] >= 1 && (int) $v['s'] <= 114 ) {
						$out[ $key ] = array(
							's' => (int) $v['s'],
							'a' => isset( $v['a'] ) ? max( 0, min( 286, (int) $v['a'] ) ) : 0,
						);
					}
					break;
			}
		}
		return $out;
	}

	/**
	 * Validate the learning data (Tafseer, Seerah, Learn Arabic). Mirrors normalize() in
	 * web/js/learn/learn.js; anything that doesn't fit the shape is dropped.
	 *
	 * @param array $v Raw.
	 * @return array
	 */
	private static function clean_learn( array $v ) {
		$now  = ( time() + DAY_IN_SECONDS ) * 1000;
		$ts   = static function ( $x ) use ( $now ) {
			return ( is_numeric( $x ) && $x >= 1500000000000 && $x <= $now ) ? (int) $x : 0;
		};
		$sub  = static function ( $a, $k ) {
			return ( isset( $a[ $k ] ) && is_array( $a[ $k ] ) ) ? $a[ $k ] : array();
		};
		// A map of id => {at} or {del, at} (tombstones keep deletions in sync).
		$mark = static function ( $map, $key_re, $limit, $extra = null ) use ( $ts ) {
			$o = array();
			foreach ( array_slice( is_array( $map ) ? $map : array(), 0, $limit, true ) as $k => $x ) {
				if ( ! is_string( $k ) && ! is_int( $k ) ) {
					continue;
				}
				$k = (string) $k;
				if ( ! preg_match( $key_re, $k ) || ! is_array( $x ) ) {
					continue;
				}
				$at = $ts( isset( $x['at'] ) ? $x['at'] : 0 );
				if ( ! $at ) {
					continue;
				}
				$e = array( 'at' => $at );
				if ( isset( $x['del'] ) ) {
					$e['del'] = $ts( $x['del'] ) ? $ts( $x['del'] ) : $at;
				} elseif ( $extra ) {
					$e = $extra( $x, $e );
					if ( null === $e ) {
						continue;
					}
				}
				$o[ $k ] = $e;
			}
			return $o;
		};
		$id_re  = '/^[a-z0-9\-]{1,40}$/';
		$ayah_re = '/^(?:[1-9]|[1-9][0-9]|10[0-9]|11[0-4]):[0-9]{1,3}$/';
		$word_re = '/^[\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{08A0}-\x{08FF}]{1,40}$/u';

		$tf  = $sub( $v, 'tf' );
		$sr  = $sub( $v, 'sr' );
		$ar  = $sub( $v, 'ar' );
		$out = array( 'v' => 1 );

		$last = $sub( $tf, 'last' );
		$read = array();
		foreach ( $sub( $tf, 'read' ) as $s => $r ) {
			if ( is_numeric( $s ) && (int) $s >= 1 && (int) $s <= 114 && is_string( $r ) && preg_match( '/^[0-9,\-]{0,1500}$/', $r ) ) {
				$read[ (string) (int) $s ] = $r;
			}
		}
		$out['tf'] = array(
			'last'  => ( isset( $last['s'], $last['a'] ) && (int) $last['s'] >= 1 && (int) $last['s'] <= 114 ) ? array( 's' => (int) $last['s'], 'a' => max( 1, min( 286, (int) $last['a'] ) ), 'at' => $ts( isset( $last['at'] ) ? $last['at'] : 0 ) ) : null,
			'bm'    => $mark( $sub( $tf, 'bm' ), $ayah_re, 3000 ),
			'notes' => $mark(
				$sub( $tf, 'notes' ),
				$ayah_re,
				1500,
				static function ( $x, $e ) {
					$t = isset( $x['t'] ) && is_string( $x['t'] ) ? trim( sanitize_textarea_field( mb_substr( $x['t'], 0, 2000 ) ) ) : '';
					if ( '' === $t ) {
						return null;
					}
					$e['t'] = $t;
					return $e;
				}
			),
			'read'  => $read,
			'src'   => ( isset( $tf['src'] ) && is_string( $tf['src'] ) && preg_match( '/^[a-z0-9.\-]{2,80}$/', $tf['src'] ) ) ? $tf['src'] : '',
			'tr'    => ( isset( $tf['tr'] ) && is_string( $tf['tr'] ) && preg_match( '/^[a-z]{2}\.[a-z0-9]{2,40}\|[a-z]{2}\.[a-z0-9]{2,40}$/', $tf['tr'] ) ) ? $tf['tr'] : '',
		);

		$quiz = array();
		foreach ( array_slice( $sub( $sr, 'quiz' ), 0, 200, true ) as $k => $p ) {
			if ( preg_match( $id_re, (string) $k ) && is_numeric( $p ) ) {
				$quiz[ (string) $k ] = max( 0, min( 100, (int) $p ) );
			}
		}
		$out['sr'] = array(
			'done' => $mark( $sub( $sr, 'done' ), $id_re, 300 ),
			'bm'   => $mark( $sub( $sr, 'bm' ), $id_re, 300 ),
			'quiz' => $quiz,
			'last' => ( isset( $sr['last'] ) && is_string( $sr['last'] ) && preg_match( $id_re, $sr['last'] ) ) ? $sr['last'] : '',
		);

		$words = array();
		foreach ( array_slice( $sub( $ar, 'words' ), 0, 2000, true ) as $k => $x ) {
			if ( preg_match( $word_re, (string) $k ) && is_array( $x ) ) {
				$words[ (string) $k ] = array(
					'b' => isset( $x['b'] ) ? max( 0, min( 5, (int) $x['b'] ) ) : 0,
					't' => $ts( isset( $x['t'] ) ? $x['t'] : 0 ),
				);
			}
		}
		$out['ar'] = array(
			'xp'      => isset( $ar['xp'] ) && is_numeric( $ar['xp'] ) ? max( 0, min( 10000000, (int) $ar['xp'] ) ) : 0,
			'lessons' => $mark(
				$sub( $ar, 'lessons' ),
				$id_re,
				300,
				static function ( $x, $e ) {
					if ( isset( $x['s'] ) && is_numeric( $x['s'] ) ) {
						$e['s'] = max( 0, min( 100, (int) $x['s'] ) );
					}
					return $e;
				}
			),
			'words'   => $words,
			'mine'    => $mark( $sub( $ar, 'mine' ), $word_re, 2000 ),
			'last'    => ( isset( $ar['last'] ) && is_string( $ar['last'] ) && preg_match( $id_re, $ar['last'] ) ) ? $ar['last'] : '',
		);

		$days = array();
		foreach ( $sub( $v, 'days' ) as $d => $x ) {
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $d ) && is_array( $x ) ) {
				$e = array();
				foreach ( array( 'tf', 'sr', 'ar' ) as $k ) {
					if ( isset( $x[ $k ] ) && is_numeric( $x[ $k ] ) ) {
						$e[ $k ] = max( 0, min( 100000, (int) $x[ $k ] ) );
					}
				}
				$days[ (string) $d ] = $e;
			}
		}
		ksort( $days );
		$out['days'] = array_slice( $days, -120, null, true );
		return $out;
	}

	/**
	 * Validate history entries.
	 *
	 * @param array $list Raw.
	 * @return array
	 */
	private static function clean_history( array $list ) {
		$out = array();
		$max = ( time() + DAY_IN_SECONDS ) * 1000;
		foreach ( array_slice( $list, 0, 600 ) as $h ) {
			if ( ! is_array( $h ) || ! isset( $h['s'], $h['at'] ) || ! is_numeric( $h['s'] ) || ! is_numeric( $h['at'] ) ) {
				continue;
			}
			$s  = (int) $h['s'];
			$at = (float) $h['at'];
			if ( $s < 1 || $s > 114 || $at < 1500000000000 || $at > $max ) {
				continue;
			}
			$out[] = array(
				's'  => $s,
				'a'  => isset( $h['a'] ) ? max( 0, min( 286, (int) $h['a'] ) ) : 0,
				'at' => (int) $at,
				'r'  => ( isset( $h['r'] ) && is_string( $h['r'] ) && preg_match( '/^[a-z]{2}\.[a-z0-9]{2,40}$/', $h['r'] ) ) ? $h['r'] : '',
			);
		}
		return $out;
	}

	/**
	 * Merge two histories: newest first, de-duplicated by surah and time, capped.
	 *
	 * @param array $a     Stored.
	 * @param array $b     Incoming.
	 * @param int   $limit Cap.
	 * @return array
	 */
	public static function merge_history( array $a, array $b, $limit ) {
		$all = array();
		foreach ( array_merge( $b, $a ) as $h ) {
			$all[ $h['s'] . ':' . $h['at'] ] = $h;
		}
		$all = array_values( $all );
		usort(
			$all,
			static function ( $x, $y ) {
				return $y['at'] <=> $x['at'];
			}
		);
		// The app moves the newest entry's time forward while a surah keeps playing;
		// collapse those consecutive updates into one entry (keeping the newest).
		$out  = array();
		$prev = null;
		foreach ( $all as $h ) {
			if ( $prev && $prev['s'] === $h['s'] && ( $prev['at'] - $h['at'] ) < 30 * MINUTE_IN_SECONDS * 1000 ) {
				continue;
			}
			$out[] = $h;
			$prev  = $h;
		}
		return array_slice( $out, 0, max( 1, (int) $limit ) );
	}

	/**
	 * Merge listening stats: keep the larger value per day.
	 *
	 * @param array $a Stored.
	 * @param array $b Incoming.
	 * @return array
	 */
	public static function merge_stats( array $a, array $b ) {
		foreach ( $b as $day => $secs ) {
			$a[ $day ] = max( isset( $a[ $day ] ) ? (int) $a[ $day ] : 0, (int) $secs );
		}
		krsort( $a );
		return array_slice( $a, 0, 800, true );
	}

	/**
	 * History entries in $new that are not in $old. The app updates the newest
	 * entry in place while the same surah plays (same "at" changes), so a changed
	 * timestamp within 30 minutes of an old entry for the same surah is not new.
	 *
	 * @param array $old Stored.
	 * @param array $new Merged.
	 * @return array
	 */
	private static function new_history_entries( array $old, array $new ) {
		$seen   = array();
		$recent = array();
		foreach ( $old as $h ) {
			$seen[ $h['s'] . ':' . $h['at'] ] = true;
			$recent[ $h['s'] ][]               = $h['at'];
		}
		$out = array();
		foreach ( array_slice( $new, 0, 50 ) as $h ) {
			if ( isset( $seen[ $h['s'] . ':' . $h['at'] ] ) ) {
				continue;
			}
			$dupe = false;
			if ( isset( $recent[ $h['s'] ] ) ) {
				foreach ( $recent[ $h['s'] ] as $t ) {
					if ( abs( $h['at'] - $t ) < 30 * MINUTE_IN_SECONDS * 1000 ) {
						$dupe = true;
						break;
					}
				}
			}
			if ( ! $dupe ) {
				$out[] = $h;
			}
		}
		return $out;
	}

	/**
	 * Status label for a user.
	 *
	 * @param int $user_id User.
	 * @return string active|inactive|suspended|never
	 */
	public static function status_of( $user_id ) {
		if ( self::is_suspended( $user_id ) ) {
			return 'suspended';
		}
		$seen = (int) get_user_meta( $user_id, self::META_SEEN, true );
		if ( ! $seen ) {
			return 'never';
		}
		return ( time() - $seen ) <= (int) Settings::get( 'inactive_days' ) * DAY_IN_SECONDS ? 'active' : 'inactive';
	}

	/**
	 * Human labels for statuses.
	 *
	 * @return array
	 */
	public static function status_labels() {
		return array(
			'active'    => __( 'Active', 'tilawah' ),
			'inactive'  => __( 'Inactive', 'tilawah' ),
			'suspended' => __( 'Suspended', 'tilawah' ),
			'never'     => __( 'Not used yet', 'tilawah' ),
		);
	}
}
