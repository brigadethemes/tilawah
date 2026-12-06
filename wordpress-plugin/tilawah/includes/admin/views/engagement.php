<?php
/**
 * Engagement: which parts of the app people use, for how long, and what they do.
 *
 * @package Tilawah
 */

use Tilawah\Activity;
use Tilawah\Admin\Admin;
use Tilawah\Settings;
use Tilawah\Visitors;

defined( 'ABSPATH' ) || exit;

$tw_r    = Admin::range( 30 );
$tw_e    = Visitors::engagement( $tw_r['from'], $tw_r['to'] );
$tw_sec  = Visitors::sections();
$tw_act  = Visitors::actions();
$tw_tot  = max( 1, array_sum( array_map( 'intval', wp_list_pluck( $tw_e['sections'], 'secs' ) ) ) );
$tw_dur  = static function ( $s ) {
	$s = (int) $s;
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
};
$tw_tabs = array(
	'tasbih'   => 'Tasbih',
	'duas'     => 'Duas & azkar',
	'kalimas'  => 'Six Kalimas',
	'names'    => '99 Names',
	'calendar' => 'Hijri calendar',
	'zakat'    => 'Zakat',
	'namaz'    => 'Namaz rakats',
	'hadith'   => 'Hadith',
);
?>
<div class="tw-toolbar">
	<h2><?php esc_html_e( 'Engagement', 'tilawah' ); ?></h2>
	<?php include __DIR__ . '/partials/range.php'; ?>
</div>
<p class="tw-sub"><?php esc_html_e( 'What visitors do in the app: every section they open, how long they stay, and the buttons they use. Signed-in users and guests are both counted.', 'tilawah' ); ?></p>

<?php include __DIR__ . '/partials/live.php'; ?>

<?php if ( ! Settings::get( 'track_visitors' ) ) : ?>
	<div class="notice notice-warning inline"><p>
		<?php esc_html_e( 'Visitor analytics is switched off, so nothing new is being recorded.', 'tilawah' ); ?>
		<a href="<?php echo esc_url( Admin::url( 'tilawah-settings', array( 'tab' => 'visitors' ) ) ); ?>"><?php esc_html_e( 'Turn it on', 'tilawah' ); ?></a>
	</p></div>
<?php endif; ?>

<div class="tw-cards">
	<?php
	Admin::card( __( 'Visits', 'tilawah' ), number_format_i18n( $tw_e['visits'] ), false, sprintf( /* translators: %s: number. */ __( '%s by signed-in users', 'tilawah' ), number_format_i18n( $tw_e['signed'] ) ) );
	Admin::card( __( 'Unique visitors', 'tilawah' ), number_format_i18n( $tw_e['visitors'] ), false, sprintf( /* translators: 1: new, 2: returning. */ __( '%1$s new · %2$s came back', 'tilawah' ), number_format_i18n( $tw_e['new'] ), number_format_i18n( $tw_e['returning'] ) ) );
	Admin::card( __( 'Average visit', 'tilawah' ), $tw_dur( $tw_e['visits'] ? $tw_e['secs'] / $tw_e['visits'] : 0 ) );
	Admin::card( __( 'Sections per visit', 'tilawah' ), number_format_i18n( $tw_e['visits'] ? $tw_e['pages'] / $tw_e['visits'] : 0, 1 ) );
	Admin::card( __( 'Time in the app', 'tilawah' ), $tw_dur( $tw_e['secs'] ) );
	?>
</div>

<div class="tw-grid tw-grid-2">
	<?php
	Admin::chart(
		'tw-e-visits',
		__( 'Visits per day', 'tilawah' ),
		array(
			'type'   => 'bar',
			'labels' => $tw_e['labels'],
			'series' => array(
				array( 'name' => __( 'Guests', 'tilawah' ), 'data' => $tw_e['guests'] ),
				array( 'name' => __( 'Signed-in', 'tilawah' ), 'data' => $tw_e['signedin'] ),
			),
		)
	);
	$tw_names = array();
	$tw_mins  = array();
	foreach ( array_slice( $tw_e['sections'], 0, 12 ) as $tw_s ) {
		$tw_names[] = $tw_sec[ $tw_s['name'] ] ?? $tw_s['name'];
		$tw_mins[]  = round( $tw_s['secs'] / 60, 1 );
	}
	Admin::chart( 'tw-e-time', __( 'Minutes spent in each section', 'tilawah' ), array( 'type' => 'bar', 'categorical' => true, 'labels' => $tw_names, 'series' => array( array( 'name' => __( 'Minutes', 'tilawah' ), 'data' => $tw_mins ) ) ) );
	?>
</div>

<section class="tw-panel" aria-labelledby="tw-e-sec-h">
	<h2 id="tw-e-sec-h"><?php esc_html_e( 'Most used parts of the app', 'tilawah' ); ?></h2>
	<?php if ( $tw_e['sections'] ) : ?>
		<div class="tw-scroll">
		<table class="widefat striped">
			<thead><tr>
				<th scope="col"><?php esc_html_e( 'Section', 'tilawah' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Share of time', 'tilawah' ); ?></th>
				<th scope="col" class="num"><?php esc_html_e( 'Time', 'tilawah' ); ?></th>
				<th scope="col" class="num"><?php esc_html_e( 'Opens', 'tilawah' ); ?></th>
				<th scope="col" class="num"><?php esc_html_e( 'Visits using it', 'tilawah' ); ?></th>
				<th scope="col" class="num"><?php esc_html_e( 'Avg. time per open', 'tilawah' ); ?></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $tw_e['sections'] as $tw_i => $tw_s ) : ?>
				<tr>
					<td><?php echo $tw_i < 3 ? '<span class="tw-rank">' . (int) ( $tw_i + 1 ) . '</span> ' : ''; ?><strong><?php echo esc_html( $tw_sec[ $tw_s['name'] ] ?? $tw_s['name'] ); ?></strong></td>
					<td style="min-width:140px"><span class="tw-bar tw-bar-inline" style="--w:<?php echo esc_attr( round( $tw_s['secs'] / $tw_tot * 100 ) ); ?>%" title="<?php echo esc_attr( round( $tw_s['secs'] / $tw_tot * 100 ) . '%' ); ?>"></span> <span class="tw-sub"><?php echo esc_html( round( $tw_s['secs'] / $tw_tot * 100 ) . '%' ); ?></span></td>
					<td class="num"><?php echo esc_html( $tw_dur( $tw_s['secs'] ) ); ?></td>
					<td class="num"><?php echo esc_html( number_format_i18n( $tw_s['views'] ) ); ?></td>
					<td class="num"><?php echo esc_html( $tw_e['visits'] ? round( $tw_s['visits'] / $tw_e['visits'] * 100 ) . '%' : '—' ); ?></td>
					<td class="num"><?php echo esc_html( $tw_dur( $tw_s['views'] ? $tw_s['secs'] / $tw_s['views'] : 0 ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		</div>
		<p class="tw-sub"><?php esc_html_e( 'Ranked by total time spent, the clearest sign of what people find most worth their attention. "Visits using it" is the share of visits that opened the section at least once.', 'tilawah' ); ?></p>
	<?php else : ?>
		<p class="tw-empty"><?php esc_html_e( 'No visits recorded in this period yet. Numbers appear as soon as people open the app.', 'tilawah' ); ?></p>
	<?php endif; ?>
</section>

<div class="tw-grid tw-grid-3">
	<section class="tw-panel" aria-labelledby="tw-e-act-h">
		<h2 id="tw-e-act-h"><?php esc_html_e( 'Top actions', 'tilawah' ); ?></h2>
		<?php if ( $tw_e['actions'] ) : ?>
			<ol class="tw-bars">
				<?php
				$tw_max = max( 1, (int) $tw_e['actions'][0]['n'] );
				foreach ( $tw_e['actions'] as $tw_a ) :
					?>
					<li><span class="tw-bar-label"><?php echo esc_html( $tw_act[ $tw_a['name'] ] ?? ucfirst( str_replace( '_', ' ', $tw_a['name'] ) ) ); ?></span><span class="tw-bar" style="--w:<?php echo esc_attr( round( $tw_a['n'] / $tw_max * 100 ) ); ?>%"></span><span class="tw-bar-n"><?php echo esc_html( number_format_i18n( $tw_a['n'] ) ); ?></span></li>
				<?php endforeach; ?>
			</ol>
		<?php else : ?>
			<p class="tw-empty"><?php esc_html_e( 'No actions recorded yet.', 'tilawah' ); ?></p>
		<?php endif; ?>
	</section>
	<section class="tw-panel" aria-labelledby="tw-e-sur-h">
		<h2 id="tw-e-sur-h"><?php esc_html_e( 'Most opened surahs', 'tilawah' ); ?></h2>
		<?php if ( $tw_e['details']['surah'] ) : ?>
			<table class="widefat striped"><tbody>
			<?php foreach ( $tw_e['details']['surah'] as $tw_d ) : ?>
				<tr><td><?php echo esc_html( Activity::surah_name( (int) $tw_d['detail'] ) ); ?></td><td class="num"><?php echo esc_html( number_format_i18n( $tw_d['views'] ) ); ?></td><td class="num tw-sub"><?php echo esc_html( $tw_dur( $tw_d['secs'] ) ); ?></td></tr>
			<?php endforeach; ?>
			</tbody></table>
		<?php else : ?>
			<p class="tw-empty"><?php esc_html_e( 'None yet.', 'tilawah' ); ?></p>
		<?php endif; ?>
	</section>
	<section class="tw-panel" aria-labelledby="tw-e-isl-h">
		<h2 id="tw-e-isl-h"><?php esc_html_e( 'Islamic tools and collections', 'tilawah' ); ?></h2>
		<?php if ( $tw_e['details']['islamic'] || $tw_e['details']['collection'] ) : ?>
			<table class="widefat striped"><tbody>
			<?php foreach ( $tw_e['details']['islamic'] as $tw_d ) : ?>
				<tr><td><?php echo esc_html( $tw_tabs[ $tw_d['detail'] ] ?? $tw_d['detail'] ); ?></td><td class="num"><?php echo esc_html( number_format_i18n( $tw_d['views'] ) ); ?></td><td class="num tw-sub"><?php echo esc_html( $tw_dur( $tw_d['secs'] ) ); ?></td></tr>
			<?php endforeach; ?>
			<?php foreach ( $tw_e['details']['collection'] as $tw_d ) : ?>
				<tr><td><?php echo esc_html( sprintf( /* translators: %s: collection. */ __( 'Collection: %s', 'tilawah' ), $tw_d['detail'] ) ); ?></td><td class="num"><?php echo esc_html( number_format_i18n( $tw_d['views'] ) ); ?></td><td class="num tw-sub"><?php echo esc_html( $tw_dur( $tw_d['secs'] ) ); ?></td></tr>
			<?php endforeach; ?>
			</tbody></table>
		<?php else : ?>
			<p class="tw-empty"><?php esc_html_e( 'None yet.', 'tilawah' ); ?></p>
		<?php endif; ?>
	</section>
</div>
