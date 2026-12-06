<?php
/**
 * REST API (namespace tilawah/v1).
 *
 * Routes
 *   GET    /me        Signed-in user's saved app data.
 *   POST   /me        Save app data (merged on the server).
 *   DELETE /me        Delete the signed-in user's app data.
 *   GET    /admin/stats   Overview numbers (tilawah_view_reports).
 *
 * Authentication is WordPress's cookie + X-WP-Nonce (wp_rest); every route
 * has a permission callback and responses never include other users' data.
 *
 * @package Tilawah
 */

namespace Tilawah;

defined( 'ABSPATH' ) || exit;

/**
 * REST controller.
 */
class Rest {

	const NS = 'tilawah/v1';

	/**
	 * Hook routes.
	 */
	public function register() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	/**
	 * Register routes.
	 */
	public function routes() {
		register_rest_route(
			self::NS,
			'/me',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_me' ),
					'permission_callback' => array( $this, 'can_use' ),
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'save_me' ),
					'permission_callback' => array( $this, 'can_use' ),
					'args'                => array(
						'data' => array(
							'required'          => true,
							'type'              => 'object',
							'validate_callback' => static function ( $v ) {
								return is_array( $v );
							},
						),
					),
				),
				array(
					'methods'             => \WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_me' ),
					'permission_callback' => array( $this, 'can_use' ),
				),
			)
		);

		register_rest_route(
			self::NS,
			'/admin/live',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => static function () {
					$res = rest_ensure_response( Visitors::live() );
					$res->header( 'Cache-Control', 'no-store, private' );
					return $res;
				},
				'permission_callback' => static function () {
					return current_user_can( Installer::CAP_VIEW );
				},
			)
		);

		register_rest_route(
			self::NS,
			'/admin/stats',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => static function () {
					return rest_ensure_response( Stats::overview() );
				},
				'permission_callback' => static function () {
					return current_user_can( Installer::CAP_VIEW );
				},
			)
		);
	}

	/**
	 * Signed in, not suspended, under the rate limit.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function can_use( $request ) {
		if ( ! is_user_logged_in() ) {
			return new \WP_Error( 'tilawah_signed_out', __( 'Please sign in first.', 'tilawah' ), array( 'status' => 401 ) );
		}
		$uid = get_current_user_id();
		if ( User_Data::is_suspended( $uid ) ) {
			Activity::record( $uid, 'blocked' );
			return new \WP_Error( 'tilawah_suspended', __( 'Your account is paused. Please contact the site owner.', 'tilawah' ), array( 'status' => 403 ) );
		}
		$limit = (int) Settings::get( 'rate_limit' );
		$key   = 'tilawah_rl_' . $uid . '_' . (int) floor( time() / MINUTE_IN_SECONDS ); // Fixed one-minute window.
		$hits  = (int) get_transient( $key );
		if ( $hits >= $limit ) {
			if ( $hits === $limit ) {
				Logger::log( 'security', 'warning', sprintf( 'User %d hit the sync rate limit (%d requests a minute).', $uid, $limit ), array(), $uid );
				set_transient( $key, $hits + 1, 2 * MINUTE_IN_SECONDS );
			}
			return new \WP_Error( 'tilawah_rate_limited', __( 'Too many requests. Please wait a minute.', 'tilawah' ), array( 'status' => 429 ) );
		}
		set_transient( $key, $hits + 1, 2 * MINUTE_IN_SECONDS );
		return true;
	}

	/**
	 * GET /me.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_me() {
		$uid = get_current_user_id();
		User_Data::touch( $uid );
		$data = User_Data::get( $uid );
		return $this->no_cache(
			rest_ensure_response(
				array(
					'data'    => $data ? $data : null,
					'updated' => (int) get_user_meta( $uid, User_Data::META_UPDATED, true ),
				)
			)
		);
	}

	/**
	 * POST /me.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function save_me( $request ) {
		$uid  = get_current_user_id();
		$data = $request->get_param( 'data' );
		$res  = User_Data::save( $uid, is_array( $data ) ? $data : array() );
		if ( is_wp_error( $res ) ) {
			Logger::log( 'error', 'warning', 'Sync refused: ' . $res->get_error_message(), array( 'code' => $res->get_error_code() ), $uid );
			return $res;
		}
		return $this->no_cache(
			rest_ensure_response(
				array(
					'ok'      => true,
					'updated' => time(),
				)
			)
		);
	}

	/**
	 * DELETE /me: the user removes their own synced data.
	 *
	 * @return \WP_REST_Response
	 */
	public function delete_me() {
		$uid = get_current_user_id();
		User_Data::erase( $uid );
		Activity::record( $uid, 'data_reset' );
		Logger::log( 'audit', 'notice', sprintf( 'User %d deleted their own Tilawah data.', $uid ), array(), $uid );
		return $this->no_cache( rest_ensure_response( array( 'ok' => true ) ) );
	}

	/**
	 * Mark personal responses as private and uncacheable.
	 *
	 * @param \WP_REST_Response $res Response.
	 * @return \WP_REST_Response
	 */
	private function no_cache( $res ) {
		$res->header( 'Cache-Control', 'no-store, private' );
		return $res;
	}
}
