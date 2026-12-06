<?php
/**
 * System information and maintenance tools.
 *
 * @package Tilawah
 */

use Tilawah\Admin\Admin;
use Tilawah\Admin\System;

defined( 'ABSPATH' ) || exit;

$tw_env    = System::environment();
$tw_tables = System::tables();
$tw_api    = get_transient( 'tilawah_api_check' );
$tw_issues = count(
	array_filter(
		$tw_env,
		static function ( $r ) {
			return ! $r[1];
		}
	)
) + count(
	array_filter(
		$tw_tables,
		static function ( $t ) {
			return ! $t['exists'];
		}
	)
);
?>
<div class="tw-toolbar">
	<h2><?php esc_html_e( 'System', 'tilawah' ); ?></h2>
	<span class="tw-badge <?php echo $tw_issues ? 'tw-inactive' : 'tw-active'; ?>">
		<?php
		echo esc_html(
			$tw_issues
				/* translators: %d: number of issues. */
				? sprintf( _n( '%d thing needs attention', '%d things need attention', $tw_issues, 'tilawah' ), $tw_issues )
				: __( 'Everything looks good', 'tilawah' )
		);
		?>
	</span>
</div>

<div class="tw-grid tw-grid-2">
	<section class="tw-panel" aria-labelledby="tw-env-h">
		<h3 id="tw-env-h"><?php esc_html_e( 'Status and environment', 'tilawah' ); ?></h3>
		<table class="widefat striped tw-env">
			<tbody>
			<?php foreach ( $tw_env as $tw_label => $tw_row ) : ?>
				<tr>
					<th scope="row"><?php echo esc_html( $tw_label ); ?></th>
					<td><span class="tw-dot <?php echo $tw_row[1] ? 'ok' : 'bad'; ?>" aria-hidden="true"></span><span class="screen-reader-text"><?php echo $tw_row[1] ? esc_html__( 'OK:', 'tilawah' ) : esc_html__( 'Needs attention:', 'tilawah' ); ?></span> <?php echo esc_html( $tw_row[0] ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</section>

	<div>
		<section class="tw-panel" aria-labelledby="tw-db-h">
			<h3 id="tw-db-h"><?php esc_html_e( 'Database', 'tilawah' ); ?></h3>
			<table class="widefat striped">
				<thead><tr><th scope="col"><?php esc_html_e( 'Table', 'tilawah' ); ?></th><th scope="col" class="num"><?php esc_html_e( 'Rows', 'tilawah' ); ?></th><th scope="col" class="num"><?php esc_html_e( 'Size', 'tilawah' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $tw_tables as $tw_t ) : ?>
					<tr>
						<td><span class="tw-dot <?php echo $tw_t['exists'] ? 'ok' : 'bad'; ?>" aria-hidden="true"></span> <code><?php echo esc_html( $tw_t['name'] ); ?></code><?php echo $tw_t['exists'] ? '' : ' <strong>' . esc_html__( 'missing', 'tilawah' ) . '</strong>'; ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( $tw_t['rows'] ) ); ?></td>
						<td class="num"><?php echo null === $tw_t['size'] ? '—' : esc_html( size_format( $tw_t['size'], 1 ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p class="tw-sub"><?php esc_html_e( 'Saved app data lives in user meta (tilawah_*); settings in the tilawah_settings option.', 'tilawah' ); ?></p>
			<div class="tw-actions">
				<?php
				Admin::action_button( 'tools', array( 'do' => 'optimize' ), __( 'Clean up and optimize', 'tilawah' ), __( 'Remove activity and logs older than your retention settings, and rows for deleted users, then optimize the tables?', 'tilawah' ) );
				Admin::action_button( 'tools', array( 'do' => 'repair' ), __( 'Repair', 'tilawah' ) );
				?>
			</div>
		</section>

		<section class="tw-panel" aria-labelledby="tw-api-h">
			<h3 id="tw-api-h"><?php esc_html_e( 'Quran and prayer-time services', 'tilawah' ); ?></h3>
			<p class="tw-sub"><?php esc_html_e( 'Listeners\' browsers load Quran audio, text and prayer times directly from these free services. This checks that your server can reach them too.', 'tilawah' ); ?></p>
			<?php if ( is_array( $tw_api ) ) : ?>
				<ul class="tw-checks">
					<?php
					foreach ( $tw_api as $tw_host => $tw_res ) :
						if ( '_time' === $tw_host ) {
							continue;
						}
						?>
						<li><span class="tw-dot <?php echo $tw_res[0] ? 'ok' : 'bad'; ?>" aria-hidden="true"></span> <strong><?php echo esc_html( $tw_host ); ?></strong> <span class="tw-sub"><?php echo esc_html( $tw_res[1] ); ?></span></li>
					<?php endforeach; ?>
				</ul>
				<p class="tw-sub">
					<?php
					/* translators: %s: time ago. */
					echo esc_html( sprintf( __( 'Checked %s.', 'tilawah' ), Admin::ago( $tw_api['_time'] ) ) );
					?>
				</p>
			<?php endif; ?>
			<?php Admin::action_button( 'tools', array( 'do' => 'check_apis' ), __( 'Check connections', 'tilawah' ) ); ?>
		</section>

		<section class="tw-panel" aria-labelledby="tw-tools-h">
			<h3 id="tw-tools-h"><?php esc_html_e( 'Tools', 'tilawah' ); ?></h3>
			<div class="tw-actions">
				<?php
				Admin::action_button( 'tools', array( 'do' => 'run_cron' ), __( 'Run daily maintenance now', 'tilawah' ) );
				Admin::action_button( 'tools', array( 'do' => 'flush_stats' ), __( 'Recalculate statistics', 'tilawah' ) );
				Admin::action_button( 'tools', array( 'do' => 'test_email' ), __( 'Send a test email', 'tilawah' ) );
				Admin::action_button( 'tools', array( 'do' => 'send_digest' ), __( 'Send the summary email now', 'tilawah' ) );
				$tw_page = (int) \Tilawah\Settings::get( 'app_page_id' );
				if ( ! $tw_page || 'publish' !== get_post_status( $tw_page ) ) {
					Admin::action_button( 'tools', array( 'do' => 'create_page' ), __( 'Create the app page', 'tilawah' ), '', 'button button-primary' );
				}
				?>
			</div>
		</section>
	</div>
</div>
