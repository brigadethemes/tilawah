<?php
/**
 * Daily maintenance: retention clean-up, preferences snapshot, health checks
 * and the weekly summary email.
 *
 * @package Tilawah
 */

namespace Tilawah;

defined( 'ABSPATH' ) || exit;

/**
 * Scheduled jobs.
 */
class Cron {

	const HOOK = 'tilawah_daily';

	/**
	 * Hook.
	 */
	public function register() {
		add_action( self::HOOK, array( __CLASS__, 'run' ) );
	}

	/**
	 * Schedule the daily job.
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( strtotime( 'tomorrow 03:15:00' ) - (int) ( get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ), 'daily', self::HOOK );
		}
	}

	/**
	 * Remove the schedule.
	 */
	public static function unschedule() {
		wp_clear_scheduled_hook( self::HOOK );
	}

	/**
	 * The daily job.
	 */
	public static function run() {
		$start   = microtime( true );
		$removed = Activity::purge_old();
		$logs    = Logger::purge_old();
		$removed += Visitors::purge_old();
		Stats::snapshot( true );
		Stats::flush();

		foreach ( Installer::tables_status() as $table => $ok ) {
			if ( ! $ok ) {
				Logger::log( 'error', 'error', sprintf( 'Database table %s is missing. Use Tilawah > System > Repair.', $table ), array(), 0 );
			}
		}
		if ( ! array_filter( (array) Settings::get( 'support_rows' ) ) ) {
			$key = 'tilawah_support_nag';
			if ( ! get_transient( $key ) ) {
				set_transient( $key, 1, WEEK_IN_SECONDS );
				Notifications::add( 'system', 'info', __( 'Support details are not set', 'tilawah' ), __( 'The app\'s "Support the developers" dialog still shows placeholders. Add your details in Tilawah > Settings > Support.', 'tilawah' ) );
			}
		}
		if ( Settings::get( 'email_digest' ) && '1' === wp_date( 'N' ) ) {
			Notifications::send_digest();
		}
		update_option( 'tilawah_last_cron', time(), false );
		Logger::log(
			'system',
			'info',
			sprintf( 'Daily maintenance finished in %.2fs: %d old activity rows and %d old log entries removed.', microtime( true ) - $start, $removed, $logs ),
			array(),
			0
		);
	}
}
