<?php

namespace App\Providers;

use App\Services\SecurityShieldService;
use Illuminate\Auth\Events\Failed;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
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

        $this->configureRateLimiters();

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

    protected function configureRateLimiters(): void
    {
        $throttledResponse = function (string $limiterName) {
            return function (Request $request, array $headers) use ($limiterName) {
                app(SecurityShieldService::class)->recordRateLimitAbuse($request, $limiterName);

                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'message' => 'Too many requests. Please slow down and try again shortly.',
                    ], 429, $headers);
                }

                return response('Too many requests. Please slow down and try again shortly.', 429, $headers);
            };
        };

        RateLimiter::for('auth-strict', function (Request $request) use ($throttledResponse) {
            return Limit::perMinute(10)
                ->by('auth|'.($request->ip() ?: 'unknown'))
                ->response($throttledResponse('auth-strict'));
        });

        RateLimiter::for('stk-push', function (Request $request) use ($throttledResponse) {
            return Limit::perMinute(5)
                ->by('stk|'.($request->ip() ?: 'unknown').'|'.$request->path())
                ->response($throttledResponse('stk-push'));
        });

        RateLimiter::for('checkout-submit', function (Request $request) use ($throttledResponse) {
            return Limit::perMinute(30)
                ->by('checkout|'.($request->ip() ?: 'unknown'))
                ->response($throttledResponse('checkout-submit'));
        });

        RateLimiter::for('api-lookup', function (Request $request) use ($throttledResponse) {
            return Limit::perMinute(15)
                ->by('lookup|'.($request->ip() ?: 'unknown'))
                ->response($throttledResponse('api-lookup'));
        });

        RateLimiter::for('api-polling', function (Request $request) use ($throttledResponse) {
            return Limit::perMinute(120)
                ->by('poll|'.($request->ip() ?: 'unknown'))
                ->response($throttledResponse('api-polling'));
        });

        RateLimiter::for('scanner-verify', function (Request $request) use ($throttledResponse) {
            return Limit::perMinute(60)
                ->by('scan|'.($request->ip() ?: 'unknown'))
                ->response($throttledResponse('scanner-verify'));
        });

        RateLimiter::for('webhook-ingest', function (Request $request) use ($throttledResponse) {
            return Limit::perMinute(120)
                ->by('webhook|'.($request->ip() ?: 'unknown'))
                ->response($throttledResponse('webhook-ingest'));
        });

        RateLimiter::for('public-browse', function (Request $request) use ($throttledResponse) {
            return Limit::perMinute(300)
                ->by('browse|'.($request->ip() ?: 'unknown'))
                ->response($throttledResponse('public-browse'));
        });
    }
}
