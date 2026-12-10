package com.brigadethemes.tilawah

import android.content.Context
import android.net.Uri
import org.json.JSONArray
import org.json.JSONObject
import java.io.File
import java.net.HttpURLConnection
import java.net.URL
import java.util.concurrent.ConcurrentHashMap
import java.util.concurrent.Executors
import java.util.concurrent.TimeUnit
import java.util.concurrent.atomic.AtomicInteger

/**
 * Recitation audio saved for offline listening, in the app's private storage (files/offline).
 * The web app reads it back through WebViewAssetLoader at https://appassets.androidplatform.net/offline/.
 * Only https files from known recitation servers, saved under audio/<reciter>/<n>.mp3, are accepted.
 */
object OfflineStore {
    private val ALLOWED_HOSTS = setOf("cdn.islamic.network", "cdn.alquran.cloud", "everyayah.com")
    private val REL = Regex("^audio/[a-z0-9.\\-]{1,60}/[0-9]{1,5}\\.mp3$")
    private const val MAX_FILE = 25L * 1024 * 1024
    private val cancelled = ConcurrentHashMap.newKeySet<String>()

    fun root(ctx: Context) = File(ctx.filesDir, "offline").apply { mkdirs() }

    private fun target(ctx: Context, rel: String): File? {
        if (!REL.matches(rel)) return null
        val root = root(ctx)
        val f = File(root, rel)
        return if (f.canonicalPath.startsWith(root.canonicalPath + File.separator)) f else null
    }

    fun download(activity: MainActivity, jobId: String, json: String) {
        val items = mutableListOf<Pair<String, File>>()
        try {
            val arr = JSONArray(json)
            for (i in 0 until minOf(arr.length(), 7000)) {
                val o = arr.optJSONObject(i) ?: continue
                val url = o.optString("url")
                val u = Uri.parse(url)
                val f = target(activity, o.optString("rel")) ?: continue
                if (u.scheme == "https" && u.host in ALLOWED_HOSTS) items.add(url to f)
            }
        } catch (e: Exception) { /* Bad list: nothing to do. */ }
        cancelled.remove(jobId)
        val id = JSONObject.quote(jobId)
        val total = items.size
        Thread {
            val done = AtomicInteger()
            val failed = AtomicInteger()
            val pool = Executors.newFixedThreadPool(4)
            items.forEach { (url, file) ->
                pool.execute {
                    if (jobId !in cancelled) {
                        if (!(file.exists() && file.length() > 0) && !fetch(url, file)) failed.incrementAndGet()
                    }
                    val d = done.incrementAndGet()
                    if (d % 5 == 0) activity.js("window.tilawahDl && window.tilawahDl($id,$d,$total,${failed.get()},false)")
                }
            }
            pool.shutdown()
            pool.awaitTermination(3, TimeUnit.HOURS)
            activity.js("window.tilawahDl && window.tilawahDl($id,${done.get()},$total,${failed.get()},true)")
            cancelled.remove(jobId)
        }.start()
    }

    private fun fetch(url: String, file: File): Boolean {
        var conn: HttpURLConnection? = null
        val tmp = File(file.parentFile, file.name + ".part")
        return try {
            file.parentFile?.mkdirs()
            conn = (URL(url).openConnection() as HttpURLConnection).apply {
                connectTimeout = 15000
                readTimeout = 30000
                instanceFollowRedirects = true
            }
            if (conn.responseCode != 200) return false
            var size = 0L
            conn.inputStream.use { input ->
                tmp.outputStream().use { out ->
                    val buf = ByteArray(32 * 1024)
                    while (true) {
                        val n = input.read(buf)
                        if (n < 0) break
                        size += n
                        if (size > MAX_FILE) return false
                        out.write(buf, 0, n)
                    }
                }
            }
            size > 0 && tmp.renameTo(file)
        } catch (e: Exception) {
            false
        } finally {
            conn?.disconnect()
            if (tmp.exists()) tmp.delete()
        }
    }

    fun cancel(jobId: String) { cancelled.add(jobId) }

    fun delete(ctx: Context, json: String) {
        try {
            val arr = JSONArray(json)
            for (i in 0 until minOf(arr.length(), 7000)) target(ctx, arr.optString(i))?.delete()
        } catch (e: Exception) { /* Bad list: nothing to delete. */ }
    }

    fun bytes(ctx: Context): Long = root(ctx).walkTopDown().filter { it.isFile }.sumOf { it.length() }
}
