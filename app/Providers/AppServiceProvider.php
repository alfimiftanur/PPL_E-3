<?php

namespace App\Providers;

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
        if ($this->app->environment('production') && config('services.f1.mode') === 'mock') {
            throw new \RuntimeException('F1_MODE=mock tidak diizinkan pada lingkungan production.');
        }
    }
}
