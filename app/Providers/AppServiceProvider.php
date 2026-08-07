<?php

namespace App\Providers;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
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
        Carbon::setLocale('id');

        // Detect forwarded HTTPS (ngrok, load balancers, etc.)
        $isForwardedHttps = request()->header('x-forwarded-proto') === 'https';

        if ($isForwardedHttps) {
            URL::forceScheme('https');
        }

        // Force root URL so route() generates the correct host & port (e.g. 127.0.0.1:8000 or ngrok host)
        $httpHost = request()->getHttpHost();
        if ($httpHost) {
            $scheme = $isForwardedHttps ? 'https' : request()->getScheme();
            URL::forceRootUrl($scheme . '://' . $httpHost);
        }
    }
}
