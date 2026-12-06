<?php
/**
 * Date range picker. Expects $tw_r from Admin::range() and uses the current page slug.
 *
 * @package Tilawah
 */

use Tilawah\Admin\Admin;

defined( 'ABSPATH' ) || exit;

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only.
$tw_page = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : 'tilawah-analytics';
?>
<form method="get" class="tw-range" aria-label="<?php esc_attr_e( 'Date range', 'tilawah' ); ?>">
	<input type="hidden" name="page" value="<?php echo esc_attr( $tw_page ); ?>">
	<div class="tw-seg" role="group" aria-label="<?php esc_attr_e( 'Quick ranges', 'tilawah' ); ?>">
		<?php foreach ( array( 7, 30, 90, 365 ) as $tw_d ) : ?>
			<a class="button<?php echo (string) $tw_d === $tw_r['preset'] ? ' button-primary' : ''; ?>" href="<?php echo esc_url( Admin::url( $tw_page, array( 'range' => $tw_d ) ) ); ?>"<?php echo (string) $tw_d === $tw_r['preset'] ? ' aria-current="true"' : ''; ?>>
				<?php
				/* translators: %d: days. */
				echo esc_html( 365 === $tw_d ? __( '1 year', 'tilawah' ) : sprintf( __( '%d days', 'tilawah' ), $tw_d ) );
				?>
			</a>
		<?php endforeach; ?>
	</div>
	<input type="hidden" name="range" value="custom">
	<label for="tw-r-from" class="screen-reader-text"><?php esc_html_e( 'From', 'tilawah' ); ?></label>
	<input type="date" id="tw-r-from" name="from" value="<?php echo esc_attr( $tw_r['from'] ); ?>" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>">
	<label for="tw-r-to" class="screen-reader-text"><?php esc_html_e( 'To', 'tilawah' ); ?></label>
	<input type="date" id="tw-r-to" name="to" value="<?php echo esc_attr( $tw_r['to'] ); ?>" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>">
	<button class="button" type="submit"><?php esc_html_e( 'Apply', 'tilawah' ); ?></button>
</form>
