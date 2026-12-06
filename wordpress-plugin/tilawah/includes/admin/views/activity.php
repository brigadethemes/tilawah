<?php
/**
 * Activity monitoring.
 *
 * @package Tilawah
 */

use Tilawah\Admin\Activity_Table;
use Tilawah\Admin\Admin;
use Tilawah\Admin\Export;

defined( 'ABSPATH' ) || exit;

$tw_table = new Activity_Table();
$tw_table->prepare_items();
$tw_f    = Activity_Table::filters();
$tw_user = $tw_f['user_id'] ? get_userdata( $tw_f['user_id'] ) : null;
?>
<div class="tw-toolbar">
	<h2><?php esc_html_e( 'Activity', 'tilawah' ); ?></h2>
	<?php Export::button( 'activity', array_merge( $tw_f, array( 's' => $tw_f['search'] ) ), __( 'Export (CSV)', 'tilawah' ) ); ?>
</div>
<p class="tw-sub"><?php esc_html_e( 'Sign-ins, registrations, app opens and surahs played by signed-in listeners. Times are shown in the site\'s time zone.', 'tilawah' ); ?></p>
<?php if ( $tw_user ) : ?>
	<p class="tw-chip">
		<?php
		/* translators: %s: user name. */
		echo esc_html( sprintf( __( 'Showing activity for %s', 'tilawah' ), $tw_user->display_name ) );
		?>
		<a href="<?php echo esc_url( remove_query_arg( 'user_id' ) ); ?>" aria-label="<?php esc_attr_e( 'Show everyone', 'tilawah' ); ?>">×</a>
	</p>
<?php endif; ?>
<form method="get">
	<input type="hidden" name="page" value="tilawah-activity">
	<?php if ( $tw_f['user_id'] ) : ?>
		<input type="hidden" name="user_id" value="<?php echo (int) $tw_f['user_id']; ?>">
	<?php endif; ?>
	<?php
	$tw_table->search_box( __( 'Search by user', 'tilawah' ), 'tw-act-search' );
	$tw_table->display();
	?>
</form>
