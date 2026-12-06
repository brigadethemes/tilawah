<?php
/**
 * "Live now" panel. Filled and refreshed every 10 seconds by admin.js from
 * /wp-json/tilawah/v1/admin/live; the first values are rendered here.
 *
 * @package Tilawah
 */

use Tilawah\Visitors;

defined( 'ABSPATH' ) || exit;

$tw_live = Visitors::live();
?>
<section class="tw-panel tw-live" data-live-root aria-labelledby="tw-live-h">
	<div class="tw-live-head">
		<h2 id="tw-live-h"><span class="tw-pulse" aria-hidden="true"></span><?php esc_html_e( 'Live now', 'tilawah' ); ?></h2>
		<span class="tw-sub" data-live-status role="status" aria-live="polite"><?php esc_html_e( 'Updates every 10 seconds', 'tilawah' ); ?></span>
	</div>
	<div class="tw-live-grid">
		<div class="tw-live-big">
			<span class="tw-live-n" data-live="online"><?php echo esc_html( number_format_i18n( $tw_live['online'] ) ); ?></span>
			<span class="tw-sub"><?php esc_html_e( 'people in the app', 'tilawah' ); ?> · <span data-live="signed"><?php echo esc_html( number_format_i18n( $tw_live['signed'] ) ); ?></span> <?php esc_html_e( 'signed in', 'tilawah' ); ?></span>
			<ul class="tw-live-sections" data-live-list="sections">
				<?php foreach ( $tw_live['sections'] as $tw_s ) : ?>
					<li><span><?php echo esc_html( $tw_s['label'] ); ?></span><b><?php echo esc_html( number_format_i18n( $tw_s['n'] ) ); ?></b></li>
				<?php endforeach; ?>
			</ul>
		</div>
		<div class="tw-live-today">
			<h3><?php esc_html_e( 'Today', 'tilawah' ); ?></h3>
			<dl>
				<div><dt><?php esc_html_e( 'Visits', 'tilawah' ); ?></dt><dd data-live="today.visits"><?php echo esc_html( number_format_i18n( $tw_live['today']['visits'] ) ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Visitors', 'tilawah' ); ?></dt><dd data-live="today.visitors"><?php echo esc_html( number_format_i18n( $tw_live['today']['visitors'] ) ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Plays', 'tilawah' ); ?></dt><dd data-live="today.plays"><?php echo esc_html( number_format_i18n( $tw_live['today']['plays'] ) ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Listening min', 'tilawah' ); ?></dt><dd data-live="today.minutes"><?php echo esc_html( number_format_i18n( $tw_live['today']['minutes'] ) ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Logins', 'tilawah' ); ?></dt><dd data-live="today.logins"><?php echo esc_html( number_format_i18n( $tw_live['today']['logins'] ) ); ?></dd></div>
				<div><dt><?php esc_html_e( 'New accounts', 'tilawah' ); ?></dt><dd data-live="today.regs"><?php echo esc_html( number_format_i18n( $tw_live['today']['regs'] ) ); ?></dd></div>
			</dl>
		</div>
		<div class="tw-live-people">
			<h3><?php esc_html_e( 'Who is where', 'tilawah' ); ?></h3>
			<ul class="tw-feed" data-live-list="people">
				<?php if ( ! $tw_live['people'] ) : ?>
					<li class="tw-empty"><?php esc_html_e( 'Nobody is in the app right now.', 'tilawah' ); ?></li>
				<?php endif; ?>
				<?php foreach ( $tw_live['people'] as $tw_p ) : ?>
					<li><span class="tw-feed-what"><?php echo esc_html( $tw_p['who'] ); ?> · <?php echo esc_html( $tw_p['where'] ); ?></span><span class="tw-sub"><?php echo esc_html( trim( $tw_p['place'] . ' · ' . $tw_p['dev'] . ' · ' . $tw_p['mins'] . ' ' . __( 'min in app', 'tilawah' ), ' ·' ) ); ?></span></li>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>
</section>
