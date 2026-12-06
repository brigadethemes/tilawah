<?php
/**
 * System information, health checks and table maintenance.
 *
 * @package Tilawah
 */

namespace Tilawah\Admin;

use Tilawah\Activity;
use Tilawah\Cron;
use Tilawah\Frontend;
use Tilawah\Installer;
use Tilawah\Logger;
use Tilawah\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * System.
 */
class System {

	/**
	 * Database server label.
	 *
	 * @return string
	 */
	public static function db_server() {
		global $wpdb;
		if ( defined( 'DB_ENGINE' ) && 'sqlite' === DB_ENGINE ) {
			return 'SQLite ' . ( class_exists( 'SQLite3' ) ? \SQLite3::version()['versionString'] : '' );
		}
		$v = $wpdb->db_server_info();
		return $v ? $v : $wpdb->db_version();
	}

	/**
	 * Row counts and sizes of the plugin's tables.
	 *
	 * @return array
	 */
	public static function tables() {
		global $wpdb;
		$out = array();
		foreach ( Installer::tables_status() as $name => $exists ) {
			$rows = $exists ? (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$name}" ) : 0; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$size = null;
			if ( $exists && ! ( defined( 'DB_ENGINE' ) && 'sqlite' === DB_ENGINE ) ) {
				$size = $wpdb->get_var( $wpdb->prepare( 'SELECT data_length + index_length FROM information_schema.TABLES WHERE table_schema = %s AND table_name = %s', DB_NAME, $name ) );
			}
			$out[] = array(
				'name'   => $name,
				'exists' => $exists,
				'rows'   => $rows,
				'size'   => null === $size ? null : (int) $size,
			);
		}
		return $out;
	}

	/**
	 * Environment rows (label => [value, ok]).
	 *
	 * @return array
	 */
	public static function environment() {
		global $wp_version;
		$page = (int) Settings::get( 'app_page_id' );
		$next = wp_next_scheduled( Cron::HOOK );
		$last = (int) get_option( 'tilawah_last_cron' );
		$mem  = wp_convert_hr_to_bytes( WP_MEMORY_LIMIT );
		return array(
			__( 'Plugin version', 'tilawah' )      => array( TILAWAH_VERSION, true ),
			__( 'Database version', 'tilawah' )    => array( (string) get_option( 'tilawah_db_version' ), get_option( 'tilawah_db_version' ) === TILAWAH_DB_VERSION ),
			__( 'WordPress', 'tilawah' )           => array( $wp_version . ( is_multisite() ? ' (multisite)' : '' ), version_compare( $wp_version, '6.4', '>=' ) ),
			__( 'PHP', 'tilawah' )                 => array( PHP_VERSION, version_compare( PHP_VERSION, '7.4', '>=' ) ),
			__( 'Database server', 'tilawah' )     => array( self::db_server(), true ),
			__( 'Memory limit', 'tilawah' )        => array( size_format( $mem ), $mem >= 64 * MB_IN_BYTES ),
			__( 'HTTPS', 'tilawah' )               => array( is_ssl() ? __( 'Yes', 'tilawah' ) : __( 'No — the app can\'t be installed or work offline without HTTPS', 'tilawah' ), is_ssl() ),
			__( 'App page', 'tilawah' )            => array( $page && 'publish' === get_post_status( $page ) ? get_permalink( $page ) : __( 'Not set — using the fallback address', 'tilawah' ), $page && 'publish' === get_post_status( $page ) ),
			__( 'App files', 'tilawah' )           => array( file_exists( TILAWAH_DIR . 'app/js/app.js' ) ? __( 'Present', 'tilawah' ) : __( 'Missing', 'tilawah' ), file_exists( TILAWAH_DIR . 'app/js/app.js' ) ),
			__( 'Daily maintenance', 'tilawah' )   => array(
				( $next ? sprintf( /* translators: %s: date. */ __( 'Next run %s', 'tilawah' ), wp_date( 'M j, H:i', $next ) ) : __( 'Not scheduled', 'tilawah' ) ) . ( $last ? ' · ' . sprintf( /* translators: %s: time ago. */ __( 'last ran %s', 'tilawah' ), Admin::ago( $last ) ) : '' ),
				(bool) $next,
			),
			__( 'WP-Cron', 'tilawah' )             => array( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ? __( 'Disabled (a server cron must call wp-cron.php)', 'tilawah' ) : __( 'Enabled', 'tilawah' ), true ),
			__( 'REST API', 'tilawah' )            => array( rest_url( \Tilawah\Rest::NS . '/' ), true ),
			__( 'Object cache', 'tilawah' )        => array( wp_using_ext_object_cache() ? __( 'Persistent', 'tilawah' ) : __( 'Not persistent (fine; a persistent cache makes the dashboard faster)', 'tilawah' ), true ),
			__( 'Data kept for', 'tilawah' )       => array( Settings::get( 'retention_days' ) ? sprintf( /* translators: %d: days. */ __( '%d days', 'tilawah' ), Settings::get( 'retention_days' ) ) : __( 'Forever', 'tilawah' ), true ),
			__( 'On uninstall', 'tilawah' )        => array( Settings::get( 'delete_on_uninstall' ) ? __( 'Delete all Tilawah data', 'tilawah' ) : __( 'Keep all data', 'tilawah' ), true ),
		);
	}

	/**
	 * Check the external Quran and prayer-time APIs from the server.
	 *
	 * @return array
	 */
	public static function check_apis() {
		$checks = array(
			'api.alquran.cloud' => 'https://api.alquran.cloud/v1/surah/1',
			'api.aladhan.com'   => 'https://api.aladhan.com/v1/gToH/01-01-2026',
		);
		$out    = array();
		foreach ( $checks as $name => $url ) {
			$t   = microtime( true );
			$res = wp_remote_get( $url, array( 'timeout' => 8 ) );
			$ms  = (int) round( ( microtime( true ) - $t ) * 1000 );
			if ( is_wp_error( $res ) ) {
				$out[ $name ] = array( false, $res->get_error_message() );
				Logger::log( 'error', 'warning', sprintf( 'Connection check to %s failed: %s', $name, $res->get_error_message() ) );
			} else {
				$code         = wp_remote_retrieve_response_code( $res );
				$out[ $name ] = array( 200 === $code, sprintf( 'HTTP %d · %d ms', $code, $ms ) );
			}
		}
		$out['_time'] = time();
		return $out;
	}

	/**
	 * Remove expired rows and optimize tables.
	 *
	 * @return int Rows removed.
	 */
	public static function optimize() {
		global $wpdb;
		$n = Activity::purge_old() + Logger::purge_old() + \Tilawah\Visitors::purge_old();
		// Remove listening rows with zero seconds and activity of users that no longer exist.
		$a = Installer::table( Installer::TABLE_ACTIVITY );
		$l = Installer::table( Installer::TABLE_LISTENING );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$n += (int) $wpdb->query( "DELETE FROM {$l} WHERE seconds = 0" );
		$n += (int) $wpdb->query( "DELETE FROM {$a} WHERE user_id > 0 AND user_id NOT IN (SELECT ID FROM {$wpdb->users})" );
		$n += (int) $wpdb->query( "DELETE FROM {$l} WHERE user_id NOT IN (SELECT ID FROM {$wpdb->users})" );
		if ( ! ( defined( 'DB_ENGINE' ) && 'sqlite' === DB_ENGINE ) ) {
			foreach ( array_keys( Installer::tables_status() ) as $t ) {
				$wpdb->query( "OPTIMIZE TABLE {$t}" );
			}
		}
		// phpcs:enable
		\Tilawah\Stats::flush();
		return $n;
	}

	/**
	 * App URL helper for the view.
	 *
	 * @return string
	 */
	public static function app_url() {
		return Frontend::app_url();
	}
}
