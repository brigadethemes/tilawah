<?php
/**
 * Users list.
 *
 * @package Tilawah
 */

use Tilawah\Admin\Export;
use Tilawah\Admin\Users_Table;

defined( 'ABSPATH' ) || exit;

$tw_table = new Users_Table();
$tw_table->prepare_items();
$tw_f = Users_Table::filters();
?>
<div class="tw-toolbar">
	<h2><?php esc_html_e( 'Users', 'tilawah' ); ?></h2>
	<?php Export::button( 'users', $tw_f, __( 'Export these users (CSV)', 'tilawah' ) ); ?>
</div>
<p class="tw-sub"><?php esc_html_e( 'Everyone with an account on this site. Status comes from app use: active users opened the app recently, inactive ones haven\'t, and suspended accounts can\'t sign in or sync.', 'tilawah' ); ?></p>
<?php $tw_table->views(); ?>
<form method="get" id="tw-users-form" data-confirm-suspend="<?php esc_attr_e( 'Suspend the selected accounts? They will be signed out and won\'t be able to sign in or sync until reactivated. Administrators and your own account are skipped.', 'tilawah' ); ?>" data-confirm-reset="<?php esc_attr_e( 'Delete the saved Tilawah data (settings, history, listening stats and activity) of the selected users? Their WordPress accounts stay. This can\'t be undone.', 'tilawah' ); ?>">
	<input type="hidden" name="page" value="tilawah-users">
	<?php if ( $tw_f['status'] ) : ?>
		<input type="hidden" name="status" value="<?php echo esc_attr( $tw_f['status'] ); ?>">
	<?php endif; ?>
	<?php
	$tw_table->search_box( __( 'Search users', 'tilawah' ), 'tw-user-search' );
	$tw_table->display();
	?>
</form>
