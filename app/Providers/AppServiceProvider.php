<?php

namespace App\Providers;

use App\Models\Application;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Vite;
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
        // Lazy loading, unknown attributes and guarded fields raise an error outside production.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Stored in the activity log and in notifications, so a renamed class does not break old rows.
        Relation::morphMap([
            'application' => Application::class,
            'company' => Company::class,
            'opportunity' => Opportunity::class,
            'user' => User::class,
        ]);

        Vite::prefetch(concurrency: 3);
    }
}
