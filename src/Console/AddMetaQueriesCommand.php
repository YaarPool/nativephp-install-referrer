<?php

namespace NativeInstallReferrer\Console;

use Illuminate\Console\Command;

/**
 * Post-compile hook. Android 11+ hides other apps unless the manifest names them, so the Meta Install Referrer
 * providers in the Facebook, Instagram and Facebook Lite apps are invisible without a `<queries>` entry. A plugin
 * manifest cannot declare one, so this adds it to the generated manifest (idempotent, marker comment).
 */
class AddMetaQueriesCommand extends Command
{
    public const string MARKER = '<!-- native-install-referrer:queries -->';

    public const array PACKAGES = ['com.facebook.katana', 'com.instagram.android', 'com.facebook.lite'];

    protected $signature = 'install-referrer:android-queries
                            {--platform= : Build platform}
                            {--build-path= : Native project path}
                            {--plugin-path= : Plugin path}
                            {--app-id= : Application id}
                            {--config= : App config as JSON}
                            {--plugins= : Plugins as JSON}';

    protected $description = 'Let the app see the Meta Install Referrer providers (Android package visibility)';

    public function handle(): int
    {
        if ($this->option('platform') !== 'android') {
            return self::SUCCESS;
        }

        $buildPath = $this->option('build-path');
        $manifest = rtrim(is_string($buildPath) ? $buildPath : '', '/').'/app/src/main/AndroidManifest.xml';

        if (! is_file($manifest)) {
            $this->error("No manifest at $manifest: the Meta Install Referrer would never be read.");

            return self::FAILURE;
        }

        $contents = (string) file_get_contents($manifest);

        if (str_contains($contents, self::MARKER)) {
            $this->info('Meta queries already in the manifest.');

            return self::SUCCESS;
        }

        $packages = implode('', array_map(fn (string $name) => "\n        <package android:name=\"$name\" />", self::PACKAGES));
        $queries = '    '.self::MARKER."\n    <queries>$packages\n    </queries>\n\n";
        $fixed = preg_replace('/^(\s*)<application\b/m', $queries.'$1<application', $contents, 1, $count) ?? $contents;

        if ($count !== 1) {
            $this->error('No <application> element in the manifest.');

            return self::FAILURE;
        }

        file_put_contents($manifest, $fixed);
        $this->info('Meta queries added to the manifest.');

        return self::SUCCESS;
    }
}
