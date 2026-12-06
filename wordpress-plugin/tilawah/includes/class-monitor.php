<?php
/**
 * Registration and login monitoring, brute-force alerts and blocking of
 * suspended accounts.
 *
 * @package Tilawah
 */

namespace Tilawah;

defined( 'ABSPATH' ) || exit;

/**
 * Account monitor.
 */
class Monitor {

	/**
	 * Hook.
	 */
	public function register() {
		add_action( 'user_register', array( $this, 'registered' ) );
		add_action( 'wp_login', array( $this, 'logged_in' ), 10, 2 );
		add_action( 'wp_logout', array( $this, 'logged_out' ) );
		add_action( 'wp_login_failed', array( $this, 'failed' ), 10, 1 );
		add_filter( 'authenticate', array( $this, 'block_suspended' ), 99 );
	}

	/**
	 * New account.
	 *
	 * @param int $user_id User.
	 */
	public function registered( $user_id ) {
		Activity::record( $user_id, 'register' );
		Stats::flush();
		$user = get_userdata( $user_id );
		Notifications::add(
			'user',
			'info',
			/* translators: %s: user display name. */
			sprintf( __( 'New account: %s', 'tilawah' ), $user ? $user->display_name : '#' . $user_id ),
			'',
			array( 'user_id' => $user_id )
		);
		if ( Settings::get( 'email_new_user' ) && $user ) {
			Notifications::email(
				/* translators: %s: site name. */
				sprintf( __( '[%s] New Tilawah account', 'tilawah' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
				/* translators: 1: display name, 2: user login. */
				sprintf( __( 'A new account was created: %1$s (%2$s).', 'tilawah' ), $user->display_name, $user->user_login ) . "\n\n" . admin_url( 'admin.php?page=tilawah-users&user=' . $user_id )
			);
		}
	}

	/**
	 * Successful login.
	 *
	 * @param string   $login Login.
	 * @param \WP_User $user  User.
	 */
	public function logged_in( $login, $user ) {
		if ( ! $user instanceof \WP_User ) {
			return;
		}
		Activity::record( $user->ID, 'login' );
		update_user_meta( $user->ID, User_Data::META_LOGIN, time() );
		update_user_meta( $user->ID, User_Data::META_LOGINS, (int) get_user_meta( $user->ID, User_Data::META_LOGINS, true ) + 1 );
		update_user_meta( $user->ID, User_Data::META_SEEN, time() );
	}

	/**
	 * Logout.
	 *
	 * @param int $user_id User (WP 5.5+).
	 */
	public function logged_out( $user_id = 0 ) {
		if ( $user_id ) {
			Activity::record( $user_id, 'logout' );
		}
	}

	/**
	 * Failed login: log it, count per IP and alert above the threshold.
	 * The attempted username is stored only when it matches a real account.
	 *
	 * @param string $username Username or email tried.
	 */
	public function failed( $username ) {
		$user = get_user_by( 'login', $username );
		if ( ! $user && is_email( $username ) ) {
			$user = get_user_by( 'email', $username );
		}
		$uid = $user ? (int) $user->ID : 0;
		Activity::record( $uid, 'login_failed' );

		$ip        = Logger::client_ip();
		$key       = 'tilawah_fail_' . md5( $ip );
		$count     = (int) get_transient( $key ) + 1;
		$threshold = (int) Settings::get( 'security_threshold' );
		set_transient( $key, $count, HOUR_IN_SECONDS );

		Logger::log( 'security', $count >= $threshold ? 'warning' : 'info', $uid ? sprintf( 'Failed login for user %d.', $uid ) : 'Failed login for an unknown username.', array( 'attempts_this_hour' => $count ), 0 );

		if ( $count === $threshold ) {
			$msg = sprintf(
				/* translators: 1: attempts, 2: IP address. */
				__( '%1$d failed logins in the last hour from %2$s.', 'tilawah' ),
				$count,
				$ip ? $ip : __( 'an unknown address', 'tilawah' )
			);
			Notifications::add( 'security', 'warning', __( 'Repeated failed logins', 'tilawah' ), $msg );
			if ( Settings::get( 'email_security' ) ) {
				Notifications::email(
					/* translators: %s: site name. */
					sprintf( __( '[%s] Repeated failed logins', 'tilawah' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
					$msg . "\n\n" . admin_url( 'admin.php?page=tilawah-logs&channel=security' )
				);
			}
		}
	}

	/**
	 * Stop suspended accounts from logging in. Administrators are never blocked,
	 * so a site can't lock itself out.
	 *
	 * @param \WP_User|\WP_Error|null $user Result so far.
	 * @return \WP_User|\WP_Error|null
	 */
	public function block_suspended( $user ) {
		if ( $user instanceof \WP_User && User_Data::is_suspended( $user->ID ) && ! user_can( $user, 'manage_options' ) ) {
			Activity::record( $user->ID, 'blocked' );
			Logger::log( 'security', 'notice', sprintf( 'Blocked login for suspended user %d.', $user->ID ), array(), 0 );
			return new \WP_Error( 'tilawah_suspended', __( '<strong>Error:</strong> This account is paused. Please contact the site owner.', 'tilawah' ) );
		}
		return $user;
	}
}
