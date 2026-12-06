<?php
/**
 * Visitors: where people come from (location, sources, devices, languages) and each visit.
 *
 * @package Tilawah
 */

use Tilawah\Admin\Admin;
use Tilawah\Admin\Export;
use Tilawah\Admin\Visits_Table;
use Tilawah\Settings;
use Tilawah\Visitors;

defined( 'ABSPATH' ) || exit;

$tw_r     = Admin::range( 30 );
$tw_a     = Visitors::audience( $tw_r['from'], $tw_r['to'] );
$tw_total = max( 1, array_sum( array_map( 'intval', wp_list_pluck( $tw_a['devices'], 'visits' ) ) ) );
$tw_vf    = Visits_Table::filters();

/**
 * Render a ranked list of key => visits.
 */
$tw_list = static function ( $rows, $label_fn, $link_fn = null ) use ( $tw_total ) {
	if ( ! $rows ) {
		echo '<p class="tw-empty">' . esc_html__( 'No data yet.', 'tilawah' ) . '</p>';
		return;
	}
	$max = max( 1, (int) $rows[0]['visits'] );
	echo '<ol class="tw-bars">';
	foreach ( $rows as $row ) {
		$label = $label_fn( $row['k'] );
		$link  = $link_fn ? $link_fn( $row['k'] ) : '';
		echo '<li><span class="tw-bar-label" title="' . esc_attr( $label ) . '">' . ( $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $label ) . '</a>' : esc_html( $label ) ) . '</span><span class="tw-bar" style="--w:' . esc_attr( round( $row['visits'] / $max * 100 ) ) . '%"></span><span class="tw-bar-n" title="' . esc_attr( sprintf( /* translators: %s: percent. */ __( '%s of visits', 'tilawah' ), round( $row['visits'] / $tw_total * 100 ) . '%' ) ) . '">' . esc_html( number_format_i18n( $row['visits'] ) ) . '</span></li>';
	}
	echo '</ol>';
};
$tw_country = static function ( $k ) {
	list( $cc, $name ) = array_pad( explode( '|', $k, 2 ), 2, '' );
	return Visitors::flag( $cc ) . ' ' . ( $name ? $name : $cc );
};
$tw_city = static function ( $k ) {
	list( $city, $cc ) = array_pad( explode( '|', $k, 2 ), 2, '' );
	return Visitors::flag( $cc ) . ' ' . $city;
};
$tw_plain = static function ( $k ) {
	return '' === $k ? __( '(not set)', 'tilawah' ) : $k;
};
$tw_search = 0;
$tw_srcs   = 0;
foreach ( $tw_a['sources'] as $tw_s ) {
	$tw_srcs += (int) $tw_s['visits'];
	if ( Visitors::is_search( $tw_s['k'] ) ) {
		$tw_search += (int) $tw_s['visits'];
	}
}
?>
<div class="tw-toolbar">
	<h2><?php esc_html_e( 'Visitors', 'tilawah' ); ?></h2>
	<?php include __DIR__ . '/partials/range.php'; ?>
</div>
<p class="tw-sub"><?php esc_html_e( 'Where visitors are, how they found the app, and what they use to open it. Use this to decide which countries, languages and search terms to write content for.', 'tilawah' ); ?></p>

<?php include __DIR__ . '/partials/live.php'; ?>

<div class="tw-cards">
	<?php
	Admin::card( __( 'Visits', 'tilawah' ), number_format_i18n( $tw_srcs ) );
	Admin::card( __( 'Countries', 'tilawah' ), number_format_i18n( count( $tw_a['countries'] ) ), false, $tw_a['countries'] ? sprintf( /* translators: %s: country. */ __( 'Most visits: %s', 'tilawah' ), $tw_country( $tw_a['countries'][0]['k'] ) ) : '' );
	Admin::card( __( 'From search engines', 'tilawah' ), $tw_srcs ? round( $tw_search / $tw_srcs * 100 ) . '%' : '—', false, sprintf( /* translators: %s: number. */ __( '%s visits', 'tilawah' ), number_format_i18n( $tw_search ) ) );
	Admin::card( __( 'On mobile', 'tilawah' ), $tw_total > 1 ? round( array_sum( array_map( static function ( $d ) { return 'mobile' === $d['k'] ? (int) $d['visits'] : 0; }, $tw_a['devices'] ) ) / $tw_total * 100 ) . '%' : '—' );
	if ( $tw_a['unknown'] ) {
		Admin::card( __( 'Location unknown', 'tilawah' ), number_format_i18n( $tw_a['unknown'] ), false, Settings::get( 'geo_lookup' ) ? __( 'Local addresses, or lookups still pending', 'tilawah' ) : __( 'Location lookup is off in Settings', 'tilawah' ) );
	}
	?>
</div>

<div class="tw-grid tw-grid-3">
	<section class="tw-panel"><h2><?php esc_html_e( 'Countries', 'tilawah' ); ?></h2><?php $tw_list( $tw_a['countries'], $tw_country, static function ( $k ) { return Admin::url( 'tilawah-audience', array( 'country' => substr( $k, 0, 2 ) ) ) . '#tw-visits'; } ); ?></section>
	<section class="tw-panel"><h2><?php esc_html_e( 'Cities', 'tilawah' ); ?></h2><?php $tw_list( $tw_a['cities'], $tw_city ); ?></section>
	<section class="tw-panel"><h2><?php esc_html_e( 'Traffic sources', 'tilawah' ); ?></h2><?php $tw_list( $tw_a['sources'], $tw_plain, static function ( $k ) { return Admin::url( 'tilawah-audience', array( 'source' => $k ) ) . '#tw-visits'; } ); ?></section>
	<section class="tw-panel"><h2><?php esc_html_e( 'Referring sites', 'tilawah' ); ?></h2><?php $tw_list( $tw_a['refs'], $tw_plain ); ?></section>
	<section class="tw-panel"><h2><?php esc_html_e( 'Landing pages', 'tilawah' ); ?></h2><?php $tw_list( $tw_a['landing'], $tw_plain ); ?></section>
	<section class="tw-panel"><h2><?php esc_html_e( 'Campaigns (UTM)', 'tilawah' ); ?></h2>
		<?php $tw_list( $tw_a['campaigns'], $tw_plain ); ?>
		<?php if ( ! $tw_a['campaigns'] ) : ?>
			<p class="tw-sub"><?php esc_html_e( 'Add ?utm_source=…&utm_campaign=… to links you share to see them here.', 'tilawah' ); ?></p>
		<?php endif; ?>
	</section>
	<section class="tw-panel"><h2><?php esc_html_e( 'Devices', 'tilawah' ); ?></h2><?php $tw_list( $tw_a['devices'], 'ucfirst', static function ( $k ) { return Admin::url( 'tilawah-audience', array( 'device' => $k ) ) . '#tw-visits'; } ); ?></section>
	<section class="tw-panel"><h2><?php esc_html_e( 'Browsers', 'tilawah' ); ?></h2><?php $tw_list( $tw_a['browsers'], $tw_plain ); ?></section>
	<section class="tw-panel"><h2><?php esc_html_e( 'Operating systems', 'tilawah' ); ?></h2><?php $tw_list( $tw_a['os'], $tw_plain ); ?></section>
	<section class="tw-panel"><h2><?php esc_html_e( 'Browser languages', 'tilawah' ); ?></h2><?php $tw_list( $tw_a['langs'], $tw_plain ); ?></section>
</div>

<section class="tw-panel" id="tw-visits" aria-labelledby="tw-visits-h">
	<div class="tw-toolbar" style="margin-top:0">
		<h2 id="tw-visits-h" style="margin:0"><?php esc_html_e( 'Visits', 'tilawah' ); ?></h2>
		<?php Export::button( 'visits', $tw_vf, __( 'Export visits (CSV)', 'tilawah' ) ); ?>
	</div>
	<?php if ( $tw_vf['country'] || $tw_vf['source'] ) : ?>
		<p class="tw-chip"><?php echo esc_html( trim( ( $tw_vf['country'] ? Visitors::flag( $tw_vf['country'] ) . ' ' . Visitors::country_name( $tw_vf['country'] ) : '' ) . ' ' . $tw_vf['source'] ) ); ?> <a href="<?php echo esc_url( Admin::url( 'tilawah-audience' ) ); ?>#tw-visits" aria-label="<?php esc_attr_e( 'Show all visits', 'tilawah' ); ?>">×</a></p>
	<?php endif; ?>
	<form method="get">
		<input type="hidden" name="page" value="tilawah-audience">
		<?php
		$tw_table = new Visits_Table();
		$tw_table->prepare_items();
		$tw_table->search_box( __( 'Search IP, city, country or site', 'tilawah' ), 'tw-visit-search' );
		$tw_table->display();
		?>
	</form>
</section>
