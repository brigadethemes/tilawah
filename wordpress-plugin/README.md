# Tilawah for WordPress

The Tilawah app as a WordPress plugin: the full web app on a page of your site, WordPress accounts that keep each listener's settings and history, and an admin dashboard for users, activity and analytics.

User guide: [`tilawah/readme.txt`](tilawah/readme.txt).

## Build

```bash
./build.sh            # copies ../web into tilawah/app and writes dist/tilawah.zip
```

The app files are not committed inside the plugin folder; `build.sh` (and the GitHub workflow) copy them from `web/`, so the web app, the Android app and the plugin always share one copy. Install `dist/tilawah.zip` from Plugins › Add New › Upload.

## Layout

```
tilawah/
  tilawah.php                 plugin header, constants, autoloader, hooks
  uninstall.php               removes data only if "delete on uninstall" is ticked
  includes/
    class-plugin.php          boots the modules
    class-installer.php       tables (dbDelta), capabilities, app page, upgrades
    class-settings.php        defaults + validation for the tilawah_settings option
    class-user-data.php       per-user app data: schema validation, merging, status
    class-activity.php        activity events and daily listening totals
    class-stats.php           cached aggregates for the dashboard and analytics
    class-rest.php            REST API (tilawah/v1)
    class-frontend.php        full-screen app page and [tilawah] shortcode
    class-pwa.php             manifest and service worker
    class-privacy.php         personal data exporter/eraser, policy text
    class-monitor.php         registration/login monitoring, failed-login alerts, suspension
    class-notifications.php   admin notifications and email alerts
    class-cron.php            daily maintenance
    class-logger.php          audit/security/error/system logs
    admin/                    dashboard controller, list tables, export, system, views/
  assets/admin/               admin.css, admin.js (dependency-free SVG charts)
  app/                        copied from ../web at build time
```

## Data

| Where | What |
|---|---|
| `{prefix}tilawah_activity` | `id, user_id, event, surah, reciter, meta, created_at (UTC)` — indexes on `(user_id, created_at)`, `(event, created_at)`, `created_at` |
| `{prefix}tilawah_listening` | `user_id, day, seconds` — one row per user per day (primary key `user_id, day`) |
| `{prefix}tilawah_logs` | `id, channel (audit/security/error/system), level, message, context, user_id, ip, created_at` |
| user meta | `tilawah_data` (validated JSON of the app's synced keys), `tilawah_status`, `tilawah_last_seen`, `tilawah_first_seen`, `tilawah_last_login`, `tilawah_login_count`, `tilawah_sync_count`, `tilawah_total_seconds`, `tilawah_updated` |
| options (not autoloaded) | `tilawah_settings`, `tilawah_notices`, `tilawah_snapshot`, `tilawah_db_version`, `tilawah_stats_gen`, … |

Retention: activity and listening rows older than the retention setting, and logs older than the log retention setting, are deleted by the daily job (`tilawah_daily`).

## REST API

| Route | Who | |
|---|---|---|
| `GET /wp-json/tilawah/v1/me` | signed-in, not suspended | the user's saved app data |
| `POST /wp-json/tilawah/v1/me` | same | `{ data: {...} }` merged on the server (history de-duplicated, stats keep the larger value per day) |
| `DELETE /wp-json/tilawah/v1/me` | same | the user deletes their own app data |
| `GET /wp-json/tilawah/v1/admin/stats` | `tilawah_view_reports` | overview numbers |

All personal routes need the `wp_rest` nonce (`X-WP-Nonce`) and are rate-limited per user. Responses are `Cache-Control: no-store`.

## Security

* **Capabilities**: `tilawah_view_reports` (view pages) and `tilawah_manage` (any change, exports, logs, settings), given to administrators; editors can be given read-only access in settings. Every page checks its capability; every form handler checks the capability and a nonce (`check_admin_referer`).
* **Input**: synced app data is validated key by key against a fixed schema (types, ranges, patterns); unknown keys are dropped; size is capped. Settings are validated field by field. All SQL uses `$wpdb->prepare()` or `$wpdb->insert/update/delete`; ORDER BY columns are whitelisted.
* **Output**: everything is escaped (`esc_html`, `esc_attr`, `esc_url`, JSON with `JSON_HEX_*` flags in inline scripts). CSV cells starting with `= + - @` are prefixed to stop formula injection.
* **Accounts**: suspended users can't log in or sync and their sessions are ended; administrators and your own account can't be suspended. Repeated failed logins raise a notification and optional email.
* **Privacy**: personal data exporter and eraser, suggested privacy policy text, IPs anonymised by default, secrets never logged, one person's local data is cleared from a shared browser when a different person signs in or the user signs out.
* **Uninstall** keeps everything unless the owner ticked the delete option.

## Testing

Tested on WordPress 7.3-alpha (trunk) with PHP 8.3 on SQLite, with 20,000 users and 650,000 activity rows: role access (subscriber, author, editor, editor with reports, administrator), CSRF and nonce checks, suspension, rate limiting, malicious sync payloads, XSS in names, CSV exports, privacy export/erase, uninstall with and without deletion, desktop and mobile layouts.
