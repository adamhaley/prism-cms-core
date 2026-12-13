<?php

declare(strict_types=1);

namespace PrismCms\Tests\Http\Middleware;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PrismCms\Http\Middleware\ApplyLaunchMode;
use PrismCms\Launch\PreviewAccess;
use PrismCms\Models\Page;
use PrismCms\Models\SiteSetting;
use PrismCms\Tests\Fixtures\User;
use PrismCms\Tests\TestCase;

#[CoversClass(ApplyLaunchMode::class)]
#[CoversClass(PreviewAccess::class)]
class ApplyLaunchModeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Page::factory()->home()->create();
        config(['prism.launch.preview_token' => 'secret-token']);
    }

    #[Test]
    public function it_shows_visitors_the_coming_soon_page_behind_the_gate(): void
    {
        config(['prism.launch.mode' => 'gate']);
        SiteSetting::current()->update(['contact_email' => 'hello@example.com']);

        $this->get('/')
            ->assertStatus(503)
            ->assertHeader('Retry-After', '86400')
            ->assertSee('Coming soon')
            ->assertSee('mailto:hello@example.com', false)
            ->assertDontSee('Welcome home');
    }

    #[Test]
    public function it_gates_an_unknown_mode(): void
    {
        config(['prism.launch.mode' => 'nonsense']);

        $this->get('/')->assertStatus(503);
    }

    #[Test]
    public function it_lets_signed_in_users_past_the_gate(): void
    {
        config(['prism.launch.mode' => 'gate']);

        $this->actingAs(User::query()->create(['name' => 'Editor', 'email' => 'editor@example.com', 'password' => 'x']))
            ->get('/')
            ->assertOk()
            ->assertSee('Welcome home');
    }

    #[Test]
    public function it_lets_admin_panel_and_livewire_routes_past_the_gate(): void
    {
        config(['prism.launch.mode' => 'gate']);
        Route::middleware('web')->get('/panel-test', fn (): string => 'panel')->name('filament.admin.test');
        Route::middleware('web')->post('/livewire-test/update', fn (): string => 'livewire')->name('default-livewire.update');

        $this->get('/panel-test')->assertOk()->assertSee('panel');
        $this->post('/livewire-test/update')->assertOk()->assertSee('livewire');
    }

    #[Test]
    public function the_preview_link_lets_that_browser_past_the_gate(): void
    {
        config(['prism.launch.mode' => 'gate']);

        $cookie = $this->get('/prism/preview/secret-token')->assertRedirect('/')->getCookie(PreviewAccess::Cookie);

        $this->withCookie(PreviewAccess::Cookie, (string) $cookie?->getValue())->get('/')->assertOk()->assertSee('Welcome home');
    }

    #[Test]
    public function a_wrong_preview_token_is_not_found(): void
    {
        config(['prism.launch.mode' => 'gate']);

        $this->get('/prism/preview/guess')->assertNotFound();
    }

    #[Test]
    public function the_preview_link_is_not_found_without_a_token(): void
    {
        config(['prism.launch.mode' => 'gate', 'prism.launch.preview_token' => null]);

        $this->get('/prism/preview/anything')->assertNotFound();
    }

    #[Test]
    public function changing_the_token_revokes_earlier_preview_cookies(): void
    {
        config(['prism.launch.mode' => 'gate']);
        $cookie = $this->get('/prism/preview/secret-token')->getCookie(PreviewAccess::Cookie);

        config(['prism.launch.preview_token' => 'new-token']);

        $this->withCookie(PreviewAccess::Cookie, (string) $cookie?->getValue())->get('/')->assertStatus(503);
    }

    #[Test]
    public function it_keeps_gated_and_noindex_sites_out_of_search_engines(): void
    {
        config(['prism.launch.mode' => 'noindex']);

        $this->get('/')->assertOk()->assertSee('Welcome home')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    #[Test]
    public function a_live_site_is_open_to_search_engines(): void
    {
        config(['prism.launch.mode' => 'live']);

        $this->get('/')->assertOk()->assertHeaderMissing('X-Robots-Tag');
    }

    #[Test]
    public function it_is_in_the_kernels_web_group_so_a_real_app_keeps_it(): void
    {
        $this->assertContains(ApplyLaunchMode::class, app(Kernel::class)->getMiddlewareGroups()['web']);
    }
}
