package com.brigadethemes.tilawah

import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent

/** Re-arms saved prayer alarms after the phone restarts or the app updates. */
class BootReceiver : BroadcastReceiver() {
    override fun onReceive(ctx: Context, intent: Intent) {
        AlarmScheduler.createChannels(ctx)
        AlarmScheduler.rescheduleSaved(ctx)
    }
}
