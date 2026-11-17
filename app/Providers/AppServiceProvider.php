<?php

namespace App\Providers;

use App\Models\User;
use App\Support\RsuAuthorization;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;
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

        Gate::before(function ($user, string $ability) {
            if (! $user instanceof User) {
                return null;
            }

            if (! RsuAuthorization::isRsuPermission($ability)) {
                return null;
            }

            return RsuAuthorization::userCan($user, $ability);
        });

        View::composer(['admin.*', 'admin.*.*'], function ($view) {
            if (! auth()->check()) {
                return;
            }

            $view->getFactory()->startPush('js', view('partials.rsu-permissions-js'));
        });
    }
}
