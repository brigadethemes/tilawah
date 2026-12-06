<?php
/**
 * Admin notifications (stored, read/unread) and email alerts.
 *
 * @package Tilawah
 */

namespace Tilawah;

defined( 'ABSPATH' ) || exit;

/**
 * Notifications.
 */
class Notifications {

	const OPTION = 'tilawah_notices';
	const MAX    = 200;

	/**
	 * Hook.
	 */
	public function register() {
		add_action( 'tilawah_logged', array( $this, 'on_log' ), 10, 3 );
	}

	/**
	 * Raise a notification for logged errors (at most one per hour per message).
	 *
	 * @param string $channel Channel.
	 * @param string $level   Level.
	 * @param string $message Message.
	 */
	public function on_log( $channel, $level, $message ) {
		if ( 'error' !== $level ) {
			return;
		}
		$key = 'tilawah_errn_' . md5( $message );
		if ( get_transient( $key ) ) {
			return;
		}
		set_transient( $key, 1, HOUR_IN_SECONDS );
		self::add( 'system', 'error', __( 'An error was logged', 'tilawah' ), $message );
	}

	/**
	 * All notifications, newest first.
	 *
	 * @return array
	 */
	public static function all() {
		$list = get_option( self::OPTION, array() );
		return is_array( $list ) ? $list : array();
	}

	/**
	 * Add a notification. Identical unread ones are merged (count goes up).
	 *
	 * @param string $type    user|security|system.
	 * @param string $level   info|warning|error|success.
	 * @param string $title   Title.
	 * @param string $message Body.
	 * @param array  $data    Extra (user_id).
	 * @return string ID.
	 */
	public static function add( $type, $level, $title, $message = '', array $data = array() ) {
		$list = self::all();
		foreach ( $list as $i => $n ) {
			if ( empty( $n['read'] ) && $n['title'] === $title && $n['message'] === $message && 'user' !== $type ) {
				$list[ $i ]['count'] = ( isset( $n['count'] ) ? (int) $n['count'] : 1 ) + 1;
				$list[ $i ]['time']  = time();
				update_option( self::OPTION, $list, false );
				return $n['id'];
			}
		}
		$id = substr( md5( uniqid( '', true ) ), 0, 12 );
		array_unshift(
			$list,
			array(
				'id'      => $id,
				'type'    => in_array( $type, array( 'user', 'security', 'system' ), true ) ? $type : 'system',
				'level'   => in_array( $level, array( 'info', 'warning', 'error', 'success' ), true ) ? $level : 'info',
				'title'   => wp_strip_all_tags( $title ),
				'message' => wp_strip_all_tags( $message ),
				'data'    => array_map( 'absint', array_intersect_key( $data, array( 'user_id' => 1 ) ) ),
				'time'    => time(),
				'read'    => false,
				'count'   => 1,
			)
		);
		update_option( self::OPTION, array_slice( $list, 0, self::MAX ), false );
		return $id;
	}

	/**
	 * Unread count.
	 *
	 * @return int
	 */
	public static function unread() {
		return count(
			array_filter(
				self::all(),
				static function ( $n ) {
					return empty( $n['read'] );
				}
			)
		);
	}

	/**
	 * Mark read, or delete, by IDs ('all' for every one).
	 *
	 * @param array|string $ids    IDs.
	 * @param string       $action read|unread|delete.
	 * @return int Affected.
	 */
	public static function update( $ids, $action ) {
		$list = self::all();
		$all  = 'all' === $ids;
		$ids  = $all ? array() : array_map( 'sanitize_key', (array) $ids );
		$n    = 0;
		foreach ( $list as $i => $item ) {
			if ( ! $all && ! in_array( $item['id'], $ids, true ) ) {
				continue;
			}
			++$n;
			if ( 'delete' === $action ) {
				unset( $list[ $i ] );
			} else {
				$list[ $i ]['read'] = ( 'read' === $action );
			}
		}
		update_option( self::OPTION, array_values( $list ), false );
		return $n;
	}

	/**
	 * Send an alert email to the configured address.
	 *
	 * @param string $subject Subject.
	 * @param string $body    Plain text body.
	 * @return bool
	 */
	public static function email( $subject, $body ) {
		$to   = Settings::alert_email();
		$body = $body . "\n\n-- \n" . __( 'Sent by the Tilawah plugin. Change alerts in Tilawah > Settings > Notifications.', 'tilawah' ) . "\n" . admin_url( 'admin.php?page=tilawah-settings&tab=notifications' );
		$ok   = wp_mail( $to, $subject, $body );
		if ( ! $ok ) {
			Logger::log( 'error', 'warning', 'An alert email could not be sent: ' . $subject, array(), 0 );
		}
		return $ok;
	}

	/**
	 * Weekly summary email.
	 *
	 * @return bool
	 */
	public static function send_digest() {
		Stats::flush();
		$o     = Stats::overview();
		$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$lines = array(
			/* translators: %d: number. */
			sprintf( __( 'Active users (last %1$d days): %2$d', 'tilawah' ), $o['inactive_days'], $o['active'] ),
			/* translators: %d: number. */
			sprintf( __( 'New accounts (30 days): %d', 'tilawah' ), $o['new30'] ),
			/* translators: %d: number. */
			sprintf( __( 'Listening (30 days): %d minutes', 'tilawah' ), $o['minutes30'] ),
			/* translators: %d: number. */
			sprintf( __( 'Surahs played (30 days): %d', 'tilawah' ), $o['plays30'] ),
			/* translators: %d: number. */
			sprintf( __( 'Failed logins (7 days): %d', 'tilawah' ), $o['failed7'] ),
			/* translators: %d: number. */
			sprintf( __( 'Unread notifications: %d', 'tilawah' ), self::unread() ),
		);
		/* translators: %s: site name. */
		return self::email( sprintf( __( '[%s] Tilawah weekly summary', 'tilawah' ), $site ), implode( "\n", $lines ) . "\n\n" . admin_url( 'admin.php?page=tilawah' ) );
	}
}
