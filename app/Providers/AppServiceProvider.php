<?php

namespace App\Providers;

use App\Services\SecurityShieldService;
use Illuminate\Auth\Events\Failed;
use Illuminate\Support\Facades\Event;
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
        if ($this->app->environment('production') || str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Event::listen(Failed::class, function (Failed $event): void {
            $request = request();
            $email = (string) ($event->credentials['email'] ?? 'unknown');

            app(SecurityShieldService::class)->recordBruteForceAttempt(
                request: $request,
                targetLabel: 'Login (/login)',
                detail: "Failed login for {$email}"
            );
        });
    }
}
