<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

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
        // Single shared pagination design for all modules.
        Paginator::defaultView('vendor.pagination.fms');

        // Force HTTPS URLs in production behind reverse proxies (Vercel, Cloudflare, Nginx)
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
