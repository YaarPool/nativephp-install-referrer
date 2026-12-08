<?php

namespace NativeInstallReferrer;

use Throwable;

/**
 * PHP side of the bridge. The native side reads both referrers once, in the background, the first time `get()` is
 * called after install, and keeps the answer on the phone; every later call answers it at once. Without the native
 * bridge (tests, iOS, browser) the status is `unavailable`.
 */
class InstallReferrerManager
{
    /** The fields the native side answers, as the native side stores them. */
    public const array FIELDS = ['play', 'play_click_at', 'play_install_at', 'meta', 'meta_app', 'meta_click_through', 'meta_at'];

    /**
     * `status` is `ready` (read, possibly empty: organic), `pending` (still reading: ask again a little later) or
     * `unavailable`. Pass the Meta (Facebook) app id to read the Meta Install Referrer too.
     *
     * @return array<string, mixed>
     */
    public function get(?string $metaAppId = null): array
    {
        if (! function_exists('nativephp_call')) {
            return ['status' => 'unavailable'];
        }

        try {
            $result = json_decode((string) nativephp_call('InstallReferrer.Get', json_encode((object) array_filter(['meta_app_id' => $metaAppId]), JSON_THROW_ON_ERROR)), true);
        } catch (Throwable) {
            return ['status' => 'unavailable'];
        }

        $data = is_array($result) ? ($result['data'] ?? $result) : [];

        // Any other answer (an error, no device) means there is nothing to read here.
        return is_array($data) && in_array($data['status'] ?? null, ['ready', 'pending'], true) ? $data : ['status' => 'unavailable'];
    }

    /**
     * Only the referrer fields, once read; null while pending, without a bridge, or when there is nothing (organic).
     *
     * @return array<string, mixed>|null
     */
    public function referrer(?string $metaAppId = null): ?array
    {
        $data = $this->get($metaAppId);

        if ($data['status'] !== 'ready') {
            return null;
        }

        $fields = array_filter(
            array_intersect_key($data, array_flip(self::FIELDS)),
            fn ($value) => $value !== null && $value !== '' && $value !== 0,
        );

        return $fields === [] ? null : $fields;
    }
}
