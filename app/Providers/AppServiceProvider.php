<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        // Links made outside a role area point to the public catalogue.
        \Illuminate\Support\Facades\URL::defaults(['portal' => 'browse']);

        Paginator::useBootstrapFive();

        // Password policy used by sign-up: 8+ characters with letters and numbers.
        Password::defaults(fn () => Password::min(8)->letters()->numbers());
    }
}
