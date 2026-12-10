=== Tilawah – Quran, Prayer Times & Qibla ===
Contributors: brigadethemes
Tags: quran, islam, prayer times, qibla, audio
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.2.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A free Quran listening app for your site, with prayer times, Qibla, Islamic tools, WordPress accounts that keep each listener's history, and an admin dashboard.

== Description ==

Tilawah puts a complete, free Quran app on your WordPress site. There are no ads and no paid tiers.

**For listeners**

* Recitations from 16 reciters, ayah by ayah, with the Arabic text highlighted as it plays and Urdu and English translations.
* Collections (sleep, morning, Friday, ruqyah and more), surah and reciter search, a Mushaf reading view, background sounds and a daily listening goal.
* Prayer times for any city or the visitor's location, with alarms, and a Qibla compass.
* Islamic tools: tasbih counter, duas and azkar, the Six Kalimas, Names of Allah, Hijri calendar, zakat calculator, namaz rakats and hadith.
* English and Urdu interface. It can be installed on a phone and works offline once opened (HTTPS sites).
* Signed-in listeners get their settings, favourites, listening history and stats saved to their WordPress account and kept in step across devices. Signing in uses your site's normal login page, so any login plugin you use (including Google login plugins) works with it.

**For site owners**

A dashboard under **Tilawah** in wp-admin:

* **Dashboard** – total, active, inactive and suspended users, new registrations, listening time, surahs played and logins, with 30-day trends, most played surahs, recent activity and notifications.
* **Users** – every account with search, filters (status, role, registration date), sorting (last seen, listening time, logins), pagination and bulk actions: suspend, reactivate, delete app data, export to CSV.
* **User details** – profile, account status, listening stats and streak, a 30-day chart, saved app settings, listening history, favourite surahs and a full activity log, with suspend, delete-data and JSON export.
* **Activity** – sign-ins, failed logins, registrations, app opens and plays, filterable by event, surah, user and date, exportable to CSV.
* **Analytics** – daily active users, registrations, listening minutes and plays for 7, 30, 90 or 365 days or any date range; listening by hour; top surahs and reciters; listener preferences. Charts are interactive and can be shown as tables.
* **Notifications** – new accounts, repeated failed logins and system alerts, with optional emails and a weekly summary.
* **Engagement** – the most used parts of the app ranked by time spent, most opened surahs and Islamic tools, and the buttons people use.
* **Visitors** – countries, cities, traffic sources and search engines, referring sites, landing pages, campaigns, devices, browsers and languages, and a list of every visit with IP, location and device.
* **Live now** – who is in the app right now and which section they are in, with today's totals; numbers refresh every 10 seconds.
* **Logs** – admin actions (audit trail), security events, errors and maintenance, searchable and exportable.
* **Settings** – app page, defaults for new visitors (language, reciter, city, calculation method), support details shown in the app, account limits, alerts, data retention and uninstall behaviour; settings backup and restore.
* **System** – versions, database tables and sizes, scheduled jobs, HTTPS and service checks, with repair and clean-up tools.

== Installation ==

1. Upload the `tilawah` folder to `/wp-content/plugins/`, or install the zip from Plugins › Add New › Upload.
2. Activate the plugin. A page called **Tilawah** is created that shows the app full screen.
3. Go to **Tilawah › Settings** to add your support details and defaults.
4. To show the app inside another page, add the shortcode `[tilawah]` (optionally `[tilawah height="700"]`).

Visitors need an account on your site to save their data. Turn on "Anyone can register" in Settings › General if you want listeners to create accounts.

== Frequently Asked Questions ==

= Does it work with Google login? =

Yes. The app's sign-in button opens your site's login page. Install any Google login plugin you trust and the option appears there.

= Where is listeners' data stored? =

In your WordPress database: saved app data in user meta (keys starting with `tilawah_`), activity and daily listening totals in two plugin tables, and logs in a third.

= What happens when I delete the plugin? =

By default all data is kept. Tick "Delete all Tilawah data when the plugin is deleted" in Settings › Privacy & data to remove everything.

= Can editors see the reports? =

Yes, if you turn it on in Settings › Accounts & limits. They get read-only access; only administrators can change settings or accounts.

== External services ==

The app, running in the visitor's browser, connects to these free services:

* **Al Quran Cloud API** (api.alquran.cloud) for Quran text, translations, reciter lists and recitation audio (served from cdn.islamic.network). It receives the surah and edition being requested. [Terms](https://alquran.cloud/terms-and-conditions)
* **AlAdhan API** (api.aladhan.com) for prayer times and Hijri dates. It receives the latitude and longitude of the prayer location, the date and the calculation method. [Website](https://aladhan.com/prayer-times-api)
* **Google Fonts** (fonts.googleapis.com, fonts.gstatic.com) for the Inter, Amiri and Noto Nastaliq Urdu fonts. Google receives the visitor's IP address and browser details. [Privacy policy](https://policies.google.com/privacy)

* **FreeIPAPI** (free.freeipapi.com), when "Location lookup" is on in Settings › Visitor analytics: your server sends it a visitor's IP address to find their country and city. Results are cached for 30 days per IP. Not used when Cloudflare location headers are present. [Website](https://freeipapi.com) · [Terms](https://freeipapi.com/terms)

The System page's "Check connections" button contacts the first two services from your server. Nothing else is sent anywhere; the plugin has no tracking and no ads.

== Privacy ==

The plugin adds a suggested section to your privacy policy, and works with Tools › Export Personal Data and Erase Personal Data. IP addresses in the logs are shortened by default. Passwords, tokens and support details are never logged.

== Screenshots ==

1. The app on a desktop.
2. Admin dashboard.
3. Analytics.
4. User details.

== Changelog ==

= 1.2.1 =
* Offline support: surahs, translations, tafseer and prayer times keep working without internet once opened or saved. New Offline & downloads page. Prayer times are calculated on the device when no saved times exist.

= 1.2.0 =
* New: Explore, a learning hub with daily items, streaks, "continue learning" and recommendations based on each user's activity.
* New: Quran & Tafseer. Ayah-by-ayah reading with Arabic, Urdu and English translation and a choice of 13 tafseers (Urdu, English, Arabic), each credited to its author and source. Background of revelation (Asbab al-Nuzul), bookmarks, notes, reading progress and search across a whole tafseer.
* New: Seerah. 29 lessons from the Prophet's early life to his passing, each with lessons, a practical takeaway, references to the Quran and hadith, and a quiz. Search by people, places and events.
* New: Learn Arabic. Four levels from the alphabet to verse-by-verse analysis, 153 of the most frequent Quranic words, practice games, a personal word list with spaced review, XP and streaks.
* Learning progress is saved to the user's account (strictly validated on the server) and the new sections appear in Analytics.

= 1.1.4 =
* Fixed: on busy shared hosting (CloudLinux "508 Resource Limit Reached") the app could appear unstyled or broken on a first visit. Its styles are now part of the page, scripts load one by one and are retried, and syncing and the sign-in check retry when the server is briefly overloaded.

= 1.1.3 =
* Fixed: the tasbih count (and other screens) could show 0 after signing in or on a slow page load, and a tap then saved over the real count. The app now never saves before the account's data has loaded, redraws the open screen when it arrives, and keeps whichever tasbih count is further along.

= 1.1.2 =
* Fixed: after signing in from the app, people were left on the WordPress profile page (when a login plugin changed the redirect, or with emailed login links) and the app still showed the signed-out state. Signing in from the app now always returns to the app, signed in.

= 1.1.1 =
* Fixed: signed-in people were shown "Sign in" when the host or a CDN served a cached copy of the app page. The app now asks the site who is signed in every time it opens, and sends extra no-cache headers for LiteSpeed and CDNs.
* Fixed: opening the app at another address of the site (www/non-www, http/https) showed people as signed out. It now redirects to the site's main address first, like the rest of WordPress.
* Fixed: the per-user sync limit could keep counting while someone used the app continuously and eventually block their sync ("Couldn't load your saved data"). It now resets every minute.

= 1.1.0 =
* New Engagement screen: which parts of the app people use most, time spent in each, most opened surahs and tools, and top actions.
* New Visitors screen: countries, cities, traffic sources, referring sites, landing pages, campaigns, devices, browsers and languages, plus every visit with IP, location and device (filterable, exportable to CSV).
* Live now: who is in the app right now and where, and today's totals; dashboard numbers update every 10 seconds without reloading.
* User details show each person's most used sections, last IP and location, and their visits.
* Settings for visitor analytics: guests on/off, full/shortened/no IP, location lookup, proxy IP header, Do Not Track.

= 1.0.1 =
* The sign-in button and note now describe the site's own accounts instead of Google (still changeable in Settings).
* The app page is never cached, so people who just logged in or registered are recognised straight away.
* Pages restored with the browser's Back button reload to show the current sign-in state.

= 1.0.0 =
* First release.
