# NativePHP Install Referrer

Find out where an Android install of your [NativePHP Mobile](https://nativephp.com) app came from. The plugin reads the **Google Play Install Referrer** (the `utm_*` of the Play link) and the **Meta Install Referrer** (Facebook and Instagram app ads) once, in the background, and keeps them on the phone. No SDK, no advertising ID, no network calls.

Android only. Elsewhere it answers `unavailable`.

## Getting started

```bash
composer require yaarpool/nativephp-install-referrer
```

Register the plugin, then rebuild the app (`php artisan native:run android`):

```php
// app/Providers/NativeServiceProvider.php
public function plugins(): array
{
    return [
        \NativeInstallReferrer\NativeInstallReferrerServiceProvider::class,
    ];
}
```

A post-compile hook adds the Facebook and Instagram apps to the manifest's `<queries>`, which Android 11+ needs to read the Meta referrer.

## API

```php
use NativeInstallReferrer\Facades\InstallReferrer;

InstallReferrer::get(?string $metaAppId = null): array
InstallReferrer::referrer(?string $metaAppId = null): ?array
```

`get()` returns `status` plus any fields read. The first call after install starts the read and returns `pending`; ask again later. Pass your Meta app id to read the Meta referrer too.

| `status` | |
|---|---|
| `ready` | Read. No fields means an organic install. |
| `pending` | Still reading. |
| `unavailable` | No native bridge (iOS, tests). |

`referrer()` returns only the fields, or `null` unless `ready` with something to report.

| Field | |
|---|---|
| `play` | Play link referrer, e.g. `utm_source=google&utm_campaign=launch` |
| `play_click_at`, `play_install_at` | Unix seconds |
| `meta` | Meta referrer JSON. Its ad details are encrypted: decrypt them on your server with the app's Install Referrer Decryption Key ([Meta docs](https://developers.facebook.com/docs/app-ads/install-referrer/)) |
| `meta_app` | `facebook`, `instagram` or `facebook_lite` |
| `meta_click_through` | `true` for a click, `false` for a view |
| `meta_at` | Unix seconds |

## License

MIT
