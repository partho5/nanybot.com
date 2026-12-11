<?php

namespace App\Providers;

use App\Models\Article;
use App\Models\Category;
use App\Models\DocCategory;
use App\Models\DocPage;
use App\Models\DocProduct;
use App\Models\Tag;
use App\Models\User;
use App\Observers\ArticleObserver;
use App\Observers\DocPageObserver;
use App\Observers\FlushPageCacheObserver;
use App\Services\Visits\CountryLookup;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(CountryLookup::class, fn () => new CountryLookup((string) config('services.geoip.path')));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Article::observe(ArticleObserver::class);
        Category::observe(FlushPageCacheObserver::class);
        Tag::observe(FlushPageCacheObserver::class);
        User::observe(FlushPageCacheObserver::class);
        DocProduct::observe(FlushPageCacheObserver::class);
        DocCategory::observe(FlushPageCacheObserver::class);
        DocPage::observe(DocPageObserver::class);

        // Webhook limiter: per API key (hashed token), falling back to IP.
        RateLimiter::for('webhook', fn (Request $request) => Limit::perMinute(config('blog.webhook.rate_limit_per_minute'))
            ->by($request->bearerToken() ? hash('sha256', $request->bearerToken()) : $request->ip()));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
