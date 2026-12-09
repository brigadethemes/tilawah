<?php
/**
 * Visitor analytics: visits, where visitors come from (location, IP, device,
 * referrer, campaign) and what they do in the app (sections and actions).
 *
 * The app sends small batches to POST /wp-json/tilawah/v1/track. Guests are
 * identified only by a random ID kept in their browser; signed-in people are
 * linked to their account. Location comes from Cloudflare headers when
 * present, otherwise from FreeIPAPI (server-side, cached per IP).
 *
 * @package Tilawah
 */

namespace Tilawah;

defined( 'ABSPATH' ) || exit;

/**
 * Visitors.
 */
class Visitors {

	const VISIT_GAP  = 1800; // A visit ends after 30 minutes without activity.
	const MAX_EVENTS = 60;

	/**
	 * App sections and their labels.
	 *
	 * @return array
	 */
	public static function sections() {
		return array(
			'home'        => __( 'Home', 'tilawah' ),
			'surahs'      => __( 'Surah list', 'tilawah' ),
			'surah'       => __( 'Surah reading & listening', 'tilawah' ),
			'reciters'    => __( 'Reciters', 'tilawah' ),
			'reciter'     => __( 'Reciter page', 'tilawah' ),
			'collections' => __( 'Collections', 'tilawah' ),
			'collection'  => __( 'Collection page', 'tilawah' ),
			'search'      => __( 'Search', 'tilawah' ),
			'tools'       => __( 'Prayer times & Qibla', 'tilawah' ),
			'islamic'     => __( 'Islamic tools', 'tilawah' ),
			'insights'    => __( 'Insights', 'tilawah' ),
			'features'    => __( 'Features', 'tilawah' ),
			'explore'     => __( 'Explore (learning hub)', 'tilawah' ),
			'tafseer'     => __( 'Quran & Tafseer', 'tilawah' ),
			'seerah'      => __( 'Seerah', 'tilawah' ),
			'arabic'      => __( 'Learn Arabic', 'tilawah' ),
			'player'      => __( 'Full-screen player', 'tilawah' ),
			'mushaf'      => __( 'Mushaf reader', 'tilawah' ),
		);
	}

	/**
	 * Action labels (unknown actions are shown by their key).
	 *
	 * @return array
	 */
	public static function actions() {
		return array(
			'play'        => __( 'Play / pause', 'tilawah' ),
			'next'        => __( 'Next ayah/surah', 'tilawah' ),
			'prev'        => __( 'Previous', 'tilawah' ),
			'shuffle'     => __( 'Shuffle', 'tilawah' ),
			'repeat'      => __( 'Repeat', 'tilawah' ),
			'fav'         => __( 'Favourite', 'tilawah' ),
			'share'       => __( 'Share', 'tilawah' ),
			'bg_sound'    => __( 'Background sound', 'tilawah' ),
			'alarm'       => __( 'Prayer alarm changed', 'tilawah' ),
			'city'        => __( 'Prayer city chosen', 'tilawah' ),
			'gps'         => __( 'Used my location', 'tilawah' ),
			'compass'     => __( 'Qibla compass', 'tilawah' ),
			'tasbih'      => __( 'Tasbih count', 'tilawah' ),
			'zakat'       => __( 'Zakat calculator', 'tilawah' ),
			'goal'        => __( 'Daily goal set', 'tilawah' ),
			'lang'        => __( 'Language switched', 'tilawah' ),
			'signin'      => __( 'Sign-in clicked', 'tilawah' ),
			'signout'     => __( 'Signed out', 'tilawah' ),
			'donate'      => __( 'Support dialog opened', 'tilawah' ),
			'copy_bank'   => __( 'Copied support details', 'tilawah' ),
			'banner'      => __( 'Support banner closed', 'tilawah' ),
			'install'     => __( 'Installed the app', 'tilawah' ),
			'search'      => __( 'Searched', 'tilawah' ),
			'reciter_set' => __( 'Changed reciter', 'tilawah' ),
		);
	}

	/**
	 * Hook the REST route.
	 */
	public function register() {
		add_action( 'rest_api_init', array( $this, 'route' ) );
		add_action( 'tilawah_geo_lookup', array( __CLASS__, 'resolve_pending' ) );
	}

	/**
	 * POST /tilawah/v1/track.
	 */
	public function route() {
		register_rest_route(
			Rest::NS,
			'/track',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'track' ),
				// Public by design (guests are counted too). Input is validated strictly,
				// rate-limited per IP, and nothing is returned.
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Store a batch.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function track( $request ) {
		$done = new \WP_REST_Response( null, 204 );
		$done->header( 'Cache-Control', 'no-store' );
		$s = Settings::all();
		if ( empty( $s['track_visitors'] ) || self::is_bot() ) {
			return $done;
		}
		if ( ! empty( $s['respect_dnt'] ) && ( '1' === self::server( 'HTTP_DNT' ) || '1' === self::server( 'HTTP_SEC_GPC' ) ) ) {
			return $done;
		}
		$uid = get_current_user_id(); // Only set when the request carried a valid nonce.
		if ( ! $uid && empty( $s['track_guests'] ) ) {
			return $done;
		}
		if ( $uid && User_Data::is_suspended( $uid ) ) {
			return $done;
		}

		// Rate limit per IP: 90 batches a minute.
		$rk   = 'tilawah_trl_' . md5( self::raw_ip() ) . '_' . (int) floor( time() / MINUTE_IN_SECONDS ); // Fixed one-minute window.
		$hits = (int) get_transient( $rk );
		if ( $hits > 90 ) {
			return new \WP_REST_Response( null, 429 );
		}
		set_transient( $rk, $hits + 1, 2 * MINUTE_IN_SECONDS );

		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			$body = json_decode( (string) $request->get_body(), true );
		}
		if ( ! is_array( $body ) ) {
			return new \WP_REST_Response( null, 400 );
		}
		$sid     = isset( $body['s'] ) && is_string( $body['s'] ) && preg_match( '/^[a-f0-9]{32}$/', $body['s'] ) ? $body['s'] : '';
		$visitor = isset( $body['v'] ) && is_string( $body['v'] ) && preg_match( '/^[a-f0-9]{32}$/', $body['v'] ) ? $body['v'] : '';
		if ( ! $sid || ! $visitor ) {
			return new \WP_REST_Response( null, 400 );
		}
		$ctx     = isset( $body['c'] ) && is_array( $body['c'] ) ? $body['c'] : array();
		$session = self::session( $sid, $visitor, $uid, $ctx );
		if ( ! $session ) {
			return $done;
		}
		$events = isset( $body['e'] ) && is_array( $body['e'] ) ? array_slice( $body['e'], 0, self::MAX_EVENTS ) : array();
		$now_in = isset( $body['n'] ) && is_array( $body['n'] ) ? $body['n'] : array();
		self::store_events( $session, $uid, $events, $now_in );
		return $done;
	}

	/**
	 * Find or create the visit row.
	 *
	 * @param string $sid     Visit ID from the browser.
	 * @param string $visitor Visitor ID from the browser.
	 * @param int    $uid     User.
	 * @param array  $ctx     Context sent with the first batch.
	 * @return object|null
	 */
	private static function session( $sid, $visitor, $uid, array $ctx ) {
		global $wpdb;
		$t   = Installer::table( Installer::TABLE_SESSIONS );
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT id, user_id, visitor, last_at FROM {$t} WHERE sid = %s", $sid ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$now = current_time( 'mysql', true );
		if ( $row ) {
			if ( $row->visitor !== $visitor ) {
				return null; // Someone else's visit ID.
			}
			if ( $uid && ! (int) $row->user_id ) {
				// Signed in during the visit.
				$wpdb->update( $t, array( 'user_id' => $uid ), array( 'id' => $row->id ), array( '%d' ), array( '%d' ) );
				self::remember_on_user( $uid, $row->id );
			}
			return $row;
		}

		$ua      = self::server( 'HTTP_USER_AGENT' );
		$parsed  = self::parse_ua( $ua );
		$ref     = isset( $ctx['ref'] ) ? esc_url_raw( substr( (string) $ctx['ref'], 0, 500 ) ) : '';
		$host    = $ref ? strtolower( (string) wp_parse_url( $ref, PHP_URL_HOST ) ) : '';
		$own     = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		if ( $host === $own ) {
			$host = '';
			$ref  = '';
		}
		$landing = isset( $ctx['land'] ) ? substr( sanitize_text_field( (string) $ctx['land'] ), 0, 191 ) : '';
		$utm     = array();
		foreach ( array( 'utm_source' => 60, 'utm_medium' => 60, 'utm_campaign' => 100 ) as $k => $len ) {
			$utm[ $k ] = isset( $ctx[ $k ] ) ? substr( sanitize_text_field( (string) $ctx[ $k ] ), 0, $len ) : '';
		}
		$ip  = self::raw_ip();
		$geo = self::geo_from_headers();
		$new = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t} WHERE visitor = %s LIMIT 1", $visitor ) ) ? 0 : 1; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! $geo && Settings::get( 'geo_lookup' ) && $ip ) {
			$geo = self::lookup_cached( $ip );
		}

		$data = array(
			'sid'          => $sid,
			'visitor'      => $visitor,
			'user_id'      => (int) $uid,
			'started_at'   => $now,
			'last_at'      => $now,
			'is_new'       => $new,
			'landing'      => $landing,
			'referrer'     => substr( $ref, 0, 191 ),
			'ref_host'     => substr( $host, 0, 100 ),
			'source'       => self::classify_source( $host, $utm['utm_source'], $utm['utm_medium'] ),
			'utm_source'   => $utm['utm_source'],
			'utm_medium'   => $utm['utm_medium'],
			'utm_campaign' => $utm['utm_campaign'],
			'ip'           => self::stored_ip( $ip ),
			'country'      => $geo ? $geo['country'] : '',
			'country_name' => $geo ? $geo['country_name'] : '',
			'region'       => $geo ? $geo['region'] : '',
			'city'         => $geo ? $geo['city'] : '',
			'geo_src'      => $geo ? $geo['src'] : ( Settings::get( 'geo_lookup' ) && $ip ? 'pending' : '' ),
			'device'       => $parsed['device'],
			'browser'      => $parsed['browser'],
			'os'           => $parsed['os'],
			'lang'         => isset( $ctx['lang'] ) && preg_match( '/^[A-Za-z]{2,3}(-[A-Za-z0-9]{2,8})?$/', (string) $ctx['lang'] ) ? (string) $ctx['lang'] : '',
			'tz'           => isset( $ctx['tz'] ) && preg_match( '#^[A-Za-z_]+(/[A-Za-z0-9_+\-]+){0,2}$#', (string) $ctx['tz'] ) ? substr( (string) $ctx['tz'], 0, 50 ) : '',
			'screen'       => isset( $ctx['scr'] ) && preg_match( '/^\d{2,5}x\d{2,5}$/', (string) $ctx['scr'] ) ? (string) $ctx['scr'] : '',
		);
		$ok = $wpdb->insert( $t, $data );
		if ( ! $ok ) {
			return null; // Possibly a duplicate insert from a parallel request.
		}
		$id = (int) $wpdb->insert_id;
		if ( 'pending' === $data['geo_src'] ) {
			// Keep the full IP briefly so the lookup can be retried even if only a shortened one is stored.
			set_transient( 'tilawah_geoq_' . $id, $ip, DAY_IN_SECONDS );
			if ( ! wp_next_scheduled( 'tilawah_geo_lookup' ) ) {
				wp_schedule_single_event( time() + 120, 'tilawah_geo_lookup' );
			}
		}
		if ( $uid ) {
			self::remember_on_user( $uid, $id );
		}
		return (object) array(
			'id'      => $id,
			'user_id' => $uid,
			'visitor' => $visitor,
			'last_at' => $now,
		);
	}

	/**
	 * Copy the latest visit's IP and location onto the user (for the users list).
	 *
	 * @param int $uid        User.
	 * @param int $session_id Visit.
	 */
	private static function remember_on_user( $uid, $session_id ) {
		global $wpdb;
		$t   = Installer::table( Installer::TABLE_SESSIONS );
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT ip, country, country_name, city FROM {$t} WHERE id = %d", $session_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! $row ) {
			return;
		}
		if ( $row->ip ) {
			update_user_meta( $uid, 'tilawah_last_ip', $row->ip );
		}
		if ( $row->country ) {
			update_user_meta( $uid, 'tilawah_country', $row->country );
			update_user_meta( $uid, 'tilawah_location', trim( $row->city . ( $row->city && $row->country_name ? ', ' : '' ) . $row->country_name ) );
		}
	}

	/**
	 * Validate and store events, and update visit totals.
	 *
	 * @param object $session Visit.
	 * @param int    $uid     User.
	 * @param array  $events  Raw events.
	 */
	private static function store_events( $session, $uid, array $events, array $now_in = array() ) {
		global $wpdb;
		$t      = Installer::table( Installer::TABLE_EVENTS );
		$st     = Installer::table( Installer::TABLE_SESSIONS );
		$rows   = array();
		$pages  = 0;
		$secs   = 0;
		$now    = time();
		$known  = self::sections();
		foreach ( $events as $e ) {
			if ( ! is_array( $e ) || ! isset( $e['k'], $e['n'] ) ) {
				continue;
			}
			$kind = 'v' === $e['k'] ? 'view' : ( 'a' === $e['k'] ? 'action' : '' );
			$name = is_string( $e['n'] ) ? strtolower( $e['n'] ) : '';
			if ( ! $kind || ! preg_match( '/^[a-z][a-z0-9_]{0,31}$/', $name ) ) {
				continue;
			}
			if ( 'view' === $kind && ! isset( $known[ $name ] ) ) {
				continue;
			}
			$detail = isset( $e['d'] ) && is_scalar( $e['d'] ) ? substr( preg_replace( '/[^\p{L}\p{N} ._:\/\-]/u', '', (string) $e['d'] ), 0, 64 ) : '';
			$sec    = isset( $e['t'] ) && is_numeric( $e['t'] ) ? max( 0, min( 3600, (int) $e['t'] ) ) : 0;
			$at     = isset( $e['at'] ) && is_numeric( $e['at'] ) ? (int) ( $e['at'] / 1000 ) : $now;
			if ( $at > $now + 300 || $at < $now - 2 * DAY_IN_SECONDS ) {
				$at = $now;
			}
			$rows[] = $wpdb->prepare( '(%d,%d,%s,%s,%s,%d,%s)', $session->id, $uid, $kind, $name, $detail, $sec, gmdate( 'Y-m-d H:i:s', min( $at, $now ) ) );
			if ( 'view' === $kind ) {
				++$pages;
			}
			$secs += $sec;
		}
		if ( $rows ) {
			$wpdb->query( "INSERT INTO {$t} (session_id,user_id,kind,name,detail,seconds,created_at) VALUES " . implode( ',', $rows ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- each row prepared above.
		}
		// Where the visitor is right now (sent with every batch and heartbeat), for the live view.
		$sec_now = isset( $now_in['n'] ) && is_string( $now_in['n'] ) && isset( $known[ $now_in['n'] ] ) ? $now_in['n'] : '';
		$det_now = $sec_now && isset( $now_in['d'] ) && is_scalar( $now_in['d'] ) ? substr( preg_replace( '/[^\p{L}\p{N} ._:\/\-]/u', '', (string) $now_in['d'] ), 0, 64 ) : '';
		$st_row  = $wpdb->get_row( $wpdb->prepare( "SELECT pages, seconds FROM {$st} WHERE id = %d", $session->id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->update(
			$st,
			array(
				'pages'   => ( $st_row ? (int) $st_row->pages : 0 ) + $pages,
				'seconds' => min( 86400, ( $st_row ? (int) $st_row->seconds : 0 ) + $secs ),
				'last_at' => current_time( 'mysql', true ),
				'section' => $sec_now,
				'detail'  => $det_now,
			),
			array( 'id' => $session->id ),
			array( '%d', '%d', '%s', '%s', '%s' ),
			array( '%d' )
		);
	}

	/* ---------------------------------------------------------------------
	 * IP, location, device.
	 * ------------------------------------------------------------------- */

	/**
	 * $_SERVER value.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	private static function server( $key ) {
		return isset( $_SERVER[ $key ] ) ? sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) ) : '';
	}

	/**
	 * Visitor IP using the configured source. Proxy headers are only trusted
	 * when the owner says the site is behind that proxy (or auto-detects Cloudflare).
	 *
	 * @return string
	 */
	public static function raw_ip() {
		$mode = Settings::get( 'ip_header' );
		$cand = array();
		if ( 'cloudflare' === $mode || ( 'auto' === $mode && self::server( 'HTTP_CF_CONNECTING_IP' ) && self::server( 'HTTP_CF_RAY' ) ) ) {
			$cand[] = self::server( 'HTTP_CF_CONNECTING_IP' );
		}
		if ( 'forwarded' === $mode ) {
			$xff    = explode( ',', self::server( 'HTTP_X_FORWARDED_FOR' ) );
			$cand[] = trim( $xff[0] );
		}
		$cand[] = self::server( 'REMOTE_ADDR' );
		foreach ( $cand as $ip ) {
			if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
				return $ip;
			}
		}
		return '';
	}

	/**
	 * IP as stored (full, shortened or none).
	 *
	 * @param string $ip IP.
	 * @return string
	 */
	private static function stored_ip( $ip ) {
		$mode = Settings::get( 'ip_mode' );
		if ( 'none' === $mode || ! $ip ) {
			return '';
		}
		return 'short' === $mode ? wp_privacy_anonymize_ip( $ip ) : $ip;
	}

	/**
	 * Location from Cloudflare (or server GeoIP) headers.
	 *
	 * @return array|null
	 */
	private static function geo_from_headers() {
		$cc = strtoupper( self::server( 'HTTP_CF_IPCOUNTRY' ) );
		if ( ! $cc ) {
			$cc = strtoupper( self::server( 'GEOIP_COUNTRY_CODE' ) );
		}
		if ( ! preg_match( '/^[A-Z]{2}$/', $cc ) || in_array( $cc, array( 'XX', 'T1' ), true ) ) {
			return null;
		}
		return array(
			'country'      => $cc,
			'country_name' => self::country_name( $cc ),
			'region'       => substr( self::server( 'HTTP_CF_REGION' ), 0, 80 ),
			'city'         => substr( self::server( 'HTTP_CF_IPCITY' ), 0, 80 ),
			'src'          => 'header',
		);
	}

	/**
	 * Cached FreeIPAPI lookup (30 days per IP; at most 50 lookups a minute).
	 *
	 * @param string $ip IP.
	 * @return array|null
	 */
	public static function lookup_cached( $ip ) {
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			return null;
		}
		$key = 'tilawah_geo_' . md5( $ip );
		$hit = get_transient( $key );
		if ( is_array( $hit ) ) {
			return $hit['country'] ? $hit : null;
		}
		$budget = (int) get_transient( 'tilawah_geo_budget' );
		if ( $budget >= 50 ) {
			return null; // Over the free service's limit; the queued lookup retries later.
		}
		set_transient( 'tilawah_geo_budget', $budget + 1, MINUTE_IN_SECONDS );

		$geo = null;
		foreach ( array( 'https://free.freeipapi.com/api/json/', 'https://free.freeipapi.com/api/v1/json/' ) as $base ) {
			$res = wp_remote_get( $base . rawurlencode( $ip ), array( 'timeout' => 3, 'headers' => array( 'Accept' => 'application/json' ) ) );
			if ( is_wp_error( $res ) || 200 !== wp_remote_retrieve_response_code( $res ) ) {
				continue;
			}
			$j = json_decode( wp_remote_retrieve_body( $res ), true );
			if ( is_array( $j ) && ! empty( $j['countryCode'] ) && preg_match( '/^[A-Z]{2}$/', strtoupper( $j['countryCode'] ) ) ) {
				$geo = array(
					'country'      => strtoupper( $j['countryCode'] ),
					'country_name' => substr( sanitize_text_field( (string) ( $j['countryName'] ?? '' ) ), 0, 60 ),
					'region'       => substr( sanitize_text_field( (string) ( $j['regionName'] ?? '' ) ), 0, 80 ),
					'city'         => substr( sanitize_text_field( (string) ( $j['cityName'] ?? '' ) ), 0, 80 ),
					'src'          => 'lookup',
				);
				break;
			}
		}
		set_transient( $key, $geo ? $geo : array( 'country' => '' ), $geo ? 30 * DAY_IN_SECONDS : 6 * HOUR_IN_SECONDS );
		return $geo;
	}

	/**
	 * Resolve visits whose location lookup was deferred.
	 */
	public static function resolve_pending() {
		global $wpdb;
		$t    = Installer::table( Installer::TABLE_SESSIONS );
		$rows = $wpdb->get_results( "SELECT id, user_id FROM {$t} WHERE geo_src = 'pending' ORDER BY id DESC LIMIT 40" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$left = 0;
		foreach ( (array) $rows as $r ) {
			$ip = get_transient( 'tilawah_geoq_' . $r->id );
			if ( ! $ip ) {
				$wpdb->update( $t, array( 'geo_src' => 'none' ), array( 'id' => $r->id ) );
				continue;
			}
			$geo = self::lookup_cached( $ip );
			if ( $geo ) {
				$wpdb->update(
					$t,
					array(
						'country'      => $geo['country'],
						'country_name' => $geo['country_name'],
						'region'       => $geo['region'],
						'city'         => $geo['city'],
						'geo_src'      => 'lookup',
					),
					array( 'id' => $r->id )
				);
				delete_transient( 'tilawah_geoq_' . $r->id );
				if ( $r->user_id ) {
					self::remember_on_user( (int) $r->user_id, (int) $r->id );
				}
			} else {
				++$left;
			}
		}
		if ( $left ) {
			wp_schedule_single_event( time() + 300, 'tilawah_geo_lookup' );
		}
	}

	/**
	 * Is this a crawler or a headless browser?
	 *
	 * @return bool
	 */
	public static function is_bot() {
		$ua = self::server( 'HTTP_USER_AGENT' );
		return '' === $ua || (bool) preg_match( '/bot|crawl|spider|slurp|headless|lighthouse|pingdom|uptime|monitor|preview|curl|wget|python-requests|facebookexternalhit/i', $ua );
	}

	/**
	 * Device, browser and OS from the user agent.
	 *
	 * @param string $ua User agent.
	 * @return array
	 */
	public static function parse_ua( $ua ) {
		$os = 'Other';
		foreach ( array( 'Android' => '/Android/i', 'iOS' => '/iPhone|iPad|iPod/i', 'Windows' => '/Windows/i', 'macOS' => '/Macintosh|Mac OS X/i', 'ChromeOS' => '/CrOS/i', 'Linux' => '/Linux/i' ) as $name => $re ) {
			if ( preg_match( $re, $ua ) ) {
				$os = $name;
				break;
			}
		}
		$browser = 'Other';
		foreach ( array( 'Android app' => '/; wv\)/', 'Edge' => '/Edg\//', 'Opera' => '/OPR\/|Opera/', 'Samsung Internet' => '/SamsungBrowser/', 'UC Browser' => '/UCBrowser/', 'Firefox' => '/Firefox|FxiOS/', 'Chrome' => '/Chrome|CriOS/', 'Safari' => '/Safari/' ) as $name => $re ) {
			if ( preg_match( $re, $ua ) ) {
				$browser = $name;
				break;
			}
		}
		$device = preg_match( '/iPad|Tablet|(Android(?!.*Mobile))/i', $ua ) ? 'tablet' : ( preg_match( '/Mobi|iPhone|Android/i', $ua ) ? 'mobile' : 'desktop' );
		return compact( 'device', 'browser', 'os' );
	}

	/**
	 * Group a referrer into a traffic source.
	 *
	 * @param string $host   Referrer host.
	 * @param string $source utm_source.
	 * @param string $medium utm_medium.
	 * @return string
	 */
	public static function classify_source( $host, $source = '', $medium = '' ) {
		if ( $source ) {
			return 'Campaign: ' . substr( $source, 0, 30 );
		}
		if ( ! $host ) {
			return 'Direct';
		}
		$map = array(
			'Google'    => '/(^|\.)google\./',
			'Bing'      => '/(^|\.)bing\.com$/',
			'Yahoo'     => '/yahoo\./',
			'DuckDuckGo' => '/duckduckgo\.com$/',
			'Yandex'    => '/yandex\./',
			'Facebook'  => '/(facebook|fb)\.com$|^l\.facebook|^m\.facebook/',
			'Instagram' => '/instagram\.com$/',
			'YouTube'   => '/youtube\.com$|youtu\.be$/',
			'WhatsApp'  => '/whatsapp\.(com|net)$/',
			'X/Twitter' => '/(^|\.)(t\.co|twitter\.com|x\.com)$/',
			'TikTok'    => '/tiktok\.com$/',
			'Reddit'    => '/reddit\.com$/',
			'LinkedIn'  => '/linkedin\.com$|lnkd\.in$/',
			'Pinterest' => '/pinterest\./',
			'ChatGPT'   => '/chatgpt\.com$|openai\.com$/',
		);
		foreach ( $map as $name => $re ) {
			if ( preg_match( $re, $host ) ) {
				return $name;
			}
		}
		return 'Other sites';
	}

	/**
	 * Is the source a search engine?
	 *
	 * @param string $source Source.
	 * @return bool
	 */
	public static function is_search( $source ) {
		return in_array( $source, array( 'Google', 'Bing', 'Yahoo', 'DuckDuckGo', 'Yandex' ), true );
	}

	/**
	 * Country name from a code.
	 *
	 * @param string $cc Code.
	 * @return string
	 */
	public static function country_name( $cc ) {
		if ( class_exists( '\Locale' ) ) {
			$n = \Locale::getDisplayRegion( '-' . $cc, 'en' );
			if ( $n && $n !== $cc ) {
				return $n;
			}
		}
		return $cc;
	}

	/**
	 * Flag emoji for a country code.
	 *
	 * @param string $cc Code.
	 * @return string
	 */
	public static function flag( $cc ) {
		if ( ! preg_match( '/^[A-Z]{2}$/', $cc ) ) {
			return '';
		}
		return mb_chr( 0x1F1E6 + ord( $cc[0] ) - 65, 'UTF-8' ) . mb_chr( 0x1F1E6 + ord( $cc[1] ) - 65, 'UTF-8' );
	}

	/* ---------------------------------------------------------------------
	 * Reports.
	 * ------------------------------------------------------------------- */

	/**
	 * UTC bounds for a local date range.
	 *
	 * @param string $from Y-m-d.
	 * @param string $to   Y-m-d.
	 * @return array
	 */
	private static function bounds( $from, $to ) {
		$tz = wp_timezone();
		return array(
			( new \DateTimeImmutable( $from . ' 00:00:00', $tz ) )->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' ),
			( new \DateTimeImmutable( $to . ' 23:59:59', $tz ) )->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' ),
		);
	}

	/**
	 * Engagement report: visits, sections, actions (cached 10 minutes).
	 *
	 * @param string $from    Y-m-d.
	 * @param string $to      Y-m-d.
	 * @param int    $user_id Limit to one user (0 = everyone).
	 * @return array
	 */
	public static function engagement( $from, $to, $user_id = 0 ) {
		$key = 'tilawah_eng_' . md5( $from . $to . $user_id . get_option( 'tilawah_stats_gen', 1 ) );
		$out = get_transient( $key );
		if ( is_array( $out ) ) {
			return $out;
		}
		global $wpdb;
		list( $a, $b ) = self::bounds( $from, $to );
		$s   = Installer::table( Installer::TABLE_SESSIONS );
		$e   = Installer::table( Installer::TABLE_EVENTS );
		$uw  = $user_id ? $wpdb->prepare( ' AND user_id = %d', $user_id ) : '';
		$off = wp_timezone()->getOffset( new \DateTimeImmutable( $to, wp_timezone() ) );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
		$tot = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) AS visits, COUNT(DISTINCT visitor) AS visitors, COALESCE(SUM(pages),0) AS pages, COALESCE(SUM(seconds),0) AS secs, SUM(CASE WHEN user_id > 0 THEN 1 ELSE 0 END) AS signed, SUM(is_new) AS new_visitors FROM {$s} WHERE started_at BETWEEN %s AND %s" . $uw, $a, $b ), ARRAY_A );
		$sections = $wpdb->get_results( $wpdb->prepare( "SELECT name, COUNT(*) AS views, COUNT(DISTINCT session_id) AS visits, SUM(seconds) AS secs FROM {$e} WHERE kind = 'view' AND created_at BETWEEN %s AND %s" . $uw . ' GROUP BY name ORDER BY secs DESC', $a, $b ), ARRAY_A );
		$actions  = $wpdb->get_results( $wpdb->prepare( "SELECT name, COUNT(*) AS n, COUNT(DISTINCT session_id) AS visits FROM {$e} WHERE kind = 'action' AND created_at BETWEEN %s AND %s" . $uw . ' GROUP BY name ORDER BY n DESC LIMIT 20', $a, $b ), ARRAY_A );
		$details  = array();
		foreach ( array( 'surah', 'islamic', 'collection', 'reciter' ) as $sec ) {
			$details[ $sec ] = $wpdb->get_results( $wpdb->prepare( "SELECT detail, COUNT(*) AS views, SUM(seconds) AS secs FROM {$e} WHERE kind = 'view' AND name = %s AND detail <> '' AND created_at BETWEEN %s AND %s" . $uw . ' GROUP BY detail ORDER BY views DESC LIMIT 10', $sec, $a, $b ), ARRAY_A );
		}
		$daily = $wpdb->get_results( $wpdb->prepare( "SELECT DATE(DATE_ADD(started_at, INTERVAL %d SECOND)) AS d, COUNT(*) AS visits, SUM(CASE WHEN user_id > 0 THEN 1 ELSE 0 END) AS signed, COUNT(DISTINCT visitor) AS visitors FROM {$s} WHERE started_at BETWEEN %s AND %s" . $uw . ' GROUP BY d', $off, $a, $b ), ARRAY_A );
		$returning = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM (SELECT visitor FROM {$s} WHERE started_at BETWEEN %s AND %s" . $uw . ' GROUP BY visitor HAVING COUNT(*) > 1) x', $a, $b ) );
		// phpcs:enable

		$labels = array();
		$zero   = array();
		$tz     = wp_timezone();
		for ( $d = new \DateTimeImmutable( $from, $tz ); $d->format( 'Y-m-d' ) <= $to; $d = $d->modify( '+1 day' ) ) {
			$labels[]                    = $d->format( 'Y-m-d' );
			$zero[ $d->format( 'Y-m-d' ) ] = 0;
		}
		$guests = $zero;
		$signed = $zero;
		$vis    = $zero;
		foreach ( (array) $daily as $r ) {
			if ( isset( $zero[ $r['d'] ] ) ) {
				$signed[ $r['d'] ] = (int) $r['signed'];
				$guests[ $r['d'] ] = (int) $r['visits'] - (int) $r['signed'];
				$vis[ $r['d'] ]    = (int) $r['visitors'];
			}
		}
		$out = array(
			'visits'    => (int) $tot['visits'],
			'visitors'  => (int) $tot['visitors'],
			'pages'     => (int) $tot['pages'],
			'secs'      => (int) $tot['secs'],
			'signed'    => (int) $tot['signed'],
			'new'       => (int) $tot['new_visitors'],
			'returning' => $returning,
			'sections'  => (array) $sections,
			'actions'   => (array) $actions,
			'details'   => $details,
			'labels'    => $labels,
			'guests'    => array_values( $guests ),
			'signedin'  => array_values( $signed ),
			'uniques'   => array_values( $vis ),
		);
		set_transient( $key, $out, 600 );
		return $out;
	}

	/**
	 * Audience report: locations, devices, sources (cached 10 minutes).
	 *
	 * @param string $from Y-m-d.
	 * @param string $to   Y-m-d.
	 * @return array
	 */
	public static function audience( $from, $to ) {
		$key = 'tilawah_aud_' . md5( $from . $to . get_option( 'tilawah_stats_gen', 1 ) );
		$out = get_transient( $key );
		if ( is_array( $out ) ) {
			return $out;
		}
		global $wpdb;
		list( $a, $b ) = self::bounds( $from, $to );
		$s   = Installer::table( Installer::TABLE_SESSIONS );
		$grp = static function ( $col, $limit = 12, $where = '' ) use ( $wpdb, $s, $a, $b ) {
			// $col and $where are fixed strings from this class.
			return (array) $wpdb->get_results( $wpdb->prepare( "SELECT {$col} AS k, COUNT(*) AS visits, COUNT(DISTINCT visitor) AS visitors, SUM(CASE WHEN user_id > 0 THEN 1 ELSE 0 END) AS signed FROM {$s} WHERE started_at BETWEEN %s AND %s {$where} GROUP BY {$col} ORDER BY visits DESC LIMIT %d", $a, $b, $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		};
		$out = array(
			'countries' => $grp( "CONCAT(country, '|', country_name)", 25, "AND country <> ''" ),
			'cities'    => $grp( "CONCAT(city, '|', country)", 25, "AND city <> ''" ),
			'devices'   => $grp( 'device', 5 ),
			'browsers'  => $grp( 'browser', 8 ),
			'os'        => $grp( 'os', 8 ),
			'langs'     => $grp( 'lang', 10, "AND lang <> ''" ),
			'sources'   => $grp( 'source', 15 ),
			'refs'      => $grp( 'ref_host', 15, "AND ref_host <> ''" ),
			'landing'   => $grp( 'landing', 12, "AND landing <> ''" ),
			'campaigns' => $grp( "CONCAT(utm_source, ' / ', utm_medium, ' / ', utm_campaign)", 10, "AND utm_source <> ''" ),
			'unknown'   => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$s} WHERE started_at BETWEEN %s AND %s AND country = ''", $a, $b ) ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
		set_transient( $key, $out, 600 );
		return $out;
	}

	/**
	 * Visits list.
	 *
	 * @param array $args user_id, country, source, device, search (ip/city), from, to, per_page, page.
	 * @return array{rows:array,total:int}
	 */
	public static function visits( array $args ) {
		global $wpdb;
		$s     = Installer::table( Installer::TABLE_SESSIONS );
		$where = array( '1=1' );
		$vals  = array();
		if ( ! empty( $args['user_id'] ) ) {
			$where[] = 'user_id = %d';
			$vals[]  = (int) $args['user_id'];
		}
		if ( ! empty( $args['who'] ) ) {
			$where[] = 'signed' === $args['who'] ? 'user_id > 0' : 'user_id = 0';
		}
		foreach ( array( 'country', 'source', 'device' ) as $col ) {
			if ( ! empty( $args[ $col ] ) ) {
				$where[] = "{$col} = %s";
				$vals[]  = $args[ $col ];
			}
		}
		if ( ! empty( $args['search'] ) ) {
			$like    = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where[] = '(ip LIKE %s OR city LIKE %s OR country_name LIKE %s OR ref_host LIKE %s)';
			array_push( $vals, $like, $like, $like, $like );
		}
		if ( ! empty( $args['from'] ) && Activity::is_date( $args['from'] ) ) {
			list( $fa ) = self::bounds( $args['from'], $args['from'] );
			$where[]    = 'started_at >= %s';
			$vals[]     = $fa;
		}
		if ( ! empty( $args['to'] ) && Activity::is_date( $args['to'] ) ) {
			list( , $tb ) = self::bounds( $args['to'], $args['to'] );
			$where[]      = 'started_at <= %s';
			$vals[]       = $tb;
		}
		$order    = ( isset( $args['orderby'] ) && in_array( $args['orderby'], array( 'started_at', 'seconds', 'pages', 'country' ), true ) ) ? $args['orderby'] : 'started_at';
		$dir      = ( isset( $args['order'] ) && 'asc' === strtolower( $args['order'] ) ) ? 'ASC' : 'DESC';
		$per_page = max( 1, min( 5000, (int) ( $args['per_page'] ?? 20 ) ) );
		$offset   = max( 0, ( (int) ( $args['page'] ?? 1 ) - 1 ) * $per_page );
		$w        = implode( ' AND ', $where );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- whitelisted columns only.
		$total = (int) ( $vals ? $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$s} WHERE {$w}", $vals ) ) : $wpdb->get_var( "SELECT COUNT(*) FROM {$s} WHERE {$w}" ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$s} WHERE {$w} ORDER BY {$order} {$dir}, id {$dir} LIMIT %d OFFSET %d", array_merge( $vals, array( $per_page, $offset ) ) ), ARRAY_A );
		// phpcs:enable
		return array( 'rows' => (array) $rows, 'total' => $total );
	}

	/**
	 * Live snapshot for the dashboard: who is in the app now, where, and today's totals.
	 * Not cached (cheap, index-backed queries), except the 30-day overview (60 s).
	 *
	 * @return array
	 */
	public static function live() {
		global $wpdb;
		$s     = Installer::table( Installer::TABLE_SESSIONS );
		$e     = Installer::table( Installer::TABLE_EVENTS );
		$act   = Installer::table( Installer::TABLE_ACTIVITY );
		$lis   = Installer::table( Installer::TABLE_LISTENING );
		$now   = time();
		$cut   = gmdate( 'Y-m-d H:i:s', $now - 120 );
		$tz    = wp_timezone();
		$today = wp_date( 'Y-m-d' );
		$day0  = ( new \DateTimeImmutable( $today . ' 00:00:00', $tz ) )->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
		$labels = self::sections();
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$online = $wpdb->get_results( $wpdb->prepare( "SELECT id, user_id, visitor, started_at, section, detail, country, country_name, city, device, browser FROM {$s} WHERE last_at >= %s AND section <> '' ORDER BY last_at DESC LIMIT 200", $cut ), ARRAY_A );
		$today_row = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) AS visits, COUNT(DISTINCT visitor) AS visitors, SUM(CASE WHEN user_id > 0 THEN 1 ELSE 0 END) AS signed FROM {$s} WHERE started_at >= %s", $day0 ), ARRAY_A );
		$plays   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$e} WHERE kind = 'action' AND name = 'play' AND created_at >= %s", $day0 ) );
		$listens = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$act} WHERE event = 'listen' AND created_at >= %s", $day0 ) );
		$minutes = (int) round( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(seconds),0) FROM {$lis} WHERE day = %s", $today ) ) / 60 );
		$logins  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$act} WHERE event = 'login' AND created_at >= %s", $day0 ) );
		$regs    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->users} WHERE user_registered >= %s", $day0 ) );
		$recent  = $wpdb->get_results( "SELECT user_id, event, surah, created_at FROM {$act} ORDER BY id DESC LIMIT 8", ARRAY_A );
		// phpcs:enable

		$by    = array();
		$names = array();
		$ids   = array_filter( array_unique( array_merge( array_map( 'intval', wp_list_pluck( $online, 'user_id' ) ), array_map( 'intval', wp_list_pluck( (array) $recent, 'user_id' ) ) ) ) );
		if ( $ids ) {
			foreach ( get_users( array( 'include' => $ids, 'fields' => array( 'ID', 'display_name' ) ) ) as $u ) {
				$names[ (int) $u->ID ] = $u->display_name;
			}
		}
		$people = array();
		foreach ( $online as $o ) {
			$by[ $o['section'] ] = ( $by[ $o['section'] ] ?? 0 ) + 1;
			if ( count( $people ) < 25 ) {
				$where = $labels[ $o['section'] ] ?? $o['section'];
				if ( 'surah' === $o['section'] && $o['detail'] ) {
					$where = Activity::surah_name( (int) $o['detail'] );
				} elseif ( $o['detail'] ) {
					$where .= ': ' . $o['detail'];
				}
				$people[] = array(
					'who'   => (int) $o['user_id'] ? ( $names[ (int) $o['user_id'] ] ?? '#' . $o['user_id'] ) : sprintf( /* translators: %s: short ID. */ __( 'Guest %s', 'tilawah' ), substr( $o['visitor'], 0, 6 ) ),
					'uid'   => (int) $o['user_id'],
					'where' => $where,
					'place' => trim( self::flag( $o['country'] ) . ' ' . ( $o['city'] ? $o['city'] . ', ' : '' ) . ( $o['country_name'] ? $o['country_name'] : $o['country'] ) ),
					'dev'   => ucfirst( $o['device'] ) . ' · ' . $o['browser'],
					'mins'  => max( 0, (int) floor( ( $now - strtotime( $o['started_at'] . ' UTC' ) ) / 60 ) ),
				);
			}
		}
		arsort( $by );
		$sections = array();
		foreach ( $by as $k => $n ) {
			$sections[] = array( 'label' => $labels[ $k ] ?? $k, 'n' => $n );
		}
		$events = Activity::events();
		$feed   = array();
		foreach ( (array) $recent as $r ) {
			$feed[] = array(
				'who'  => (int) $r['user_id'] ? ( $names[ (int) $r['user_id'] ] ?? __( 'Someone', 'tilawah' ) ) : __( 'Someone', 'tilawah' ),
				'what' => ( $events[ $r['event'] ] ?? $r['event'] ) . ( (int) $r['surah'] ? ': ' . Activity::surah_name( (int) $r['surah'] ) : '' ),
				'ago'  => human_time_diff( strtotime( $r['created_at'] . ' UTC' ), $now ),
			);
		}
		$o = Stats::overview();
		return array(
			'time'      => $now,
			'online'    => count( $online ),
			'signed'    => count( array_filter( $online, static function ( $x ) { return (int) $x['user_id'] > 0; } ) ),
			'sections'  => $sections,
			'people'    => $people,
			'today'     => array(
				'visits'   => (int) $today_row['visits'],
				'visitors' => (int) $today_row['visitors'],
				'signed'   => (int) $today_row['signed'],
				'plays'    => max( $plays, $listens ),
				'minutes'  => $minutes,
				'logins'   => $logins,
				'regs'     => $regs,
			),
			'overview'  => array(
				'site_users'  => number_format_i18n( $o['site_users'] ),
				'active'      => number_format_i18n( $o['active'] ),
				'inactive'    => number_format_i18n( $o['inactive'] ),
				'new30'       => number_format_i18n( $o['new30'] ),
				'plays30'     => number_format_i18n( $o['plays30'] ),
				'logins30'    => number_format_i18n( $o['logins30'] ),
				'failed7'     => number_format_i18n( $o['failed7'] ),
			),
			'feed'      => $feed,
			'unread'    => Notifications::unread(),
		);
	}

	/**
	 * Delete everything recorded for a user.
	 *
	 * @param int $user_id User.
	 */
	public static function delete_for_user( $user_id ) {
		global $wpdb;
		$wpdb->delete( Installer::table( Installer::TABLE_EVENTS ), array( 'user_id' => (int) $user_id ), array( '%d' ) );
		$wpdb->delete( Installer::table( Installer::TABLE_SESSIONS ), array( 'user_id' => (int) $user_id ), array( '%d' ) );
		foreach ( array( 'tilawah_last_ip', 'tilawah_country', 'tilawah_location' ) as $k ) {
			delete_user_meta( $user_id, $k );
		}
	}

	/**
	 * Delete visits older than the retention period.
	 *
	 * @return int
	 */
	public static function purge_old() {
		global $wpdb;
		$days = (int) Settings::get( 'retention_days' );
		if ( $days < 1 ) {
			return 0;
		}
		$cut = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
		$s   = Installer::table( Installer::TABLE_SESSIONS );
		$e   = Installer::table( Installer::TABLE_EVENTS );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$n  = (int) $wpdb->query( $wpdb->prepare( "DELETE FROM {$e} WHERE created_at < %s", $cut ) );
		$n += (int) $wpdb->query( $wpdb->prepare( "DELETE FROM {$s} WHERE last_at < %s", $cut ) );
		// phpcs:enable
		return $n;
	}
}
