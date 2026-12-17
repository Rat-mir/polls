<?php

namespace App\Providers;

use App\Models\ApiToken;
use App\Models\Category;
use App\Models\Option;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\ShortLink;
use App\Observers\AuditObserver;
use App\Policies\AccessPolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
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
        foreach ([Poll::class, Category::class, Question::class, Option::class, ShortLink::class, PollResponse::class, ApiToken::class] as $model) {
            Gate::policy($model, AccessPolicy::class);
            $model::observe(AuditObserver::class);
        }
        Paginator::defaultView('pagination');
    }
}
