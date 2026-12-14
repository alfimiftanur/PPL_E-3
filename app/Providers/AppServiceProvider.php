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

        // M11-03: link antarhalaman membawa projectId yang sedang aktif (hanya bila formatnya valid).
        \Illuminate\Support\Facades\View::composer('*', function ($view) {
            $id = request()->query('projectId');
            $id = is_string($id) ? trim($id) : '';
            $view->with('pq', $id !== '' && \App\Services\ProjectData::isValidId($id)
                ? ['projectId' => $id] : []);
        });
    }
}
