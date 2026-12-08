<?php

use NativeInstallReferrer\Facades\InstallReferrer;
use NativeInstallReferrer\InstallReferrerManager;

test('without the native bridge the status is unavailable and there is no referrer', function () {
    $manager = new InstallReferrerManager;

    expect($manager->get('1234'))->toBe(['status' => 'unavailable'])
        ->and($manager->referrer('1234'))->toBeNull()
        ->and($manager->get())->toBe(['status' => 'unavailable']);
});

test('the facade resolves the manager as a singleton', function () {
    expect(InstallReferrer::getFacadeRoot())->toBeInstanceOf(InstallReferrerManager::class)
        ->and(app(InstallReferrerManager::class))->toBe(app(InstallReferrerManager::class));
});

test('referrer keeps only the known, non-empty fields of a ready answer', function () {
    $manager = new class extends InstallReferrerManager
    {
        public function get(?string $metaAppId = null): array
        {
            return ['status' => 'ready', 'play' => 'utm_source=google-play&utm_medium=organic', 'play_click_at' => 0, 'meta' => '', 'extra' => 'x'];
        }
    };

    expect($manager->referrer())->toBe(['play' => 'utm_source=google-play&utm_medium=organic']);
});

test('referrer is null while pending or when a ready answer is empty (organic)', function (array $answer) {
    $manager = new class($answer) extends InstallReferrerManager
    {
        /** @param array<string, mixed> $answer */
        public function __construct(private array $answer) {}

        public function get(?string $metaAppId = null): array
        {
            return $this->answer;
        }
    };

    expect($manager->referrer())->toBeNull();
})->with([
    'pending' => [['status' => 'pending']],
    'organic' => [['status' => 'ready']],
]);
