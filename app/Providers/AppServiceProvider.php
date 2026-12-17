<?php

namespace App\Providers;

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
        foreach ([\App\Models\Poll::class,\App\Models\Category::class,\App\Models\Question::class,\App\Models\Option::class,\App\Models\ShortLink::class,\App\Models\PollResponse::class,\App\Models\ApiToken::class] as $model) {
            \Illuminate\Support\Facades\Gate::policy($model,\App\Policies\AccessPolicy::class);
            $model::observe(\App\Observers\AuditObserver::class);
        }
        \Illuminate\Pagination\Paginator::defaultView('pagination');
    }
}
