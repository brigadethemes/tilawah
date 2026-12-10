package com.brigadethemes.tilawah

import android.app.AlarmManager
import android.content.ClipData
import android.content.ClipboardManager
import android.content.Context
import android.content.Intent
import android.net.Uri
import android.os.Build
import android.provider.Settings
import android.webkit.JavascriptInterface

/** Methods the web app calls as window.TilawahAndroid.* */
class TilawahBridge(private val activity: MainActivity) {

    @JavascriptInterface
    fun scheduleAlarms(json: String) {
        AlarmScheduler.saveAndSchedule(activity, json)
    }

    @JavascriptInterface
    fun ensureAlarmPermission() {
        if (Build.VERSION.SDK_INT >= 31) {
            val am = activity.getSystemService(Context.ALARM_SERVICE) as AlarmManager
            if (!am.canScheduleExactAlarms()) {
                activity.runOnUiThread {
                    activity.startActivity(
                        Intent(Settings.ACTION_REQUEST_SCHEDULE_EXACT_ALARM, Uri.parse("package:" + activity.packageName))
                    )
                }
            }
        }
    }

    @JavascriptInterface
    fun googleSignIn() {
        activity.runOnUiThread { activity.startGoogleSignIn() }
    }

    @JavascriptInterface
    fun googleSignOut() {
        activity.runOnUiThread { activity.googleSignOut() }
    }

    @JavascriptInterface
    fun copy(text: String) {
        val cm = activity.getSystemService(Context.CLIPBOARD_SERVICE) as ClipboardManager
        cm.setPrimaryClip(ClipData.newPlainText("Tilawah", text))
    }

    @JavascriptInterface
    fun setTheme(theme: String) {
        activity.setStatusBar(theme == "night")
    }

    /** Saves recitation files for offline listening. json: [{"url": "...", "rel": "audio/<reciter>/<n>.mp3"}]. */
    @JavascriptInterface
    fun downloadAudio(jobId: String, json: String) {
        OfflineStore.download(activity, jobId, json)
    }

    @JavascriptInterface
    fun cancelDownload(jobId: String) {
        OfflineStore.cancel(jobId)
    }

    /** json: ["audio/<reciter>/<n>.mp3", ...] */
    @JavascriptInterface
    fun deleteOffline(json: String) {
        OfflineStore.delete(activity, json)
    }

    @JavascriptInterface
    fun offlineBytes(): Long = OfflineStore.bytes(activity)
}
