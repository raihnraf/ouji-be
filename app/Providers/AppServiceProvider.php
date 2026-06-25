<?php

namespace App\Providers;

use App\Support\ApiResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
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
        JsonResource::withoutWrapping();

        Model::shouldBeStrict(! $this->app->isProduction());

        RateLimiter::for('admin-login', function (Request $request): Limit {
            $email = mb_strtolower((string) $request->input('email'));

            return Limit::perMinute(5)
                ->by("{$email}|{$request->ip()}")
                ->response(fn (Request $request, array $headers) => ApiResponse::error(
                    'Too many requests. Please retry later.',
                    429,
                    [],
                    ['retry_after' => (int) ($headers['Retry-After'] ?? 60)],
                ));
        });

        RateLimiter::for('webhooks', function (Request $request): Limit {
            $channel = (string) $request->route('channel');

            return Limit::perMinute(10)
                ->by("{$channel}|{$request->ip()}")
                ->response(fn (Request $request, array $headers) => ApiResponse::error(
                    'Too many requests. Please retry later.',
                    429,
                    [],
                    ['retry_after' => (int) ($headers['Retry-After'] ?? 60)],
                ));
        });

        RateLimiter::for('admin-writes', function (Request $request): Limit {
            $userId = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');

            return Limit::perMinute(60)
                ->by("{$userId}|{$request->ip()}")
                ->response(fn (Request $request, array $headers) => ApiResponse::error(
                    'Too many requests. Please retry later.',
                    429,
                    [],
                    ['retry_after' => (int) ($headers['Retry-After'] ?? 60)],
                ));
        });
    }
}
