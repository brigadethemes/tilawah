<?php
/**
 * Plugin Name:       Tilawah – Quran, Prayer Times & Qibla
 * Plugin URI:        https://github.com/brigadethemes/tilawah
 * Description:       A free Quran listening app for your site: recitations with Urdu and English translation, prayer times with alarms, Qibla, Islamic tools and WordPress accounts that keep each listener's settings and history, with an admin dashboard for users, activity and analytics.
 * Version:           1.1.3
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            BrigadeThemes
 * Author URI:        https://github.com/brigadethemes
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tilawah
 * Domain Path:       /languages
 *
 * @package Tilawah
 */

defined( 'ABSPATH' ) || exit;

define( 'TILAWAH_VERSION', '1.1.3' );
define( 'TILAWAH_DB_VERSION', '1.1.0' );
define( 'TILAWAH_FILE', __FILE__ );
define( 'TILAWAH_DIR', plugin_dir_path( __FILE__ ) );
define( 'TILAWAH_URL', plugin_dir_url( __FILE__ ) );
define( 'TILAWAH_MIN_PHP', '7.4' );

/**
 * Class autoloader for the Tilawah namespace.
 * Tilawah\Admin\Users_Table => includes/admin/class-users-table.php
 */
spl_autoload_register(
	static function ( $class ) {
		if ( 0 !== strpos( $class, 'Tilawah\\' ) ) {
			return;
		}
		$parts = explode( '\\', substr( $class, 8 ) );
		$name  = array_pop( $parts );
		$dir   = $parts ? strtolower( implode( '/', $parts ) ) . '/' : '';
		$file  = TILAWAH_DIR . 'includes/' . $dir . 'class-' . strtolower( str_replace( '_', '-', $name ) ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

if ( version_compare( PHP_VERSION, TILAWAH_MIN_PHP, '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>' . esc_html(
				sprintf(
					/* translators: %s: required PHP version. */
					__( 'Tilawah needs PHP %s or newer. Please ask your host to update PHP.', 'tilawah' ),
					TILAWAH_MIN_PHP
				)
			) . '</p></div>';
		}
	);
	return;
}

register_activation_hook( __FILE__, array( 'Tilawah\\Installer', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Tilawah\\Installer', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'Tilawah\\Plugin', 'instance' ) );
