<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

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
        RateLimiter::for('register', fn (Request $r) => Limit::perHour(5)->by('register|' . $r->ip()));
        RateLimiter::for('reset-request', fn (Request $r) => [
            Limit::perHour(3)->by('reset-account|' . strtolower((string) $r->input('email'))),
            Limit::perHour(10)->by('reset-ip|' . $r->ip()),
        ]);
        RateLimiter::for('verify-resend', fn (Request $r) => Limit::perMinutes(10, 3)->by('verify|' . $r->user()?->id));
        RateLimiter::for('oauth', fn (Request $r) => Limit::perMinute(20)->by('oauth|' . $r->ip()));

        if (config('app.env') !== 'local') {
            URL::forceScheme('https');
        }
    }
}
