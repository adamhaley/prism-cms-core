<?php

declare(strict_types=1);

namespace PrismCms;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use PrismCms\Body\TokenRegistry;
use PrismCms\Console\AllowEmailCommand;
use PrismCms\Console\ExportContentCommand;
use PrismCms\Console\InstallCommand;
use PrismCms\Http\Middleware\ApplyLaunchMode;
use PrismCms\Launch\Sitemap;
use PrismCms\Models\AuthorizedEmail;
use PrismCms\Policies\AuthorizedEmailPolicy;
use PrismCms\Policies\PagePolicy;
use PrismCms\Snapshot\ContentTables;

class PrismCmsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/prism.php', 'prism');
        $this->app->singleton(TokenRegistry::class);
        $this->app->singleton(Sitemap::class);
        // Core's content, in foreign-key order: settings before their social links.
        $this->app->singleton(ContentTables::class, fn (): ContentTables => (new ContentTables)
            ->register('pages', fn (Builder $query) => $query->where('is_published', true))
            ->register('site_settings')
            ->register('social_links'));
    }

    public function boot(): void
    {
        $this->publishes([__DIR__.'/../config/prism.php' => config_path('prism.php')], 'prism-config');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'prism');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'prism');
        // <x-prism::theme />: the owner's theme choices, printed after the site's stylesheet.
        Blade::anonymousComponentPath(__DIR__.'/../resources/views/components', 'prism');

        // A site registering its own policy for its Page model in its own provider wins: app
        // providers boot after package providers.
        Gate::policy(config('prism.models.page'), PagePolicy::class);
        Gate::policy(AuthorizedEmail::class, AuthorizedEmailPolicy::class);

        if ($this->app->runningInConsole()) {
            $this->commands([InstallCommand::class, ExportContentCommand::class, AllowEmailCommand::class]);
        }

        $this->publishes([
            __DIR__.'/../resources/views/coming-soon.blade.php' => resource_path('views/vendor/prism/coming-soon.blade.php'),
        ], 'prism-views');

        // The launch mode (coming-soon gate, noindex) covers every web route, the site's own too.
        // Added through the HTTP kernel: it copies its groups onto the router for each request,
        // which would drop middleware pushed onto the router's group directly.
        $this->app->make(Kernel::class)->appendMiddlewareToGroup('web', ApplyLaunchMode::class);
        $this->loadRoutesFrom(__DIR__.'/../routes/launch.php');
        $this->loadRoutesFrom(__DIR__.'/../routes/auth.php');

        if (config('prism.routes')) {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        }
    }
}
