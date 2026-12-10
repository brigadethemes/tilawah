# Tilawah — notes for Claude Code

Three apps, one codebase:
- `web/` — vanilla JS single-page app (no build step), built on the "Quran Audio Prototype" design. `web/index.html` holds the shell and overlays (mini player, full player with Mushaf panel and surah picker, dialogs, banner); `web/css/styles.css` is the prototype's stylesheet, `web/css/extra.css` adds prayer alarms, tasbih and tools; `web/js/app.js` has routing, views, the per-ayah player engine, prayer times, Qibla, Islamic tools and Firebase sync; `web/js/data.js` has content and support details. `web/js/learn/` adds the learning sections through the `window.TilawahModules` hook at the end of app.js: `learn.js` (shared learning state `st.learn`, synced as key `learn`; Explore hub; Quran & Tafseer), `seerah.js` + `seerah-data.js`, `arabic.js` + `arabic-data.js`; styles in `web/css/learn.css`. New scripts must also be listed in `index.html` (the WordPress plugin loads them in that order) and in `sw.js`. Tafseer text comes from spa5k/tafsir_api (MIT) on jsDelivr, pinned to a commit in learn.js; add sources to the `TAFSIRS` list. The WordPress plugin validates the `learn` key in `User_Data::clean_learn()` — keep it in step with `normalize()` in learn.js. Offline: `getJSON` (app.js) keeps every API response in Cache Storage (`tilawah-data-v1`) and falls back to it; prayer times use a saved monthly calendar, else `calcTimes()` on the device; `web/js/offline.js` is the Downloads page (whole Quran text, tafseers, recitation audio). Audio on Android is saved by `OfflineStore.kt` into files/offline and read back from `https://appassets.androidplatform.net/offline/`; in browsers it goes to Cache Storage `tilawah-audio-v1`. When nothing is saved and the APIs can't be reached, the app falls back to built-in sample data.
- `android/` — Kotlin WebView shell (package `com.brigadethemes.tilawah`). Gradle task `copyWebApp` copies `../web` into the APK assets at build time; the app loads `https://appassets.androidplatform.net/assets/www/index.html` through `WebViewAssetLoader`.
  - `TilawahBridge.kt` is exposed to JS as `window.TilawahAndroid` (`scheduleAlarms(json)`, `ensureAlarmPermission()`, `copy(text)`, `setTheme(name)`, `downloadAudio(jobId, json)`, `cancelDownload(jobId)`, `deleteOffline(json)`, `offlineBytes()`).
  - `AlarmScheduler.kt` arms exact alarms (AlarmManager) from the JSON the web app sends; `AlarmReceiver.kt` posts the notification (adhan channel uses `res/raw/adhan.mp3` if present, else the default alarm sound); `BootReceiver.kt` re-arms after reboot.

- `wordpress-plugin/tilawah/` — WordPress plugin (PHP 7.4+, WP 6.4+). Serves `web/` full screen on an app page (copied into `tilawah/app/` by `wordpress-plugin/build.sh`; that folder and `dist/` are git-ignored). When `window.TILAWAH_WP` is set, app.js syncs to the WordPress REST route `tilawah/v1/me` instead of Firebase. Admin dashboard in `includes/admin/`. See `wordpress-plugin/README.md` for tables, REST routes and security notes.

Accounts: Firebase Auth (Google) + Firestore, doc `users/{uid}` with field `data` (JSON string of the synced keys in `SYNC_KEYS`, app.js). Web signs in with a popup; Android uses Credential Manager natively (`MainActivity.startGoogleSignIn`) and passes the ID token to JS (`window.tilawahGoogleToken`). Config: `CONFIG.firebase` in data.js, `google_web_client_id` in strings.xml. Rules: `firestore.rules`. Test signing key: `android/app/tilawah-test.keystore` (SHA-1 6F:5E:56:89:3A:E7:84:53:47:3D:53:51:99:A6:24:76:72:B5:BD:FF).

APIs (no keys): api.alquran.cloud (text, translations, audio URLs), api.aladhan.com (prayer times, Hijri, city lookup).

## Commands
- Build the WordPress plugin zip: `./wordpress-plugin/build.sh` → `wordpress-plugin/dist/tilawah.zip`
- Build test APK: `cd android && ./gradlew assembleDebug` → `android/app/build/outputs/apk/debug/app-debug.apk`
- Build the secure release: set `TILAWAH_KEYSTORE`, `TILAWAH_KEYSTORE_PASSWORD`, `TILAWAH_KEY_ALIAS`, `TILAWAH_KEY_PASSWORD`, then `cd android && ./gradlew assembleRelease bundleRelease` (on GitHub these come from repository secrets). Release builds are minified (R8): keep `@JavascriptInterface` methods in `proguard-rules.pro`.
- Install on a USB-connected phone: `adb install -r android/app/build/outputs/apk/debug/app-debug.apk`
- Run the web app: `cd web && npx serve .` (or `python -m http.server 8080`)

## Requirements
JDK 17, Android SDK (platform 35, build-tools 35). If missing on this machine, install Android command-line tools, set ANDROID_HOME, and accept licenses (`sdkmanager --licenses`). Gradle wrapper (8.10.2) is included.

## Notes
- This code was written without an Android SDK available, so the first build may surface small compile errors; fix them in place.
- Keep the web app working in plain browsers: every call to `window.TilawahAndroid` must stay optional.
- Do not commit real bank details or keystores to a public repository. The release key lives only in GitHub secrets and with the owner; `android/app/tilawah-test.keystore` is a public test key for debug builds only.
- Owner's rule: don't change existing assets or wording without asking.
