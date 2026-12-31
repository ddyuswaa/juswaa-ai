<?php

namespace App\Providers;

use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // On Windows, "php artisan serve" drops TEMP and TMP, and the PHP
        // server then cannot create temporary upload files. Pass them through.
        if (PHP_OS_FAMILY === 'Windows') {
            ServeCommand::$passthroughVariables[] = 'TEMP';
            ServeCommand::$passthroughVariables[] = 'TMP';
        }
    }
}
