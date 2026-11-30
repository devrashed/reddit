<?php

namespace App\Providers;

use App\Contracts\RedditCommentProvider;
use App\Services\Reddit\RedditOAuthCommentProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(RedditCommentProvider::class, function ($app): RedditCommentProvider {
            $provider = (string) config(
                'comments.provider',
                RedditOAuthCommentProvider::class
            );

            return $app->make($provider);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        RateLimiter::for('reddit-comments', function (): Limit {
            return Limit::perMinute(max(1, (int) config('comments.rate_limit_per_minute', 30)))
                ->by('reddit-comments');
        });
    }
}
