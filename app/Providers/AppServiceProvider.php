<?php

namespace App\Providers;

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
        $isHttps = false;
        if ($this->app->bound('request')) {
            $isHttps = request()->header('x-forwarded-proto') === 'https';
        }
        if ($this->app->environment('production') || env('APP_ENV') === 'production' || $isHttps || str_contains(config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}

