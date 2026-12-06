<?php
/**
 * Uninstall. Data is removed only when "Delete all Tilawah data when the
 * plugin is deleted" is ticked in Tilawah > Settings > Privacy & data.
 * The scheduled job and capabilities are always removed.
 *
 * @package Tilawah
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Clean up one site.
 */
function tilawah_uninstall_site() {
	global $wpdb;

	wp_clear_scheduled_hook( 'tilawah_daily' );
	wp_clear_scheduled_hook( 'tilawah_geo_lookup' );
	foreach ( array( 'administrator', 'editor' ) as $role_name ) {
		$role = get_role( $role_name );
		if ( $role ) {
			$role->remove_cap( 'tilawah_manage' );
			$role->remove_cap( 'tilawah_view_reports' );
		}
	}

	$settings = get_option( 'tilawah_settings', array() );
	if ( empty( $settings['delete_on_uninstall'] ) ) {
		return; // Keep every user's data, logs and settings.
	}

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	foreach ( array( 'tilawah_activity', 'tilawah_listening', 'tilawah_sessions', 'tilawah_events', 'tilawah_logs' ) as $table ) {
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}{$table}" );
	}
	// phpcs:enable

	foreach ( array( 'tilawah_settings', 'tilawah_db_version', 'tilawah_installed_at', 'tilawah_notices', 'tilawah_snapshot', 'tilawah_stats_gen', 'tilawah_last_cron', 'tilawah_page_created' ) as $option ) {
		delete_option( $option );
	}
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_tilawah_' ) . '%', $wpdb->esc_like( '_transient_timeout_tilawah_' ) . '%' ) );
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $tilawah_site ) {
		switch_to_blog( $tilawah_site );
		tilawah_uninstall_site();
		restore_current_blog();
	}
} else {
	tilawah_uninstall_site();
}

// User meta: on a single site, removed only when the data deletion above ran
// (its settings option is gone). On multisite, user meta is shared by every
// site in the network, so it is left in place.
if ( ! is_multisite() && false === get_option( 'tilawah_settings' ) ) {
	global $wpdb;
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s", $wpdb->esc_like( 'tilawah_' ) . '%' ) );
}
