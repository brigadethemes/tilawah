<?php
/**
 * Settings: defaults, validation and access.
 *
 * @package Tilawah
 */

namespace Tilawah;

defined( 'ABSPATH' ) || exit;

/**
 * Settings store (single autoload-off option).
 */
class Settings {

	const OPTION = 'tilawah_settings';

	/**
	 * Cached values.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			// General.
			'app_page_id'        => 0,
			'app_title'          => 'Tilawah',
			'default_lang'       => 'en',
			'default_reciter'    => 'ar.alafasy',
			'city_name'          => 'Lahore',
			'city_lat'           => 31.55,
			'city_lng'           => 74.34,
			'method'             => 1,
			'school'             => 1,
			'sign_label'         => '',
			'sign_note'          => '',
			'embed_height'       => 820,
			'enable_pwa'         => true,
			// Support the developers.
			'support_rows'       => array(),
			'whatsapp'           => '',
			'banner_enabled'     => true,
			// Accounts.
			'inactive_days'      => 30,
			'history_limit'      => 200,
			'rate_limit'         => 60,
			'max_data_kb'        => 128,
			// Notifications.
			'alert_email'        => '',
			'email_new_user'     => false,
			'email_digest'       => false,
			'email_security'     => true,
			'security_threshold' => 10,
			// Privacy and data.
			'retention_days'     => 365,
			'log_retention_days' => 90,
			'anonymize_ip'       => true,
			'delete_on_uninstall' => false,
			'editor_reports'     => false,
			// Visitor analytics.
			'track_visitors'     => true,
			'track_guests'       => true,
			'ip_mode'            => 'full',
			'ip_header'          => 'auto',
			'geo_lookup'         => true,
			'respect_dnt'        => false,
		);
	}

	/**
	 * All settings merged with defaults.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			self::$cache = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
		}
		return self::$cache;
	}

	/**
	 * One setting.
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : null;
	}

	/**
	 * Email that receives alerts.
	 *
	 * @return string
	 */
	public static function alert_email() {
		$email = self::get( 'alert_email' );
		return is_email( $email ) ? $email : get_option( 'admin_email' );
	}

	/**
	 * Save settings (already sanitized).
	 *
	 * @param array $values Values.
	 * @return bool
	 */
	public static function save( array $values ) {
		self::$cache = null;
		return update_option( self::OPTION, $values, false );
	}

	/**
	 * Clear the in-memory cache.
	 */
	public static function flush() {
		self::$cache = null;
	}

	/**
	 * Validate and sanitize raw input (from the settings form or an import).
	 * Unknown keys are dropped; missing keys keep their current values.
	 *
	 * @param array $input Raw values.
	 * @return array
	 */
	public static function sanitize( array $input ) {
		$cur = self::all();
		$out = $cur;
		$b   = static function ( $key ) use ( $input ) {
			return ! empty( $input[ $key ] ) && 'off' !== $input[ $key ];
		};
		$int = static function ( $key, $min, $max ) use ( $input, $cur ) {
			if ( ! isset( $input[ $key ] ) || '' === $input[ $key ] ) {
				return (int) $cur[ $key ];
			}
			return max( $min, min( $max, (int) $input[ $key ] ) );
		};
		$flt = static function ( $key, $min, $max ) use ( $input, $cur ) {
			if ( ! isset( $input[ $key ] ) || ! is_numeric( $input[ $key ] ) ) {
				return (float) $cur[ $key ];
			}
			return max( $min, min( $max, round( (float) $input[ $key ], 4 ) ) );
		};

		$out['app_page_id']     = isset( $input['app_page_id'] ) ? absint( $input['app_page_id'] ) : $cur['app_page_id'];
		if ( $out['app_page_id'] && 'page' !== get_post_type( $out['app_page_id'] ) ) {
			$out['app_page_id'] = 0;
		}
		$out['app_title']       = isset( $input['app_title'] ) ? mb_substr( sanitize_text_field( $input['app_title'] ), 0, 40 ) : $cur['app_title'];
		if ( '' === $out['app_title'] ) {
			$out['app_title'] = 'Tilawah';
		}
		$out['default_lang']    = ( isset( $input['default_lang'] ) && in_array( $input['default_lang'], array( 'en', 'ur' ), true ) ) ? $input['default_lang'] : $cur['default_lang'];
		$out['default_reciter'] = ( isset( $input['default_reciter'] ) && preg_match( '/^[a-z]{2}\.[a-z0-9]{2,40}$/', $input['default_reciter'] ) ) ? $input['default_reciter'] : $cur['default_reciter'];
		$out['city_name']       = isset( $input['city_name'] ) ? mb_substr( sanitize_text_field( $input['city_name'] ), 0, 60 ) : $cur['city_name'];
		$out['city_lat']        = $flt( 'city_lat', -90, 90 );
		$out['city_lng']        = $flt( 'city_lng', -180, 180 );
		$out['method']          = ( isset( $input['method'] ) && in_array( (int) $input['method'], array( 1, 3, 4 ), true ) ) ? (int) $input['method'] : (int) $cur['method'];
		$out['school']          = ( isset( $input['school'] ) && in_array( (int) $input['school'], array( 0, 1 ), true ) ) ? (int) $input['school'] : (int) $cur['school'];
		$out['embed_height']    = $int( 'embed_height', 400, 2000 );
		$out['sign_label']      = isset( $input['sign_label'] ) ? mb_substr( sanitize_text_field( $input['sign_label'] ), 0, 60 ) : $cur['sign_label'];
		$out['sign_note']       = isset( $input['sign_note'] ) ? mb_substr( sanitize_text_field( $input['sign_note'] ), 0, 200 ) : $cur['sign_note'];

		// Support rows: one "Label: value" per line, at most 10.
		if ( isset( $input['support_rows'] ) ) {
			$rows = array();
			$raw  = is_array( $input['support_rows'] ) ? $input['support_rows'] : explode( "\n", (string) $input['support_rows'] );
			foreach ( $raw as $line ) {
				if ( is_array( $line ) && isset( $line[0], $line[1] ) ) {
					$label = $line[0];
					$value = $line[1];
				} else {
					$pos = strpos( (string) $line, ':' );
					if ( false === $pos ) {
						continue;
					}
					$label = substr( $line, 0, $pos );
					$value = substr( $line, $pos + 1 );
				}
				$label = mb_substr( sanitize_text_field( $label ), 0, 40 );
				$value = mb_substr( sanitize_text_field( $value ), 0, 80 );
				if ( '' !== $label && '' !== $value ) {
					$rows[] = array( $label, $value );
				}
				if ( count( $rows ) >= 10 ) {
					break;
				}
			}
			$out['support_rows'] = $rows;
		}
		$out['whatsapp'] = isset( $input['whatsapp'] ) ? mb_substr( preg_replace( '/[^0-9+\- ]/', '', (string) $input['whatsapp'] ), 0, 20 ) : $cur['whatsapp'];

		$out['inactive_days']      = $int( 'inactive_days', 1, 365 );
		$out['history_limit']      = $int( 'history_limit', 20, 500 );
		$out['rate_limit']         = $int( 'rate_limit', 10, 600 );
		$out['max_data_kb']        = $int( 'max_data_kb', 16, 512 );
		$out['alert_email']        = isset( $input['alert_email'] ) ? ( is_email( $input['alert_email'] ) ? sanitize_email( $input['alert_email'] ) : '' ) : $cur['alert_email'];
		$out['security_threshold'] = $int( 'security_threshold', 3, 1000 );
		$out['retention_days']     = $int( 'retention_days', 0, 3650 );
		$out['log_retention_days'] = $int( 'log_retention_days', 7, 3650 );

		$out['ip_mode']   = ( isset( $input['ip_mode'] ) && in_array( $input['ip_mode'], array( 'full', 'short', 'none' ), true ) ) ? $input['ip_mode'] : $cur['ip_mode'];
		$out['ip_header'] = ( isset( $input['ip_header'] ) && in_array( $input['ip_header'], array( 'auto', 'remote', 'cloudflare', 'forwarded' ), true ) ) ? $input['ip_header'] : $cur['ip_header'];

		// Checkboxes: only applied when the form says which section was submitted.
		$bools = array( 'enable_pwa', 'banner_enabled', 'email_new_user', 'email_digest', 'email_security', 'anonymize_ip', 'delete_on_uninstall', 'editor_reports', 'track_visitors', 'track_guests', 'geo_lookup', 'respect_dnt' );
		$sent  = isset( $input['_bools'] ) ? array_map( 'sanitize_key', (array) $input['_bools'] ) : array_keys( array_intersect_key( $input, array_flip( $bools ) ) );
		foreach ( $bools as $key ) {
			if ( in_array( $key, $sent, true ) ) {
				$out[ $key ] = $b( $key );
			}
		}
		return $out;
	}
}
