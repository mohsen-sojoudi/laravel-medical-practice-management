<?php

namespace App\Providers;

use Illuminate\Support\Facades\App;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Language is stored per browser session. Keep the application default in config/app.php as English.
        if (request()->hasSession()) {
            $locale = request()->session()->get('locale', config('app.locale', 'en'));
            App::setLocale(in_array($locale, ['fa', 'en'], true) ? $locale : 'en');
        }
    }
}
