<?php
/**
 * Installable app: web manifest and offline service worker.
 *
 * @package Tilawah
 */

namespace Tilawah;

defined( 'ABSPATH' ) || exit;

/**
 * PWA endpoints (/?tilawah_manifest=1 and /?tilawah_sw=1).
 */
class Pwa {

	/**
	 * Hook.
	 */
	public function register() {
		add_action( 'template_redirect', array( $this, 'serve' ), 0 );
	}

	/**
	 * Kept for backward compatibility with the installer: no rewrite rules are needed.
	 */
	public static function add_rewrites() {}

	/**
	 * Serve the manifest or the worker.
	 */
	public function serve() {
		$manifest = get_query_var( 'tilawah_manifest' );
		$sw       = get_query_var( 'tilawah_sw' );
		if ( ! $manifest && ! $sw ) {
			return;
		}
		if ( ! Settings::get( 'enable_pwa' ) ) {
			status_header( 404 );
			exit;
		}
		header( 'X-Content-Type-Options: nosniff' );
		if ( $manifest ) {
			$this->manifest();
		} else {
			$this->worker();
		}
		exit;
	}

	/**
	 * Web app manifest.
	 */
	private function manifest() {
		$app   = Frontend::app_url();
		$path  = wp_parse_url( $app, PHP_URL_PATH );
		$title = Settings::get( 'app_title' );
		header( 'Content-Type: application/manifest+json; charset=utf-8' );
		header( 'Cache-Control: public, max-age=3600' );
		echo wp_json_encode(
			array(
				'name'             => $title . ' · Quran, Prayer times, Qibla',
				'short_name'       => $title,
				'start_url'        => $app,
				'scope'            => $path ? trailingslashit( $path ) : '/',
				'display'          => 'standalone',
				'background_color' => '#0b0d10',
				'theme_color'      => '#0b0d10',
				'icons'            => array(
					array(
						'src'     => TILAWAH_URL . 'app/icons/icon.svg',
						'sizes'   => 'any',
						'type'    => 'image/svg+xml',
						'purpose' => 'any maskable',
					),
					array(
						'src'   => TILAWAH_URL . 'app/icons/icon-512.png',
						'sizes' => '512x512',
						'type'  => 'image/png',
					),
				),
			),
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
		);
	}

	/**
	 * Service worker: caches the app shell and the public Quran/prayer API responses.
	 * Personal REST responses (/wp-json/) and wp-admin are never cached.
	 */
	private function worker() {
		header( 'Content-Type: application/javascript; charset=utf-8' );
		header( 'Cache-Control: no-cache' );
		header( 'Service-Worker-Allowed: /' );
		$ver   = rawurlencode( TILAWAH_VERSION );
		$base  = TILAWAH_URL . 'app/';
		$shell = array(
			$base . 'css/styles.css?ver=' . $ver,
			$base . 'css/extra.css?ver=' . $ver,
			$base . 'js/data.js?ver=' . $ver,
			$base . 'js/app.js?ver=' . $ver,
			$base . 'icons/icon.svg?ver=' . $ver,
		);
		$js = 'const CACHE=' . wp_json_encode( 'tilawah-wp-' . TILAWAH_VERSION ) . ',SHELL=' . wp_json_encode( $shell, JSON_UNESCAPED_SLASHES ) . ',ASSETS=' . wp_json_encode( $base, JSON_UNESCAPED_SLASHES ) . ";\n";
		$js .= <<<'JS'
self.addEventListener("install", e => e.waitUntil(caches.open(CACHE).then(c => c.addAll(SHELL)).then(() => self.skipWaiting())));
self.addEventListener("activate", e => e.waitUntil(caches.keys().then(k => Promise.all(k.filter(x => x.startsWith("tilawah-wp-") && x !== CACHE).map(x => caches.delete(x)))).then(() => self.clients.claim())));
self.addEventListener("fetch", e => {
  const r = e.request; if (r.method !== "GET") return;
  const u = new URL(r.url);
  if (u.href.startsWith(ASSETS)) { e.respondWith(caches.match(r).then(m => m || fetch(r).then(res => { const c = res.clone(); caches.open(CACHE).then(x => x.put(r, c)); return res; }))); return; }
  if (u.hostname === "api.alquran.cloud" || u.hostname === "api.aladhan.com") { e.respondWith(fetch(r).then(res => { const c = res.clone(); caches.open(CACHE).then(x => x.put(r, c)); return res; }).catch(() => caches.match(r))); return; }
});
JS;
		echo $js; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static script with JSON-encoded values.
	}
}
