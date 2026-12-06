<?php
/**
 * Notifications.
 *
 * @package Tilawah
 */

use Tilawah\Admin\Admin;
use Tilawah\Installer;
use Tilawah\Notifications;

defined( 'ABSPATH' ) || exit;

$tw_all = Notifications::all();
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter.
$tw_show = isset( $_GET['show'] ) && in_array( $_GET['show'], array( 'unread', 'user', 'security', 'system' ), true ) ? sanitize_key( $_GET['show'] ) : '';
$tw_list = array_filter(
	$tw_all,
	static function ( $n ) use ( $tw_show ) {
		if ( 'unread' === $tw_show ) {
			return empty( $n['read'] );
		}
		return '' === $tw_show || $n['type'] === $tw_show;
	}
);
$tw_types = array(
	''         => __( 'All', 'tilawah' ),
	'unread'   => __( 'Unread', 'tilawah' ),
	'user'     => __( 'Users', 'tilawah' ),
	'security' => __( 'Security', 'tilawah' ),
	'system'   => __( 'System', 'tilawah' ),
);
$tw_icons = array(
	'user'     => 'dashicons-admin-users',
	'security' => 'dashicons-shield',
	'system'   => 'dashicons-admin-tools',
);
?>
<div class="tw-toolbar">
	<h2><?php esc_html_e( 'Notifications', 'tilawah' ); ?></h2>
	<?php if ( Notifications::unread() ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="tw-inline-form">
			<?php wp_nonce_field( 'tilawah_notices' ); ?>
			<input type="hidden" name="action" value="tilawah_notices"><input type="hidden" name="do" value="read"><input type="hidden" name="all" value="1">
			<button class="button"><?php esc_html_e( 'Mark all as read', 'tilawah' ); ?></button>
		</form>
	<?php endif; ?>
</div>
<p class="tw-sub"><?php esc_html_e( 'New accounts, security warnings and system alerts. Email alerts can be switched on in Settings.', 'tilawah' ); ?></p>
<ul class="subsubsub">
	<?php
	$tw_i = 0;
	foreach ( $tw_types as $tw_k => $tw_label ) :
		$tw_count = count(
			array_filter(
				$tw_all,
				static function ( $n ) use ( $tw_k ) {
					return 'unread' === $tw_k ? empty( $n['read'] ) : ( '' === $tw_k || $n['type'] === $tw_k );
				}
			)
		);
		?>
		<li><?php echo $tw_i++ ? ' | ' : ''; ?><a href="<?php echo esc_url( Admin::url( 'tilawah-notifications', $tw_k ? array( 'show' => $tw_k ) : array() ) ); ?>"<?php echo $tw_show === $tw_k ? ' class="current" aria-current="page"' : ''; ?>><?php echo esc_html( $tw_label ); ?> <span class="count">(<?php echo esc_html( number_format_i18n( $tw_count ) ); ?>)</span></a></li>
	<?php endforeach; ?>
</ul>
<br class="clear">

<?php if ( ! $tw_list ) : ?>
	<div class="tw-panel tw-empty-state">
		<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
		<p><?php esc_html_e( 'No notifications here.', 'tilawah' ); ?></p>
	</div>
<?php else : ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="tw-notes-form" data-confirm-delete="<?php esc_attr_e( 'Delete the selected notifications?', 'tilawah' ); ?>">
		<?php wp_nonce_field( 'tilawah_notices' ); ?>
		<input type="hidden" name="action" value="tilawah_notices">
		<div class="tablenav top">
			<div class="alignleft actions">
				<label class="screen-reader-text" for="tw-notes-do"><?php esc_html_e( 'Action', 'tilawah' ); ?></label>
				<select name="do" id="tw-notes-do">
					<option value="read"><?php esc_html_e( 'Mark as read', 'tilawah' ); ?></option>
					<option value="unread"><?php esc_html_e( 'Mark as unread', 'tilawah' ); ?></option>
					<?php if ( current_user_can( Installer::CAP_MANAGE ) ) : ?>
						<option value="delete"><?php esc_html_e( 'Delete', 'tilawah' ); ?></option>
					<?php endif; ?>
				</select>
				<button class="button" type="submit"><?php esc_html_e( 'Apply', 'tilawah' ); ?></button>
			</div>
		</div>
		<table class="widefat tw-notes">
			<thead>
				<tr>
					<td class="check-column"><label class="screen-reader-text" for="tw-notes-all"><?php esc_html_e( 'Select all', 'tilawah' ); ?></label><input type="checkbox" id="tw-notes-all" data-check-all="ids[]"></td>
					<th scope="col"><?php esc_html_e( 'Notification', 'tilawah' ); ?></th>
					<th scope="col"><?php esc_html_e( 'When', 'tilawah' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $tw_list as $tw_n ) : ?>
					<tr class="<?php echo empty( $tw_n['read'] ) ? 'tw-unread' : ''; ?> tw-note-<?php echo esc_attr( $tw_n['level'] ); ?>">
						<th scope="row" class="check-column"><label class="screen-reader-text" for="tw-n-<?php echo esc_attr( $tw_n['id'] ); ?>"><?php esc_html_e( 'Select', 'tilawah' ); ?></label><input type="checkbox" id="tw-n-<?php echo esc_attr( $tw_n['id'] ); ?>" name="ids[]" value="<?php echo esc_attr( $tw_n['id'] ); ?>"></th>
						<td>
							<span class="dashicons <?php echo esc_attr( $tw_icons[ $tw_n['type'] ] ?? 'dashicons-info' ); ?>" aria-hidden="true"></span>
							<strong><?php echo esc_html( $tw_n['title'] ); ?></strong>
							<?php if ( $tw_n['count'] > 1 ) : ?>
								<span class="tw-count" title="<?php esc_attr_e( 'Times this happened', 'tilawah' ); ?>">×<?php echo (int) $tw_n['count']; ?></span>
							<?php endif; ?>
							<?php if ( empty( $tw_n['read'] ) ) : ?>
								<span class="screen-reader-text"><?php esc_html_e( '(unread)', 'tilawah' ); ?></span>
							<?php endif; ?>
							<?php if ( $tw_n['message'] ) : ?>
								<br><span class="tw-sub"><?php echo esc_html( $tw_n['message'] ); ?></span>
							<?php endif; ?>
							<?php if ( ! empty( $tw_n['data']['user_id'] ) ) : ?>
								<br><a href="<?php echo esc_url( Admin::url( 'tilawah-users', array( 'user' => $tw_n['data']['user_id'] ) ) ); ?>"><?php esc_html_e( 'View user', 'tilawah' ); ?></a>
							<?php endif; ?>
						</td>
						<td><time datetime="<?php echo esc_attr( gmdate( 'c', $tw_n['time'] ) ); ?>" title="<?php echo esc_attr( wp_date( 'Y-m-d H:i', $tw_n['time'] ) ); ?>"><?php echo esc_html( Admin::ago( $tw_n['time'] ) ); ?></time></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</form>
<?php endif; ?>
