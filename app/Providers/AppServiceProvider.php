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
        \Illuminate\Pagination\Paginator::defaultView('pagination.pharmanet');
        \Illuminate\Support\Facades\View::composer(['client._sidebar', 'pharmacie._sidebar'], function ($view) {
            $user = \Illuminate\Support\Facades\Auth::user();
            $view->with('reservationUnreadCount', $user ? \App\Models\ReservationAlert::visibleTo($user)->whereNull('read_at')->count() : 0);
        });
    }
}
