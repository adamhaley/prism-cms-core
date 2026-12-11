<?php

declare(strict_types=1);

namespace PrismCms\Tests\Models;

use Generator;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PrismCms\Enums\SocialPlatform;
use PrismCms\Models\SiteSetting;
use PrismCms\Tests\TestCase;

#[CoversClass(SiteSetting::class)]
class SiteSettingTest extends TestCase
{
    #[Test]
    public function it_keeps_a_single_settings_row(): void
    {
        SiteSetting::current();

        SiteSetting::current();

        $this->assertDatabaseCount('site_settings', 1);
    }

    public static function accentColorProvider(): Generator
    {
        yield 'chosen in the admin' => ['#ff0000', '#ff0000'];
        yield 'not chosen' => [null, '#123456'];
    }

    #[Test]
    #[DataProvider('accentColorProvider')]
    public function it_falls_back_to_the_configured_accent_color(?string $chosen, string $expected): void
    {
        config(['prism.accent_color' => '#123456']);

        $this->assertSame($expected, (new SiteSetting(['accent_color' => $chosen]))->accentColor());
    }

    private function useTheme(): void
    {
        config(['prism.theme' => [
            'tokens' => ['--accent' => ['label' => 'Accent', 'type' => 'color'], '--ground' => ['label' => 'Ground', 'type' => 'color']],
            'defaults' => ['--accent' => '#f0904a', '--ground' => '#3d1512'],
            'presets' => ['Blue' => ['--accent' => '#b3bddd']],
        ]]);
    }

    #[Test]
    public function an_untouched_site_prints_no_theme(): void
    {
        $this->assertSame('', trim(Blade::render('<x-prism::theme />')));

        $this->useTheme();

        $this->assertSame('', trim(Blade::render('<x-prism::theme />')));
    }

    #[Test]
    public function a_chosen_accent_is_printed_without_a_theme(): void
    {
        SiteSetting::current()->update(['accent_color' => '#ff0000']);

        $this->assertSame('<style>:root { --accent: #ff0000; }</style>', trim(Blade::render('<x-prism::theme />')));
    }

    #[Test]
    public function an_accent_chosen_before_the_theme_counts_as_an_override(): void
    {
        $this->useTheme();
        $settings = SiteSetting::current();
        $settings->update(['accent_color' => '#ff0000', 'theme_preset' => 'Blue']);

        $this->assertSame(':root { --accent: #ff0000; }', $settings->themeCss());
        $this->assertSame('#ff0000', $settings->accentColor());
    }

    #[Test]
    public function the_accent_falls_back_to_the_themes_design_value(): void
    {
        $this->useTheme();

        $this->assertSame('#f0904a', SiteSetting::current()->accentColor());
    }

    #[Test]
    public function changing_a_preset_in_code_changes_the_site_that_chose_it(): void
    {
        $this->useTheme();
        $settings = SiteSetting::current();
        $settings->update(['theme_preset' => 'Blue']);

        config(['prism.theme.presets.Blue.--accent' => '#9fb2e3']);

        $this->assertSame(':root { --accent: #9fb2e3; }', $settings->themeCss());
    }

    #[Test]
    public function it_flags_overrides_whose_design_value_has_changed(): void
    {
        $this->useTheme();
        $settings = SiteSetting::current();
        $settings->update(['theme_overrides' => [
            '--accent' => ['value' => '#ff0000', 'base' => '#f0904a'],
            '--ground' => ['value' => '#000000', 'base' => '#222222'],
        ]]);

        $this->assertSame(['--ground' => '#3d1512'], $settings->themeChangedDefaults());
    }

    #[Test]
    public function it_orders_social_links(): void
    {
        $settings = SiteSetting::current();
        $settings->socialLinks()->createMany([
            ['platform' => SocialPlatform::X, 'url' => 'https://x.com/a', 'sort_order' => 2],
            ['platform' => SocialPlatform::GitHub, 'url' => 'https://github.com/a', 'sort_order' => 1],
        ]);

        $this->assertSame([SocialPlatform::GitHub, SocialPlatform::X], $settings->socialLinks->pluck('platform')->all());
    }
}
