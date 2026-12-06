<?php
/**
 * Activation, upgrades, database tables and capabilities.
 *
 * @package Tilawah
 */

namespace Tilawah;

defined( 'ABSPATH' ) || exit;

/**
 * Installer.
 */
class Installer {

	const CAP_MANAGE = 'tilawah_manage';
	const CAP_VIEW   = 'tilawah_view_reports';

	/**
	 * Table names (without the WordPress prefix).
	 */
	const TABLE_ACTIVITY  = 'tilawah_activity';
	const TABLE_LISTENING = 'tilawah_listening';
	const TABLE_LOGS      = 'tilawah_logs';

	/**
	 * Full table name with prefix.
	 *
	 * @param string $name Table constant value.
	 * @return string
	 */
	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . $name;
	}

	/**
	 * Activation hook.
	 *
	 * @param bool $network_wide Network activation (multisite).
	 */
	public static function activate( $network_wide = false ) {
		if ( is_multisite() && $network_wide ) {
			foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $site_id ) {
				switch_to_blog( $site_id );
				self::install();
				restore_current_blog();
			}
			return;
		}
		self::install();
	}

	/**
	 * Install or repair the plugin on the current site.
	 */
	public static function install() {
		self::create_tables();
		self::add_caps();

		if ( false === get_option( Settings::OPTION ) ) {
			add_option( Settings::OPTION, Settings::defaults(), '', false );
		}
		add_option( 'tilawah_installed_at', time(), '', false );
		self::ensure_app_page();
		update_option( 'tilawah_db_version', TILAWAH_DB_VERSION, false );

		Pwa::add_rewrites();
		flush_rewrite_rules( false );

		Cron::schedule();
		Logger::log( 'system', 'info', 'Tilawah installed or repaired (version ' . TILAWAH_VERSION . ').' );
	}

	/**
	 * Create the app page on first install (an existing page is never touched).
	 *
	 * @return int Page ID.
	 */
	public static function ensure_app_page() {
		$id = (int) Settings::get( 'app_page_id' );
		if ( $id && get_post( $id ) && 'trash' !== get_post_status( $id ) ) {
			return $id;
		}
		if ( get_option( 'tilawah_page_created' ) ) {
			return 0; // The owner removed it on purpose; don't recreate.
		}
		$id = wp_insert_post(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'post_title'     => 'Tilawah',
				'post_name'      => 'tilawah',
				'post_content'   => '<!-- wp:shortcode -->[tilawah]<!-- /wp:shortcode -->',
				'comment_status' => 'closed',
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return 0;
		}
		$all                = Settings::all();
		$all['app_page_id'] = (int) $id;
		Settings::save( $all );
		add_option( 'tilawah_page_created', (int) $id, '', false );
		return (int) $id;
	}

	/**
	 * Run the installer again when the database version changes after an update.
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'tilawah_db_version' ) !== TILAWAH_DB_VERSION ) {
			self::install();
		}
	}

	/**
	 * Deactivation: stop scheduled jobs. Data is kept.
	 */
	public static function deactivate() {
		Cron::unschedule();
		flush_rewrite_rules( false );
	}

	/**
	 * Create or update tables with dbDelta.
	 */
	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset   = $wpdb->get_charset_collate();
		$activity  = self::table( self::TABLE_ACTIVITY );
		$listening = self::table( self::TABLE_LISTENING );
		$logs      = self::table( self::TABLE_LOGS );

		dbDelta(
			"CREATE TABLE {$activity} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			event varchar(32) NOT NULL DEFAULT '',
			surah smallint(5) unsigned NOT NULL DEFAULT 0,
			reciter varchar(64) NOT NULL DEFAULT '',
			meta text NULL,
			created_at datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
			PRIMARY KEY  (id),
			KEY user_created (user_id,created_at),
			KEY event_created (event,created_at),
			KEY created_at (created_at)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$listening} (
			user_id bigint(20) unsigned NOT NULL,
			day date NOT NULL,
			seconds int(10) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (user_id,day),
			KEY day (day)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$logs} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			channel varchar(20) NOT NULL DEFAULT 'system',
			level varchar(10) NOT NULL DEFAULT 'info',
			message text NOT NULL,
			context text NULL,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			ip varchar(64) NOT NULL DEFAULT '',
			created_at datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
			PRIMARY KEY  (id),
			KEY channel_created (channel,created_at),
			KEY level_created (level,created_at)
			) {$charset};"
		);
	}

	/**
	 * Grant the plugin's capabilities to administrators.
	 */
	public static function add_caps() {
		$role = get_role( 'administrator' );
		if ( $role ) {
			$role->add_cap( self::CAP_MANAGE );
			$role->add_cap( self::CAP_VIEW );
		}
	}

	/**
	 * Check the plugin's tables exist.
	 *
	 * @return array<string,bool>
	 */
	public static function tables_status() {
		global $wpdb;
		$out = array();
		foreach ( array( self::TABLE_ACTIVITY, self::TABLE_LISTENING, self::TABLE_LOGS ) as $t ) {
			$name        = self::table( $t );
			$out[ $name ] = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $name ) ) ) === $name );
		}
		return $out;
	}
}
