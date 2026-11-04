<?php

namespace App\Providers;

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\View;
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
        App::setLocale('es');

        View::composer(['admin.*', 'admin.*.*'], function ($view) {
            if (! auth()->check()) {
                return;
            }

            $view->getFactory()->startPush('js', view('partials.rsu-permissions-js'));
        });
    }
}
