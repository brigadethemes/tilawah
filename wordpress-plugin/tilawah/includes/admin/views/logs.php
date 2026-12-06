<?php
/**
 * Logs.
 *
 * @package Tilawah
 */

use Tilawah\Admin\Admin;
use Tilawah\Admin\Export;
use Tilawah\Admin\Logs_Table;
use Tilawah\Settings;

defined( 'ABSPATH' ) || exit;

$tw_table = new Logs_Table();
$tw_table->prepare_items();
$tw_f     = Logs_Table::filters();
$tw_names = Logs_Table::channels();
?>
<div class="tw-toolbar">
	<h2><?php esc_html_e( 'Logs', 'tilawah' ); ?></h2>
	<span>
		<?php
		Export::button( 'logs', array( 'channel' => $tw_f['channel'] ), __( 'Export (CSV)', 'tilawah' ) );
		Admin::action_button(
			'logs_clear',
			array( 'channel' => $tw_f['channel'] ),
			$tw_f['channel'] ? sprintf( /* translators: %s: log type. */ __( 'Clear %s', 'tilawah' ), $tw_names[ $tw_f['channel'] ] ) : __( 'Clear all logs', 'tilawah' ),
			__( 'Delete these log entries? This can\'t be undone. The deletion itself is recorded.', 'tilawah' ),
			'button button-link-delete'
		);
		?>
	</span>
</div>
<p class="tw-sub">
	<?php
	/* translators: %d: days. */
	echo esc_html( sprintf( __( 'Admin actions, security events, errors and maintenance. Entries are kept for %d days. Passwords, tokens and support details are never logged.', 'tilawah' ), Settings::get( 'log_retention_days' ) ) );
	?>
</p>
<?php $tw_table->views(); ?>
<form method="get">
	<input type="hidden" name="page" value="tilawah-logs">
	<?php if ( $tw_f['channel'] ) : ?>
		<input type="hidden" name="channel" value="<?php echo esc_attr( $tw_f['channel'] ); ?>">
	<?php endif; ?>
	<?php
	$tw_table->search_box( __( 'Search messages', 'tilawah' ), 'tw-log-search' );
	$tw_table->display();
	?>
</form>
