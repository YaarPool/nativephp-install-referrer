<?php

namespace NativeInstallReferrer\Tests;

use NativeInstallReferrer\NativeInstallReferrerServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [NativeInstallReferrerServiceProvider::class];
    }
}
