<?php
namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // The public request can use HTTPS even when the hosting proxy talks to PHP over HTTP.
        if (
            $this->app->isProduction()
            || parse_url(config('app.url'), PHP_URL_SCHEME) === 'https'
            || request()->getHost() === 'sepens.app.launchify.site'
        ) {
            URL::forceHttps();
        }
    }
}
