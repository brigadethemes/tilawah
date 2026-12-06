<?php
/**
 * Admin dashboard: menu, pages, assets and secured form handlers.
 *
 * Viewing pages needs tilawah_view_reports; every change needs tilawah_manage.
 * Every handler checks a nonce and the capability before doing anything.
 *
 * @package Tilawah
 */

namespace Tilawah\Admin;

use Tilawah\Activity;
use Tilawah\Cron;
use Tilawah\Installer;
use Tilawah\Logger;
use Tilawah\Notifications;
use Tilawah\Settings;
use Tilawah\Stats;
use Tilawah\User_Data;

defined( 'ABSPATH' ) || exit;

/**
 * Admin controller.
 */
class Admin {

	/**
	 * Page slugs => [title, capability].
	 *
	 * @return array
	 */
	public static function pages() {
		return array(
			'tilawah'               => array( __( 'Dashboard', 'tilawah' ), Installer::CAP_VIEW ),
			'tilawah-users'         => array( __( 'Users', 'tilawah' ), Installer::CAP_VIEW ),
			'tilawah-activity'      => array( __( 'Activity', 'tilawah' ), Installer::CAP_VIEW ),
			'tilawah-analytics'     => array( __( 'Analytics', 'tilawah' ), Installer::CAP_VIEW ),
			'tilawah-engagement'    => array( __( 'Engagement', 'tilawah' ), Installer::CAP_VIEW ),
			'tilawah-audience'      => array( __( 'Visitors', 'tilawah' ), Installer::CAP_VIEW ),
			'tilawah-notifications' => array( __( 'Notifications', 'tilawah' ), Installer::CAP_VIEW ),
			'tilawah-logs'          => array( __( 'Logs', 'tilawah' ), Installer::CAP_MANAGE ),
			'tilawah-settings'      => array( __( 'Settings', 'tilawah' ), Installer::CAP_MANAGE ),
			'tilawah-system'        => array( __( 'System', 'tilawah' ), Installer::CAP_MANAGE ),
		);
	}

	/**
	 * Hook everything.
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( TILAWAH_FILE ), array( $this, 'action_links' ) );
		add_filter( 'set-screen-option', array( $this, 'screen_option' ), 10, 3 );
		add_action( 'admin_notices', array( $this, 'flash' ) );

		foreach ( array( 'user_action', 'save_settings', 'export', 'notices', 'logs_clear', 'tools' ) as $action ) {
			add_action( 'admin_post_tilawah_' . $action, array( $this, 'handle_' . $action ) );
		}
	}

	/**
	 * Register menu pages.
	 */
	public function menu() {
		$unread = current_user_can( Installer::CAP_VIEW ) ? Notifications::unread() : 0;
		$bubble = $unread ? ' <span class="awaiting-mod count-' . (int) $unread . '"><span class="pending-count">' . (int) $unread . '</span></span>' : '';

		add_menu_page( __( 'Tilawah', 'tilawah' ), __( 'Tilawah', 'tilawah' ) . $bubble, Installer::CAP_VIEW, 'tilawah', array( $this, 'render' ), 'dashicons-book-alt', 58 );
		foreach ( self::pages() as $slug => $page ) {
			$label = $page[0];
			if ( 'tilawah-notifications' === $slug && $unread ) {
				$label .= $bubble;
			}
			$hook = add_submenu_page( 'tilawah', $page[0] . ' ‹ ' . __( 'Tilawah', 'tilawah' ), $label, $page[1], $slug, array( $this, 'render' ) );
			if ( in_array( $slug, array( 'tilawah-users', 'tilawah-activity', 'tilawah-logs', 'tilawah-audience' ), true ) ) {
				add_action( 'load-' . $hook, array( $this, 'load_list_page' ) );
			}
		}
	}

	/**
	 * Screen options (rows per page) and early bulk handling for list pages.
	 */
	public function load_list_page() {
		add_screen_option(
			'per_page',
			array(
				'label'   => __( 'Rows per page', 'tilawah' ),
				'default' => 20,
				'option'  => 'tilawah_per_page',
			)
		);
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only routing; the bulk handler checks its nonce.
		$page = isset( $_REQUEST['page'] ) ? sanitize_key( $_REQUEST['page'] ) : '';
		if ( 'tilawah-users' === $page && empty( $_GET['user'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			( new Users_Table() )->process_bulk_action();
		}
	}

	/**
	 * Save the rows-per-page screen option.
	 *
	 * @param mixed  $status Status.
	 * @param string $option Option.
	 * @param mixed  $value  Value.
	 * @return mixed
	 */
	public function screen_option( $status, $option, $value ) {
		return 'tilawah_per_page' === $option ? max( 5, min( 200, (int) $value ) ) : $status;
	}

	/**
	 * Plugin list links.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public function action_links( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( self::url( 'tilawah' ) ) . '">' . esc_html__( 'Dashboard', 'tilawah' ) . '</a>',
			'<a href="' . esc_url( self::url( 'tilawah-settings' ) ) . '">' . esc_html__( 'Settings', 'tilawah' ) . '</a>'
		);
		return $links;
	}

	/**
	 * Enqueue admin assets only on Tilawah pages.
	 *
	 * @param string $hook Hook suffix.
	 */
	public function assets( $hook ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '';
		if ( ! array_key_exists( $page, self::pages() ) ) {
			return;
		}
		wp_enqueue_style( 'tilawah-admin', TILAWAH_URL . 'assets/admin/admin.css', array(), TILAWAH_VERSION );
		wp_enqueue_script( 'tilawah-admin', TILAWAH_URL . 'assets/admin/admin.js', array(), TILAWAH_VERSION, true );
		wp_localize_script(
			'tilawah-admin',
			'tilawahAdmin',
			array(
				'live'  => esc_url_raw( rest_url( \Tilawah\Rest::NS . '/admin/live' ) ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
				'i18n' => array(
					'confirm'    => __( 'Are you sure?', 'tilawah' ),
					'cancel'     => __( 'Cancel', 'tilawah' ),
					'ok'         => __( 'Continue', 'tilawah' ),
					'noData'     => __( 'No data for this period yet.', 'tilawah' ),
					'showTable'  => __( 'Show as table', 'tilawah' ),
					'showChart'  => __( 'Show as chart', 'tilawah' ),
					'selectRows' => __( 'Select at least one row first.', 'tilawah' ),
					'working'    => __( 'Working…', 'tilawah' ),
					'nobody'     => __( 'Nobody is in the app right now.', 'tilawah' ),
					'updated'    => __( 'Updated just now', 'tilawah' ),
					'paused'     => __( 'Live updates paused (connection problem). Retrying…', 'tilawah' ),
					'minIn'      => __( 'min in app', 'tilawah' ),
					'ago'        => __( 'ago', 'tilawah' ),
				),
			)
		);
	}

	/**
	 * Admin URL for a Tilawah page.
	 *
	 * @param string $page Slug.
	 * @param array  $args Query args.
	 * @return string
	 */
	public static function url( $page, array $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => $page ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Render the requested page.
	 */
	public function render() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page  = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : 'tilawah';
		$pages = self::pages();
		if ( ! isset( $pages[ $page ] ) || ! current_user_can( $pages[ $page ][1] ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'tilawah' ), 403 );
		}
		$view = substr( $page, 8 );
		$view = '' === $view ? 'dashboard' : $view;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'users' === $view && ! empty( $_GET['user'] ) ) {
			$view = 'user';
		}
		echo '<div class="wrap tilawah-wrap">';
		$this->nav( $page );
		include TILAWAH_DIR . 'includes/admin/views/' . $view . '.php';
		echo '</div>';
	}

	/**
	 * Header with tabs.
	 *
	 * @param string $current Current slug.
	 */
	private function nav( $current ) {
		$unread = Notifications::unread();
		echo '<div class="tw-head"><div class="tw-brand"><span class="tw-logo" aria-hidden="true"></span><div><h1>' . esc_html__( 'Tilawah', 'tilawah' ) . '</h1><span class="tw-ver">v' . esc_html( TILAWAH_VERSION ) . '</span></div></div>';
		echo '<a class="button" href="' . esc_url( \Tilawah\Frontend::app_url() ) . '" target="_blank" rel="noopener">' . esc_html__( 'Open the app', 'tilawah' ) . ' <span class="screen-reader-text">' . esc_html__( '(opens in a new tab)', 'tilawah' ) . '</span>↗</a></div>';
		echo '<nav class="nav-tab-wrapper tw-tabs" aria-label="' . esc_attr__( 'Tilawah sections', 'tilawah' ) . '">';
		foreach ( self::pages() as $slug => $p ) {
			if ( ! current_user_can( $p[1] ) ) {
				continue;
			}
			$count = ( 'tilawah-notifications' === $slug && $unread ) ? ' <span class="tw-count">' . (int) $unread . '</span>' : '';
			printf(
				'<a href="%s" class="nav-tab%s"%s>%s%s</a>',
				esc_url( self::url( $slug ) ),
				$slug === $current ? ' nav-tab-active' : '',
				$slug === $current ? ' aria-current="page"' : '',
				esc_html( $p[0] ),
				$count // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- integer markup built above.
			);
		}
		echo '</nav><hr class="wp-header-end">';
	}

	/* ---------------------------------------------------------------------
	 * Flash messages (one-time, per user).
	 * ------------------------------------------------------------------- */

	/**
	 * Queue a message for the next page load.
	 *
	 * @param string $message Text.
	 * @param string $type    success|error|warning|info.
	 */
	public static function notice( $message, $type = 'success' ) {
		set_transient( 'tilawah_flash_' . get_current_user_id(), array( $message, $type ), 60 );
	}

	/**
	 * Print a queued message.
	 */
	public function flash() {
		$key  = 'tilawah_flash_' . get_current_user_id();
		$msg  = get_transient( $key );
		if ( ! $msg ) {
			return;
		}
		delete_transient( $key );
		$type = in_array( $msg[1], array( 'success', 'error', 'warning', 'info' ), true ) ? $msg[1] : 'info';
		echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( $msg[0] ) . '</p></div>';
	}

	/**
	 * Verify a request: capability + nonce. Dies otherwise.
	 *
	 * @param string $action Nonce action.
	 * @param string $cap    Capability.
	 */
	private function guard( $action, $cap = Installer::CAP_MANAGE ) {
		if ( ! current_user_can( $cap ) ) {
			Logger::log( 'security', 'warning', sprintf( 'Blocked admin action "%s": missing permission.', $action ) );
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'tilawah' ), 403 );
		}
		check_admin_referer( $action );
	}

	/**
	 * Redirect back safely.
	 *
	 * @param string $fallback URL.
	 */
	private function back( $fallback ) {
		$ref = wp_get_referer();
		wp_safe_redirect( $ref ? $ref : $fallback );
		exit;
	}

	/* ---------------------------------------------------------------------
	 * User actions.
	 * ------------------------------------------------------------------- */

	/**
	 * Apply an account action to users. Shared by single and bulk actions.
	 *
	 * @param array  $ids    User IDs.
	 * @param string $action suspend|reactivate|reset.
	 * @return array{done:int,skipped:int}
	 */
	public static function apply_user_action( array $ids, $action ) {
		$done    = 0;
		$skipped = 0;
		$me      = get_current_user_id();
		foreach ( array_unique( array_map( 'absint', $ids ) ) as $id ) {
			$user = get_userdata( $id );
			if ( ! $user ) {
				++$skipped;
				continue;
			}
			// Never suspend yourself or an administrator.
			if ( 'suspend' === $action && ( $id === $me || user_can( $user, 'manage_options' ) ) ) {
				++$skipped;
				continue;
			}
			if ( is_multisite() && ! is_user_member_of_blog( $id ) ) {
				++$skipped;
				continue;
			}
			switch ( $action ) {
				case 'suspend':
					if ( User_Data::set_status( $id, User_Data::STATUS_SUSPENDED ) ) {
						Activity::record( $id, 'suspended' );
						++$done;
					} else {
						++$skipped;
					}
					break;
				case 'reactivate':
					if ( User_Data::set_status( $id, User_Data::STATUS_ACTIVE ) ) {
						Activity::record( $id, 'reactivated' );
						++$done;
					} else {
						++$skipped;
					}
					break;
				case 'reset':
					User_Data::erase( $id );
					Activity::record( $id, 'data_reset' );
					++$done;
					break;
				default:
					++$skipped;
			}
		}
		if ( $done ) {
			Logger::log( 'audit', 'notice', sprintf( 'Admin ran "%s" on %d user(s).', $action, $done ), array( 'users' => array_slice( array_map( 'absint', $ids ), 0, 50 ) ) );
			Stats::flush();
		}
		return array(
			'done'    => $done,
			'skipped' => $skipped,
		);
	}

	/**
	 * Single user action (from the user details page).
	 */
	public function handle_user_action() {
		$this->guard( 'tilawah_user_action' );
		$id     = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		$action = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : '';
		$res    = self::apply_user_action( array( $id ), $action );
		self::notice( $res['done'] ? self::action_message( $action, 1 ) : __( 'Nothing changed. Administrators and your own account can\'t be suspended.', 'tilawah' ), $res['done'] ? 'success' : 'warning' );
		$this->back( self::url( 'tilawah-users', array( 'user' => $id ) ) );
	}

	/**
	 * Message for a completed action.
	 *
	 * @param string $action Action.
	 * @param int    $n      Count.
	 * @return string
	 */
	public static function action_message( $action, $n ) {
		switch ( $action ) {
			case 'suspend':
				/* translators: %d: number of users. */
				return sprintf( _n( '%d account suspended.', '%d accounts suspended.', $n, 'tilawah' ), $n );
			case 'reactivate':
				/* translators: %d: number of users. */
				return sprintf( _n( '%d account reactivated.', '%d accounts reactivated.', $n, 'tilawah' ), $n );
			case 'reset':
				/* translators: %d: number of users. */
				return sprintf( _n( 'App data deleted for %d account.', 'App data deleted for %d accounts.', $n, 'tilawah' ), $n );
		}
		return __( 'Done.', 'tilawah' );
	}

	/* ---------------------------------------------------------------------
	 * Settings.
	 * ------------------------------------------------------------------- */

	/**
	 * Save settings.
	 */
	public function handle_save_settings() {
		$this->guard( 'tilawah_save_settings' );
		$raw = isset( $_POST['tilawah'] ) && is_array( $_POST['tilawah'] ) ? wp_unslash( $_POST['tilawah'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized field by field in Settings::sanitize().
		$old = Settings::all();
		$new = Settings::sanitize( $raw );
		Settings::save( $new );
		self::sync_editor_cap( ! empty( $new['editor_reports'] ) );

		$changed = array();
		foreach ( $new as $k => $v ) {
			if ( ( $old[ $k ] ?? null ) !== $v ) {
				$changed[] = $k;
			}
		}
		if ( $changed ) {
			// Values are not logged: support details may be personal.
			Logger::log( 'audit', 'notice', 'Settings changed: ' . implode( ', ', $changed ) . '.' );
		}
		Stats::flush();
		self::notice( __( 'Settings saved.', 'tilawah' ) );
		$tab = isset( $_POST['tab'] ) ? sanitize_key( $_POST['tab'] ) : 'general';
		wp_safe_redirect( self::url( 'tilawah-settings', array( 'tab' => $tab ) ) );
		exit;
	}

	/**
	 * Give or take the reports capability from editors.
	 *
	 * @param bool $on On.
	 */
	public static function sync_editor_cap( $on ) {
		$role = get_role( 'editor' );
		if ( ! $role ) {
			return;
		}
		if ( $on ) {
			$role->add_cap( Installer::CAP_VIEW );
		} else {
			$role->remove_cap( Installer::CAP_VIEW );
		}
	}

	/* ---------------------------------------------------------------------
	 * Export.
	 * ------------------------------------------------------------------- */

	/**
	 * CSV/JSON export.
	 */
	public function handle_export() {
		$this->guard( 'tilawah_export' );
		( new Export() )->run( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each field is validated in Export::run().
		exit;
	}

	/* ---------------------------------------------------------------------
	 * Notifications.
	 * ------------------------------------------------------------------- */

	/**
	 * Mark read/unread/delete.
	 */
	public function handle_notices() {
		$this->guard( 'tilawah_notices', Installer::CAP_VIEW );
		$do  = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : '';
		$ids = isset( $_POST['ids'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['ids'] ) ) : array();
		if ( ! empty( $_POST['all'] ) ) {
			$ids = 'all';
		}
		if ( 'delete' === $do && ! current_user_can( Installer::CAP_MANAGE ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'tilawah' ), 403 );
		}
		if ( in_array( $do, array( 'read', 'unread', 'delete' ), true ) && $ids ) {
			$n = Notifications::update( $ids, $do );
			/* translators: %d: number of notifications. */
			self::notice( sprintf( _n( '%d notification updated.', '%d notifications updated.', $n, 'tilawah' ), $n ) );
		} else {
			self::notice( __( 'Select at least one notification.', 'tilawah' ), 'warning' );
		}
		$this->back( self::url( 'tilawah-notifications' ) );
	}

	/* ---------------------------------------------------------------------
	 * Logs.
	 * ------------------------------------------------------------------- */

	/**
	 * Clear logs (one channel or all). Audit entries are kept unless asked.
	 */
	public function handle_logs_clear() {
		$this->guard( 'tilawah_logs_clear' );
		$channel = isset( $_POST['channel'] ) ? sanitize_key( $_POST['channel'] ) : '';
		if ( $channel && ! in_array( $channel, Logger::CHANNELS, true ) ) {
			$channel = '';
		}
		$n = Logger::clear( $channel );
		Logger::log( 'audit', 'notice', sprintf( 'Cleared %d log entries (%s).', $n, $channel ? $channel : 'all channels' ) );
		/* translators: %d: number of entries. */
		self::notice( sprintf( _n( '%d log entry deleted.', '%d log entries deleted.', $n, 'tilawah' ), $n ) );
		$this->back( self::url( 'tilawah-logs' ) );
	}

	/* ---------------------------------------------------------------------
	 * Tools (system and settings pages).
	 * ------------------------------------------------------------------- */

	/**
	 * Maintenance tools.
	 */
	public function handle_tools() {
		$this->guard( 'tilawah_tools' );
		$do = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : '';
		switch ( $do ) {
			case 'flush_stats':
				Stats::flush();
				self::notice( __( 'Statistics will be recalculated.', 'tilawah' ) );
				break;
			case 'snapshot':
				$s = Stats::snapshot( true );
				/* translators: %d: number of users. */
				self::notice( sprintf( __( 'Preferences recounted for %d users.', 'tilawah' ), $s['users'] ) );
				break;
			case 'repair':
				Installer::install();
				Logger::log( 'audit', 'notice', 'Ran repair (tables, capabilities, schedule).' );
				self::notice( __( 'Tables, permissions and the daily job were checked and repaired.', 'tilawah' ) );
				break;
			case 'optimize':
				$n = System::optimize();
				Logger::log( 'audit', 'notice', 'Optimized Tilawah tables and removed expired data.' );
				/* translators: %d: rows removed. */
				self::notice( sprintf( __( 'Tables optimized. %d old rows removed.', 'tilawah' ), $n ) );
				break;
			case 'run_cron':
				Cron::run();
				self::notice( __( 'Daily maintenance ran now.', 'tilawah' ) );
				break;
			case 'test_email':
				$ok = Notifications::email(
					/* translators: %s: site name. */
					sprintf( __( '[%s] Tilawah test email', 'tilawah' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
					__( 'Alerts from the Tilawah plugin will arrive at this address.', 'tilawah' )
				);
				/* translators: %s: email address. */
				self::notice( $ok ? sprintf( __( 'Test email sent to %s.', 'tilawah' ), Settings::alert_email() ) : __( 'The test email could not be sent. Check your site\'s email setup.', 'tilawah' ), $ok ? 'success' : 'error' );
				break;
			case 'send_digest':
				$ok = Notifications::send_digest();
				self::notice( $ok ? __( 'Summary email sent.', 'tilawah' ) : __( 'The summary email could not be sent.', 'tilawah' ), $ok ? 'success' : 'error' );
				break;
			case 'check_apis':
				$res = System::check_apis();
				set_transient( 'tilawah_api_check', $res, HOUR_IN_SECONDS );
				self::notice( __( 'Connection check finished. Results are shown below.', 'tilawah' ), 'info' );
				break;
			case 'export_settings':
				nocache_headers();
				header( 'Content-Type: application/json; charset=utf-8' );
				header( 'Content-Disposition: attachment; filename="tilawah-settings-' . gmdate( 'Y-m-d' ) . '.json"' );
				Logger::log( 'audit', 'info', 'Exported the settings file.' );
				echo wp_json_encode( array( 'tilawah_settings' => Settings::all(), 'version' => TILAWAH_VERSION ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
				exit;
			case 'import_settings':
				$this->import_settings();
				break;
			case 'create_page':
				delete_option( 'tilawah_page_created' );
				$all                = Settings::all();
				$all['app_page_id'] = 0;
				Settings::save( $all );
				$id = Installer::ensure_app_page();
				self::notice( $id ? __( 'The app page was created.', 'tilawah' ) : __( 'The app page could not be created.', 'tilawah' ), $id ? 'success' : 'error' );
				break;
			default:
				self::notice( __( 'Unknown action.', 'tilawah' ), 'error' );
		}
		$this->back( self::url( 'tilawah-system' ) );
	}

	/**
	 * Import settings from an uploaded JSON file (validated like the form).
	 */
	private function import_settings() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in guard().
		if ( empty( $_FILES['file']['tmp_name'] ) || ! is_uploaded_file( $_FILES['file']['tmp_name'] ) ) {
			self::notice( __( 'Choose a settings file to import.', 'tilawah' ), 'error' );
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( (int) $_FILES['file']['size'] > 100 * 1024 ) {
			self::notice( __( 'That file is too large to be a settings file.', 'tilawah' ), 'error' );
			return;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents, WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$json = json_decode( (string) file_get_contents( $_FILES['file']['tmp_name'] ), true );
		if ( ! is_array( $json ) || empty( $json['tilawah_settings'] ) || ! is_array( $json['tilawah_settings'] ) ) {
			self::notice( __( 'That isn\'t a Tilawah settings file.', 'tilawah' ), 'error' );
			return;
		}
		$in           = $json['tilawah_settings'];
		$in['_bools'] = array_keys( Settings::defaults() );
		unset( $in['app_page_id'] ); // Page IDs differ between sites.
		$new = Settings::sanitize( $in );
		Settings::save( $new );
		self::sync_editor_cap( ! empty( $new['editor_reports'] ) );
		Logger::log( 'audit', 'notice', 'Imported settings from a file.' );
		self::notice( __( 'Settings imported.', 'tilawah' ) );
	}

	/* ---------------------------------------------------------------------
	 * View helpers.
	 * ------------------------------------------------------------------- */

	/**
	 * "3 hours ago" style label, or a dash.
	 *
	 * @param int $ts Unix time.
	 * @return string
	 */
	public static function ago( $ts ) {
		$ts = (int) $ts;
		if ( ! $ts ) {
			return '—';
		}
		/* translators: %s: human time difference. */
		return $ts > time() - 60 ? __( 'just now', 'tilawah' ) : sprintf( __( '%s ago', 'tilawah' ), human_time_diff( $ts ) );
	}

	/**
	 * Site-time date from a UTC MySQL datetime.
	 *
	 * @param string $utc Datetime.
	 * @return string
	 */
	public static function local( $utc ) {
		$ts = strtotime( $utc . ' UTC' );
		return $ts ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $ts ) : '—';
	}

	/**
	 * Status badge.
	 *
	 * @param string $status Status key.
	 * @return string HTML.
	 */
	public static function badge( $status ) {
		$labels = User_Data::status_labels();
		return '<span class="tw-badge tw-' . esc_attr( $status ) . '">' . esc_html( $labels[ $status ] ?? $status ) . '</span>';
	}

	/**
	 * Minutes formatted.
	 *
	 * @param int $seconds Seconds.
	 * @return string
	 */
	public static function minutes( $seconds ) {
		$m = (int) round( $seconds / 60 );
		if ( $m >= 120 ) {
			/* translators: 1: hours, 2: minutes. */
			return sprintf( __( '%1$dh %2$dm', 'tilawah' ), floor( $m / 60 ), $m % 60 );
		}
		/* translators: %d: minutes. */
		return sprintf( __( '%d min', 'tilawah' ), $m );
	}

	/**
	 * Short duration: 45s, 3m 20s, 2h 05m.
	 *
	 * @param int $s Seconds.
	 * @return string
	 */
	public static function duration( $s ) {
		$s = (int) round( $s );
		if ( $s < 60 ) {
			/* translators: %d: seconds. */
			return sprintf( __( '%ds', 'tilawah' ), $s );
		}
		if ( $s < 3600 ) {
			/* translators: 1: minutes, 2: seconds. */
			return sprintf( __( '%1$dm %2$02ds', 'tilawah' ), floor( $s / 60 ), $s % 60 );
		}
		/* translators: 1: hours, 2: minutes. */
		return sprintf( __( '%1$dh %2$02dm', 'tilawah' ), floor( $s / 3600 ), floor( ( $s % 3600 ) / 60 ) );
	}

	/**
	 * Summary card.
	 *
	 * @param string   $label Label.
	 * @param string   $value Value (escaped here).
	 * @param int|null $delta Percent change.
	 * @param string   $hint  Small text.
	 * @param string   $href  Link.
	 */
	public static function card( $label, $value, $delta = false, $hint = '', $href = '', $live = '' ) {
		echo '<div class="tw-card">';
		echo $href ? '<a class="tw-card-link" href="' . esc_url( $href ) . '">' : '';
		echo '<span class="tw-card-label">' . esc_html( $label ) . '</span>';
		echo '<span class="tw-card-value"' . ( $live ? ' data-live="' . esc_attr( $live ) . '"' : '' ) . '>' . esc_html( $value ) . '</span>';
		if ( false !== $delta ) {
			if ( null === $delta ) {
				echo '<span class="tw-delta tw-up">' . esc_html__( 'new', 'tilawah' ) . '</span>';
			} else {
				$cls = $delta > 0 ? 'tw-up' : ( $delta < 0 ? 'tw-down' : 'tw-flat' );
				/* translators: %s: percent change, like +12%. */
				echo '<span class="tw-delta ' . esc_attr( $cls ) . '">' . esc_html( sprintf( __( '%s vs previous 30 days', 'tilawah' ), ( $delta > 0 ? '+' : '' ) . $delta . '%' ) ) . '</span>';
			}
		}
		if ( $hint ) {
			echo '<span class="tw-card-hint">' . esc_html( $hint ) . '</span>';
		}
		echo $href ? '</a>' : '';
		echo '</div>';
	}

	/**
	 * Chart container; data is drawn by admin.js.
	 *
	 * @param string $id     DOM id.
	 * @param string $title  Title.
	 * @param array  $config type, labels, series[{name, data}], format.
	 */
	public static function chart( $id, $title, array $config ) {
		echo '<figure class="tw-panel tw-chart-box"><figcaption><h2>' . esc_html( $title ) . '</h2></figcaption>';
		printf(
			'<div class="tw-chart" id="%1$s" role="img" aria-label="%2$s" data-chart="%3$s"><div class="tw-skeleton"></div></div>',
			esc_attr( $id ),
			esc_attr( $title ),
			esc_attr( wp_json_encode( $config ) )
		);
		echo '</figure>';
	}

	/**
	 * Destructive-action form button with a confirmation dialog.
	 *
	 * @param string $action    admin-post action (without prefix).
	 * @param array  $fields    Hidden fields.
	 * @param string $label     Button label.
	 * @param string $confirm   Confirmation text (empty = no confirmation).
	 * @param string $class     Button class.
	 */
	public static function action_button( $action, array $fields, $label, $confirm = '', $class = 'button' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="tw-inline-form"' . ( $confirm ? ' data-confirm="' . esc_attr( $confirm ) . '"' : '' ) . '>';
		wp_nonce_field( 'tilawah_' . $action );
		echo '<input type="hidden" name="action" value="' . esc_attr( 'tilawah_' . $action ) . '">';
		foreach ( $fields as $k => $v ) {
			echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">';
		}
		echo '<button type="submit" class="' . esc_attr( $class ) . '">' . esc_html( $label ) . '</button></form>';
	}

	/**
	 * Date range from the request (for analytics and activity), clamped.
	 *
	 * @param int $default_days Default days.
	 * @return array{from:string,to:string,days:int,preset:string}
	 */
	public static function range( $default_days = 30 ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only filters.
		$preset = isset( $_GET['range'] ) ? sanitize_key( $_GET['range'] ) : (string) $default_days;
		$today  = wp_date( 'Y-m-d' );
		if ( 'custom' === $preset && isset( $_GET['from'], $_GET['to'] ) && Activity::is_date( sanitize_text_field( wp_unslash( $_GET['from'] ) ) ) && Activity::is_date( sanitize_text_field( wp_unslash( $_GET['to'] ) ) ) ) {
			$from = sanitize_text_field( wp_unslash( $_GET['from'] ) );
			$to   = sanitize_text_field( wp_unslash( $_GET['to'] ) );
			if ( $from > $to ) {
				list( $from, $to ) = array( $to, $from );
			}
			if ( $to > $today ) {
				$to = $today;
			}
			$days = (int) ( ( strtotime( $to ) - strtotime( $from ) ) / DAY_IN_SECONDS ) + 1;
			if ( $days > 731 ) {
				$from = wp_date( 'Y-m-d', strtotime( $to ) - 730 * DAY_IN_SECONDS );
				$days = 731;
			}
			return compact( 'from', 'to', 'days', 'preset' );
		}
		// phpcs:enable
		$days   = in_array( (int) $preset, array( 7, 30, 90, 365 ), true ) ? (int) $preset : $default_days;
		$preset = (string) $days;
		$to     = $today;
		$from   = wp_date( 'Y-m-d', time() - ( $days - 1 ) * DAY_IN_SECONDS );
		return compact( 'from', 'to', 'days', 'preset' );
	}
}
