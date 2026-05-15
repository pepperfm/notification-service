<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\Providers\FakeEmailNotificationProviderContract;
use App\Services\Providers\FakeSmsNotificationProviderContract;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(FakeEmailNotificationProviderContract::class);
        $this->app->singleton(FakeSmsNotificationProviderContract::class);
    }

    public function boot(): void
    {
        //
    }
}
