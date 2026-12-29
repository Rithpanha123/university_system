<?php

namespace App\Providers;

use App\Services\Tuition\PaymentSettings;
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
        // Admin-managed payment settings (Bakong / ABA PayWay / Telegram) stored
        // encrypted in the database override config/tuition.php at boot.
        PaymentSettings::applyToConfig();
    }
}
