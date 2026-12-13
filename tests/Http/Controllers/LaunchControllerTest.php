<?php

declare(strict_types=1);

namespace PrismCms\Tests\Http\Controllers;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PrismCms\Http\Controllers\LaunchController;
use PrismCms\Launch\Sitemap;
use PrismCms\Models\Page;
use PrismCms\Tests\TestCase;

#[CoversClass(LaunchController::class)]
#[CoversClass(Sitemap::class)]
class LaunchControllerTest extends TestCase
{
    #[Test]
    public function robots_txt_disallows_everything_until_live(): void
    {
        config(['prism.launch.mode' => 'gate']);

        $this->get('/robots.txt')->assertOk()->assertSeeText("Disallow: /\n", false);
    }

    #[Test]
    public function robots_txt_names_the_sitemap_once_live(): void
    {
        config(['prism.launch.mode' => 'live']);

        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: http://localhost/sitemap.xml', false)->assertDontSee('Disallow: /', false);
    }

    #[Test]
    public function the_sitemap_lists_published_pages_and_registered_entries(): void
    {
        config(['prism.launch.mode' => 'live']);
        Page::factory()->home()->create();
        Page::factory()->create(['slug' => 'services']);
        Page::factory()->draft()->create(['slug' => 'secret']);
        app(Sitemap::class)->register(fn (): array => [['url' => '/insights/first-post']]);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>http://localhost/</loc>', false)
            ->assertSee('<loc>http://localhost/services/</loc>', false)
            ->assertSee('<loc>http://localhost/insights/first-post</loc>', false)
            ->assertDontSee('secret');
    }

    #[Test]
    public function there_is_no_sitemap_until_live(): void
    {
        config(['prism.launch.mode' => 'noindex']);

        $this->get('/sitemap.xml')->assertNotFound();
    }
}
