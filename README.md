# Tilawah: Quran, prayer times, Qibla and Islamic tools

**Live web app:** https://brigadethemes.github.io/tilawah/
**Test APK for Android:** see [Releases](https://github.com/brigadethemes/tilawah/releases). Each push to `main` builds a new one.

The project has two apps that share one codebase:

- **`web/`**: the web app. It's a single page that loads every section in place without reloading (AJAX) and can be installed to a phone's home screen.
- **`android/`**: the Android app. It runs the same web app inside a native shell and adds the things a website can't do:
  - adhan alarms that ring when the phone is locked or the app is closed
  - alarms that are set again after the phone restarts
  - location permission
  - the phone's compass for Qibla
  - copying text to the clipboard

## Features

- **Quran:** recitation from 14 reciters, with the text highlighted as it's read.
  - Urdu and English translation, with a choice of 5 Urdu and 4 English translations.
  - Urdu audio translation after each ayah.
  - Repeat each ayah 1–20 times for hifz, plus a hifz mode that blurs the text until you tap it.
  - Speed control and a sleep timer.
  - Favourites, saved ayahs and "continue listening".
- **Prayer times:** calculated for your location (GPS or a city name), using the Karachi, Muslim World League or Umm al-Qura method, with Hanafi or Standard Asr.
  - Live countdown to the next prayer.
  - Each prayer's alarm can be set to Adhan, Notify or Off.
- **Qibla compass:** uses the phone's compass sensor, shows the distance to Makkah, and vibrates when you face the Qibla.
- **Islamic tools:**
  - tasbih counter (33/33/34)
  - duas and azkar
  - the Six Kalimas
  - 99 Names
  - Hijri date and upcoming Islamic events
  - zakat calculator
  - namaz rakat table
  - hadith of the day
- **Support page:** your bank, JazzCash and Easypaisa details, each with a Copy button.
- **Accounts with Google sign-in:** settings, listening history, favourites, saved ayahs, tasbih counts, prayer alarms and listening minutes are saved to each user's account and sync between phone and web. Users can delete their data from the Account page.
- English or Urdu interface, in a dark glass design with a teal accent.



## Secure Android release

Every push builds two Android files (Releases page):
- **Tilawah.apk / Tilawah.aab**: the secure release, signed with the private BrigadeThemes key, no debugging, shrunk and obfuscated, backups off, HTTPS only. Install the APK on phones; upload the AAB to the Google Play Console.
- **Tilawah-test.apk**: debuggable test build signed with the public test key in this repo. For testing only.

The release key is never committed. It is read from four repository secrets (Settings › Secrets and variables › Actions): `TILAWAH_KEYSTORE_BASE64`, `TILAWAH_KEYSTORE_PASSWORD`, `TILAWAH_KEY_ALIAS`, `TILAWAH_KEY_PASSWORD`. Without them, the workflow only checks that the release build compiles. To build a signed release locally, set `TILAWAH_KEYSTORE` (path to the .jks) plus the three other variables, then run `./gradlew assembleRelease bundleRelease` in `android/`.

## WordPress plugin

`wordpress-plugin/` turns the web app into a WordPress plugin: the app on a page of your site, WordPress accounts that keep each listener's settings and history, and an admin dashboard (users, activity, analytics, notifications, logs, settings, system). Build it with `./wordpress-plugin/build.sh`, or download `tilawah.zip` from the latest "WordPress plugin" release. Details: [wordpress-plugin/README.md](wordpress-plugin/README.md).

## Before you publish

1. Open `web/js/data.js` and replace the placeholders in `CONFIG.support` ([BANK NAME], [ACCOUNT NUMBER], [PK IBAN] and so on) with your real details.
2. Optional, for a real adhan alarm sound: create the folder `android/app/src/main/res/raw/` and put an adhan recording there named `adhan.mp3`. Use a recording you have the right to distribute. Without it, the phone's alarm sound plays.
3. Have someone knowledgeable check the Arabic and Urdu text in `web/js/data.js`. Kalimas 5 and 6 still need their text, and 87 of the 99 Names still need to be added.

---

## Turn on Google sign-in (Firebase, free)

Until you do this, the app works normally and keeps everything on the device. The Account page says sign-in isn't switched on yet.

1. Go to <https://console.firebase.google.com>, click **Create a project**, name it `tilawah`, and skip Google Analytics.
2. **Turn on Google sign-in:**
   - Go to **Build → Authentication → Get started → Sign-in method → Google → Enable**.
   - Pick a support email and click **Save**.
   - Open the Google provider again, expand **Web SDK configuration** and copy the **Web client ID**. It ends in `.apps.googleusercontent.com`.
3. **Create the database:**
   - Go to **Build → Firestore Database → Create database**, choose a location near Pakistan (for example `asia-south1`), then **Start in production mode**.
   - Open the **Rules** tab, replace everything with the contents of `firestore.rules` from this folder, and click **Publish**. With these rules, each user can read only their own data.
4. **Web app:**
   - Go to **Project settings (gear icon) → General → Your apps → Web (`</>`)**, register an app named `Tilawah web`, and copy the `firebaseConfig` values.
   - In `web/js/data.js`, replace `firebase: null` with:
     `firebase: { apiKey: "...", authDomain: "...", projectId: "...", appId: "..." }`
   - In **Authentication → Settings → Authorized domains**, add the domain your web app runs on, such as `<your-username>.github.io`.
5. **Android app:**
   - In **Project settings → Your apps**, click **Add app → Android**.
   - Package name: `com.brigadethemes.tilawah`
   - Debug signing certificate SHA-1: `6F:5E:56:89:3A:E7:84:53:47:3D:53:51:99:A6:24:76:72:B5:BD:FF`
     - This is the SHA-1 of the test key included in `android/app/tilawah-test.keystore`, so it's the same for every build, on GitHub or on your PC.
     - You can skip downloading `google-services.json`; the app doesn't need it.
   - In `android/app/src/main/res/values/strings.xml`, replace `REPLACE_WITH_WEB_CLIENT_ID.apps.googleusercontent.com` with the Web client ID from step 2.
6. Push the changes. The next APK and web build will show a working **Sign in with Google** button on the Account page.

Before the Play Store release, create your own private signing key, and add its SHA-1 in Firebase as well. Keep that key out of GitHub. The included test key is only for test builds.

The Firebase free plan (Spark) covers about 50,000 reads and 20,000 writes a day. To stay within that, the app saves changes in batches: settings save within a couple of seconds, and listening history about every 30 seconds.

---

## Get the APK on your phone. Pick one way.

### Way 1: GitHub, nothing to install (easiest)

1. Create a free GitHub account, then create a new **private** repository named `tilawah`.
2. Upload everything in this folder to it. On the repository page, choose **Add file → Upload files** and drag in the contents of this folder, including the hidden `.github` folder.
3. Open the **Actions** tab. "Build Android APK" starts by itself and takes about 5–8 minutes.
4. When it shows a green tick, open **Releases** (on the right of the repository page) on your phone. Tap **Tilawah-test.apk** to download it.
5. Install it (see "Installing on your phone" below).

Each time you change something and push, a new test build appears under Releases.

The "Deploy web app" workflow publishes the `web/` folder to the `gh-pages` branch, which GitHub Pages serves at `https://brigadethemes.github.io/tilawah/`.

### Way 2: Claude Code on your desktop

1. Unzip this folder on your computer.
2. Open it in Claude Code, using **File → Open folder** in the Claude desktop app, or `cd tilawah && claude` in a terminal.
3. Paste this prompt:

   > Read CLAUDE.md. Build the Android debug APK for this project. Install JDK 17 and the Android command-line tools if they are missing, fix any build errors, and tell me where the APK is. If my phone is connected with USB debugging on, install it with adb.

### Way 3: Android Studio

Open the `android/` folder in Android Studio, wait for Gradle to sync, then choose **Build → Build App Bundle(s) / APK(s) → Build APK(s)**. The APK is saved to `android/app/build/outputs/apk/debug/app-debug.apk`.

---

## Installing on your phone

1. Copy or download `Tilawah-test.apk` to the phone and tap it.
2. If Android blocks it, allow **Install unknown apps** for your browser or file manager when it asks, then tap **Install**.
3. When the app first opens:
   - Allow **notifications**, which the adhan alarms need.
   - On the Prayer screen, tap **Change location → Use my location** and allow location access.
4. On Android 12 and later, if alarms ring late, go to **Settings → Apps → Tilawah → Alarms & reminders** and turn it on. The app opens this screen for you the first time you change an alarm.
5. On Xiaomi, Oppo, Vivo and similar phones: set **Battery → No restrictions** for Tilawah so alarms aren't blocked.

This is a debug build for testing, so Play Protect may warn about an unknown developer. Tap **Install anyway**. To publish on the Play Store you'll need a signed release build; Claude Code can set that up.

## Running the web app on your computer

Double-clicking `web/index.html` opens it in your browser. To test it the way it will run online, including installing it to the home screen, serve the folder instead: from `web/`, run `npx serve .` or `python -m http.server 8080`, then open <http://localhost:8080>.

## Data sources (all free)

- **Quran text:** Tanzil.net, which requires a credit line. It's in Settings.
- **Translations and recitations:** AlQuran Cloud API and Islamic Network CDN.
- **Prayer times and Hijri date:** Aladhan API.

## Known limits of this first version

- When the app is in the background, Android may pause Quran playback after a while. For playback that keeps going with the screen off, the next step is a media foreground service. Claude Code can add it.
- Prayer alarms are set for today and tomorrow, and set again each time you open the app or restart the phone. If you don't open the app for more than a day, alarms stop until you open it again.
