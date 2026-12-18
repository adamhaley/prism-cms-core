<?php

declare(strict_types=1);

namespace PrismCms\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Filament\Support\Colors\Color;
use PrismCms\Filament\Pages\Auth\Login;
use PrismCms\Filament\Pages\SiteSettings;
use PrismCms\Filament\Resources\AuthorizedEmails\AuthorizedEmailResource;
use PrismCms\Filament\Resources\Pages\PageResource;
use PrismCms\Models\SiteSetting;

/**
 * Adds Prism CMS's sign-in page, resources and pages to a Filament panel, in the site's accent
 * colour: `$panel->plugin(PrismCmsPlugin::make())`.
 */
class PrismCmsPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'prism-cms';
    }

    public function register(Panel $panel): void
    {
        $panel
            // Prism's sign-in page replaces Filament's: Google, and a password only where allowed.
            ->login(Login::class)
            ->resources([PageResource::class, AuthorizedEmailResource::class])
            ->pages([SiteSettings::class])
            // A closure, so the database is read only when a panel renders, not while routes or
            // config are cached.
            ->colors(fn (): array => ['primary' => Color::hex(SiteSetting::current()->accentColor())]);
    }

    public function boot(Panel $panel): void {}
}
