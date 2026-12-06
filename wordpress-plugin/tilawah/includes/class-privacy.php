<?php
/**
 * Privacy: personal data exporter and eraser (Tools > Export/Erase Personal
 * Data), suggested privacy policy text, and cleanup when a user is deleted.
 *
 * @package Tilawah
 */

namespace Tilawah;

defined( 'ABSPATH' ) || exit;

/**
 * Privacy integration.
 */
class Privacy {

	const PAGE = 100;

	/**
	 * Hook.
	 */
	public function register() {
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'exporters' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'erasers' ) );
		add_action( 'admin_init', array( $this, 'policy_text' ) );
		add_action( 'deleted_user', array( $this, 'user_deleted' ) );
		if ( is_multisite() ) {
			add_action( 'wpmu_delete_user', array( $this, 'user_deleted' ) );
		}
	}

	/**
	 * Register exporter.
	 *
	 * @param array $exporters Exporters.
	 * @return array
	 */
	public function exporters( $exporters ) {
		$exporters['tilawah'] = array(
			'exporter_friendly_name' => __( 'Tilawah app data', 'tilawah' ),
			'callback'               => array( $this, 'export' ),
		);
		return $exporters;
	}

	/**
	 * Register eraser.
	 *
	 * @param array $erasers Erasers.
	 * @return array
	 */
	public function erasers( $erasers ) {
		$erasers['tilawah'] = array(
			'eraser_friendly_name' => __( 'Tilawah app data', 'tilawah' ),
			'callback'             => array( $this, 'erase' ),
		);
		return $erasers;
	}

	/**
	 * Export a user's data, paged by activity rows.
	 *
	 * @param string $email Email.
	 * @param int    $page  Page.
	 * @return array
	 */
	public function export( $email, $page = 1 ) {
		$user = get_user_by( 'email', $email );
		if ( ! $user ) {
			return array( 'data' => array(), 'done' => true );
		}
		$items = array();
		if ( 1 === (int) $page ) {
			$data = User_Data::get( $user->ID );
			$pref = array();
			foreach ( array( 'lang', 'reciter', 'goal', 'method', 'school', 'urEd', 'enEd', 'trans' ) as $k ) {
				if ( isset( $data[ $k ] ) ) {
					$pref[] = array( 'name' => $k, 'value' => (string) $data[ $k ] );
				}
			}
			if ( isset( $data['loc'] ) ) {
				$pref[] = array( 'name' => __( 'Prayer location', 'tilawah' ), 'value' => sprintf( '%s (%s, %s)', $data['loc']['name'], $data['loc']['lat'], $data['loc']['lng'] ) );
			}
			if ( isset( $data['fav'] ) ) {
				$pref[] = array( 'name' => __( 'Favourites', 'tilawah' ), 'value' => implode( ', ', array_map( 'strval', $data['fav'] ) ) );
			}
			if ( isset( $data['alarms'] ) ) {
				$pref[] = array( 'name' => __( 'Prayer alarms', 'tilawah' ), 'value' => wp_json_encode( $data['alarms'] ) );
			}
			$pref[] = array( 'name' => __( 'Status', 'tilawah' ), 'value' => User_Data::status_of( $user->ID ) );
			$seen   = (int) get_user_meta( $user->ID, User_Data::META_SEEN, true );
			if ( $seen ) {
				$pref[] = array( 'name' => __( 'Last seen', 'tilawah' ), 'value' => gmdate( 'c', $seen ) );
			}
			$items[] = array(
				'group_id'    => 'tilawah',
				'group_label' => __( 'Tilawah settings', 'tilawah' ),
				'item_id'     => 'tilawah-settings-' . $user->ID,
				'data'        => $pref,
			);
			if ( ! empty( $data['history'] ) ) {
				foreach ( $data['history'] as $i => $h ) {
					$items[] = array(
						'group_id'    => 'tilawah-history',
						'group_label' => __( 'Tilawah listening history', 'tilawah' ),
						'item_id'     => 'tilawah-history-' . $i,
						'data'        => array(
							array( 'name' => __( 'Surah', 'tilawah' ), 'value' => Activity::surah_name( $h['s'] ) ),
							array( 'name' => __( 'Ayah', 'tilawah' ), 'value' => (string) ( $h['a'] + 1 ) ),
							array( 'name' => __( 'Reciter', 'tilawah' ), 'value' => $h['r'] ),
							array( 'name' => __( 'Time', 'tilawah' ), 'value' => gmdate( 'c', (int) ( $h['at'] / 1000 ) ) ),
						),
					);
				}
			}
			if ( ! empty( $data['stats'] ) ) {
				$rows = array();
				foreach ( $data['stats'] as $day => $secs ) {
					$rows[] = array( 'name' => $day, 'value' => sprintf( '%d min', round( $secs / 60 ) ) );
				}
				$items[] = array(
					'group_id'    => 'tilawah',
					'group_label' => __( 'Tilawah settings', 'tilawah' ),
					'item_id'     => 'tilawah-minutes-' . $user->ID,
					'data'        => $rows,
				);
			}
		}
		if ( 1 === (int) $page ) {
			$visits = Visitors::visits( array( 'user_id' => $user->ID, 'per_page' => 500, 'order' => 'asc' ) );
			foreach ( $visits['rows'] as $v ) {
				$items[] = array(
					'group_id'    => 'tilawah-visits',
					'group_label' => __( 'Tilawah visits', 'tilawah' ),
					'item_id'     => 'tilawah-visit-' . $v['id'],
					'data'        => array(
						array( 'name' => __( 'Started (UTC)', 'tilawah' ), 'value' => $v['started_at'] ),
						array( 'name' => __( 'IP address', 'tilawah' ), 'value' => $v['ip'] ),
						array( 'name' => __( 'Location', 'tilawah' ), 'value' => trim( $v['city'] . ', ' . $v['region'] . ', ' . $v['country_name'], ', ' ) ),
						array( 'name' => __( 'Device', 'tilawah' ), 'value' => $v['device'] . ' · ' . $v['browser'] . ' · ' . $v['os'] ),
						array( 'name' => __( 'Came from', 'tilawah' ), 'value' => $v['referrer'] ? $v['referrer'] : $v['source'] ),
						array( 'name' => __( 'Sections opened', 'tilawah' ), 'value' => (string) $v['pages'] ),
					),
				);
			}
		}
		$res = Activity::query(
			array(
				'user_id'  => $user->ID,
				'per_page' => self::PAGE,
				'page'     => $page,
				'order'    => 'asc',
			)
		);
		$labels = Activity::events();
		foreach ( $res['rows'] as $r ) {
			$items[] = array(
				'group_id'    => 'tilawah-activity',
				'group_label' => __( 'Tilawah activity', 'tilawah' ),
				'item_id'     => 'tilawah-activity-' . $r['id'],
				'data'        => array(
					array( 'name' => __( 'Event', 'tilawah' ), 'value' => isset( $labels[ $r['event'] ] ) ? $labels[ $r['event'] ] : $r['event'] ),
					array( 'name' => __( 'Surah', 'tilawah' ), 'value' => $r['surah'] ? Activity::surah_name( $r['surah'] ) : '' ),
					array( 'name' => __( 'Time (UTC)', 'tilawah' ), 'value' => $r['created_at'] ),
				),
			);
		}
		return array(
			'data' => $items,
			'done' => ( (int) $page * self::PAGE ) >= $res['total'],
		);
	}

	/**
	 * Erase a user's data.
	 *
	 * @param string $email Email.
	 * @param int    $page  Page.
	 * @return array
	 */
	public function erase( $email, $page = 1 ) {
		$user = get_user_by( 'email', $email );
		if ( ! $user ) {
			return array( 'items_removed' => false, 'items_retained' => false, 'messages' => array(), 'done' => true );
		}
		$had = (bool) get_user_meta( $user->ID, User_Data::META_DATA, true );
		User_Data::erase( $user->ID );
		Visitors::delete_for_user( $user->ID );
		Logger::log( 'audit', 'notice', sprintf( 'Personal data erasure removed Tilawah data for user %d.', $user->ID ) );
		return array(
			'items_removed'  => $had,
			'items_retained' => User_Data::is_suspended( $user->ID ),
			'messages'       => User_Data::is_suspended( $user->ID ) ? array( __( 'The account suspension flag was kept so the account stays paused.', 'tilawah' ) ) : array(),
			'done'           => true,
		);
	}

	/**
	 * Suggested privacy policy text.
	 */
	public function policy_text() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$text  = '<p>' . esc_html__( 'When you sign in to the Tilawah app on this site, your app settings (language, reciter, translation, prayer location and calculation method, prayer alarms, daily goal, favourites, tasbih count), your listening history and your daily listening minutes are saved to your account so they follow you across devices.', 'tilawah' ) . '</p>';
		$text .= '<p>' . esc_html__( 'We also record when you sign in, open the app and listen to a surah, to show you your history and to help us understand how the app is used. Failed sign-in attempts are logged with a shortened IP address to protect accounts.', 'tilawah' ) . '</p>';
		$text .= '<p>' . esc_html__( 'To understand how the app is used and where our visitors come from, we record each visit to the app: the sections you open and how long you spend in them, the buttons you use, the address of the page that sent you here, your browser, device and language, and your IP address and approximate location (country and city). Location is worked out from the IP address by the free service freeipapi.com, or by our hosting network. Visitors who are not signed in are counted with a random identifier kept in their browser; no tracking cookies are used. This data is kept for the period set by the site owner and is included when you ask for a copy or deletion of your personal data.', 'tilawah' ) . '</p>';
		$text .= '<p>' . esc_html__( 'Quran text, translations and audio are loaded from api.alquran.cloud, and prayer times and Hijri dates from api.aladhan.com. Your prayer location (latitude and longitude) is sent to api.aladhan.com to calculate prayer times. Fonts are loaded from Google Fonts.', 'tilawah' ) . '</p>';
		wp_add_privacy_policy_content( 'Tilawah', wp_kses_post( $text ) );
	}

	/**
	 * Remove rows when a user account is deleted (meta is removed by WordPress).
	 *
	 * @param int $user_id User.
	 */
	public function user_deleted( $user_id ) {
		Activity::delete_for_user( $user_id );
		Visitors::delete_for_user( $user_id );
	}
}
