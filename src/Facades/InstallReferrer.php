<?php

namespace NativeInstallReferrer\Facades;

use Illuminate\Support\Facades\Facade;
use NativeInstallReferrer\InstallReferrerManager;

/**
 * @method static array<string, mixed> get(?string $metaAppId = null)
 * @method static array<string, mixed>|null referrer(?string $metaAppId = null)
 *
 * @see InstallReferrerManager
 */
class InstallReferrer extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return InstallReferrerManager::class;
    }
}
