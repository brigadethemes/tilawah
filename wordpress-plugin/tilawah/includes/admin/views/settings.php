<?php
/**
 * Settings (tabbed). Each tab saves only its own fields.
 *
 * @package Tilawah
 */

use Tilawah\Admin\Admin;
use Tilawah\Settings;

defined( 'ABSPATH' ) || exit;

$tw_s    = Settings::all();
$tw_tabs = array(
	'general'       => __( 'General', 'tilawah' ),
	'app'           => __( 'App defaults', 'tilawah' ),
	'support'       => __( 'Support', 'tilawah' ),
	'accounts'      => __( 'Accounts & limits', 'tilawah' ),
	'notifications' => __( 'Notifications', 'tilawah' ),
	'visitors'      => __( 'Visitor analytics', 'tilawah' ),
	'privacy'       => __( 'Privacy & data', 'tilawah' ),
	'backup'        => __( 'Backup', 'tilawah' ),
);
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- tab switch only.
$tw_tab = isset( $_GET['tab'] ) && isset( $tw_tabs[ sanitize_key( $_GET['tab'] ) ] ) ? sanitize_key( $_GET['tab'] ) : 'general';

/**
 * Field helpers.
 */
$tw_text = static function ( $key, $label, $help = '', $type = 'text', $attrs = '' ) use ( $tw_s ) {
	$val = is_array( $tw_s[ $key ] ) ? '' : $tw_s[ $key ];
	echo '<tr><th scope="row"><label for="tw-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td>';
	echo '<input type="' . esc_attr( $type ) . '" id="tw-' . esc_attr( $key ) . '" name="tilawah[' . esc_attr( $key ) . ']" value="' . esc_attr( $val ) . '" class="' . ( 'number' === $type ? 'small-text' : 'regular-text' ) . '" ' . $attrs . ( $help ? ' aria-describedby="tw-' . esc_attr( $key ) . '-d"' : '' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $attrs are static strings below.
	if ( $help ) {
		echo '<p class="description" id="tw-' . esc_attr( $key ) . '-d">' . esc_html( $help ) . '</p>';
	}
	echo '</td></tr>';
};
$tw_check = static function ( $key, $label, $help = '' ) use ( $tw_s ) {
	echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td><input type="hidden" name="tilawah[_bools][]" value="' . esc_attr( $key ) . '">';
	echo '<label for="tw-' . esc_attr( $key ) . '"><input type="checkbox" id="tw-' . esc_attr( $key ) . '" name="tilawah[' . esc_attr( $key ) . ']" value="1"' . checked( ! empty( $tw_s[ $key ] ), true, false ) . '> ' . esc_html( $help ? $help : $label ) . '</label></td></tr>';
};
$tw_select = static function ( $key, $label, $options, $help = '' ) use ( $tw_s ) {
	echo '<tr><th scope="row"><label for="tw-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td><select id="tw-' . esc_attr( $key ) . '" name="tilawah[' . esc_attr( $key ) . ']">';
	foreach ( $options as $v => $l ) {
		echo '<option value="' . esc_attr( $v ) . '"' . selected( (string) $tw_s[ $key ], (string) $v, false ) . '>' . esc_html( $l ) . '</option>';
	}
	echo '</select>';
	if ( $help ) {
		echo '<p class="description">' . esc_html( $help ) . '</p>';
	}
	echo '</td></tr>';
};
?>
<h2><?php esc_html_e( 'Settings', 'tilawah' ); ?></h2>
<nav class="tw-subtabs" aria-label="<?php esc_attr_e( 'Settings sections', 'tilawah' ); ?>">
	<?php foreach ( $tw_tabs as $tw_k => $tw_label ) : ?>
		<a href="<?php echo esc_url( Admin::url( 'tilawah-settings', array( 'tab' => $tw_k ) ) ); ?>" class="<?php echo $tw_k === $tw_tab ? 'current' : ''; ?>"<?php echo $tw_k === $tw_tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $tw_label ); ?></a>
	<?php endforeach; ?>
</nav>

<?php if ( 'backup' === $tw_tab ) : ?>
	<div class="tw-grid tw-grid-2">
		<section class="tw-panel">
			<h3><?php esc_html_e( 'Export settings', 'tilawah' ); ?></h3>
			<p><?php esc_html_e( 'Download every Tilawah setting as a file, to keep as a backup or move to another site.', 'tilawah' ); ?></p>
			<?php Admin::action_button( 'tools', array( 'do' => 'export_settings' ), __( 'Download settings file', 'tilawah' ), '', 'button button-primary' ); ?>
		</section>
		<section class="tw-panel">
			<h3><?php esc_html_e( 'Import settings', 'tilawah' ); ?></h3>
			<p><?php esc_html_e( 'Replace the current settings with ones from a file. The app page setting is not imported.', 'tilawah' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" data-confirm="<?php esc_attr_e( 'Replace your current settings with the ones in this file?', 'tilawah' ); ?>">
				<?php wp_nonce_field( 'tilawah_tools' ); ?>
				<input type="hidden" name="action" value="tilawah_tools"><input type="hidden" name="do" value="import_settings">
				<label class="screen-reader-text" for="tw-import"><?php esc_html_e( 'Settings file', 'tilawah' ); ?></label>
				<input type="file" id="tw-import" name="file" accept="application/json,.json" required>
				<button class="button" type="submit"><?php esc_html_e( 'Import', 'tilawah' ); ?></button>
			</form>
		</section>
		<section class="tw-panel">
			<h3><?php esc_html_e( 'User data', 'tilawah' ); ?></h3>
			<p><?php esc_html_e( 'Listeners\' saved settings and history live in your WordPress database, so your normal site backups include them. You can also export users and activity as CSV from the Users and Activity pages, and one person\'s data from their details page.', 'tilawah' ); ?></p>
		</section>
	</div>
<?php else : ?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="tw-settings">
	<?php wp_nonce_field( 'tilawah_save_settings' ); ?>
	<input type="hidden" name="action" value="tilawah_save_settings">
	<input type="hidden" name="tab" value="<?php echo esc_attr( $tw_tab ); ?>">
	<table class="form-table" role="presentation">
	<?php
	switch ( $tw_tab ) {
		case 'general':
			$tw_pages = get_pages( array( 'post_status' => 'publish,draft,private' ) );
			echo '<tr><th scope="row"><label for="tw-app_page_id">' . esc_html__( 'App page', 'tilawah' ) . '</label></th><td><select id="tw-app_page_id" name="tilawah[app_page_id]"><option value="0">' . esc_html__( '— None (use the fallback address) —', 'tilawah' ) . '</option>';
			foreach ( $tw_pages as $tw_p ) {
				echo '<option value="' . (int) $tw_p->ID . '"' . selected( (int) $tw_s['app_page_id'], (int) $tw_p->ID, false ) . '>' . esc_html( $tw_p->post_title ? $tw_p->post_title : '#' . $tw_p->ID ) . ( 'publish' !== $tw_p->post_status ? ' (' . esc_html( $tw_p->post_status ) . ')' : '' ) . '</option>';
			}
			echo '</select><p class="description">' . esc_html__( 'This page shows the full-screen app instead of your theme. Other pages can embed it with the [tilawah] shortcode.', 'tilawah' ) . '</p>';
			echo '<p><a href="' . esc_url( \Tilawah\Frontend::app_url() ) . '" target="_blank" rel="noopener">' . esc_html( \Tilawah\Frontend::app_url() ) . '</a></p></td></tr>';
			$tw_text( 'app_title', __( 'App name', 'tilawah' ), __( 'Shown in the browser tab and when the app is installed on a phone.', 'tilawah' ), 'text', 'maxlength="40" required' );
			$tw_text( 'embed_height', __( 'Embed height', 'tilawah' ), __( 'Height in pixels of the [tilawah] embed. A single shortcode can override it: [tilawah height="700"].', 'tilawah' ), 'number', 'min="400" max="2000" step="10"' );
			$tw_check( 'enable_pwa', __( 'Installable app', 'tilawah' ), __( 'Let visitors install the app on their phone and use it offline (needs HTTPS).', 'tilawah' ) );
			$tw_text( 'sign_label', __( 'Sign-in button text', 'tilawah' ), __( 'Leave empty for "Sign in or create an account". The button opens your site\'s login page, where people can also register (if registration is on) or use a Google login plugin if you have one.', 'tilawah' ), 'text', 'maxlength="60"' );
			$tw_text( 'sign_note', __( 'Sign-in note', 'tilawah' ), __( 'Small text under the sign-in button. Leave empty for the default note about saving to their account on this site.', 'tilawah' ), 'text', 'maxlength="200"' );
			break;
		case 'app':
			$tw_select( 'default_lang', __( 'Language', 'tilawah' ), array( 'en' => 'English', 'ur' => 'اردو (Urdu)' ), __( 'For first-time visitors. Listeners can change it in the app.', 'tilawah' ) );
			$tw_text( 'default_reciter', __( 'Reciter', 'tilawah' ), __( 'Reciter ID from api.alquran.cloud, for example ar.alafasy or ar.husary.', 'tilawah' ), 'text', 'pattern="[a-z]{2}\.[a-z0-9]{2,40}"' );
			$tw_text( 'city_name', __( 'Prayer times city', 'tilawah' ), __( 'Name shown until a listener picks their own location.', 'tilawah' ) );
			$tw_text( 'city_lat', __( 'Latitude', 'tilawah' ), '', 'number', 'min="-90" max="90" step="0.0001"' );
			$tw_text( 'city_lng', __( 'Longitude', 'tilawah' ), '', 'number', 'min="-180" max="180" step="0.0001"' );
			$tw_select( 'method', __( 'Calculation method', 'tilawah' ), array( 1 => 'Karachi (Univ. of Islamic Sciences)', 3 => 'Muslim World League', 4 => 'Umm al-Qura, Makkah' ) );
			$tw_select( 'school', __( 'Asr', 'tilawah' ), array( 1 => 'Hanafi', 0 => __( 'Standard', 'tilawah' ) ) );
			break;
		case 'support':
			$tw_rows = implode( "\n", array_map( static function ( $r ) { return $r[0] . ': ' . $r[1]; }, (array) $tw_s['support_rows'] ) );
			echo '<tr><th scope="row"><label for="tw-support_rows">' . esc_html__( 'Support details', 'tilawah' ) . '</label></th><td><textarea id="tw-support_rows" name="tilawah[support_rows]" rows="7" class="large-text code" placeholder="Bank: …&#10;Account title: …&#10;IBAN: …&#10;JazzCash: …" aria-describedby="tw-support-d">' . esc_textarea( $tw_rows ) . '</textarea>';
			echo '<p class="description" id="tw-support-d">' . esc_html__( 'Shown in the app\'s "Support the developers" dialog. One per line as Label: value, up to 10 lines. While this is empty the app shows its built-in placeholders.', 'tilawah' ) . '</p></td></tr>';
			$tw_text( 'whatsapp', __( 'WhatsApp number', 'tilawah' ), __( 'Optional, for supporters to send a receipt.', 'tilawah' ), 'tel', 'maxlength="20"' );
			$tw_check( 'banner_enabled', __( 'Support banner', 'tilawah' ), __( 'Show the small support banner in the app (once a day at most).', 'tilawah' ) );
			break;
		case 'accounts':
			$tw_text( 'inactive_days', __( 'Inactive after', 'tilawah' ), __( 'Days without opening the app before a user counts as inactive.', 'tilawah' ), 'number', 'min="1" max="365"' );
			$tw_text( 'history_limit', __( 'History entries kept', 'tilawah' ), __( 'Per user, newest first (20–500).', 'tilawah' ), 'number', 'min="20" max="500"' );
			$tw_text( 'max_data_kb', __( 'Saved data limit (KB)', 'tilawah' ), __( 'Largest amount of app data one user can store (16–512 KB). Old history is trimmed first.', 'tilawah' ), 'number', 'min="16" max="512"' );
			$tw_text( 'rate_limit', __( 'Sync requests per minute', 'tilawah' ), __( 'Per user. Protects the site from runaway or abusive clients (10–600).', 'tilawah' ), 'number', 'min="10" max="600"' );
			$tw_check( 'editor_reports', __( 'Editors', 'tilawah' ), __( 'Let editors see the dashboard, users, activity and analytics (read-only).', 'tilawah' ) );
			break;
		case 'notifications':
			$tw_text( 'alert_email', __( 'Send alerts to', 'tilawah' ), sprintf( /* translators: %s: email. */ __( 'Leave empty to use the site admin email (%s).', 'tilawah' ), get_option( 'admin_email' ) ), 'email' );
			$tw_check( 'email_security', __( 'Security alerts', 'tilawah' ), __( 'Email me when there are repeated failed logins.', 'tilawah' ) );
			$tw_text( 'security_threshold', __( 'Failed logins before alert', 'tilawah' ), __( 'From one address within an hour.', 'tilawah' ), 'number', 'min="3" max="1000"' );
			$tw_check( 'email_new_user', __( 'New accounts', 'tilawah' ), __( 'Email me when someone registers.', 'tilawah' ) );
			$tw_check( 'email_digest', __( 'Weekly summary', 'tilawah' ), __( 'Email me a summary every Monday.', 'tilawah' ) );
			break;
		case 'visitors':
			$tw_check( 'track_visitors', __( 'Visitor analytics', 'tilawah' ), __( 'Record visits, the sections people use, time spent, actions, traffic sources, devices and location.', 'tilawah' ) );
			$tw_check( 'track_guests', __( 'Guests', 'tilawah' ), __( 'Also count visitors who are not signed in (with a random ID kept in their browser, no cookies).', 'tilawah' ) );
			$tw_select( 'ip_mode', __( 'IP addresses', 'tilawah' ), array( 'full' => __( 'Store the full IP address', 'tilawah' ), 'short' => __( 'Store a shortened IP (last part removed)', 'tilawah' ), 'none' => __( 'Don\'t store IP addresses', 'tilawah' ) ), __( 'Full IPs are personal data in many countries. They are included in personal data exports and erased on request.', 'tilawah' ) );
			$tw_check( 'geo_lookup', __( 'Location lookup', 'tilawah' ), __( 'Find each visitor\'s country and city from their IP address using the free service freeipapi.com (your server sends it the IP). Cloudflare\'s location headers are used instead when your site is behind Cloudflare.', 'tilawah' ) );
			$tw_select( 'ip_header', __( 'Visitor IP comes from', 'tilawah' ), array( 'auto' => __( 'Automatic (Cloudflare when detected, otherwise the connection)', 'tilawah' ), 'remote' => __( 'The connection (REMOTE_ADDR)', 'tilawah' ), 'cloudflare' => __( 'Cloudflare (CF-Connecting-IP)', 'tilawah' ), 'forwarded' => __( 'A proxy (X-Forwarded-For)', 'tilawah' ) ), __( 'Only change this if your host puts the site behind a proxy; a wrong choice lets visitors fake their IP.', 'tilawah' ) );
			$tw_check( 'respect_dnt', __( 'Do Not Track', 'tilawah' ), __( 'Don\'t record visitors whose browser sends Do Not Track or Global Privacy Control.', 'tilawah' ) );
			break;
		case 'privacy':
			$tw_text( 'retention_days', __( 'Keep activity for', 'tilawah' ), __( 'Days. Older activity and daily listening rows are deleted by the daily job. 0 keeps them forever. Users\' own saved history isn\'t affected.', 'tilawah' ), 'number', 'min="0" max="3650"' );
			$tw_text( 'log_retention_days', __( 'Keep logs for', 'tilawah' ), __( 'Days (7–3650).', 'tilawah' ), 'number', 'min="7" max="3650"' );
			$tw_check( 'anonymize_ip', __( 'IP addresses', 'tilawah' ), __( 'Shorten IP addresses in logs (recommended).', 'tilawah' ) );
			$tw_check( 'delete_on_uninstall', __( 'On uninstall', 'tilawah' ), __( 'Delete all Tilawah data when the plugin is deleted: tables, settings, logs and every user\'s saved app data. Leave unticked to keep everything.', 'tilawah' ) );
			echo '<tr><th scope="row">' . esc_html__( 'Personal data requests', 'tilawah' ) . '</th><td><p>' . wp_kses_post( sprintf( /* translators: 1: export link, 2: erase link. */ __( 'Tilawah data is included in <a href="%1$s">Export Personal Data</a> and <a href="%2$s">Erase Personal Data</a>. A suggested privacy policy section is in Settings › Privacy.', 'tilawah' ), esc_url( admin_url( 'export-personal-data.php' ) ), esc_url( admin_url( 'erase-personal-data.php' ) ) ) ) . '</p></td></tr>';
			break;
	}
	?>
	</table>
	<?php submit_button( __( 'Save changes', 'tilawah' ) ); ?>
</form>
<?php endif; ?>
