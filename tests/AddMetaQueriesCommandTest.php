<?php

function fakeAndroidBuild(string $manifest): string
{
    $build = sys_get_temp_dir().'/install-referrer-'.uniqid();
    mkdir($build.'/app/src/main', 0777, true);
    file_put_contents($build.'/app/src/main/AndroidManifest.xml', $manifest);

    return $build;
}

test('the post-compile hook lets the app see the Facebook and Instagram apps, once', function () {
    $build = fakeAndroidBuild("<manifest>\n    <uses-permission android:name=\"x\" />\n    <application android:label=\"App\">\n    </application>\n</manifest>\n");

    $this->artisan('install-referrer:android-queries', ['--platform' => 'android', '--build-path' => $build])->assertSuccessful();
    $this->artisan('install-referrer:android-queries', ['--platform' => 'android', '--build-path' => $build])->assertSuccessful();

    $contents = (string) file_get_contents($build.'/app/src/main/AndroidManifest.xml');
    expect(substr_count($contents, '<queries>'))->toBe(1)
        ->and($contents)->toContain('<package android:name="com.facebook.katana" />')
        ->and($contents)->toContain('<package android:name="com.instagram.android" />')
        ->and($contents)->toContain('<package android:name="com.facebook.lite" />')
        ->and(strpos($contents, '<queries>'))->toBeLessThan(strpos($contents, '<application'));
});

test('the hook fails the build when the manifest or its application element is missing', function () {
    $this->artisan('install-referrer:android-queries', ['--platform' => 'android', '--build-path' => sys_get_temp_dir().'/missing-'.uniqid()])->assertFailed();

    $build = fakeAndroidBuild("<manifest>\n</manifest>\n");
    $this->artisan('install-referrer:android-queries', ['--platform' => 'android', '--build-path' => $build])->assertFailed();
});

test('the hook does nothing for other platforms', function () {
    $this->artisan('install-referrer:android-queries', ['--platform' => 'ios', '--build-path' => '/nowhere'])->assertSuccessful();
});
