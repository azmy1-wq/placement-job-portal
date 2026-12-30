<?php

namespace App\Providers;

use App\Models\Application;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        // Lazy loading, unknown attributes and guarded fields raise an error outside production.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Stored in the activity log and in notifications, so a renamed class does not break old rows.
        Relation::morphMap([
            'application' => Application::class,
            'company' => Company::class,
            'opportunity' => Opportunity::class,
            'skill' => Skill::class,
            'user' => User::class,
        ]);

        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(60)
            ->by($request->user()?->id ?? $request->ip()));

        // The address limit stops one client from trying many accounts.
        RateLimiter::for('api-auth', fn (Request $request): array => [
            Limit::perMinute(5)->by(Str::lower($request->string('email')->toString()).'|'.$request->ip()),
            Limit::perMinute(30)->by($request->ip()),
        ]);

        // The login form already limits each account. This one stops one address from trying many accounts.
        RateLimiter::for('login', fn (Request $request): Limit => Limit::perMinute(30)->by($request->ip()));

        RateLimiter::for('guest-forms', fn (Request $request): Limit => Limit::perMinute(10)->by($request->ip()));

        // Forms that check the current password, so an open session cannot be used to guess it.
        RateLimiter::for('password-check', fn (Request $request): Limit => Limit::perMinute(6)
            ->by($request->user()?->id ?? $request->ip()));

        Vite::prefetch(concurrency: 3);
    }
}
