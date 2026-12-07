<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Audit\UrlSafetyValidator;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(UrlSafetyValidator::class, static fn (): UrlSafetyValidator => new UrlSafetyValidator());
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        Gate::define('access-admin', static fn (User $user): bool => (bool) $user->is_admin);

        RateLimiter::for('audit-submit', function (Request $request): array {
            $ip = (string) $request->ip();
            $limits = [
                Limit::perMinute(2)->by('audit-min:'.$ip),
                Limit::perHour(5)->by('audit-hr:'.$ip),
            ];

            $rawUrl = trim((string) $request->input('website_url', ''));
            if ($rawUrl !== '') {
                try {
                    $host = app(UrlSafetyValidator::class)->extractNormalizedHost($rawUrl);
                    $limits[] = Limit::perDay(3)->by('audit-host:'.$host);
                } catch (Throwable) {
                    // Invalid URL will be rejected cleanly by validation / action.
                }
            }

            return $limits;
        });

        RateLimiter::for('audit-unlock', static fn (Request $request): Limit => Limit::perMinutes(15, 5)->by('unlock:'.$request->ip()));

        RateLimiter::for('admin-login', static fn (Request $request): Limit => Limit::perMinutes(15, 5)->by('admin-login:'.$request->ip()));
    }
}
