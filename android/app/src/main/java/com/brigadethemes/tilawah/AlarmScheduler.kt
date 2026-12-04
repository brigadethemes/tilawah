package com.brigadethemes.tilawah

import android.app.AlarmManager
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.media.AudioAttributes
import android.media.RingtoneManager
import android.net.Uri
import android.os.Build
import org.json.JSONArray

/** Schedules prayer alarms with AlarmManager so they ring even when the app is closed. */
object AlarmScheduler {
    const val CH_ADHAN = "adhan_v1"
    const val CH_NOTIFY = "notify_v1"
    private const val PREFS = "tilawah_alarms"
    private const val KEY_JSON = "json"
    private const val KEY_CODES = "codes"

    fun adhanSound(ctx: Context): Uri {
        val id = ctx.resources.getIdentifier("adhan", "raw", ctx.packageName)
        return if (id != 0) Uri.parse("android.resource://${ctx.packageName}/$id")
        else RingtoneManager.getDefaultUri(RingtoneManager.TYPE_ALARM)
            ?: RingtoneManager.getDefaultUri(RingtoneManager.TYPE_NOTIFICATION)
    }

    fun createChannels(ctx: Context) {
        if (Build.VERSION.SDK_INT < 26) return
        val nm = ctx.getSystemService(Context.NOTIFICATION_SERVICE) as NotificationManager
        val alarmAttrs = AudioAttributes.Builder()
            .setUsage(AudioAttributes.USAGE_ALARM)
            .setContentType(AudioAttributes.CONTENT_TYPE_SONIFICATION)
            .build()
        nm.createNotificationChannel(
            NotificationChannel(CH_ADHAN, ctx.getString(R.string.channel_adhan), NotificationManager.IMPORTANCE_HIGH).apply {
                setSound(adhanSound(ctx), alarmAttrs)
                enableVibration(true)
            }
        )
        nm.createNotificationChannel(
            NotificationChannel(CH_NOTIFY, ctx.getString(R.string.channel_notify), NotificationManager.IMPORTANCE_DEFAULT)
        )
    }

    fun saveAndSchedule(ctx: Context, json: String) {
        ctx.getSharedPreferences(PREFS, Context.MODE_PRIVATE).edit().putString(KEY_JSON, json).apply()
        schedule(ctx, json)
    }

    fun rescheduleSaved(ctx: Context) {
        val json = ctx.getSharedPreferences(PREFS, Context.MODE_PRIVATE).getString(KEY_JSON, null) ?: return
        schedule(ctx, json)
    }

    private fun schedule(ctx: Context, json: String) {
        val am = ctx.getSystemService(Context.ALARM_SERVICE) as AlarmManager
        val prefs = ctx.getSharedPreferences(PREFS, Context.MODE_PRIVATE)

        // Cancel what was scheduled before.
        prefs.getStringSet(KEY_CODES, emptySet())?.forEach { code ->
            am.cancel(pending(ctx, code.toInt(), null))
        }

        val codes = mutableSetOf<String>()
        val now = System.currentTimeMillis()
        val items = JSONArray(json)
        for (i in 0 until items.length()) {
            val o = items.getJSONObject(i)
            val at = o.getLong("at")
            if (at <= now) continue
            val code = o.getString("id").hashCode()
            val intent = Intent(ctx, AlarmReceiver::class.java).apply {
                putExtra("title", o.getString("title"))
                putExtra("body", o.getString("body"))
                putExtra("adhan", o.optBoolean("adhan", true))
                putExtra("code", code)
            }
            val pi = pending(ctx, code, intent)
            val exact = Build.VERSION.SDK_INT < 31 || am.canScheduleExactAlarms()
            if (exact) am.setExactAndAllowWhileIdle(AlarmManager.RTC_WAKEUP, at, pi)
            else am.setAndAllowWhileIdle(AlarmManager.RTC_WAKEUP, at, pi)
            codes.add(code.toString())
        }
        prefs.edit().putStringSet(KEY_CODES, codes).apply()
    }

    private fun pending(ctx: Context, code: Int, intent: Intent?): PendingIntent =
        PendingIntent.getBroadcast(
            ctx, code, intent ?: Intent(ctx, AlarmReceiver::class.java),
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        )
}
