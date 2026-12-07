package nativeinstallreferrer

import androidx.fragment.app.FragmentActivity
import com.nativephp.mobile.bridge.BridgeFunction

/** The InstallReferrer.* bridge calls (`InstallReferrer::get()` in PHP). */
object InstallReferrerFunctions {

    /**
     * Parameters: meta_app_id (optional). Returns what was read, with status "ready", or {status: "pending"} and starts
     * the read in the background (the first call after install, or after a read Play could not answer).
     */
    class Get(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> =
            InstallReferrerStore.snapshot(activity.applicationContext, parameters["meta_app_id"] as? String)
    }
}
