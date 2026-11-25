<?php

declare(strict_types=1);

namespace PrismCms\Tests\Models;

use Generator;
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
