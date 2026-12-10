package com.brigadethemes.tilawah

import android.Manifest
import android.annotation.SuppressLint
import android.content.pm.PackageManager
import android.graphics.Color
import android.os.Build
import android.os.Bundle
import android.webkit.GeolocationPermissions
import android.webkit.WebChromeClient
import android.webkit.WebResourceRequest
import android.webkit.WebResourceResponse
import android.webkit.WebSettings
import android.webkit.WebView
import android.webkit.WebViewClient
import androidx.activity.OnBackPressedCallback
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AppCompatActivity
import androidx.core.content.ContextCompat
import androidx.credentials.ClearCredentialStateRequest
import androidx.credentials.CredentialManager
import androidx.credentials.CustomCredential
import androidx.credentials.GetCredentialRequest
import androidx.credentials.exceptions.GetCredentialCancellationException
import androidx.credentials.exceptions.GetCredentialException
import androidx.lifecycle.lifecycleScope
import androidx.webkit.WebViewAssetLoader
import com.google.android.libraries.identity.googleid.GetGoogleIdOption
import com.google.android.libraries.identity.googleid.GoogleIdTokenCredential
import kotlinx.coroutines.launch
import org.json.JSONObject

class MainActivity : AppCompatActivity() {

    companion object {
        private const val APP_HOST = "appassets.androidplatform.net"
    }

    private lateinit var webView: WebView
    private var pendingGeo: Pair<String, GeolocationPermissions.Callback>? = null

    private val locationPermission = registerForActivityResult(
        ActivityResultContracts.RequestMultiplePermissions()
    ) { result ->
        val granted = result.values.any { it }
        pendingGeo?.let { (origin, cb) -> cb.invoke(origin, granted, false) }
        pendingGeo = null
    }

    private val notificationPermission = registerForActivityResult(
        ActivityResultContracts.RequestPermission()
    ) { }

    @SuppressLint("SetJavaScriptEnabled")
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        AlarmScheduler.createChannels(this)

        // Serve the bundled web app from a secure https origin so localStorage, fetch and geolocation work.
        val assetLoader = WebViewAssetLoader.Builder()
            .addPathHandler("/assets/", WebViewAssetLoader.AssetsPathHandler(this))
            // Recitations saved for offline listening (see OfflineStore).
            .addPathHandler("/offline/", WebViewAssetLoader.InternalStoragePathHandler(this, OfflineStore.root(this)))
            .build()

        webView = WebView(this)
        setContentView(webView)
        webView.setBackgroundColor(Color.parseColor("#0B0D10"))

        with(webView.settings) {
            javaScriptEnabled = true
            domStorageEnabled = true
            databaseEnabled = true
            mediaPlaybackRequiresUserGesture = false
            setGeolocationEnabled(true)
            cacheMode = WebSettings.LOAD_DEFAULT
            mixedContentMode = WebSettings.MIXED_CONTENT_NEVER_ALLOW
            // The app is served from bundled assets over https://appassets…, so the
            // WebView never needs direct file:// or content:// access.
            allowFileAccess = false
            allowContentAccess = false
            if (Build.VERSION.SDK_INT >= 26) safeBrowsingEnabled = true
        }
        WebView.setWebContentsDebuggingEnabled(BuildConfig.DEBUG)
        webView.addJavascriptInterface(TilawahBridge(this), "TilawahAndroid")

        webView.webViewClient = object : WebViewClient() {
            override fun shouldInterceptRequest(view: WebView, request: WebResourceRequest): WebResourceResponse? =
                if (request.url.scheme == "https" && request.url.host == APP_HOST) assetLoader.shouldInterceptRequest(request.url) else null

            override fun shouldOverrideUrlLoading(view: WebView, request: WebResourceRequest): Boolean {
                val url = request.url
                // Only the bundled app may load inside the WebView (it has the TilawahAndroid bridge).
                if (url.scheme == "https" && url.host == APP_HOST) return false
                // Open safe outside links (web pages, WhatsApp, email, phone) in other apps; ignore anything else.
                if (url.scheme in setOf("https", "http", "mailto", "tel", "whatsapp")) {
                    try {
                        startActivity(android.content.Intent(android.content.Intent.ACTION_VIEW, url).addCategory(android.content.Intent.CATEGORY_BROWSABLE))
                    } catch (e: Exception) { /* No app can open it. */ }
                }
                return true
            }
        }
        webView.webChromeClient = object : WebChromeClient() {
            override fun onGeolocationPermissionsShowPrompt(origin: String, callback: GeolocationPermissions.Callback) {
                if (hasLocationPermission()) {
                    callback.invoke(origin, true, false)
                } else {
                    pendingGeo = origin to callback
                    locationPermission.launch(arrayOf(Manifest.permission.ACCESS_FINE_LOCATION, Manifest.permission.ACCESS_COARSE_LOCATION))
                }
            }
        }

        onBackPressedDispatcher.addCallback(this, object : OnBackPressedCallback(true) {
            override fun handleOnBackPressed() {
                if (webView.canGoBack()) webView.goBack() else finish()
            }
        })

        if (savedInstanceState == null) {
            webView.loadUrl("https://appassets.androidplatform.net/assets/www/index.html#/home")
        } else {
            webView.restoreState(savedInstanceState)
        }

        if (Build.VERSION.SDK_INT >= 33 &&
            ContextCompat.checkSelfPermission(this, Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED
        ) {
            notificationPermission.launch(Manifest.permission.POST_NOTIFICATIONS)
        }
    }

    /** Runs a line of JavaScript in the page (used for download progress). Safe to call from any thread. */
    fun js(code: String) {
        runOnUiThread { if (::webView.isInitialized) webView.evaluateJavascript(code, null) }
    }

    private fun hasLocationPermission() =
        ContextCompat.checkSelfPermission(this, Manifest.permission.ACCESS_FINE_LOCATION) == PackageManager.PERMISSION_GRANTED ||
            ContextCompat.checkSelfPermission(this, Manifest.permission.ACCESS_COARSE_LOCATION) == PackageManager.PERMISSION_GRANTED

    override fun onResume() {
        super.onResume()
        // Refresh prayer times and re-arm alarms for a new day.
        webView.evaluateJavascript("window.tilawahResume && window.tilawahResume()", null)
    }

    override fun onSaveInstanceState(outState: Bundle) {
        super.onSaveInstanceState(outState)
        webView.saveState(outState)
    }

    /** Native Google sign-in. The ID token goes to the web app, which signs in to Firebase with it. */
    fun startGoogleSignIn() {
        val clientId = getString(R.string.google_web_client_id)
        if (clientId.startsWith("REPLACE_")) {
            callJs("window.tilawahGoogleError && window.tilawahGoogleError(${JSONObject.quote("Google sign-in isn't set up in this build yet")})")
            return
        }
        val option = GetGoogleIdOption.Builder()
            .setFilterByAuthorizedAccounts(false)
            .setServerClientId(clientId)
            .setAutoSelectEnabled(false)
            .build()
        val request = GetCredentialRequest.Builder().addCredentialOption(option).build()
        val manager = CredentialManager.create(this)
        lifecycleScope.launch {
            try {
                val cred = manager.getCredential(this@MainActivity, request).credential
                if (cred is CustomCredential && cred.type == GoogleIdTokenCredential.TYPE_GOOGLE_ID_TOKEN_CREDENTIAL) {
                    val token = GoogleIdTokenCredential.createFrom(cred.data).idToken
                    callJs("window.tilawahGoogleToken && window.tilawahGoogleToken(${JSONObject.quote(token)})")
                } else {
                    callJs("window.tilawahGoogleError && window.tilawahGoogleError('Unexpected sign-in result')")
                }
            } catch (e: GetCredentialCancellationException) {
                callJs("window.tilawahGoogleError && window.tilawahGoogleError('Sign-in cancelled')")
            } catch (e: GetCredentialException) {
                callJs("window.tilawahGoogleError && window.tilawahGoogleError(${JSONObject.quote("Sign-in failed: " + (e.message ?: e.type))})")
            }
        }
    }

    fun googleSignOut() {
        lifecycleScope.launch {
            try { CredentialManager.create(this@MainActivity).clearCredentialState(ClearCredentialStateRequest()) } catch (e: Exception) { }
        }
    }

    private fun callJs(js: String) = runOnUiThread { webView.evaluateJavascript(js, null) }

    fun setStatusBar(night: Boolean) {
        runOnUiThread {
            window.statusBarColor = Color.parseColor("#0B0D10")
            window.navigationBarColor = Color.parseColor("#0B0D10")
            webView.setBackgroundColor(Color.parseColor("#0B0D10"))
        }
    }
}
