<?php
/**
 * Dashboard overview.
 *
 * @package Tilawah
 */

use Tilawah\Activity;
use Tilawah\Admin\Admin;
use Tilawah\Notifications;
use Tilawah\Stats;

defined( 'ABSPATH' ) || exit;

$tw_o      = Stats::overview();
$tw_range  = array(
	'from' => wp_date( 'Y-m-d', time() - 29 * DAY_IN_SECONDS ),
	'to'   => wp_date( 'Y-m-d' ),
);
$tw_series = Stats::series( $tw_range['from'], $tw_range['to'] );
$tw_break  = Stats::breakdowns( $tw_range['from'], $tw_range['to'] );
$tw_recent = Activity::query( array( 'per_page' => 8 ) );
$tw_notes  = array_slice(
	array_filter(
		Notifications::all(),
		static function ( $n ) {
			return empty( $n['read'] );
		}
	),
	0,
	5
);
$tw_labels = Activity::events();
$tw_names  = array();
$tw_ids    = array_filter( array_map( 'intval', wp_list_pluck( $tw_recent['rows'], 'user_id' ) ) );
if ( $tw_ids ) {
	foreach ( get_users( array( 'include' => $tw_ids, 'fields' => array( 'ID', 'display_name' ) ) ) as $tw_u ) {
		$tw_names[ (int) $tw_u->ID ] = $tw_u->display_name;
	}
}
?>
<h2 class="screen-reader-text"><?php esc_html_e( 'Overview', 'tilawah' ); ?></h2>
<?php include __DIR__ . '/partials/live.php'; ?>
<div class="tw-cards">
	<?php
	Admin::card( __( 'Total users', 'tilawah' ), number_format_i18n( $tw_o['site_users'] ), false, sprintf( /* translators: %s: number. */ __( '%s have used the app', 'tilawah' ), number_format_i18n( $tw_o['app_users'] ) ), Admin::url( 'tilawah-users' ), 'overview.site_users' );
	Admin::card( __( 'Active users', 'tilawah' ), number_format_i18n( $tw_o['active'] ), false, sprintf( /* translators: %d: days. */ __( 'Seen in the last %d days', 'tilawah' ), $tw_o['inactive_days'] ), Admin::url( 'tilawah-users', array( 'status' => 'active' ) ), 'overview.active' );
	Admin::card( __( 'Inactive users', 'tilawah' ), number_format_i18n( $tw_o['inactive'] ), false, sprintf( /* translators: %s: number. */ __( '%s suspended', 'tilawah' ), number_format_i18n( $tw_o['suspended'] ) ), Admin::url( 'tilawah-users', array( 'status' => 'inactive' ) ), 'overview.inactive' );
	Admin::card( __( 'New registrations', 'tilawah' ), number_format_i18n( $tw_o['new30'] ), Stats::delta( $tw_o['new30'], $tw_o['new_prev'] ), __( 'Last 30 days', 'tilawah' ), Admin::url( 'tilawah-users', array( 'reg_from' => wp_date( 'Y-m-d', time() - 30 * DAY_IN_SECONDS ) ) ), 'overview.new30' );
	Admin::card( __( 'Listening time', 'tilawah' ), Admin::minutes( $tw_o['minutes30'] * 60 ), Stats::delta( $tw_o['minutes30'], $tw_o['minutes_prev'] ), sprintf( /* translators: %s: number. */ __( '%s listeners, last 30 days', 'tilawah' ), number_format_i18n( $tw_o['listeners30'] ) ), Admin::url( 'tilawah-analytics' ) );
	Admin::card( __( 'Surahs played', 'tilawah' ), number_format_i18n( $tw_o['plays30'] ), Stats::delta( $tw_o['plays30'], $tw_o['plays_prev'] ), __( 'Last 30 days', 'tilawah' ), Admin::url( 'tilawah-activity', array( 'event' => 'listen' ) ), 'overview.plays30' );
	Admin::card( __( 'Logins', 'tilawah' ), number_format_i18n( $tw_o['logins30'] ), false, __( 'Last 30 days', 'tilawah' ), Admin::url( 'tilawah-activity', array( 'event' => 'login' ) ), 'overview.logins30' );
	Admin::card( __( 'Failed logins', 'tilawah' ), number_format_i18n( $tw_o['failed7'] ), false, __( 'Last 7 days', 'tilawah' ), current_user_can( \Tilawah\Installer::CAP_MANAGE ) ? Admin::url( 'tilawah-logs', array( 'channel' => 'security' ) ) : '', 'overview.failed7' );
	?>
</div>

<div class="tw-grid tw-grid-2">
	<?php
	Admin::chart(
		'tw-c-active',
		__( 'Active users and listening, last 30 days', 'tilawah' ),
		array(
			'type'   => 'line',
			'labels' => $tw_series['labels'],
			'series' => array(
				array( 'name' => __( 'Active users', 'tilawah' ), 'data' => $tw_series['active'] ),
				array( 'name' => __( 'Listening minutes', 'tilawah' ), 'data' => $tw_series['minutes'], 'axis' => 'right' ),
			),
		)
	);
	Admin::chart(
		'tw-c-new',
		__( 'New registrations, last 30 days', 'tilawah' ),
		array(
			'type'   => 'bar',
			'labels' => $tw_series['labels'],
			'series' => array( array( 'name' => __( 'New accounts', 'tilawah' ), 'data' => $tw_series['new'] ) ),
		)
	);
	?>
</div>

<div class="tw-grid tw-grid-3">
	<section class="tw-panel" aria-labelledby="tw-top-h">
		<h2 id="tw-top-h"><?php esc_html_e( 'Most played surahs (30 days)', 'tilawah' ); ?></h2>
		<?php if ( $tw_break['surahs'] ) : ?>
			<ol class="tw-bars">
				<?php
				$tw_max = max( 1, (int) $tw_break['surahs'][0]['n'] );
				foreach ( array_slice( $tw_break['surahs'], 0, 6 ) as $tw_s ) :
					?>
					<li><span class="tw-bar-label"><?php echo esc_html( Activity::surah_name( $tw_s['surah'] ) ); ?></span><span class="tw-bar" style="--w:<?php echo esc_attr( round( $tw_s['n'] / $tw_max * 100 ) ); ?>%"></span><span class="tw-bar-n"><?php echo esc_html( number_format_i18n( $tw_s['n'] ) ); ?></span></li>
				<?php endforeach; ?>
			</ol>
		<?php else : ?>
			<p class="tw-empty"><?php esc_html_e( 'No listening recorded yet. Plays appear here once signed-in listeners use the app.', 'tilawah' ); ?></p>
		<?php endif; ?>
	</section>

	<section class="tw-panel" aria-labelledby="tw-recent-h">
		<h2 id="tw-recent-h"><?php esc_html_e( 'Recent activity', 'tilawah' ); ?> <a class="tw-more" href="<?php echo esc_url( Admin::url( 'tilawah-activity' ) ); ?>"><?php esc_html_e( 'View all', 'tilawah' ); ?></a></h2>
		<?php if ( $tw_recent['rows'] ) : ?>
			<ul class="tw-feed" data-live-list="feed">
				<?php foreach ( $tw_recent['rows'] as $tw_r ) : ?>
					<li>
						<span class="tw-feed-what"><?php echo esc_html( isset( $tw_names[ (int) $tw_r['user_id'] ] ) ? $tw_names[ (int) $tw_r['user_id'] ] : __( 'Someone', 'tilawah' ) ); ?></span>
						<span class="tw-sub"><?php echo esc_html( ( $tw_labels[ $tw_r['event'] ] ?? $tw_r['event'] ) . ( $tw_r['surah'] ? ': ' . Activity::surah_name( $tw_r['surah'] ) : '' ) ); ?></span>
						<time class="tw-sub" datetime="<?php echo esc_attr( gmdate( 'c', strtotime( $tw_r['created_at'] . ' UTC' ) ) ); ?>"><?php echo esc_html( Admin::ago( strtotime( $tw_r['created_at'] . ' UTC' ) ) ); ?></time>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p class="tw-empty"><?php esc_html_e( 'Nothing yet.', 'tilawah' ); ?></p>
		<?php endif; ?>
	</section>

	<section class="tw-panel" aria-labelledby="tw-notes-h">
		<h2 id="tw-notes-h"><?php esc_html_e( 'Notifications', 'tilawah' ); ?> <a class="tw-more" href="<?php echo esc_url( Admin::url( 'tilawah-notifications' ) ); ?>"><?php esc_html_e( 'View all', 'tilawah' ); ?></a></h2>
		<?php if ( $tw_notes ) : ?>
			<ul class="tw-feed">
				<?php foreach ( $tw_notes as $tw_n ) : ?>
					<li class="tw-note-<?php echo esc_attr( $tw_n['level'] ); ?>">
						<span class="tw-feed-what"><?php echo esc_html( $tw_n['title'] ); ?><?php echo $tw_n['count'] > 1 ? ' <span class="tw-count">' . (int) $tw_n['count'] . '</span>' : ''; ?></span>
						<?php if ( $tw_n['message'] ) : ?>
							<span class="tw-sub"><?php echo esc_html( $tw_n['message'] ); ?></span>
						<?php endif; ?>
						<span class="tw-sub"><?php echo esc_html( Admin::ago( $tw_n['time'] ) ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p class="tw-empty tw-ok"><?php esc_html_e( 'All caught up.', 'tilawah' ); ?></p>
		<?php endif; ?>
	</section>
</div>
<p class="tw-foot tw-sub">
	<?php
	/* translators: %s: time ago. */
	echo esc_html( sprintf( __( 'Numbers refresh every few minutes (last updated %s).', 'tilawah' ), Admin::ago( $tw_o['generated'] ) ) );
	?>
</p>
