package nativeinstallreferrer

import android.content.Context
import android.net.Uri
import android.util.Log
import com.android.installreferrer.api.InstallReferrerClient
import com.android.installreferrer.api.InstallReferrerStateListener
import java.util.concurrent.atomic.AtomicBoolean

/**
 * Reads where this install came from, once, and keeps it in SharedPreferences:
 *
 * - Google Play Install Referrer (`InstallReferrerClient`): the `referrer` of the Play link, with click and install times.
 *   Play keeps it for 90 days after install.
 * - Meta Install Referrer: a content provider in the Facebook, Instagram or Facebook Lite app, keyed by the app's Meta app id.
 *   It also knows installs after only seeing an ad, or clicking one in an earlier session. Needs the `<queries>` entry
 *   the plugin's post-compile hook adds.
 *
 * Nothing leaves the phone here: the app decides what to do with the stored strings. The Meta ad details
 * inside stay encrypted; only a server with the app's Install Referrer Decryption Key can read them.
 */
object InstallReferrerStore {
    private const val TAG = "InstallReferrer"
    private const val PREFS = "native_install_referrer"
    private const val DONE = "done"

    private val META_PROVIDERS = listOf(
        "facebook" to "com.facebook.katana.provider.InstallReferrerProvider",
        "instagram" to "com.instagram.contentprovider.InstallReferrerProvider",
        "facebook_lite" to "com.facebook.lite.provider.InstallReferrerProvider",
    )

    private val reading = AtomicBoolean(false)

    fun snapshot(context: Context, metaAppId: String?): Map<String, Any> {
        val prefs = context.getSharedPreferences(PREFS, Context.MODE_PRIVATE)

        if (prefs.getBoolean(DONE, false)) {
            val stored = mutableMapOf<String, Any>("status" to "ready")
            listOf("play", "meta", "meta_app").forEach { key -> prefs.getString(key, null)?.let { stored[key] = it } }
            listOf("play_click_at", "play_install_at", "meta_at").forEach { key ->
                prefs.getLong(key, 0L).takeIf { it > 0 }?.let { stored[key] = it }
            }
            if (prefs.contains("meta_click_through")) {
                stored["meta_click_through"] = prefs.getBoolean("meta_click_through", false)
            }
            return stored
        }

        if (reading.compareAndSet(false, true)) {
            Thread {
                try {
                    readMeta(context, metaAppId)
                } catch (e: Exception) {
                    Log.w(TAG, "Meta install referrer not read: ${e.message}")
                }
                readPlay(context)
            }.start()
        }

        return mapOf("status" to "pending")
    }

    private fun readMeta(context: Context, metaAppId: String?) {
        if (metaAppId.isNullOrBlank()) return
        val prefs = context.getSharedPreferences(PREFS, Context.MODE_PRIVATE)

        for ((app, authority) in META_PROVIDERS) {
            if (context.packageManager.resolveContentProvider(authority, 0) == null) continue

            val uri = Uri.parse("content://$authority/$metaAppId")
            val cursor = context.contentResolver.query(uri, arrayOf("install_referrer", "is_ct", "actual_timestamp"), null, null, null)
                ?: continue

            cursor.use {
                if (!it.moveToFirst()) return@use
                val referrer = it.getString(it.getColumnIndexOrThrow("install_referrer"))
                if (referrer.isNullOrBlank()) return@use

                prefs.edit()
                    .putString("meta", referrer)
                    .putString("meta_app", app)
                    .putBoolean("meta_click_through", it.getInt(it.getColumnIndexOrThrow("is_ct")) == 1)
                    .putLong("meta_at", it.getLong(it.getColumnIndexOrThrow("actual_timestamp")))
                    .apply()
            }

            if (prefs.contains("meta")) return
        }
    }

    private fun readPlay(context: Context) {
        val prefs = context.getSharedPreferences(PREFS, Context.MODE_PRIVATE)
        val client = InstallReferrerClient.newBuilder(context).build()

        client.startConnection(object : InstallReferrerStateListener {
            override fun onInstallReferrerSetupFinished(code: Int) {
                try {
                    when (code) {
                        InstallReferrerClient.InstallReferrerResponse.OK -> {
                            val details = client.installReferrer
                            prefs.edit()
                                .putString("play", details.installReferrer)
                                .putLong("play_click_at", details.referrerClickTimestampSeconds)
                                .putLong("play_install_at", details.installBeginTimestampSeconds)
                                .putBoolean(DONE, true)
                                .apply()
                        }
                        // No Play Store, or a build Play did not install (sideloaded, debug): nothing to wait for.
                        InstallReferrerClient.InstallReferrerResponse.FEATURE_NOT_SUPPORTED,
                        InstallReferrerClient.InstallReferrerResponse.DEVELOPER_ERROR ->
                            prefs.edit().putBoolean(DONE, true).apply()
                        // SERVICE_UNAVAILABLE, SERVICE_DISCONNECTED: try again on the next call.
                        else -> Log.w(TAG, "Play install referrer unavailable: $code")
                    }
                } catch (e: Exception) {
                    Log.w(TAG, "Play install referrer not read: ${e.message}")
                } finally {
                    reading.set(false)
                    try { client.endConnection() } catch (_: Exception) {}
                }
            }

            override fun onInstallReferrerServiceDisconnected() {
                reading.set(false)
            }
        })
    }
}
