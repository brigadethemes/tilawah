<?php
/**
 * Analytics: trends and breakdowns for a date range.
 *
 * @package Tilawah
 */

use Tilawah\Activity;
use Tilawah\Admin\Admin;
use Tilawah\Admin\Export;
use Tilawah\Installer;
use Tilawah\Stats;

defined( 'ABSPATH' ) || exit;

$tw_r      = Admin::range( 30 );
$tw_series = Stats::series( $tw_r['from'], $tw_r['to'] );
$tw_break  = Stats::breakdowns( $tw_r['from'], $tw_r['to'] );
$tw_snap   = Stats::snapshot();
$tw_events = Activity::events();
$tw_sum    = static function ( $a ) {
	return array_sum( $a );
};
$tw_avg    = count( $tw_series['active'] ) ? round( array_sum( $tw_series['active'] ) / count( $tw_series['active'] ), 1 ) : 0;
?>
<div class="tw-toolbar">
	<h2><?php esc_html_e( 'Analytics', 'tilawah' ); ?></h2>
	<form method="get" class="tw-range" aria-label="<?php esc_attr_e( 'Date range', 'tilawah' ); ?>">
		<input type="hidden" name="page" value="tilawah-analytics">
		<div class="tw-seg" role="group" aria-label="<?php esc_attr_e( 'Quick ranges', 'tilawah' ); ?>">
			<?php foreach ( array( 7, 30, 90, 365 ) as $tw_d ) : ?>
				<a class="button<?php echo (string) $tw_d === $tw_r['preset'] ? ' button-primary' : ''; ?>" href="<?php echo esc_url( Admin::url( 'tilawah-analytics', array( 'range' => $tw_d ) ) ); ?>"<?php echo (string) $tw_d === $tw_r['preset'] ? ' aria-current="true"' : ''; ?>>
					<?php
					/* translators: %d: days. */
					echo esc_html( 365 === $tw_d ? __( '1 year', 'tilawah' ) : sprintf( __( '%d days', 'tilawah' ), $tw_d ) );
					?>
				</a>
			<?php endforeach; ?>
		</div>
		<input type="hidden" name="range" value="custom">
		<label for="tw-a-from" class="screen-reader-text"><?php esc_html_e( 'From', 'tilawah' ); ?></label>
		<input type="date" id="tw-a-from" name="from" value="<?php echo esc_attr( $tw_r['from'] ); ?>" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>">
		<label for="tw-a-to" class="screen-reader-text"><?php esc_html_e( 'To', 'tilawah' ); ?></label>
		<input type="date" id="tw-a-to" name="to" value="<?php echo esc_attr( $tw_r['to'] ); ?>" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>">
		<button class="button" type="submit"><?php esc_html_e( 'Apply', 'tilawah' ); ?></button>
	</form>
</div>

<div class="tw-cards">
	<?php
	Admin::card( __( 'Average daily active users', 'tilawah' ), number_format_i18n( $tw_avg, 1 ) );
	Admin::card( __( 'Peak daily active users', 'tilawah' ), number_format_i18n( $tw_series['active'] ? max( $tw_series['active'] ) : 0 ) );
	Admin::card( __( 'New accounts', 'tilawah' ), number_format_i18n( $tw_sum( $tw_series['new'] ) ) );
	Admin::card( __( 'Listening time', 'tilawah' ), Admin::minutes( $tw_sum( $tw_series['minutes'] ) * 60 ) );
	Admin::card( __( 'Surahs played', 'tilawah' ), number_format_i18n( $tw_sum( $tw_series['plays'] ) ) );
	?>
</div>

<div class="tw-grid tw-grid-2">
	<?php
	Admin::chart( 'tw-a-active', __( 'Daily active users', 'tilawah' ), array( 'type' => 'line', 'labels' => $tw_series['labels'], 'series' => array( array( 'name' => __( 'Active users', 'tilawah' ), 'data' => $tw_series['active'] ) ) ) );
	Admin::chart( 'tw-a-new', __( 'New registrations', 'tilawah' ), array( 'type' => 'bar', 'labels' => $tw_series['labels'], 'series' => array( array( 'name' => __( 'New accounts', 'tilawah' ), 'data' => $tw_series['new'] ) ) ) );
	Admin::chart( 'tw-a-min', __( 'Listening minutes', 'tilawah' ), array( 'type' => 'line', 'labels' => $tw_series['labels'], 'series' => array( array( 'name' => __( 'Minutes', 'tilawah' ), 'data' => $tw_series['minutes'] ) ) ) );
	Admin::chart( 'tw-a-plays', __( 'Surahs played', 'tilawah' ), array( 'type' => 'bar', 'labels' => $tw_series['labels'], 'series' => array( array( 'name' => __( 'Plays', 'tilawah' ), 'data' => $tw_series['plays'] ) ) ) );
	$tw_hours = array();
	for ( $tw_h = 0; $tw_h < 24; $tw_h++ ) {
		$tw_hours[] = sprintf( '%02d:00', $tw_h );
	}
	Admin::chart( 'tw-a-hours', __( 'When people listen (site time)', 'tilawah' ), array( 'type' => 'bar', 'labels' => $tw_hours, 'categorical' => true, 'series' => array( array( 'name' => __( 'Plays', 'tilawah' ), 'data' => $tw_break['hours'] ) ) ) );
	?>
	<section class="tw-panel" aria-labelledby="tw-a-surahs-h">
		<h2 id="tw-a-surahs-h"><?php esc_html_e( 'Top surahs', 'tilawah' ); ?></h2>
		<?php if ( $tw_break['surahs'] ) : ?>
			<table class="widefat striped">
				<thead><tr><th scope="col"><?php esc_html_e( 'Surah', 'tilawah' ); ?></th><th scope="col" class="num"><?php esc_html_e( 'Plays', 'tilawah' ); ?></th><th scope="col" class="num"><?php esc_html_e( 'Listeners', 'tilawah' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $tw_break['surahs'] as $tw_s ) : ?>
					<tr><td><a href="<?php echo esc_url( Admin::url( 'tilawah-activity', array( 'event' => 'listen', 'surah' => $tw_s['surah'], 'from' => $tw_r['from'], 'to' => $tw_r['to'] ) ) ); ?>"><?php echo esc_html( Activity::surah_name( $tw_s['surah'] ) ); ?></a></td><td class="num"><?php echo esc_html( number_format_i18n( $tw_s['n'] ) ); ?></td><td class="num"><?php echo esc_html( number_format_i18n( $tw_s['users'] ) ); ?></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php else : ?>
			<p class="tw-empty"><?php esc_html_e( 'No plays in this period.', 'tilawah' ); ?></p>
		<?php endif; ?>
	</section>
</div>

<div class="tw-grid tw-grid-3">
	<section class="tw-panel" aria-labelledby="tw-a-rec-h">
		<h2 id="tw-a-rec-h"><?php esc_html_e( 'Reciters', 'tilawah' ); ?></h2>
		<?php if ( $tw_break['reciters'] ) : ?>
			<ol class="tw-bars">
				<?php
				$tw_max = max( 1, (int) $tw_break['reciters'][0]['n'] );
				foreach ( $tw_break['reciters'] as $tw_x ) :
					?>
					<li><span class="tw-bar-label"><?php echo esc_html( $tw_x['reciter'] ); ?></span><span class="tw-bar" style="--w:<?php echo esc_attr( round( $tw_x['n'] / $tw_max * 100 ) ); ?>%"></span><span class="tw-bar-n"><?php echo esc_html( number_format_i18n( $tw_x['n'] ) ); ?></span></li>
				<?php endforeach; ?>
			</ol>
		<?php else : ?>
			<p class="tw-empty"><?php esc_html_e( 'No plays in this period.', 'tilawah' ); ?></p>
		<?php endif; ?>
	</section>
	<section class="tw-panel" aria-labelledby="tw-a-ev-h">
		<h2 id="tw-a-ev-h"><?php esc_html_e( 'Events', 'tilawah' ); ?></h2>
		<?php if ( $tw_break['events'] ) : ?>
			<table class="widefat striped">
				<tbody>
				<?php foreach ( $tw_break['events'] as $tw_e ) : ?>
					<tr><td><a href="<?php echo esc_url( Admin::url( 'tilawah-activity', array( 'event' => $tw_e['event'], 'from' => $tw_r['from'], 'to' => $tw_r['to'] ) ) ); ?>"><?php echo esc_html( $tw_events[ $tw_e['event'] ] ?? $tw_e['event'] ); ?></a></td><td class="num"><?php echo esc_html( number_format_i18n( $tw_e['n'] ) ); ?></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php else : ?>
			<p class="tw-empty"><?php esc_html_e( 'Nothing recorded in this period.', 'tilawah' ); ?></p>
		<?php endif; ?>
	</section>
	<section class="tw-panel" aria-labelledby="tw-a-pref-h">
		<h2 id="tw-a-pref-h"><?php esc_html_e( 'Listener preferences', 'tilawah' ); ?></h2>
		<?php if ( $tw_snap['users'] ) : ?>
			<dl class="tw-dl">
				<dt><?php esc_html_e( 'Language', 'tilawah' ); ?></dt>
				<dd><?php echo esc_html( implode( ', ', array_map( static function ( $k, $v ) { return ( 'ur' === $k ? 'Urdu' : ( 'en' === $k ? 'English' : $k ) ) . ' ' . $v; }, array_keys( $tw_snap['lang'] ), $tw_snap['lang'] ) ) ); ?></dd>
				<dt><?php esc_html_e( 'Translation', 'tilawah' ); ?></dt>
				<dd><?php echo esc_html( implode( ', ', array_map( static function ( $k, $v ) { return $k . ' ' . $v; }, array_keys( $tw_snap['trans'] ), $tw_snap['trans'] ) ) ); ?></dd>
				<dt><?php esc_html_e( 'Prayer method', 'tilawah' ); ?></dt>
				<dd><?php echo esc_html( implode( ', ', array_map( static function ( $k, $v ) { $m = array( 1 => 'Karachi', 3 => 'MWL', 4 => 'Umm al-Qura' ); return ( $m[ $k ] ?? $k ) . ' ' . $v; }, array_keys( $tw_snap['method'] ), $tw_snap['method'] ) ) ); ?></dd>
				<dt><?php esc_html_e( 'Alarms on', 'tilawah' ); ?></dt>
				<dd><?php echo esc_html( implode( ', ', array_map( static function ( $k, $v ) { return $k . ' ' . $v; }, array_keys( $tw_snap['alarms'] ), $tw_snap['alarms'] ) ) ); ?></dd>
				<dt><?php esc_html_e( 'Average daily goal', 'tilawah' ); ?></dt>
				<dd><?php echo esc_html( sprintf( /* translators: %s: minutes. */ __( '%s minutes', 'tilawah' ), number_format_i18n( $tw_snap['goal_avg'], 1 ) ) ); ?></dd>
				<dt><?php esc_html_e( 'Average favourites', 'tilawah' ); ?></dt>
				<dd><?php echo esc_html( number_format_i18n( $tw_snap['fav_avg'], 1 ) ); ?></dd>
			</dl>
			<p class="tw-sub">
				<?php
				/* translators: 1: number of users, 2: time ago. */
				echo esc_html( sprintf( __( 'From %1$s synced users, counted %2$s.', 'tilawah' ), number_format_i18n( $tw_snap['users'] ), Admin::ago( $tw_snap['built'] ) ) );
				?>
			</p>
		<?php else : ?>
			<p class="tw-empty"><?php esc_html_e( 'No synced users yet.', 'tilawah' ); ?></p>
		<?php endif; ?>
		<?php
		if ( current_user_can( Installer::CAP_MANAGE ) ) {
			Admin::action_button( 'tools', array( 'do' => 'snapshot' ), __( 'Recount now', 'tilawah' ) );
		}
		?>
	</section>
</div>

<div class="tw-toolbar tw-foot">
	<span class="tw-sub">
		<?php
		/* translators: 1: start date, 2: end date. */
		echo esc_html( sprintf( __( '%1$s to %2$s. Figures are cached for 10 minutes.', 'tilawah' ), mysql2date( get_option( 'date_format' ), $tw_r['from'] ), mysql2date( get_option( 'date_format' ), $tw_r['to'] ) ) );
		?>
	</span>
	<span>
		<?php
		Export::button( 'analytics', array( 'from' => $tw_r['from'], 'to' => $tw_r['to'] ), __( 'Export daily figures (CSV)', 'tilawah' ) );
		if ( current_user_can( Installer::CAP_MANAGE ) ) {
			Admin::action_button( 'tools', array( 'do' => 'flush_stats' ), __( 'Refresh figures', 'tilawah' ) );
		}
		?>
	</span>
</div>
