<?php
/**
 * Plugin bootstrap: wires every module.
 *
 * @package Tilawah
 */

namespace Tilawah;

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin class (singleton).
 */
final class Plugin {

	/**
	 * Instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get the instance, booting the plugin on first call.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->boot();
		}
		return self::$instance;
	}

	/**
	 * Register every module.
	 */
	private function boot() {
		load_plugin_textdomain( 'tilawah', false, dirname( plugin_basename( TILAWAH_FILE ) ) . '/languages' );

		Installer::maybe_upgrade();

		( new Rest() )->register();
		( new Frontend() )->register();
		( new Pwa() )->register();
		( new Privacy() )->register();
		( new Monitor() )->register();
		( new Notifications() )->register();
		( new Cron() )->register();
		( new Visitors() )->register();

		if ( is_admin() ) {
			( new Admin\Admin() )->register();
		}
	}
}
