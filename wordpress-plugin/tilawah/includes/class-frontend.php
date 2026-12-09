<?php
/**
 * Front end: serves the full-screen app and the [tilawah] shortcode.
 *
 * The app is the same single-page app as the standalone web version (app/),
 * rendered on its own page without the theme so its design and scripts never
 * clash with the theme or other plugins. Pages embed it with [tilawah].
 *
 * @package Tilawah
 */

namespace Tilawah;

defined( 'ABSPATH' ) || exit;

/**
 * Front end.
 */
class Frontend {

	/**
	 * Hook everything.
	 */
	public function register() {
		add_filter( 'query_vars', array( $this, 'query_vars' ) );
		add_action( 'template_redirect', array( $this, 'maybe_render_app' ), 1 );
		add_shortcode( 'tilawah', array( $this, 'shortcode' ) );
		add_filter( 'display_post_states', array( $this, 'post_state' ), 10, 2 );
		add_action( 'wp_ajax_tilawah_session', array( $this, 'session' ) );
		add_action( 'wp_ajax_nopriv_tilawah_session', array( $this, 'session' ) );
		// Bring people back to the app after they sign in from it, whatever login method
		// or login plugin they use (password, passkey, emailed link, social login).
		add_filter( 'login_redirect', array( $this, 'login_redirect' ), 9999, 3 );
		add_action( 'admin_init', array( $this, 'return_to_app' ), 1 );
		add_action( 'template_redirect', array( $this, 'return_to_app' ), 0 );
	}

	/**
	 * Public query vars.
	 *
	 * @param array $vars Vars.
	 * @return array
	 */
	public function query_vars( $vars ) {
		$vars[] = 'tilawah_app';
		$vars[] = 'tilawah_sw';
		$vars[] = 'tilawah_manifest';
		return $vars;
	}

	/**
	 * URL of the app.
	 *
	 * @return string
	 */
	public static function app_url() {
		$id = (int) Settings::get( 'app_page_id' );
		if ( $id && 'publish' === get_post_status( $id ) ) {
			return get_permalink( $id );
		}
		return add_query_arg( 'tilawah_app', '1', home_url( '/' ) );
	}

	/**
	 * Label the app page in the Pages list.
	 *
	 * @param array    $states States.
	 * @param \WP_Post $post   Post.
	 * @return array
	 */
	public function post_state( $states, $post ) {
		if ( (int) Settings::get( 'app_page_id' ) === (int) $post->ID ) {
			$states['tilawah'] = __( 'Tilawah app', 'tilawah' );
		}
		return $states;
	}

	/**
	 * Render the app when the app page or ?tilawah_app=1 is requested.
	 */
	public function maybe_render_app() {
		$page = (int) Settings::get( 'app_page_id' );
		if ( ! get_query_var( 'tilawah_app' ) && ! ( $page && is_page( $page ) ) ) {
			return;
		}
		// Serve the app only on the site's own address (scheme + host). On another
		// address (www vs non-www, http vs https) the login cookie isn't sent, so a
		// signed-in person would look signed out. WordPress normally redirects these
		// later in this hook; the app is rendered earlier, so redirect here.
		$home   = wp_parse_url( home_url() );
		$host   = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) ) : '';
		$want   = strtolower( $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' ) );
		$scheme = is_ssl() ? 'https' : 'http';
		if ( $host && 'GET' === ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) && ( $host !== $want || $scheme !== $home['scheme'] ) ) {
			$uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- path only, sent to wp_safe_redirect.
			wp_safe_redirect( $home['scheme'] . '://' . $want . '/' . ltrim( $uri, '/' ), 301 );
			exit;
		}
		if ( ! file_exists( TILAWAH_DIR . 'app/index.html' ) ) {
			wp_die( esc_html__( 'The Tilawah app files are missing. Please reinstall the plugin.', 'tilawah' ), '', array( 'response' => 500 ) );
		}
		// Never cache the app page: it carries the visitor's sign-in state and REST nonce,
		// and a cached signed-out copy would keep asking people who just logged in to sign in.
		nocache_headers();
		header( 'X-LiteSpeed-Cache-Control: no-cache' ); // LiteSpeed server cache.
		header( 'CDN-Cache-Control: no-store' );        // Cloudflare and other CDNs.
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // Page-cache plugins (WP Super Cache, W3TC, LiteSpeed…).
		}
		header( 'Content-Type: text/html; charset=utf-8' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		echo $this->app_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from the bundled template; dynamic values escaped in app_html().
		exit;
	}

	/**
	 * Keep the app as the destination when the login form was asked to return to it,
	 * even if another plugin changed the redirect.
	 *
	 * @param string           $to        Redirect chosen so far.
	 * @param string           $requested Requested redirect_to.
	 * @param \WP_User|\WP_Error $user      User.
	 * @return string
	 */
	public function login_redirect( $to, $requested, $user ) {
		if ( $user instanceof \WP_User && $requested && self::is_app_url( $requested ) ) {
			return $requested;
		}
		return $to;
	}

	/**
	 * After signing in from the app (it sets a short-lived "tilawah_return" cookie when
	 * the Sign in button is pressed), send the person back to the app from wherever the
	 * login landed them: the profile page, the dashboard or the home page.
	 */
	public function return_to_app() {
		if ( empty( $_COOKIE['tilawah_return'] ) || ! is_user_logged_in() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		if ( 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) {
			return;
		}
		setcookie( 'tilawah_return', '', time() - 3600, '/', '', is_ssl(), false ); // Same path the app set it on.
		unset( $_COOKIE['tilawah_return'] );
		if ( ! is_admin() && self::is_app_request() ) {
			return; // Already on the app.
		}
		wp_safe_redirect( self::app_url() );
		exit;
	}

	/**
	 * Is this URL the app (its page or the fallback address)?
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	public static function is_app_url( $url ) {
		$app = wp_parse_url( self::app_url() );
		$u   = wp_parse_url( $url );
		if ( empty( $u['host'] ) || empty( $app['host'] ) || strtolower( $u['host'] ) !== strtolower( $app['host'] ) ) {
			return false;
		}
		if ( false !== strpos( (string) ( $u['query'] ?? '' ), 'tilawah_app=' ) ) {
			return true;
		}
		return untrailingslashit( $u['path'] ?? '/' ) === untrailingslashit( $app['path'] ?? '/' ) && ! empty( $app['path'] ) && '/' !== $app['path'];
	}

	/**
	 * Is the current front-end request for the app?
	 *
	 * @return bool
	 */
	private static function is_app_request() {
		$page = (int) Settings::get( 'app_page_id' );
		return (bool) ( get_query_var( 'tilawah_app' ) || ( $page && is_page( $page ) ) );
	}

	/**
	 * Who is signed in, asked by the app on every load (admin-ajax is never page-cached,
	 * so this works even when a host or CDN serves a cached copy of the app page).
	 * Returns only the current visitor's own name, avatar and a REST nonce.
	 */
	public function session() {
		nocache_headers();
		header( 'X-LiteSpeed-Cache-Control: no-cache' );
		if ( ! is_user_logged_in() ) {
			wp_send_json( array( 'user' => null ) );
		}
		$u = wp_get_current_user();
		wp_send_json(
			array(
				'user'   => array(
					'uid'         => (int) $u->ID,
					'displayName' => $u->display_name,
					'photoURL'    => get_avatar_url( $u->ID, array( 'size' => 72 ) ),
				),
				'nonce'  => wp_create_nonce( 'wp_rest' ),
				'logout' => html_entity_decode( wp_logout_url( self::app_url() ), ENT_QUOTES ),
			)
		);
	}

	/**
	 * Config passed to the app.
	 *
	 * @return array
	 */
	public function app_config() {
		$s    = Settings::all();
		$url  = self::app_url();
		$path = wp_parse_url( $url, PHP_URL_PATH );
		$cfg  = array(
			'rest'      => esc_url_raw( rest_url( Rest::NS . '/' ) ),
			'nonce'     => '',
			'user'      => null,
			'login'     => wp_login_url(),
			'logout'    => '',
			'sw'        => $s['enable_pwa'] && is_ssl() ? add_query_arg( 'tilawah_sw', '1', home_url( '/' ) ) : '',
			'scope'     => $path ? trailingslashit( $path ) : '/',
			'session'   => admin_url( 'admin-ajax.php?action=tilawah_session' ),
			'signLabel' => $s['sign_label'],
			'signNote'  => $s['sign_note'],
			'track'     => $s['track_visitors'] && ( is_user_logged_in() || $s['track_guests'] ) ? esc_url_raw( rest_url( Rest::NS . '/track' ) ) : '',
		);
		if ( is_user_logged_in() ) {
			$u             = wp_get_current_user();
			$cfg['nonce']  = wp_create_nonce( 'wp_rest' );
			$cfg['logout'] = html_entity_decode( wp_logout_url( $url ), ENT_QUOTES ); // wp_logout_url() returns an HTML-escaped URL.
			$cfg['user']   = array(
				'uid'         => (int) $u->ID,
				'displayName' => $u->display_name,
				'photoURL'    => get_avatar_url( $u->ID, array( 'size' => 72 ) ),
			);
		}
		return $cfg;
	}

	/**
	 * Build the app page from the bundled index.html.
	 *
	 * @return string
	 */
	public function app_html() {
		$s    = Settings::all();
		$base = TILAWAH_URL . 'app/';
		$ver  = rawurlencode( TILAWAH_VERSION );
		$html = (string) file_get_contents( TILAWAH_DIR . 'app/index.html' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local bundled file.

		// Firebase is not used inside WordPress: accounts are WordPress accounts.
		$html = preg_replace( '#<!--\s*Firebase.*?-->\s*#s', '', $html );
		$html = preg_replace( '#<script src="https://www\.gstatic\.com/firebasejs/[^"]+"></script>\s*#', '', $html );

		// Put the app's own stylesheets inside the page. Shared hosts often refuse some of
		// several simultaneous requests (CloudLinux "508 Resource Limit Reached"); a refused
		// stylesheet leaves the page unstyled on first visits. Inline, it can't go missing.
		$html = preg_replace_callback(
			'#<link rel="stylesheet" href="(css/[a-z0-9\-]+\.css)">#',
			static function ( $m ) {
				$file = TILAWAH_DIR . 'app/' . $m[1];
				$css  = is_readable( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local bundled file.
				return '' === $css ? $m[0] : '<style id="tw-' . esc_attr( basename( $m[1], '.css' ) ) . '">' . str_ireplace( '</style', '<\/style', $css ) . '</style>';
			},
			$html
		);

		// The app's own scripts, in the order index.html lists them (data.js first, app.js last).
		$app_js = array();
		if ( preg_match_all( '#<script src="(js/[a-z0-9\-/]+\.js)"></script>#', $html, $found ) ) {
			$app_js = $found[1];
		}

		// Point relative asset URLs at the plugin folder.
		$html = preg_replace_callback(
			'#(href|src)="((?:css|js|icons)/[^"?]+)"#',
			static function ( $m ) use ( $base, $ver ) {
				return $m[1] . '="' . esc_url( $base . $m[2] . '?ver=' . $ver ) . '"';
			},
			$html
		);
		$manifest = $s['enable_pwa'] ? '<link rel="manifest" href="' . esc_url( add_query_arg( 'tilawah_manifest', '1', home_url( '/' ) ) ) . '">' : '';
		$html     = str_replace( '<link rel="manifest" href="manifest.webmanifest">', $manifest, $html );

		$title = esc_html( $s['app_title'] );
		$html  = preg_replace( '#<title>.*?</title>#s', '<title>' . $title . ' · ' . esc_html( get_bloginfo( 'name' ) ) . '</title>', $html, 1 );

		// Site settings for the app (before app.js runs).
		$cfg     = $this->app_config();
		$support = array();
		foreach ( (array) $s['support_rows'] as $row ) {
			$support[] = array( (string) $row[0], (string) $row[1] );
		}
		$overrides = array(
			'appName' => $s['app_title'],
			'methods' => array( array( 1, 'Karachi (Univ. of Islamic Sciences)' ), array( 3, 'Muslim World League' ), array( 4, 'Umm al-Qura, Makkah' ) ),
		);
		if ( $support ) {
			$overrides['support'] = $support;
		}
		if ( '' !== $s['whatsapp'] ) {
			$overrides['supportWhatsApp'] = $s['whatsapp'];
		}
		$defaults = array(
			'lang'    => $s['default_lang'],
			'reciter' => $s['default_reciter'],
			'loc'     => array(
				'name' => $s['city_name'],
				'lat'  => (float) $s['city_lat'],
				'lng'  => (float) $s['city_lng'],
			),
			'method'  => (int) $s['method'],
			'school'  => (int) $s['school'],
		);
		$sync_keys = User_Data::KEYS;
		$flags     = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;

		$boot  = '<script>';
		$boot .= 'window.TILAWAH_WP=' . wp_json_encode( $cfg, $flags ) . ';';
		$boot .= 'Object.assign(window.CONFIG||{},' . wp_json_encode( $overrides, $flags ) . ');';
		// Keep one person's synced data from leaking to the next person on a shared device
		// (sign-outs are confirmed by app.js through the session check),
		// then seed the site's defaults for first-time visitors.
		$boot .= '(function(){try{var ls=localStorage,u=String(TILAWAH_WP.user?TILAWAH_WP.user.uid:0),p=ls.getItem("tw_wpuid"),k=' . wp_json_encode( $sync_keys ) . ';'
			. 'if(u!=="0"){if(p!==null&&p!=="0"&&p!==u){k.forEach(function(x){ls.removeItem("tw_"+x);});}ls.setItem("tw_wpuid",u);}'
			. 'var d=' . wp_json_encode( $defaults, $flags ) . ';Object.keys(d).forEach(function(x){if(ls.getItem("tw_"+x)===null)ls.setItem("tw_"+x,JSON.stringify(d[x]));});}catch(e){}})();';
		$boot .= '</script>';
		if ( ! $s['banner_enabled'] ) {
			$boot .= '<style>#banner{display:none!important}</style>';
		}

		// Load the scripts one after another and retry any the server refuses (see the
		// note on stylesheets above), instead of several parallel <script> tags.
		// The app's own scripts, in the order index.html lists them (data.js first, app.js last).
		$scripts = array();
		foreach ( $app_js as $src ) {
			$scripts[] = $base . $src . '?ver=' . $ver;
		}
		if ( ! $scripts ) {
			$scripts = array( $base . 'js/data.js?ver=' . $ver, $base . 'js/app.js?ver=' . $ver );
		}
		if ( $cfg['track'] ) {
			$scripts[] = TILAWAH_URL . 'assets/app/track.js?ver=' . $ver;
		}
		$loader  = '<script>(function(){var q=' . wp_json_encode( array_map( 'esc_url_raw', $scripts ), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . ',o=' . wp_json_encode( $overrides, $flags ) . ';';
		$loader .= 'function load(i,n){if(i>=q.length)return;var s=document.createElement("script");s.src=q[i];s.async=false;'
			. 's.onload=function(){if(i===0&&window.CONFIG){Object.assign(window.CONFIG,o);}load(i+1,0);};'
			. 's.onerror=function(){s.remove();if(n<6){setTimeout(function(){load(i,n+1);},700*(n+1));}else{var e=document.createElement("p");e.style.cssText="position:fixed;left:0;right:0;bottom:0;margin:0;padding:14px;background:#b32d2e;color:#fff;font:15px sans-serif;text-align:center;z-index:99999";e.textContent="The app could not finish loading. Please reload the page.";document.body.appendChild(e);}};'
			. 'document.body.appendChild(s);}load(0,0);})();</script>';
		$boot    = str_replace( 'Object.assign(window.CONFIG||{},' . wp_json_encode( $overrides, $flags ) . ');', '', $boot );
		$html    = preg_replace( '#<script src="[^"]*js/(?!app\.js)[a-z0-9\-/]+\.js[^"]*"></script>\s*#', '', $html );
		$inject  = $boot . "\n" . $loader;
		$html    = preg_replace_callback(
			'#<script src="[^"]*js/app\.js[^"]*"></script>#',
			static function () use ( $inject ) {
				return $inject;
			},
			$html
		);

		/**
		 * Filter the full app HTML before it is sent.
		 *
		 * @param string $html HTML.
		 */
		return (string) apply_filters( 'tilawah_app_html', $html );
	}

	/**
	 * [tilawah height="820"] embeds the app in any page.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		$atts   = shortcode_atts( array( 'height' => Settings::get( 'embed_height' ) ), $atts, 'tilawah' );
		$height = max( 400, min( 2000, absint( $atts['height'] ) ) );
		$page   = (int) Settings::get( 'app_page_id' );
		// On the app page itself the app is rendered full screen, never nested.
		if ( $page && is_page( $page ) ) {
			return '';
		}
		return sprintf(
			'<div class="tilawah-embed" style="max-width:100%%;border-radius:16px;overflow:hidden;background:#0b0d10"><iframe src="%1$s" title="%2$s" style="display:block;width:100%%;height:%3$dpx;border:0" loading="lazy" allow="autoplay; geolocation; clipboard-write; fullscreen"></iframe></div>',
			esc_url( self::app_url() ),
			esc_attr( Settings::get( 'app_title' ) ),
			$height
		);
	}
}
