<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // En production (Render), tous les liens générés sont en HTTPS
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
