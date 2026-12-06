<?php
/**
 * One user's details: profile, account, usage, history and activity.
 *
 * @package Tilawah
 */

use Tilawah\Activity;
use Tilawah\Admin\Activity_Table;
use Tilawah\Admin\Admin;
use Tilawah\Admin\Export;
use Tilawah\Installer;
use Tilawah\User_Data;

defined( 'ABSPATH' ) || exit;

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view.
$tw_id   = isset( $_GET['user'] ) ? absint( $_GET['user'] ) : 0;
$tw_user = $tw_id ? get_userdata( $tw_id ) : false;
if ( ! $tw_user || ( is_multisite() && ! is_user_member_of_blog( $tw_id ) ) ) {
	echo '<div class="notice notice-error"><p>' . esc_html__( 'That user doesn\'t exist.', 'tilawah' ) . '</p></div><p><a class="button" href="' . esc_url( Admin::url( 'tilawah-users' ) ) . '">' . esc_html__( 'Back to users', 'tilawah' ) . '</a></p>';
	return;
}

$tw_data   = User_Data::get( $tw_id );
$tw_status = User_Data::status_of( $tw_id );
$tw_meta   = static function ( $k ) use ( $tw_id ) {
	return (int) get_user_meta( $tw_id, $k, true );
};
$tw_from   = wp_date( 'Y-m-d', time() - 29 * DAY_IN_SECONDS );
$tw_to     = wp_date( 'Y-m-d' );
$tw_listen = Activity::user_listening( $tw_id, $tw_from, $tw_to );
$tw_labels = array();
$tw_mins   = array();
for ( $tw_t = strtotime( $tw_from . ' 12:00' ); $tw_t <= strtotime( $tw_to . ' 12:00' ); $tw_t += DAY_IN_SECONDS ) {
	$tw_d        = gmdate( 'Y-m-d', $tw_t );
	$tw_labels[] = $tw_d;
	$tw_mins[]   = (int) round( ( $tw_listen[ $tw_d ] ?? ( $tw_data['stats'][ $tw_d ] ?? 0 ) ) / 60 );
}
// Streak of days with at least one minute (from the synced stats).
$tw_streak = 0;
$tw_stats  = isset( $tw_data['stats'] ) ? $tw_data['stats'] : array();
for ( $tw_t = time(); ; $tw_t -= DAY_IN_SECONDS ) {
	$tw_d = wp_date( 'Y-m-d', $tw_t );
	if ( ( $tw_stats[ $tw_d ] ?? 0 ) >= 60 ) {
		++$tw_streak;
	} elseif ( wp_date( 'Y-m-d' ) !== $tw_d ) {
		break;
	}
	if ( $tw_streak > 3650 ) {
		break;
	}
}
$tw_top     = Activity::top_surahs( $tw_id, '1970-01-01 00:00:00', 5 );
$tw_can     = current_user_can( Installer::CAP_MANAGE );
$tw_methods = array(
	1 => 'Karachi',
	3 => 'Muslim World League',
	4 => 'Umm al-Qura',
);
$tw_langs   = array(
	'en' => 'English',
	'ur' => 'اردو',
);
?>
<p><a href="<?php echo esc_url( Admin::url( 'tilawah-users' ) ); ?>">← <?php esc_html_e( 'All users', 'tilawah' ); ?></a></p>

<div class="tw-profile tw-panel">
	<?php echo get_avatar( $tw_id, 72, '', '', array( 'class' => 'tw-avatar-lg' ) ); ?>
	<div class="tw-profile-main">
		<h2><?php echo esc_html( $tw_user->display_name ); ?> <?php echo Admin::badge( $tw_status ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in badge(). ?></h2>
		<p class="tw-sub"><?php echo esc_html( $tw_user->user_login . ' · ' . $tw_user->user_email ); ?></p>
		<p class="tw-sub">
			<?php
			/* translators: %s: date. */
			echo esc_html( sprintf( __( 'Registered %s', 'tilawah' ), wp_date( get_option( 'date_format' ), strtotime( $tw_user->user_registered . ' UTC' ) ) ) );
			?>
		</p>
	</div>
	<div class="tw-profile-actions">
		<?php if ( current_user_can( 'edit_user', $tw_id ) ) : ?>
			<a class="button" href="<?php echo esc_url( get_edit_user_link( $tw_id ) ); ?>"><?php esc_html_e( 'Edit profile', 'tilawah' ); ?></a>
		<?php endif; ?>
		<?php
		if ( $tw_can ) {
			Export::button( 'user', array( 'user_id' => $tw_id ), __( 'Export data (JSON)', 'tilawah' ) );
			if ( 'suspended' === $tw_status ) {
				Admin::action_button( 'user_action', array( 'user_id' => $tw_id, 'do' => 'reactivate' ), __( 'Reactivate', 'tilawah' ), '', 'button button-primary' );
			} elseif ( ! user_can( $tw_user, 'manage_options' ) && get_current_user_id() !== $tw_id ) {
				Admin::action_button( 'user_action', array( 'user_id' => $tw_id, 'do' => 'suspend' ), __( 'Suspend', 'tilawah' ), __( 'Suspend this account? They will be signed out, won\'t be able to sign in, and their app won\'t sync until you reactivate them.', 'tilawah' ) );
			}
			Admin::action_button( 'user_action', array( 'user_id' => $tw_id, 'do' => 'reset' ), __( 'Delete app data', 'tilawah' ), __( 'Delete this user\'s saved Tilawah settings, history, listening stats and activity? Their WordPress account stays. This can\'t be undone.', 'tilawah' ), 'button button-link-delete' );
		}
		?>
	</div>
</div>

<div class="tw-cards">
	<?php
	Admin::card( __( 'Total listening', 'tilawah' ), Admin::minutes( $tw_meta( User_Data::META_SECONDS ) ) );
	Admin::card( __( 'Streak', 'tilawah' ), sprintf( /* translators: %d: days. */ _n( '%d day', '%d days', $tw_streak, 'tilawah' ), $tw_streak ) );
	Admin::card( __( 'Last seen', 'tilawah' ), Admin::ago( $tw_meta( User_Data::META_SEEN ) ) );
	Admin::card( __( 'Last login', 'tilawah' ), Admin::ago( $tw_meta( User_Data::META_LOGIN ) ), false, sprintf( /* translators: %s: number. */ __( '%s logins in total', 'tilawah' ), number_format_i18n( $tw_meta( User_Data::META_LOGINS ) ) ) );
	Admin::card( __( 'Syncs', 'tilawah' ), number_format_i18n( $tw_meta( User_Data::META_SYNCS ) ), false, $tw_meta( User_Data::META_FIRST ) ? sprintf( /* translators: %s: date. */ __( 'Since %s', 'tilawah' ), wp_date( get_option( 'date_format' ), $tw_meta( User_Data::META_FIRST ) ) ) : __( 'Never synced', 'tilawah' ) );
	Admin::card( __( 'Favourites', 'tilawah' ), number_format_i18n( isset( $tw_data['fav'] ) ? count( $tw_data['fav'] ) : 0 ) );
	?>
</div>

<div class="tw-grid tw-grid-2">
	<?php
	Admin::chart(
		'tw-c-user',
		__( 'Listening minutes, last 30 days', 'tilawah' ),
		array(
			'type'   => 'bar',
			'labels' => $tw_labels,
			'series' => array( array( 'name' => __( 'Minutes', 'tilawah' ), 'data' => $tw_mins ) ),
		)
	);
	?>
	<section class="tw-panel" aria-labelledby="tw-prefs-h">
		<h2 id="tw-prefs-h"><?php esc_html_e( 'App settings', 'tilawah' ); ?></h2>
		<?php if ( $tw_data ) : ?>
			<dl class="tw-dl">
				<dt><?php esc_html_e( 'Language', 'tilawah' ); ?></dt><dd><?php echo esc_html( $tw_langs[ $tw_data['lang'] ?? '' ] ?? '—' ); ?></dd>
				<dt><?php esc_html_e( 'Reciter', 'tilawah' ); ?></dt><dd><?php echo esc_html( $tw_data['reciter'] ?? '—' ); ?></dd>
				<dt><?php esc_html_e( 'Translation', 'tilawah' ); ?></dt><dd><?php echo esc_html( ( $tw_data['trans'] ?? '—' ) . ( isset( $tw_data['urEd'] ) ? ' · ' . $tw_data['urEd'] : '' ) . ( isset( $tw_data['enEd'] ) ? ' · ' . $tw_data['enEd'] : '' ) ); ?></dd>
				<dt><?php esc_html_e( 'Daily goal', 'tilawah' ); ?></dt><dd><?php echo isset( $tw_data['goal'] ) ? esc_html( sprintf( /* translators: %d: minutes. */ __( '%d minutes', 'tilawah' ), $tw_data['goal'] ) ) : '—'; ?></dd>
				<dt><?php esc_html_e( 'Prayer location', 'tilawah' ); ?></dt><dd><?php echo isset( $tw_data['loc']['name'] ) ? esc_html( $tw_data['loc']['name'] ) : '—'; ?></dd>
				<dt><?php esc_html_e( 'Calculation', 'tilawah' ); ?></dt><dd><?php echo esc_html( ( $tw_methods[ $tw_data['method'] ?? 0 ] ?? '—' ) . ( isset( $tw_data['school'] ) ? ' · ' . ( 1 === (int) $tw_data['school'] ? 'Hanafi' : 'Standard' ) : '' ) ); ?></dd>
				<dt><?php esc_html_e( 'Prayer alarms', 'tilawah' ); ?></dt>
				<dd>
					<?php
					$tw_on = array();
					foreach ( (array) ( $tw_data['alarms'] ?? array() ) as $tw_p => $tw_m ) {
						if ( $tw_m ) {
							$tw_on[] = $tw_p . ( 2 === (int) $tw_m ? ' (adhan)' : '' );
						}
					}
					echo esc_html( $tw_on ? implode( ', ', $tw_on ) : __( 'None', 'tilawah' ) );
					?>
				</dd>
				<dt><?php esc_html_e( 'Tasbih today', 'tilawah' ); ?></dt><dd><?php echo esc_html( isset( $tw_data['tasbih']['total'] ) ? number_format_i18n( $tw_data['tasbih']['total'] ) : '—' ); ?></dd>
				<dt><?php esc_html_e( 'Last position', 'tilawah' ); ?></dt><dd><?php echo ! empty( $tw_data['last'] ) ? esc_html( Activity::surah_name( $tw_data['last']['s'] ) . ' · ' . sprintf( /* translators: %d: ayah. */ __( 'ayah %d', 'tilawah' ), $tw_data['last']['a'] + 1 ) ) : '—'; ?></dd>
			</dl>
		<?php else : ?>
			<p class="tw-empty"><?php esc_html_e( 'This user hasn\'t synced the app yet.', 'tilawah' ); ?></p>
		<?php endif; ?>
	</section>
</div>

<div class="tw-grid tw-grid-2">
	<section class="tw-panel" aria-labelledby="tw-hist-h">
		<h2 id="tw-hist-h"><?php esc_html_e( 'Listening history', 'tilawah' ); ?></h2>
		<?php if ( ! empty( $tw_data['history'] ) ) : ?>
			<div class="tw-scroll">
				<table class="widefat striped">
					<thead><tr><th scope="col"><?php esc_html_e( 'Surah', 'tilawah' ); ?></th><th scope="col"><?php esc_html_e( 'Up to ayah', 'tilawah' ); ?></th><th scope="col"><?php esc_html_e( 'Reciter', 'tilawah' ); ?></th><th scope="col"><?php esc_html_e( 'When', 'tilawah' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( array_slice( $tw_data['history'], 0, 50 ) as $tw_h ) : ?>
							<tr>
								<td><?php echo esc_html( Activity::surah_name( $tw_h['s'] ) ); ?></td>
								<td><?php echo esc_html( (string) ( $tw_h['a'] + 1 ) ); ?></td>
								<td><?php echo esc_html( $tw_h['r'] ); ?></td>
								<td><?php echo esc_html( wp_date( 'M j, H:i', (int) ( $tw_h['at'] / 1000 ) ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<?php if ( count( $tw_data['history'] ) > 50 ) : ?>
				<p class="tw-sub">
					<?php
					/* translators: %d: number of entries. */
					echo esc_html( sprintf( __( 'Showing the latest 50 of %d entries. Export the data for the full list.', 'tilawah' ), count( $tw_data['history'] ) ) );
					?>
				</p>
			<?php endif; ?>
		<?php else : ?>
			<p class="tw-empty"><?php esc_html_e( 'No history yet.', 'tilawah' ); ?></p>
		<?php endif; ?>
	</section>
	<section class="tw-panel" aria-labelledby="tw-utop-h">
		<h2 id="tw-utop-h"><?php esc_html_e( 'Favourite surahs by plays', 'tilawah' ); ?></h2>
		<?php if ( $tw_top ) : ?>
			<ol class="tw-bars">
				<?php
				$tw_max = max( 1, (int) $tw_top[0]['n'] );
				foreach ( $tw_top as $tw_s ) :
					?>
					<li><span class="tw-bar-label"><?php echo esc_html( Activity::surah_name( $tw_s['surah'] ) ); ?></span><span class="tw-bar" style="--w:<?php echo esc_attr( round( $tw_s['n'] / $tw_max * 100 ) ); ?>%"></span><span class="tw-bar-n"><?php echo esc_html( number_format_i18n( $tw_s['n'] ) ); ?></span></li>
				<?php endforeach; ?>
			</ol>
		<?php else : ?>
			<p class="tw-empty"><?php esc_html_e( 'No plays recorded yet.', 'tilawah' ); ?></p>
		<?php endif; ?>
	</section>
</div>

<?php
$tw_ue  = \Tilawah\Visitors::engagement( wp_date( 'Y-m-d', time() - 89 * DAY_IN_SECONDS ), wp_date( 'Y-m-d' ), $tw_id );
$tw_sl  = \Tilawah\Visitors::sections();
$tw_al  = \Tilawah\Visitors::actions();
$tw_ut  = max( 1, array_sum( array_map( 'intval', wp_list_pluck( $tw_ue['sections'], 'secs' ) ) ) );
$tw_ip  = (string) get_user_meta( $tw_id, 'tilawah_last_ip', true );
$tw_loc = (string) get_user_meta( $tw_id, 'tilawah_location', true );
?>
<div class="tw-grid tw-grid-2">
	<section class="tw-panel" aria-labelledby="tw-uuse-h">
		<h2 id="tw-uuse-h"><?php esc_html_e( 'What they use most (90 days)', 'tilawah' ); ?></h2>
		<?php if ( $tw_ue['sections'] ) : ?>
			<ol class="tw-bars">
				<?php foreach ( array_slice( $tw_ue['sections'], 0, 8 ) as $tw_s ) : ?>
					<li><span class="tw-bar-label"><?php echo esc_html( $tw_sl[ $tw_s['name'] ] ?? $tw_s['name'] ); ?></span><span class="tw-bar" style="--w:<?php echo esc_attr( round( $tw_s['secs'] / $tw_ut * 100 ) ); ?>%"></span><span class="tw-bar-n"><?php echo esc_html( Admin::duration( $tw_s['secs'] ) ); ?></span></li>
				<?php endforeach; ?>
			</ol>
			<?php if ( $tw_ue['actions'] ) : ?>
				<p class="tw-sub">
					<?php
					echo esc_html(
						__( 'Most used buttons:', 'tilawah' ) . ' ' . implode(
							', ',
							array_map(
								static function ( $a ) use ( $tw_al ) {
									return ( $tw_al[ $a['name'] ] ?? $a['name'] ) . ' (' . $a['n'] . ')';
								},
								array_slice( $tw_ue['actions'], 0, 6 )
							)
						)
					);
					?>
				</p>
			<?php endif; ?>
		<?php else : ?>
			<p class="tw-empty"><?php esc_html_e( 'No app visits recorded for this user yet.', 'tilawah' ); ?></p>
		<?php endif; ?>
	</section>
	<section class="tw-panel" aria-labelledby="tw-uwhere-h">
		<h2 id="tw-uwhere-h"><?php esc_html_e( 'Location and devices', 'tilawah' ); ?></h2>
		<dl class="tw-dl">
			<dt><?php esc_html_e( 'Last location', 'tilawah' ); ?></dt><dd><?php echo esc_html( $tw_loc ? trim( \Tilawah\Visitors::flag( (string) get_user_meta( $tw_id, 'tilawah_country', true ) ) . ' ' . $tw_loc ) : '—' ); ?></dd>
			<dt><?php esc_html_e( 'Last IP address', 'tilawah' ); ?></dt><dd><?php echo $tw_ip ? '<code>' . esc_html( $tw_ip ) . '</code>' : '—'; ?></dd>
			<dt><?php esc_html_e( 'Visits (90 days)', 'tilawah' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $tw_ue['visits'] ) ); ?></dd>
			<dt><?php esc_html_e( 'Time in the app', 'tilawah' ); ?></dt><dd><?php echo esc_html( Admin::duration( $tw_ue['secs'] ) ); ?></dd>
		</dl>
		<p class="tw-sub"><?php esc_html_e( 'Every visit with its IP, location, device and source is listed below.', 'tilawah' ); ?></p>
	</section>
</div>

<section class="tw-panel" aria-labelledby="tw-uvis-h">
	<h2 id="tw-uvis-h"><?php esc_html_e( 'Visits', 'tilawah' ); ?></h2>
	<form method="get">
		<input type="hidden" name="page" value="tilawah-users">
		<input type="hidden" name="user" value="<?php echo (int) $tw_id; ?>">
		<?php
		$tw_vt = new \Tilawah\Admin\Visits_Table( $tw_id );
		$tw_vt->prepare_items();
		$tw_vt->display();
		?>
	</form>
</section>

<section class="tw-panel" aria-labelledby="tw-uact-h">
	<h2 id="tw-uact-h"><?php esc_html_e( 'Activity', 'tilawah' ); ?></h2>
	<form method="get">
		<input type="hidden" name="page" value="tilawah-users">
		<input type="hidden" name="user" value="<?php echo (int) $tw_id; ?>">
		<?php
		$tw_table = new Activity_Table( true );
		$tw_table->prepare_items();
		$tw_table->display();
		?>
	</form>
</section>
