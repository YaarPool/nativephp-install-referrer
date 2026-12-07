<?php

namespace NativeInstallReferrer;

use Illuminate\Support\ServiceProvider;
use NativeInstallReferrer\Console\AddMetaQueriesCommand;

class NativeInstallReferrerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(InstallReferrerManager::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([AddMetaQueriesCommand::class]);
        }
    }
}
