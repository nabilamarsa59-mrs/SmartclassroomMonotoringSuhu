<?php

namespace App\Providers;

use App\Http\Controllers\Walikelas\NotifikasiController;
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
        View::composer('WaliKelas.partials.notification-bell', function ($view) {
            if (! array_key_exists('unreadNotifCount', $view->getData())) {
                $count = request()->hasSession()
                    ? NotifikasiController::unreadCount(request())
                    : 0;

                $view->with('unreadNotifCount', $count);
            }
        });
    }
}
